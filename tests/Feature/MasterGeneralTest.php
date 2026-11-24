<?php

namespace Tests\Feature;

use App\Models\General;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class MasterGeneralTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_can_view_generals_index(): void
    {
        General::create([
            'group'  => 'm_item_group',
            'code'   => 'SP0602',
            'value1' => 'OVERPAL SS201',
            'status' => true,
        ]);

        $response = $this->actingAs($this->admin)->get(route('master.generals.index'));
        $response->assertStatus(200);
        $response->assertSee('Master General');
        $response->assertSee('SP0602');
        $response->assertSee('OVERPAL SS201');
    }

    public function test_can_create_general_item(): void
    {
        $response = $this->actingAs($this->admin)->post(route('master.generals.store'), [
            'group'  => 'm_item_group',
            'code'   => 'BG0104',
            'value1' => 'TES COYYY',
            'key1'   => 'KEY-123',
            'status' => '1',
        ]);

        $response->assertRedirect(route('master.generals.index'));
        $this->assertDatabaseHas('generals', [
            'group'  => 'm_item_group',
            'code'   => 'BG0104',
            'value1' => 'TES COYYY',
        ]);
    }

    public function test_can_view_general_json_api(): void
    {
        $item = General::create([
            'group'  => 'm_item_length',
            'code'   => 'P:6.65M',
            'value1' => 'Panjang 6.65 Meter',
            'status' => true,
        ]);

        $response = $this->actingAs($this->admin)->getJson(route('master.generals.show', $item));
        $response->assertStatus(200);
        $response->assertJson([
            'status' => 'success',
            'data'   => [
                'code'   => 'P:6.65M',
                'value1' => 'Panjang 6.65 Meter',
            ],
        ]);
    }
}
