<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionRegistry;
use Database\Seeders\ChartOfAccountSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RolePermissionTest extends TestCase
{
    use RefreshDatabase;

    private const LEGACY_ROLES = ['admin', 'purchasing', 'gudang', 'sales', 'finance'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ChartOfAccountSeeder::class);
    }

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    // ---- Paritas dengan role hardcode lama ----

    public function test_every_previously_protected_route_is_still_protected(): void
    {
        $legacy = require base_path('tests/Fixtures/legacy_route_roles.php');

        $protected = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($r) => in_array('permission', $r->gatherMiddleware(), true))
            ->map->getName()->all();

        $this->assertSame([], array_values(array_diff(array_keys($legacy), $protected)));
    }

    public function test_legacy_roles_keep_exactly_the_same_access_per_route(): void
    {
        $legacy = require base_path('tests/Fixtures/legacy_route_roles.php');
        $mismatch = [];

        foreach (self::LEGACY_ROLES as $slug) {
            $user = $this->user($slug);
            foreach ($legacy as $routeName => $roles) {
                $permission = PermissionRegistry::forRoute($routeName);
                $this->assertNotNull($permission, "Route {$routeName} tidak punya permission");
                if ($user->hasPermission($permission) !== in_array($slug, $roles, true)) {
                    $mismatch[] = "{$slug} @ {$routeName}";
                }
            }
        }

        $this->assertSame([], $mismatch);
    }

    public function test_route_middleware_enforces_permissions_over_http(): void
    {
        $this->actingAs($this->user('sales'))->get(route('accounting.journals.index'))->assertForbidden();
        $this->actingAs($this->user('finance'))->get(route('accounting.journals.index'))->assertOk();
        $this->actingAs($this->user('gudang'))->get(route('sales.orders.index'))->assertForbidden();
        $this->actingAs($this->user('sales'))->get(route('sales.orders.index'))->assertOk();
    }

    public function test_users_get_role_id_from_role_slug(): void
    {
        $user = $this->user('finance');
        $this->assertSame(Role::where('slug', 'finance')->value('id'), $user->role_id);

        $plain = User::factory()->create();
        $this->assertSame('sales', $plain->role);
        $this->assertSame(Role::where('slug', 'sales')->value('id'), $plain->role_id);
    }

    // ---- Role dinamis ----

    public function test_superadmin_can_create_custom_role_and_its_access_is_applied(): void
    {
        $superAdmin = $this->user('superadmin');

        $this->actingAs($superAdmin)->post(route('master.roles.store'), [
            'name'        => 'Kasir',
            'permissions' => ['sales.invoices.view', 'sales.invoices.print'],
        ])->assertRedirect(route('master.roles.index'));

        $role = Role::where('name', 'Kasir')->firstOrFail();
        $this->assertSame('kasir', $role->slug);

        $kasir = User::factory()->create(['role_id' => $role->id]);
        $this->assertSame('kasir', $kasir->role);

        $this->actingAs($kasir)->get(route('sales.invoices.index'))->assertOk();
        $this->actingAs($kasir)->get(route('sales.invoices.create'))->assertForbidden();
        $this->actingAs($kasir)->get(route('sales.orders.index'))->assertForbidden();
    }

    public function test_updating_role_permissions_takes_effect(): void
    {
        $superAdmin = $this->user('superadmin');
        $sales = $this->user('sales');
        $role = Role::where('slug', 'sales')->first();

        $this->assertTrue($sales->can('sales.orders.view'));

        $this->actingAs($superAdmin)->put(route('master.roles.update', $role), [
            'name'        => 'Sales',
            'permissions' => ['master.customers.view'],
        ])->assertRedirect();

        $this->actingAs($sales)->get(route('sales.orders.index'))->assertForbidden();
        $this->actingAs($sales)->get(route('master.customers.index'))->assertOk();
    }

    public function test_sidebar_only_shows_permitted_menus(): void
    {
        $role = Role::create(['name' => 'Gudang Terbatas', 'slug' => 'gudang_terbatas']);
        $role->syncPermissionNames(['inventory.stock-summary.view']);
        $user = User::factory()->create(['role_id' => $role->id]);

        $this->actingAs($user)->get(route('inventory.stock-summary'))
            ->assertOk()
            ->assertSee('Ringkasan Stok')
            ->assertDontSee('Kartu Stok')
            ->assertDontSee('Purchase Order')
            ->assertDontSee('User Management');
    }

    // ---- Pengaman ----

    public function test_only_superadmin_can_manage_roles_by_default(): void
    {
        $this->actingAs($this->user('admin'))->get(route('master.roles.index'))->assertForbidden();
        $this->actingAs($this->user('superadmin'))->get(route('master.roles.index'))->assertOk()->assertSee('Role & Hak Akses');
    }

    public function test_superadmin_only_permissions_cannot_be_granted_to_other_roles(): void
    {
        $superAdmin = $this->user('superadmin');
        $role = Role::where('slug', 'finance')->first();

        $this->actingAs($superAdmin)->put(route('master.roles.update', $role), [
            'name'        => 'Finance',
            'permissions' => ['accounting.unpost.unpost', 'accounting.periods.close'],
        ])->assertSessionHasErrors('permissions.0');

        // Walau dipaksa masuk ke database, tetap ditolak
        DB::table('permission_role')->insert([
            'role_id'       => $role->id,
            'permission_id' => Permission::where('name', 'accounting.unpost.unpost')->value('id'),
        ]);
        Role::flushPermissionCache();

        $finance = $this->user('finance');
        $this->assertFalse($finance->hasPermission('accounting.unpost.unpost'));
        $this->actingAs($finance)->post(route('accounting.unpost.store', ['type' => 'journal', 'id' => 1]), [
            'unpost_reason' => 'coba tembus',
        ])->assertForbidden();
    }

    public function test_superadmin_role_is_locked_and_roles_in_use_cannot_be_deleted(): void
    {
        $superAdmin = $this->user('superadmin');
        $saRole = Role::where('slug', 'superadmin')->first();

        $this->actingAs($superAdmin)->get(route('master.roles.edit', $saRole))->assertForbidden();
        $this->actingAs($superAdmin)->delete(route('master.roles.destroy', $saRole))->assertSessionHas('error');

        $this->user('gudang');
        $gudang = Role::where('slug', 'gudang')->first();
        $this->actingAs($superAdmin)->delete(route('master.roles.destroy', $gudang))->assertSessionHas('error');
        $this->assertNotNull($gudang->fresh());

        $unused = Role::create(['name' => 'Tidak Dipakai', 'slug' => 'tidak_dipakai']);
        $this->actingAs($superAdmin)->delete(route('master.roles.destroy', $unused))->assertSessionHas('success');
        $this->assertNull($unused->fresh());
    }

    public function test_admin_cannot_assign_superadmin_role_but_can_assign_custom_role(): void
    {
        $admin = $this->user('admin');
        $custom = Role::create(['name' => 'Kasir', 'slug' => 'kasir']);

        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'A', 'email' => 'a@erp.test', 'role' => 'superadmin',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'B', 'email' => 'b@erp.test', 'role' => 'kasir',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasNoErrors();

        $this->assertSame($custom->id, User::where('email', 'b@erp.test')->value('role_id'));
    }

    public function test_permissions_sync_is_idempotent(): void
    {
        $this->artisan('permissions:sync')->assertSuccessful();
        $count = Permission::count();
        $this->artisan('permissions:sync')->assertSuccessful();
        $this->assertSame($count, Permission::count());
    }
}
