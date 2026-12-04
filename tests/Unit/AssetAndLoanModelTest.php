<?php

namespace Tests\Unit;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AssetAndLoanModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_asset_has_many_loans_relation(): void
    {
        $asset = Asset::create([
            'code' => 'AST-001',
            'name' => 'Laptop ThinkPad X1',
            'category' => 'Laptop',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $borrower = User::factory()->create();

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $borrower->id,
            'borrower_name' => 'Budi Santoso',
            'division' => 'IT',
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-08',
            'status' => 'pending',
        ]);

        $this->assertInstanceOf(HasMany::class, $asset->loans());
        $this->assertCount(1, $asset->loans);
        $this->assertTrue($asset->loans->contains($loan));
    }

    public function test_loan_belongs_to_asset_borrower_and_approver_relations(): void
    {
        $asset = Asset::create([
            'code' => 'AST-002',
            'name' => 'Proyektor Epson',
            'category' => 'Multimedia',
            'condition' => 'good',
            'status' => 'borrowed',
        ]);

        $borrower = User::factory()->create();
        $approver = User::factory()->create();

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $borrower->id,
            'borrower_name' => 'Siti Aminah',
            'division' => 'Operasional',
            'approved_by' => $approver->id,
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-05',
            'status' => 'approved',
        ]);

        $this->assertInstanceOf(BelongsTo::class, $loan->asset());
        $this->assertInstanceOf(BelongsTo::class, $loan->borrower());
        $this->assertInstanceOf(BelongsTo::class, $loan->approver());

        $this->assertTrue($loan->asset->is($asset));
        $this->assertTrue($loan->borrower->is($borrower));
        $this->assertTrue($loan->approver->is($approver));
    }

    public function test_loan_casts_borrowed_at_due_at_and_returned_at(): void
    {
        $asset = Asset::create([
            'code' => 'AST-003',
            'name' => 'Kamera Sony A7',
            'category' => 'Kamera',
            'condition' => 'good',
            'status' => 'available',
        ]);

        $borrower = User::factory()->create();

        $loan = Loan::create([
            'asset_id' => $asset->id,
            'user_id' => $borrower->id,
            'borrower_name' => 'Andi Wijaya',
            'division' => 'Marketing',
            'borrowed_at' => '2026-12-01',
            'due_at' => '2026-12-10',
            'returned_at' => '2026-12-09 14:30:00',
            'status' => 'returned',
        ]);

        $loan->refresh();

        $this->assertInstanceOf(Carbon::class, $loan->borrowed_at);
        $this->assertInstanceOf(Carbon::class, $loan->due_at);
        $this->assertInstanceOf(Carbon::class, $loan->returned_at);

        $this->assertSame('2026-12-01', $loan->borrowed_at->format('Y-m-d'));
        $this->assertSame('2026-12-10', $loan->due_at->format('Y-m-d'));
        $this->assertSame('2026-12-09 14:30:00', $loan->returned_at->format('Y-m-d H:i:s'));
    }
}
