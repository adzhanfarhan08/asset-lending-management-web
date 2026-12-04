<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoanManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_admin_and_manager_loan_succeeds_immediately_and_marks_single_unit_asset_borrowed(): void
    {
        foreach (['admin@assetlending.demo', 'manager@assetlending.demo'] as $index => $email) {
            $actor = User::where('email', $email)->firstOrFail();

            $asset = Asset::create([
                'code' => "LN-001-{$index}",
                'name' => "Laptop Lenovo {$index}",
                'category' => 'Laptop',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 1,
                'status' => 'available',
            ]);

            $response = $this->actingAs($actor)->post('/loans', [
                'borrower_name' => 'Rina Kusuma',
                'division' => 'Finance',
                'borrowed_at' => '2026-12-04',
                'due_at' => '2026-12-10',
                'asset_id' => $asset->id,
                'quantity' => 1,
            ]);

            $response->assertRedirect();
            $response->assertSessionHasNoErrors();

            $this->assertDatabaseHas('loans', [
                'asset_id' => $asset->id,
                'user_id' => $actor->id,
                'borrower_name' => $actor->name,
                'division' => 'Finance',
                'approved_by' => $actor->id,
                'status' => 'approved',
            ]);

            $this->assertDatabaseHas('assets', [
                'id' => $asset->id,
                'available_quantity' => 0,
                'status' => 'borrowed',
            ]);
        }
    }

    public function test_admin_or_manager_loan_on_multi_quantity_asset_keeps_asset_available(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-MULTI-01',
            'name' => 'Proyektor Epson',
            'category' => 'Proyektor',
            'condition' => 'good',
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)->post('/loans', [
            'borrower_name' => 'Budi Santoso',
            'division' => 'Operasional',
            'borrowed_at' => '2026-12-04',
            'due_at' => '2026-12-10',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('loans', [
            'asset_id' => $asset->id,
            'user_id' => $admin->id,
            'approved_by' => $admin->id,
            'status' => 'approved',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'quantity' => 2,
            'available_quantity' => 1,
            'status' => 'available',
        ]);
    }

    public function test_staff_loan_request_is_pending_and_does_not_reduce_available_quantity(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-STAFF-01',
            'name' => 'Kamera Sony',
            'category' => 'Kamera',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $response = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('loans', [
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => $staff->name,
            'division' => 'Finance',
            'approved_by' => null,
            'due_at' => null,
            'status' => 'pending',
        ]);

        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $duplicateResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $duplicateResponse->assertSessionHasErrors(['quantity']);
    }

    public function test_staff_can_submit_multiple_pending_requests_within_available_quantity(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-STAFF-MULTI',
            'name' => 'Tripod Manfrotto',
            'category' => 'Aksesoris',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 3,
            'status' => 'available',
        ]);

        $firstResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $firstResponse->assertRedirect();
        $firstResponse->assertSessionHasNoErrors();

        $secondResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 2,
        ]);

        $secondResponse->assertRedirect();
        $secondResponse->assertSessionHasNoErrors();

        $thirdResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $thirdResponse->assertSessionHasErrors(['quantity']);
    }

    public function test_borrowing_already_borrowed_asset_fails_with_validation_error(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-002',
            'name' => 'iPad Pro',
            'category' => 'Tablet',
            'condition' => 'good',
            'status' => 'borrowed',
        ]);

        $response = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Dedi Pratama',
            'division' => 'Sales',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $response->assertSessionHasErrors(['asset_id']);
    }

    public function test_loan_validation_rejects_empty_required_fields(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $staffResponse = $this->actingAs($staff)->post('/loans', []);

        $staffResponse->assertSessionHasErrors([
            'division',
            'borrowed_at',
            'asset_id',
        ]);

        $adminResponse = $this->actingAs($admin)->post('/loans', []);

        $adminResponse->assertSessionHasErrors([
            'division',
            'borrowed_at',
            'asset_id',
            'due_at',
        ]);
    }

    public function test_admin_and_manager_can_return_borrowed_asset(): void
    {
        foreach (['admin@assetlending.demo', 'manager@assetlending.demo'] as $index => $email) {
            $actor = User::where('email', $email)->firstOrFail();

            $asset = Asset::create([
                'code' => "LN-RET-{$index}",
                'name' => "Asset Return {$index}",
                'category' => 'Elektronik',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 0,
                'status' => 'borrowed',
            ]);

            $loan = Loan::create([
                'asset_id' => $asset->id,
                'user_id' => $actor->id,
                'borrower_name' => 'Peminjam Uji',
                'division' => 'IT',
                'approved_by' => $actor->id,
                'borrowed_at' => '2026-12-01',
                'status' => 'approved',
            ]);

            $response = $this->actingAs($actor)->post("/loans/{$loan->id}/return", [
                'return_quantity' => 1,
                'return_condition' => 'good',
            ]);

            $response->assertRedirect();

            $loan->refresh();
            $asset->refresh();

            $this->assertSame('returned', $loan->status);
            $this->assertNotNull($loan->returned_at);
            $this->assertSame('available', $asset->status);
        }
    }

    public function test_staff_receives_403_when_attempting_to_return_loan(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-003',
            'name' => 'Scanner Canon',
            'category' => 'Periferal',
            'condition' => 'good',
            'status' => 'borrowed',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff User',
            'division' => 'HR',
            'borrowed_at' => '2026-12-01',
            'status' => 'approved',
        ]);

        $this->actingAs($staff)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 1,
            'return_condition' => 'good',
        ])->assertStatus(403);
    }

    public function test_admin_can_borrow_and_return_multi_unit_asset(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-MULTI-02',
            'name' => 'Kursi Lipat',
            'category' => 'Furnitur',
            'condition' => 'good',
            'quantity' => 5,
            'available_quantity' => 5,
            'status' => 'available',
        ]);

        $response = $this->actingAs($admin)->post('/loans', [
            'borrower_name' => 'Andi Wijaya',
            'division' => 'Umum',
            'borrowed_at' => '2026-12-04',
            'due_at' => '2026-12-10',
            'asset_id' => $asset->id,
            'quantity' => 2,
        ]);

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $loan = Loan::where('asset_id', $asset->id)->firstOrFail();

        $this->assertSame(2, $loan->quantity);
        $this->assertDatabaseHas('assets', [
            'id' => $asset->id,
            'quantity' => 5,
            'available_quantity' => 3,
            'status' => 'available',
        ]);

        $returnResponse = $this->actingAs($admin)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 2,
            'return_condition' => 'good',
        ]);
        $returnResponse->assertRedirect();

        $loan->refresh();
        $asset->refresh();

        $this->assertSame('returned', $loan->status);
        $this->assertSame(5, $asset->available_quantity);
        $this->assertSame('available', $asset->status);
    }

    public function test_loan_validation_rejects_quantity_exceeding_available_or_less_than_one(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-QTY-ERR',
            'name' => 'Monitor Dell',
            'category' => 'Monitor',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        $exceedResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Sari Dewi',
            'division' => 'HR',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 3,
        ]);
        $exceedResponse->assertSessionHasErrors(['quantity']);

        $zeroResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Sari Dewi',
            'division' => 'HR',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 0,
        ]);
        $zeroResponse->assertSessionHasErrors(['quantity']);

        $emptyResponse = $this->actingAs($staff)->post('/loans', [
            'borrower_name' => 'Sari Dewi',
            'division' => 'HR',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
        ]);
        $emptyResponse->assertSessionHasErrors(['quantity']);
    }

    public function test_return_validation_fails_when_return_condition_is_empty(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-RET-EMPTY',
            'name' => 'Proyektor BenQ',
            'category' => 'Proyektor',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 0,
            'status' => 'borrowed',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Peminjam Uji',
            'division' => 'IT',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 1,
        ]);

        $response->assertSessionHasErrors(['return_condition']);
    }

    public function test_returning_damaged_asset_updates_multi_unit_and_single_unit_correctly(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $multiAsset = Asset::create([
            'code' => 'LN-DMG-MULTI',
            'name' => 'Kursi Kantor',
            'category' => 'Furnitur',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 1,
            'damaged_quantity' => 0,
            'status' => 'available',
        ]);

        $multiLoan = Loan::create([
            'asset_id' => $multiAsset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Budi Santoso',
            'division' => 'Operasional',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        $multiResponse = $this->actingAs($admin)->post("/loans/{$multiLoan->id}/return", [
            'return_quantity' => 1,
            'return_condition' => 'damaged',
        ]);

        $multiResponse->assertRedirect();
        $multiResponse->assertSessionHasNoErrors();

        $multiLoan->refresh();
        $multiAsset->refresh();

        $this->assertSame('returned', $multiLoan->status);
        $this->assertSame('damaged', $multiLoan->return_condition);
        $this->assertSame(1, $multiAsset->damaged_quantity);
        $this->assertSame(1, $multiAsset->available_quantity);
        $this->assertSame('available', $multiAsset->status);

        $singleAsset = Asset::create([
            'code' => 'LN-DMG-SINGLE',
            'name' => 'Printer HP',
            'category' => 'Periferal',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 0,
            'damaged_quantity' => 0,
            'status' => 'borrowed',
        ]);

        $singleLoan = Loan::create([
            'asset_id' => $singleAsset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Rina Kusuma',
            'division' => 'Finance',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        $singleResponse = $this->actingAs($admin)->post("/loans/{$singleLoan->id}/return", [
            'return_quantity' => 1,
            'return_condition' => 'damaged',
        ]);

        $singleResponse->assertRedirect();
        $singleResponse->assertSessionHasNoErrors();

        $singleLoan->refresh();
        $singleAsset->refresh();

        $this->assertSame('returned', $singleLoan->status);
        $this->assertSame('damaged', $singleLoan->return_condition);
        $this->assertSame(1, $singleAsset->damaged_quantity);
        $this->assertSame(0, $singleAsset->available_quantity);
        $this->assertSame('damaged', $singleAsset->status);
    }

    public function test_staff_can_cancel_own_pending_loan(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-CANCEL-01',
            'name' => 'Laptop Dell',
            'category' => 'Laptop',
            'condition' => 'good',
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => 'Staff Peminjam',
            'division' => 'Sales',
            'borrowed_at' => '2026-12-04',
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $response = $this->actingAs($staff)->post("/loans/{$loan->id}/cancel");

        $response->assertRedirect();
        $response->assertSessionHasNoErrors();

        $loan->refresh();
        $this->assertSame('cancelled', $loan->status);
    }

    public function test_suspicious_input_is_rejected_with_validation_error(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-XSS-01',
            'name' => 'Kamera Canon',
            'category' => 'Kamera',
            'condition' => 'good',
            'quantity' => 1,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $loanResponse = $this->actingAs($staff)->post('/loans', [
            'division' => 'javascript:alert(1)',
            'notes' => '<script>alert(1)</script>',
            'borrowed_at' => '2026-12-04',
            'asset_id' => $asset->id,
            'quantity' => 1,
        ]);

        $loanResponse->assertSessionHasErrors(['division', 'notes']);

        $assetResponse = $this->actingAs($admin)->post('/assets', [
            'code' => 'AS-XSS-01',
            'name' => '<script>alert(1)</script>',
            'category' => 'Elektronik',
            'condition' => 'good',
            'quantity' => 1,
            'description' => 'javascript:alert(1)',
        ]);

        $assetResponse->assertSessionHasErrors(['name', 'description']);
    }

    public function test_partial_return_updates_remaining_quantity_and_completes_on_final_return(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-PARTIAL-01',
            'name' => 'Kursi Meeting',
            'category' => 'Furnitur',
            'condition' => 'good',
            'quantity' => 5,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Admin Peminjam',
            'division' => 'Operasional',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'quantity' => 3,
            'returned_quantity' => 0,
            'status' => 'approved',
        ]);

        $firstReturn = $this->actingAs($admin)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 1,
            'return_condition' => 'good',
        ]);
        $firstReturn->assertRedirect();
        $firstReturn->assertSessionHasNoErrors();

        $loan->refresh();
        $asset->refresh();

        $this->assertSame('approved', $loan->status);
        $this->assertSame(1, $loan->returned_quantity);
        $this->assertNull($loan->returned_at);
        $this->assertSame(3, $asset->available_quantity);

        $secondReturn = $this->actingAs($admin)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 2,
            'return_condition' => 'good',
        ]);
        $secondReturn->assertRedirect();
        $secondReturn->assertSessionHasNoErrors();

        $loan->refresh();
        $asset->refresh();

        $this->assertSame('returned', $loan->status);
        $this->assertSame(3, $loan->returned_quantity);
        $this->assertNotNull($loan->returned_at);
        $this->assertSame(5, $asset->available_quantity);
    }

    public function test_return_rejects_quantity_exceeding_remaining(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-OVER-RET',
            'name' => 'Meja Lipat',
            'category' => 'Furnitur',
            'condition' => 'good',
            'quantity' => 3,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Admin Peminjam',
            'division' => 'Umum',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'quantity' => 3,
            'returned_quantity' => 1,
            'status' => 'approved',
        ]);

        $response = $this->actingAs($admin)->post("/loans/{$loan->id}/return", [
            'return_quantity' => 3,
            'return_condition' => 'good',
        ]);

        $response->assertSessionHasErrors(['return_quantity']);
    }

    public function test_loan_extension_request_approve_and_reject_workflow(): void
    {
        $staff = User::where('email', 'staff@assetlending.demo')->firstOrFail();
        $manager = User::where('email', 'manager@assetlending.demo')->firstOrFail();

        $asset = Asset::create([
            'code' => 'LN-EXT-01',
            'name' => 'Laptop ThinkPad',
            'category' => 'Laptop',
            'condition' => 'good',
            'quantity' => 2,
            'available_quantity' => 0,
            'status' => 'borrowed',
        ]);

        $approvedLoan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => $staff->name,
            'division' => 'IT',
            'approved_by' => $manager->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        $requestResponse = $this->actingAs($staff)->post("/loans/{$approvedLoan->id}/extension", [
            'requested_due_at' => '2026-12-15',
            'extension_reason' => 'Proyek belum selesai',
        ]);
        $requestResponse->assertRedirect();
        $requestResponse->assertSessionHasNoErrors();

        $approvedLoan->refresh();
        $this->assertSame('pending', $approvedLoan->extension_status);
        $this->assertSame('2026-12-15', $approvedLoan->requested_due_at?->toDateString());

        $approveResponse = $this->actingAs($manager)->post("/approvals/{$approvedLoan->id}/extension/approve", [
            'due_at' => '2026-12-15',
        ]);
        $approveResponse->assertRedirect();
        $approveResponse->assertSessionHasNoErrors();

        $approvedLoan->refresh();
        $this->assertSame('approved', $approvedLoan->extension_status);
        $this->assertSame('2026-12-15', $approvedLoan->due_at?->toDateString());

        $rejectedLoan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $staff->id,
            'borrower_name' => $staff->name,
            'division' => 'Finance',
            'approved_by' => $manager->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        $this->actingAs($staff)->post("/loans/{$rejectedLoan->id}/extension", [
            'requested_due_at' => '2026-12-18',
            'extension_reason' => 'Butuh waktu tambahan',
        ])->assertRedirect();

        $rejectResponse = $this->actingAs($manager)->post("/approvals/{$rejectedLoan->id}/extension/reject");
        $rejectResponse->assertRedirect();
        $rejectResponse->assertSessionHasNoErrors();

        $rejectedLoan->refresh();
        $this->assertSame('rejected', $rejectedLoan->extension_status);
        $this->assertSame('2026-12-10', $rejectedLoan->due_at?->toDateString());
    }

    public function test_loans_can_be_searched_and_filtered_by_status(): void
    {
        $admin = User::where('email', 'admin@assetlending.demo')->firstOrFail();

        $assetOne = Asset::create([
            'code' => 'LN-FLT-01',
            'name' => 'Kamera Canon EOS',
            'category' => 'Kamera',
            'condition' => 'good',
            'quantity' => 2,
            'available_quantity' => 1,
            'status' => 'available',
        ]);

        $assetTwo = Asset::create([
            'code' => 'LN-FLT-02',
            'name' => 'Speaker Bose',
            'category' => 'Audio',
            'condition' => 'good',
            'quantity' => 2,
            'available_quantity' => 2,
            'status' => 'available',
        ]);

        Loan::create([
            'asset_id' => $assetOne->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Budi Santoso',
            'division' => 'Marketing',
            'approved_by' => $admin->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'quantity' => 1,
            'status' => 'approved',
        ]);

        Loan::create([
            'asset_id' => $assetTwo->id,
            'user_id' => $admin->id,
            'borrower_name' => 'Citra Dewi',
            'division' => 'Operasional',
            'borrowed_at' => '2026-12-02',
            'quantity' => 1,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)->get('/loans?search=budi')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Loans/Index', false)
                ->has('loans', 1)
                ->where('loans.0.borrower_name', 'Budi Santoso')
            );

        $this->actingAs($admin)->get('/loans?status=pending')
            ->assertStatus(200)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Loans/Index', false)
                ->has('loans', 1)
                ->where('loans.0.status', 'pending')
            );
    }
}
