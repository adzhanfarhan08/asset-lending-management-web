<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AssetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_can_view_assets_index(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        Asset::create([
            'code' => 'AST-100',
            'name' => 'MacBook Pro 14',
            'category' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)->get('/assets');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Assets/Index', false)
            ->has('assets', 1)
            ->where('assets.0.code', 'AST-100')
        );
    }

    public function test_admin_can_create_assets_with_valid_statuses(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $statuses = ['available', 'borrowed', 'damaged'];

        foreach ($statuses as $index => $status) {
            $code = "AST-20{$index}";

            $response = $this->actingAs($admin)->post('/assets', [
                'code' => $code,
                'name' => "Asset {$status}",
                'category' => 'Elektronik',
                'quantity' => 3,
                'status' => $status,
                'description' => "Deskripsi {$status}",
            ]);

            $response->assertRedirect();
            $this->assertDatabaseHas('assets', [
                'code' => $code,
                'name' => "Asset {$status}",
                'quantity' => 3,
                'available_quantity' => $status === 'available' ? 3 : 0,
                'status' => $status,
                'condition' => $status === 'damaged' ? 'damaged' : 'good',
            ]);
        }
    }

    public function test_admin_can_update_asset_details_and_status(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'AST-300',
            'name' => 'Monitor Dell',
            'category' => 'Monitor',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)->put("/assets/{$asset->id}", [
            'code' => 'AST-300-REV',
            'name' => 'Monitor Dell 27 Inch',
            'category' => 'Display',
            'quantity' => 2,
            'status' => 'damaged',
            'description' => 'Layar retak',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'code' => 'AST-300-REV',
            'name' => 'Monitor Dell 27 Inch',
            'category' => 'Display',
            'quantity' => 2,
            'available_quantity' => 0,
            'status' => 'damaged',
            'condition' => 'damaged',
        ]);
    }

    public function test_admin_can_delete_non_borrowed_asset(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'AST-400',
            'name' => 'Keyboard Mechanical',
            'category' => 'Aksesoris',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)->delete("/assets/{$asset->id}");

        $response->assertRedirect();
        $this->assertDatabaseMissing('assets', ['id' => $asset->id]);
    }

    public function test_assets_can_be_searched_case_insensitively_and_filtered_by_status(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        Asset::create([
            'code' => 'LPT-001',
            'name' => 'ThinkPad X1 Carbon',
            'category' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);
        Asset::create([
            'code' => 'LPT-002',
            'name' => 'ThinkPad T14',
            'category' => 'Laptop',
            'condition' => 'good',
            'status' => 'borrowed',
        ]);
        Asset::create([
            'code' => 'PRJ-001',
            'name' => 'Proyektor BenQ',
            'category' => 'Multimedia',
            'condition' => 'damaged',
            'status' => 'damaged',
        ]);

        $searchByName = $this->actingAs($admin)->get('/assets?search=thinkpad');
        $searchByName->assertStatus(200);
        $searchByName->assertInertia(fn (Assert $page) => $page
            ->component('Assets/Index', false)
            ->has('assets', 2)
        );

        $searchByCode = $this->actingAs($admin)->get('/assets?search=prj-001');
        $searchByCode->assertStatus(200);
        $searchByCode->assertInertia(fn (Assert $page) => $page
            ->component('Assets/Index', false)
            ->has('assets', 1)
            ->where('assets.0.code', 'PRJ-001')
        );

        foreach (['available' => 'LPT-001', 'borrowed' => 'LPT-002', 'damaged' => 'PRJ-001'] as $status => $expectedCode) {
            $filterResponse = $this->actingAs($admin)->get("/assets?status={$status}");
            $filterResponse->assertStatus(200);
            $filterResponse->assertInertia(fn (Assert $page) => $page
                ->component('Assets/Index', false)
                ->has('assets', 1)
                ->where('assets.0.code', $expectedCode)
            );
        }
    }

    public function test_asset_validation_rejects_missing_required_fields_and_duplicate_code(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        Asset::create([
            'code' => 'DUP-001',
            'name' => 'Existing Asset',
            'category' => 'Umum',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $emptyResponse = $this->actingAs($admin)->post('/assets', []);
        $emptyResponse->assertSessionHasErrors(['name', 'category', 'code', 'quantity', 'status']);

        $duplicateResponse = $this->actingAs($admin)->post('/assets', [
            'code' => 'DUP-001',
            'name' => 'Another Asset',
            'category' => 'Umum',
            'quantity' => 1,
            'status' => 'available',
        ]);
        $duplicateResponse->assertSessionHasErrors(['code']);
    }

    public function test_asset_validation_requires_quantity_at_least_one(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $missingQuantity = $this->actingAs($admin)->post('/assets', [
            'code' => 'QTY-001',
            'name' => 'Asset Tanpa Jumlah',
            'category' => 'Umum',
            'status' => 'available',
        ]);
        $missingQuantity->assertSessionHasErrors(['quantity']);

        $zeroQuantity = $this->actingAs($admin)->post('/assets', [
            'code' => 'QTY-002',
            'name' => 'Asset Jumlah Nol',
            'category' => 'Umum',
            'quantity' => 0,
            'status' => 'available',
        ]);
        $zeroQuantity->assertSessionHasErrors(['quantity']);
    }

    public function test_asset_status_cannot_be_changed_when_it_has_active_loans(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'AST-ACT-01',
            'name' => 'Laptop Aktif Dipinjam',
            'category' => 'Laptop',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 0,
            'status' => 'borrowed',
        ]);

        Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Peminjam Aktif',
            'division' => 'IT',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-04',
            'status' => 'approved',
        ]);

        $toAvailable = $this->actingAs($admin)->put("/assets/{$asset->id}", [
            'code' => 'AST-ACT-01',
            'name' => 'Laptop Aktif Dipinjam',
            'category' => 'Laptop',
            'quantity' => 1,
            'status' => 'available',
        ]);
        $toAvailable->assertSessionHasErrors(['status']);

        $toDamaged = $this->actingAs($admin)->put("/assets/{$asset->id}", [
            'code' => 'AST-ACT-01',
            'name' => 'Laptop Aktif Dipinjam',
            'category' => 'Laptop',
            'quantity' => 1,
            'status' => 'damaged',
        ]);
        $toDamaged->assertSessionHasErrors(['status']);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'status' => 'borrowed',
        ]);
    }

    public function test_borrowed_asset_cannot_be_deleted(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'AST-500',
            'name' => 'Router Cisco',
            'category' => 'Jaringan',
            'condition' => 'good',
            'status' => 'borrowed',
        ]);

        $response = $this->actingAs($admin)->delete("/assets/{$asset->id}");

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('assets', ['id' => $asset->id]);
    }

    public function test_manager_can_manage_assets_while_staff_receives_403(): void
    {
        $manager = User::where('email', 'manager@assetlending.demo')->firstOrFail();
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $createResponse = $this->actingAs($manager)->post('/assets', [
            'code' => 'AST-MGR-01',
            'name' => 'Proyektor Manager',
            'category' => 'Multimedia',
            'quantity' => 2,
            'status' => 'available',
        ]);
        $createResponse->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'code' => 'AST-MGR-01',
            'name' => 'Proyektor Manager',
        ]);

        $asset = Asset::where('code', 'AST-MGR-01')->firstOrFail();

        $updateResponse = $this->actingAs($manager)->put("/assets/{$asset->id}", [
            'code' => 'AST-MGR-01',
            'name' => 'Proyektor Manager Updated',
            'category' => 'Multimedia',
            'quantity' => 3,
            'status' => 'available',
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'name' => 'Proyektor Manager Updated',
            'quantity' => 3,
            'available_quantity' => 3,
        ]);

        $this->actingAs($staff)->get('/assets')->assertStatus(200);

        $this->actingAs($staff)->post('/assets', [
            'code' => 'AST-601',
            'name' => 'Forbidden Asset',
            'category' => 'Jaringan',
            'quantity' => 1,
            'status' => 'available',
        ])->assertStatus(403);

        $this->actingAs($staff)->put("/assets/{$asset->id}", [
            'code' => 'AST-MGR-01',
            'name' => 'Updated Name',
            'category' => 'Jaringan',
            'quantity' => 1,
            'status' => 'available',
        ])->assertStatus(403);

        $this->actingAs($staff)->delete("/assets/{$asset->id}")->assertStatus(403);
    }

    public function test_assets_can_be_sorted_by_code_name_and_stock(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        Asset::create([
            'code' => 'AST-C',
            'name' => 'Alpha Monitor',
            'category' => 'Monitor',
            'condition' => 'good',
            'quantity' => 5,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        Asset::create([
            'code' => 'AST-A',
            'name' => 'Charlie Laptop',
            'category' => 'Laptop',
            'condition' => 'good',
            'quantity' => 5,
            'available_quantity' => 5,
            'status' => 'available',
        ]);

        Asset::create([
            'code' => 'AST-B',
            'name' => 'Bravo Printer',
            'category' => 'Periferal',
            'condition' => 'good',
            'quantity' => 5,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $this->actingAs($admin)->get('/assets?sort=code_asc')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assets/Index', false)
                ->where('assets.0.code', 'AST-A')
                ->where('assets.1.code', 'AST-B')
                ->where('assets.2.code', 'AST-C')
            );

        $this->actingAs($admin)->get('/assets?sort=name_asc')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assets/Index', false)
                ->where('assets.0.name', 'Alpha Monitor')
                ->where('assets.1.name', 'Bravo Printer')
                ->where('assets.2.name', 'Charlie Laptop')
            );

        $this->actingAs($admin)->get('/assets?sort=stock_desc')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Assets/Index', false)
                ->where('assets.0.code', 'AST-A')
                ->where('assets.1.code', 'AST-C')
                ->where('assets.2.code', 'AST-B')
            );
    }
}
