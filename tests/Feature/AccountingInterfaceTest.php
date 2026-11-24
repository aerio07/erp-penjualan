<?php

namespace Tests\Feature;

use App\Models\AppInterface;
use App\Models\ChartOfAccount;
use App\Models\General;
use App\Models\InterfaceDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountingInterfaceTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private General $variable;
    private ChartOfAccount $coa1;
    private ChartOfAccount $coa2;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);

        $this->variable = General::create([
            'group'  => 'm_interface_variable',
            'code'   => '',
            'value1' => 'var_Cash_Bank_Expense',
            'status' => true,
        ]);

        $this->coa1 = ChartOfAccount::create([
            'code'           => '620.006',
            'name'           => 'BIAYA TRANSPORTASI',
            'type'           => 'expense',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);

        $this->coa2 = ChartOfAccount::create([
            'code'           => '750.001',
            'name'           => 'BIAYA ADMINISTRASI BANK',
            'type'           => 'expense',
            'normal_balance' => 'debit',
            'is_active'      => true,
        ]);
    }

    public function test_can_view_interface_index(): void
    {
        $interface = AppInterface::create([
            'variable_id' => $this->variable->id,
            'notes'       => 'var_Cash_Bank_Expense',
            'status'      => true,
        ]);

        InterfaceDetail::create([
            'interface_id'        => $interface->id,
            'chart_of_account_id' => $this->coa1->id,
            'status'              => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('accounting.interfaces.index'));
        $response->assertStatus(200);
        $response->assertSee('Interface Akuntansi');
        $response->assertSee('var_Cash_Bank_Expense');
    }

    public function test_can_create_interface_with_details_without_company(): void
    {
        $response = $this->actingAs($this->admin)->post(route('accounting.interfaces.store'), [
            'variable_id' => $this->variable->id,
            'notes'       => 'Catatan pengeluaran kas',
            'status'      => '1',
            'details'     => [
                [
                    'chart_of_account_id' => $this->coa1->id,
                    'status'              => '1',
                ],
                [
                    'chart_of_account_id' => $this->coa2->id,
                    'status'              => '1',
                ],
            ],
        ]);

        $response->assertRedirect(route('accounting.interfaces.index'));

        $this->assertDatabaseHas('interfaces', [
            'variable_id' => $this->variable->id,
            'notes'       => 'Catatan pengeluaran kas',
        ]);

        $this->assertDatabaseHas('interface_details', [
            'chart_of_account_id' => $this->coa1->id,
        ]);
        $this->assertDatabaseHas('interface_details', [
            'chart_of_account_id' => $this->coa2->id,
        ]);
    }

    public function test_can_preview_interface_json_api(): void
    {
        $interface = AppInterface::create([
            'variable_id' => $this->variable->id,
            'notes'       => 'var_Cash_Bank_Expense',
            'status'      => true,
        ]);

        InterfaceDetail::create([
            'interface_id'        => $interface->id,
            'chart_of_account_id' => $this->coa1->id,
            'status'              => true,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('accounting.interfaces.show', $interface));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'data'   => [
                'notes' => 'var_Cash_Bank_Expense',
                'interfaceVariable' => [
                    'value1' => 'var_Cash_Bank_Expense',
                ],
                'm_interface_ds' => [
                    [
                        'coa_code' => '620.006',
                        'coa_name' => 'BIAYA TRANSPORTASI',
                        'status'   => true,
                    ]
                ]
            ],
        ]);
    }

    public function test_can_toggle_interface_status(): void
    {
        $interface = AppInterface::create([
            'variable_id' => $this->variable->id,
            'status'      => true,
        ]);

        $response = $this->actingAs($this->admin)->patch(route('accounting.interfaces.toggle-status', $interface));
        $response->assertRedirect(route('accounting.interfaces.index'));

        $this->assertDatabaseHas('interfaces', [
            'id'     => $interface->id,
            'status' => false,
        ]);
    }
}
