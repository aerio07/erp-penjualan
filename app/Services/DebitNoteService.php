<?php

namespace App\Services;

use App\Enums\PurchaseInvoiceStatus;
use App\Enums\SalesInvoiceStatus;
use App\Models\ChartOfAccount;
use App\Models\DebitNote;
use App\Models\DebitNoteAccount;
use App\Models\DebitNoteInvoice;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DebitNoteService
{
    public function generateDnNumber(): string
    {
        $prefix = 'DN-' . date('ym') . '-';

        $last = DebitNote::where('dn_number', 'like', $prefix . '%')
            ->orderByDesc('id')
            ->value('dn_number');

        $seq = $last ? ((int) substr($last, strlen($prefix)) + 1) : 1;

        return $prefix . str_pad($seq, 5, '0', STR_PAD_LEFT);
    }

    public function generateDraftNumber(): string
    {
        $max = DebitNote::max('draft_number');
        $next = $max ? ((int) $max + 1) : 1;
        return (string) $next;
    }

    public function getDefaultAccounts(string $dnType): array
    {
        if ($dnType === 'AP') {
            $debitCoa = ChartOfAccount::where('code', '2-1100')->first()
                ?? ChartOfAccount::where('type', 'liability')->where(DB::raw('LOWER(name)'), 'like', '%hutang usaha%')->first()
                ?? ChartOfAccount::where('type', 'liability')->first();

            $creditCoa = ChartOfAccount::where('code', '5-1200')->first()
                ?? ChartOfAccount::where('code', '5-9900')->first()
                ?? ChartOfAccount::where('type', 'expense')->first();
        } else {
            $debitCoa = ChartOfAccount::where('code', '1-1200')->first()
                ?? ChartOfAccount::where('type', 'asset')->where(DB::raw('LOWER(name)'), 'like', '%piutang usaha%')->first()
                ?? ChartOfAccount::where('type', 'asset')->first();

            $creditCoa = ChartOfAccount::where('code', '4-9100')->first()
                ?? ChartOfAccount::where('code', '4-1100')->first()
                ?? ChartOfAccount::where('type', 'revenue')->first();
        }

        return [$debitCoa, $creditCoa];
    }

    public function autoGenerateAccounts(DebitNote $dn): void
    {
        [$debitCoa, $creditCoa] = $this->getDefaultAccounts($dn->dn_type);

        if (!$debitCoa || !$creditCoa) {
            return;
        }

        foreach ($dn->invoices as $inv) {
            $dnAmt = (float) $inv->dn_amount;
            if ($dnAmt <= 0) {
                continue;
            }

            $dn->accounts()->create([
                'invoice_number'             => $inv->invoice_number,
                'debit_chart_of_account_id'  => $debitCoa->id,
                'credit_chart_of_account_id' => $creditCoa->id,
                'outstanding_amount'         => (float) $inv->remaining_amount,
                'dn_amount'                  => $dnAmt,
                'tax_amount'                 => 0,
                'notes'                      => ($dn->dn_type === 'AP' ? 'Potongan Hutang Usaha' : 'Penambahan Piutang Usaha') . " - {$inv->invoice_number}",
            ]);
        }
    }

    /**
     * Post a Debit Note:
     * 1. Validations (must be draft/in_process or in_approval, must have invoices & accounts)
     * 2. Generate Journal Entry (lines from accounts)
     * 3. Update Debit Note status to 'posted'
     * 4. Check and update affected Purchase / Sales Invoices status if paid off
     */
    public function post(DebitNote $dn, ?int $userId = null): DebitNote
    {
        if ($dn->isPosted()) {
            throw new RuntimeException("Debit Note #{$dn->dn_number} sudah diposting sebelumnya.");
        }

        $dn->loadMissing(['invoices', 'accounts.debitAccount', 'accounts.creditAccount']);

        if ($dn->invoices->isEmpty()) {
            throw new RuntimeException("Debit Note harus memiliki minimal 1 detail invoice.");
        }

        if ($dn->accounts->isEmpty()) {
            $this->autoGenerateAccounts($dn);
            $dn->load('accounts.debitAccount', 'accounts.creditAccount');
        }

        if ($dn->accounts->isEmpty()) {
            throw new RuntimeException("Gagal menentukan alokasi akun COA debet/kredit otomatis. Pastikan akun COA tersedia.");
        }

        $userId = $userId ?? Auth::id() ?? User::first()?->id ?? 1;

        return DB::transaction(function () use ($dn, $userId) {
            // Check Accounting Period lock
            app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($dn->dn_date));

            // Create Journal Entry
            $journalService = app(JournalService::class);
            $entryNumber = $journalService->generateEntryNumber();

            $journalEntry = JournalEntry::create([
                'entry_number'   => $entryNumber,
                'entry_date'     => $dn->dn_date,
                'reference_type' => DebitNote::class,
                'reference_id'   => $dn->id,
                'description'    => "Debit Note #{$dn->dn_number} - {$dn->partner_name}" . ($dn->notes ? " - {$dn->notes}" : ''),
                'status'         => 'posted',
                'created_by'     => $userId,
                'posted_by'      => $userId,
                'posted_at'      => now(),
            ]);

            // Add journal lines from DebitNote accounts
            foreach ($dn->accounts as $acc) {
                $lineAmt = (float) $acc->dn_amount + (float) $acc->tax_amount;
                if ($lineAmt <= 0) {
                    continue;
                }

                // Debit line
                JournalLine::create([
                    'journal_entry_id'    => $journalEntry->id,
                    'chart_of_account_id' => $acc->debit_chart_of_account_id,
                    'debit'               => $lineAmt,
                    'credit'              => 0,
                    'description'         => $acc->notes ?: "DN #{$dn->dn_number} - {$acc->invoice_number}",
                ]);

                // Credit line
                JournalLine::create([
                    'journal_entry_id'    => $journalEntry->id,
                    'chart_of_account_id' => $acc->credit_chart_of_account_id,
                    'debit'               => 0,
                    'credit'              => $lineAmt,
                    'description'         => $acc->notes ?: "DN #{$dn->dn_number} - {$acc->invoice_number}",
                ]);
            }

            // Update Debit Note
            $dn->update([
                'status'           => 'posted',
                'journal_entry_id' => $journalEntry->id,
                'posted_by'        => $userId,
                'posted_at'        => now(),
            ]);

            // Update related invoices status
            foreach ($dn->invoices as $item) {
                if ($dn->dn_type === 'AP' && $item->purchase_invoice_id) {
                    $inv = PurchaseInvoice::find($item->purchase_invoice_id);
                    if ($inv && $inv->outstanding_amount <= 0) {
                        $inv->update(['status' => PurchaseInvoiceStatus::Paid]);
                    }
                } elseif ($dn->dn_type === 'AR' && $item->sales_invoice_id) {
                    $inv = SalesInvoice::find($item->sales_invoice_id);
                    if ($inv) {
                        if ($inv->outstanding_amount <= 0) {
                            $inv->update(['status' => SalesInvoiceStatus::Paid]);
                        } else {
                            $inv->update(['status' => $inv->total_paid > 0 ? SalesInvoiceStatus::Partial : SalesInvoiceStatus::Unpaid]);
                        }
                    }
                }
            }

            return $dn;
        });
    }

    /**
     * Cancel a Debit Note (can only be done if not yet closed or by admin/finance)
     */
    public function cancel(DebitNote $dn): DebitNote
    {
        if ($dn->isCancelled()) {
            return $dn;
        }

        // Membatalkan DN posted = menghapus jurnalnya, setara unpost: khusus Super Admin & periode harus terbuka
        if ($dn->isPosted()) {
            if (!Auth::user()?->isSuperAdmin()) {
                throw new RuntimeException("Debit Note yang sudah diposting hanya dapat dibatalkan oleh Super Admin.");
            }
            app(AccountingPeriodService::class)->assertDateNotLocked(Carbon::parse($dn->dn_date));
        }

        return DB::transaction(function () use ($dn) {
            if ($dn->journal_entry_id) {
                $je = JournalEntry::find($dn->journal_entry_id);
                if ($je) {
                    $je->lines()->delete();
                    $je->delete();
                }
            }

            $dn->update([
                'status'           => 'cancelled',
                'journal_entry_id' => null,
            ]);

            // Recheck invoices
            foreach ($dn->invoices as $item) {
                if ($dn->dn_type === 'AP' && $item->purchase_invoice_id) {
                    $inv = PurchaseInvoice::find($item->purchase_invoice_id);
                    if ($inv && $inv->outstanding_amount > 0 && $inv->status === PurchaseInvoiceStatus::Paid) {
                        $inv->update(['status' => $inv->total_paid > 0 ? PurchaseInvoiceStatus::Partial : PurchaseInvoiceStatus::Unpaid]);
                    }
                } elseif ($dn->dn_type === 'AR' && $item->sales_invoice_id) {
                    $inv = SalesInvoice::find($item->sales_invoice_id);
                    if ($inv) {
                        if ($inv->outstanding_amount <= 0 && $inv->status !== SalesInvoiceStatus::Paid) {
                            $inv->update(['status' => SalesInvoiceStatus::Paid]);
                        } elseif ($inv->outstanding_amount > 0 && $inv->status === SalesInvoiceStatus::Paid) {
                            $inv->update(['status' => $inv->total_paid > 0 ? SalesInvoiceStatus::Partial : SalesInvoiceStatus::Unpaid]);
                        }
                    }
                }
            }

            return $dn;
        });
    }
}
