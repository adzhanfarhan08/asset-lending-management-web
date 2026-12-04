<?php

namespace Database\Seeders;

use App\Models\Asset;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Database\Seeder;

class AssetLoanSeeder extends Seeder
{
    public function run(): void
    {
        $assetsData = [
            [
                'code' => 'AST-001',
                'name' => 'MacBook Pro 14"',
                'category' => 'Laptop',
                'condition' => 'good',
                'quantity' => 3,
                'available_quantity' => 3,
                'damaged_quantity' => 0,
                'status' => 'available',
                'description' => 'Apple MacBook Pro 14-inch M3 Pro untuk kebutuhan pengembangan.',
            ],
            [
                'code' => 'AST-002',
                'name' => 'Proyektor Epson EB-X500',
                'category' => 'Proyektor',
                'condition' => 'good',
                'quantity' => 2,
                'available_quantity' => 2,
                'damaged_quantity' => 0,
                'status' => 'available',
                'description' => 'Proyektor XGA 3600 lumens untuk ruang rapat utama.',
            ],
            [
                'code' => 'AST-003',
                'name' => 'Kamera Sony A6400',
                'category' => 'Kamera',
                'condition' => 'good',
                'quantity' => 2,
                'available_quantity' => 2,
                'damaged_quantity' => 0,
                'status' => 'available',
                'description' => 'Kamera mirrorless untuk dokumentasi acara perusahaan.',
            ],
            [
                'code' => 'AST-004',
                'name' => 'Monitor Dell 27" 4K',
                'category' => 'Monitor',
                'condition' => 'good',
                'quantity' => 4,
                'available_quantity' => 4,
                'damaged_quantity' => 0,
                'status' => 'available',
                'description' => 'Monitor UltraSharp 27 inci resolusi 4K USB-C.',
            ],
            [
                'code' => 'AST-005',
                'name' => 'Mikrofon Wireless Rode',
                'category' => 'Audio',
                'condition' => 'good',
                'quantity' => 5,
                'available_quantity' => 5,
                'damaged_quantity' => 0,
                'status' => 'available',
                'description' => 'Rode Wireless GO II dual channel untuk rekaman video.',
            ],
            [
                'code' => 'AST-006',
                'name' => 'ThinkPad X1 Carbon',
                'category' => 'Laptop',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 0,
                'damaged_quantity' => 0,
                'status' => 'borrowed',
                'description' => 'Lenovo ThinkPad X1 Carbon Gen 11 untuk mobilitas lapangan.',
            ],
            [
                'code' => 'AST-007',
                'name' => 'iPad Pro 12.9"',
                'category' => 'Tablet',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 0,
                'damaged_quantity' => 0,
                'status' => 'borrowed',
                'description' => 'iPad Pro dengan Apple Pencil untuk presentasi desain.',
            ],
            [
                'code' => 'AST-008',
                'name' => 'Tripod Manfrotto',
                'category' => 'Aksesoris',
                'condition' => 'good',
                'quantity' => 1,
                'available_quantity' => 0,
                'damaged_quantity' => 0,
                'status' => 'borrowed',
                'description' => 'Tripod aluminium heavy-duty untuk produksi video.',
            ],
            [
                'code' => 'AST-009',
                'name' => 'Printer HP LaserJet',
                'category' => 'Printer',
                'condition' => 'damaged',
                'quantity' => 1,
                'available_quantity' => 0,
                'damaged_quantity' => 1,
                'status' => 'damaged',
                'description' => 'Printer laser monokrom, paper jam pada tray utama.',
            ],
            [
                'code' => 'AST-010',
                'name' => 'Router MikroTik RB4011',
                'category' => 'Jaringan',
                'condition' => 'damaged',
                'quantity' => 1,
                'available_quantity' => 0,
                'damaged_quantity' => 1,
                'status' => 'damaged',
                'description' => 'Router 10-port Gigabit, port SFP+ bermasalah.',
            ],
        ];

        $assets = [];
        foreach ($assetsData as $data) {
            $assets[$data['code']] = Asset::firstOrCreate(
                ['code' => $data['code']],
                $data
            );
        }

        if (Loan::count() === 0) {
            $staff = User::where('email', 'staff@assetlending.demo')->first() ?? User::first();
            $manager = User::where('email', 'manager@assetlending.demo')->first() ?? User::first();
            $admin = User::where('email', 'admin@assetlending.demo')->first() ?? User::first();

            $loansData = [
                [
                    'asset_id' => $assets['AST-006']->id,
                    'user_id' => $staff?->id,
                    'borrower_name' => $staff?->name ?? 'Staff User',
                    'division' => 'Engineering',
                    'quantity' => 1,
                    'approved_by' => $admin?->id,
                    'borrowed_at' => now()->subDays(2)->toDateString(),
                    'due_at' => now()->addDays(5)->toDateString(),
                    'returned_at' => null,
                    'status' => 'approved',
                    'notes' => 'Digunakan untuk deployment onsite klien.',
                ],
                [
                    'asset_id' => $assets['AST-007']->id,
                    'user_id' => $staff?->id,
                    'borrower_name' => $staff?->name ?? 'Staff User',
                    'division' => 'Product Design',
                    'quantity' => 1,
                    'approved_by' => $manager?->id,
                    'borrowed_at' => now()->subDays(3)->toDateString(),
                    'due_at' => now()->addDays(7)->toDateString(),
                    'returned_at' => null,
                    'status' => 'approved',
                    'notes' => 'Presentasi prototipe UI/UX ke tim manajemen.',
                ],
                [
                    'asset_id' => $assets['AST-008']->id,
                    'user_id' => $manager?->id,
                    'borrower_name' => $manager?->name ?? 'Manager User',
                    'division' => 'Marketing',
                    'quantity' => 1,
                    'approved_by' => $admin?->id,
                    'borrowed_at' => now()->subDays(10)->toDateString(),
                    'due_at' => now()->subDays(2)->toDateString(),
                    'returned_at' => null,
                    'status' => 'approved',
                    'notes' => 'Produksi konten video kampanye kuartal.',
                ],
                [
                    'asset_id' => $assets['AST-001']->id,
                    'user_id' => $staff?->id,
                    'borrower_name' => $staff?->name ?? 'Staff User',
                    'division' => 'Data Analytics',
                    'quantity' => 1,
                    'approved_by' => null,
                    'borrowed_at' => now()->toDateString(),
                    'due_at' => null,
                    'returned_at' => null,
                    'status' => 'pending',
                    'notes' => 'Kebutuhan workshop analisis data eksternal.',
                ],
                [
                    'asset_id' => $assets['AST-002']->id,
                    'user_id' => $staff?->id,
                    'borrower_name' => $staff?->name ?? 'Staff User',
                    'division' => 'Human Resources',
                    'quantity' => 1,
                    'returned_quantity' => 1,
                    'approved_by' => $manager?->id,
                    'borrowed_at' => now()->subDays(14)->toDateString(),
                    'due_at' => now()->subDays(7)->toDateString(),
                    'returned_at' => now()->subDays(6),
                    'status' => 'returned',
                    'return_condition' => 'good',
                    'return_notes' => 'Unit dan kelengkapan kembali dalam kondisi baik.',
                    'notes' => 'Sesi onboarding karyawan baru.',
                ],
            ];

            foreach ($loansData as $loan) {
                Loan::create($loan);
            }
        }
    }
}
