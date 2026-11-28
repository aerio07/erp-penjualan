@props(['document'])

@php
    $unpostService = app(\App\Services\UnpostService::class);
    $unpostType = \App\Services\UnpostService::typeOf($document);
    $canUnpost = auth()->user()?->isSuperAdmin() && $unpostType && $unpostService->isUnpostable($document);
    $docNumber = $canUnpost ? $unpostService->numberOf($document) : '';
@endphp

@if($canUnpost)
<div x-data="{ open: false }" style="display:inline-flex;">
    <button type="button" @click="open = true" class="btn btn-sm"
        style="display:inline-flex; align-items:center; gap:6px; font-weight:600; padding:7px 14px; border-radius:8px; font-size:13px; border:1px solid #fecaca; background:#fef2f2; color:#b91c1c;"
        title="Kembalikan dokumen ke Draft dan hapus jurnalnya (khusus Super Admin)">
        <i class="fa-solid fa-rotate-left"></i>
        <span>Unpost</span>
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak
             style="position:fixed; inset:0; background:rgba(15,23,42,0.65); backdrop-filter:blur(4px); z-index:99999; display:flex; align-items:center; justify-content:center; padding:20px;">
            <div @click.outside="open = false"
                 style="background:#fff; border-radius:16px; max-width:480px; width:100%; padding:24px; box-shadow:0 25px 50px -12px rgba(0,0,0,0.35); border:1px solid #e2e8f0;">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:12px;">
                    <div style="width:36px; height:36px; border-radius:10px; background:#fee2e2; color:#b91c1c; display:flex; align-items:center; justify-content:center;">
                        <i class="fa-solid fa-rotate-left"></i>
                    </div>
                    <h3 style="margin:0; font-size:16px; font-weight:700; color:#0f172a;">Unpost {{ $docNumber }}</h3>
                </div>
                <p style="font-size:12.5px; color:#64748b; margin:0 0 16px; line-height:1.5;">
                    Dokumen akan dikembalikan ke <strong>Draft</strong>
                    @if(!$document instanceof \App\Models\JournalEntry)
                        dan jurnalnya <strong>dihapus dari Buku Besar</strong>
                    @endif
                    sehingga bisa dikoreksi lalu diposting ulang. Snapshot jurnal dan alasan disimpan di Riwayat Unpost.
                </p>
                <form method="POST" action="{{ route('accounting.unpost.store', ['type' => $unpostType, 'id' => $document->getKey()]) }}">
                    @csrf
                    <label style="display:block; font-size:12px; font-weight:700; color:#334155; margin-bottom:8px;">
                        Alasan Unpost <span style="color:#ef4444;">*</span>
                    </label>
                    <textarea name="unpost_reason" rows="3" required minlength="5" maxlength="500" class="form-control"
                        placeholder="Contoh: Salah input akun lawan, seharusnya Hutang SLF"
                        style="width:100%; min-height:80px; padding:10px 14px; font-size:13px; border-radius:8px; border:1px solid #cbd5e1; box-sizing:border-box;"></textarea>
                    <div style="display:flex; justify-content:flex-end; gap:10px; padding-top:14px; margin-top:16px; border-top:1px solid #f1f5f9;">
                        <button type="button" @click="open = false" class="btn btn-secondary btn-sm">Batal</button>
                        <button type="submit" class="btn btn-danger btn-sm">
                            <i class="fa-solid fa-rotate-left" style="margin-right:6px;"></i> Ya, Unpost
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>
</div>
@endif
