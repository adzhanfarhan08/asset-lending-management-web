<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_approvers_can_view_approvals_page(): void
    {
        foreach (['admin@assetlending.demo', 'owner@assetlending.demo', 'manager@assetlending.demo'] as $email) {
            $approver = User::where('email', $email)->firstOrFail();

            $response = $this->actingAs($approver)->get('/approvals');

            $response->assertStatus(200);
            $response->assertInertia(fn (Assert $page) => $page
                ->component('Approvals/Index', false)
                ->has('pendingLoans')
                ->has('historyLoans')
            );
        }
    }

    public function test_approvers_can_approve_pending_loan(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        foreach (['admin@assetlending.demo', 'owner@assetlending.demo', 'manager@assetlending.demo'] as $index => $email) {
            $approver = User::where('email', $email)->firstOrFail();

            $asset = Asset::create([
                'code' => "APR-001-{$index}",
                'name' => "Laptop Asus {$index}",
                'category' => 'Laptop',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 1,
                'status' => 'available',
            ]);

            $loan = Loan::create([
                'asset_id' => $asset->id,
                'user_id' => $staff->id,
                'borrower_name' => 'Staff User',
                'division' => 'Operasional',
                'borrowed_at' => '2026-12-04',
                'status' => 'pending',
            ]);

            $response = $this->actingAs($approver)->post("/approvals/{$loan->id}/approve", [
                'due_at' => '2026-12-10',
            ]);

            $response->assertRedirect();
            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'approved',
                'approved_by' => $approver->id,
            ]);
            $this->assertSame('2026-12-10', $loan->fresh()->due_at?->toDateString());
            $this->assertDatabaseHas('assets', [
                'id' => $asset->id,
                'available_quantity' => 0,
                'status' => 'borrowed',
            ]);
        }
    }

    public function test_approvers_can_reject_pending_loan_with_reason_and_asset_stays_available(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        foreach (['admin@assetlending.demo', 'owner@assetlending.demo', 'manager@assetlending.demo'] as $index => $email) {
            $approver = User::where('email', $email)->firstOrFail();

            $asset = Asset::create([
                'code' => "APR-002-{$index}",
                'name' => "Kamera Canon {$index}",
                'category' => 'Kamera',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 1,
                'status' => 'available',
            ]);

            $loan = Loan::create([
                'asset_id' => $asset->id,
                'user_id' => $staff->id,
                'borrower_name' => 'Staff User',
                'division' => 'Marketing',
                'borrowed_at' => '2026-12-04',
                'status' => 'pending',
            ]);

            $response = $this->actingAs($approver)->post("/approvals/{$loan->id}/reject", [
                'rejection_reason' => 'Aset diprioritaskan untuk acara kantor.',
            ]);

            $response->assertRedirect();
            $this->assertDatabaseHas('loans', [
                'id' => $loan->id,
                'status' => 'rejected',
                'approved_by' => $approver->id,
                'rejection_reason' => 'Aset diprioritaskan untuk acara kantor.',
            ]);
            $this->assertDatabaseHas('assets', [
                'id' => $asset->id,
                'available_quantity' => 1,
                'status' => 'available',
            ]);
        }
    }

    public function test_staff_receives_403_on_approval_routes(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'APR-003',
            'name' => 'Tablet Samsung',
            'category' => 'Tablet',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff User',
            'division' => 'IT',
            'borrowed_at' => '2026-12-04',
            'status' => 'pending',
        ]);

        $this->actingAs($staff)->get('/approvals')->assertStatus(403);
        $this->actingAs($staff)->post("/approvals/{$loan->id}/approve", [
            'due_at' => '2026-12-10',
        ])->assertStatus(403);
        $this->actingAs($staff)->post("/approvals/{$loan->id}/reject", [
            'rejection_reason' => 'Tidak diizinkan',
        ])->assertStatus(403);
    }

    public function test_admin_has_all_eight_permissions_including_settings_manage(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $expectedPermissions = [
            'assets.view',
            'assets.manage',
            'loans.request',
            'loans.approve',
            'loans.return',
            'users.manage',
            'reports.view',
            'settings.manage',
        ];

        $this->assertCount(8, $admin->getAllPermissions());

        foreach ($expectedPermissions as $permission) {
            $this->assertTrue($admin->can($permission), "Admin should have permission {$permission}");
        }
    }

    public function test_approvers_can_approve_multi_unit_pending_loan(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $manager = User::where('email', 'manager@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'APR-MULTI-01',
            'name' => 'Meja Lipat',
            'category' => 'Furnitur',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 3,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff User',
            'division' => 'Operasional',
            'borrowed_at' => '2026-12-04',
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($manager)->post("/approvals/{$loan->id}/approve", [
            'due_at' => '2026-12-10',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'approved',
            'approved_by' => $manager->id,
        ]);
        $this->assertSame('2026-12-10', $loan->fresh()->due_at?->toDateString());
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'quantity' => 3,
            'available_quantity' => 1,
            'status' => 'available',
        ]);
    }

    public function test_approval_is_rejected_with_error_flash_when_loan_quantity_exceeds_available_quantity(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'APR-EXCEED-01',
            'name' => 'Proyektor BenQ',
            'category' => 'Proyektor',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff User',
            'division' => 'Marketing',
            'borrowed_at' => '2026-12-04',
            'quantity' => 2,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->post("/approvals/{$loan->id}/approve", [
            'due_at' => '2026-12-10',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error');
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'available_quantity' => 1,
        ]);
    }

    public function test_approval_validation_rejects_missing_or_invalid_due_at_and_keeps_loan_pending(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'APR-DUE-ERR',
            'name' => 'Laptop HP',
            'category' => 'Laptop',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff User',
            'division' => 'IT',
            'borrowed_at' => '2026-12-04',
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $missingResponse = $this->actingAs($admin)->post("/approvals/{$loan->id}/approve", []);
        $missingResponse->assertSessionHasErrors(['due_at']);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'pending',
        ]);

        $invalidResponse = $this->actingAs($admin)->post("/approvals/{$loan->id}/approve", [
            'due_at' => '2026-12-03',
        ]);
        $invalidResponse->assertSessionHasErrors(['due_at']);
        $this->assertDatabaseHas('loans', [
            'id' => $loan->id,
            'status' => 'pending',
        ]);
    }
}
