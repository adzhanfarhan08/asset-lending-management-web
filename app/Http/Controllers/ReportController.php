<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Loan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const ALLOWED_STATUSES = ['all', 'pending', 'approved', 'returned', 'rejected', 'cancelled'];

    public function index(Request $request): Response
    {
        [$status, $startDate, $endDate, $search] = $this->extractFilters($request);

        $loans = $this->buildFilteredQuery($status, $startDate, $endDate, $search)->get();

        $summary = [
            'totalAssets' => Asset::count(),
            'totalUnits' => (int) Asset::sum('quantity'),
            'availableUnits' => (int) Asset::sum('available_quantity'),
            'borrowedUnits' => Loan::where('status', 'approved')->get()->sum(fn ($l) => max(0, (int) $l->quantity - (int) $l->returned_quantity)),
            'damagedUnits' => (int) Asset::sum('damaged_quantity'),
            'totalLoans' => Loan::count(),
            'activeLoans' => Loan::where('status', 'approved')->count(),
            'overdueLoans' => Loan::where('status', 'approved')
                ->whereNotNull('due_at')
                ->whereDate('due_at', '<', today())
                ->count(),
            'returnedLoans' => Loan::where('status', 'returned')->count(),
        ];

        return Inertia::render('Reports/Index', [
            'summary' => $summary,
            'loans' => $loans,
            'filters' => [
                'status' => $status,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'search' => $search,
            ],
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$status, $startDate, $endDate, $search] = $this->extractFilters($request);

        $loans = $this->buildFilteredQuery($status, $startDate, $endDate, $search)->get();

        return response()->streamDownload(function () use ($loans) {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'Kode Aset',
                'Nama Aset',
                'Nama Peminjam',
                'Divisi',
                'Jumlah',
                'Tanggal Pinjam',
                'Jatuh Tempo',
                'Tanggal Kembali',
                'Kondisi Kembali',
                'Status',
                'Disetujui Oleh',
                'Catatan',
                'Catatan Pengembalian',
            ]);

            foreach ($loans as $loan) {
                fputcsv($handle, [
                    $this->sanitizeCsvCell($loan->id),
                    $this->sanitizeCsvCell($loan->asset?->code ?? '-'),
                    $this->sanitizeCsvCell($loan->asset?->name ?? '-'),
                    $this->sanitizeCsvCell($loan->borrower_name),
                    $this->sanitizeCsvCell($loan->division),
                    $this->sanitizeCsvCell($loan->quantity),
                    $this->sanitizeCsvCell($loan->borrowed_at?->format('Y-m-d') ?? '-'),
                    $this->sanitizeCsvCell($loan->due_at?->format('Y-m-d') ?? '-'),
                    $this->sanitizeCsvCell($loan->returned_at?->format('Y-m-d H:i:s') ?? '-'),
                    $this->sanitizeCsvCell($loan->return_condition ?? '-'),
                    $this->sanitizeCsvCell($loan->status),
                    $this->sanitizeCsvCell($loan->approver?->name ?? '-'),
                    $this->sanitizeCsvCell($loan->notes ?? ''),
                    $this->sanitizeCsvCell($loan->return_notes ?? ''),
                ]);
            }

            fclose($handle);
        }, 'laporan-peminjaman-aset.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: string, 1: string, 2: string, 3: string}
     */
    private function extractFilters(Request $request): array
    {
        $status = (string) $request->query('status', 'all');
        if (! in_array($status, self::ALLOWED_STATUSES, true)) {
            $status = 'all';
        }

        $startDate = trim((string) $request->query('start_date', ''));
        $startDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) === 1 && strtotime($startDate) !== false
            ? $startDate
            : '';

        $endDate = trim((string) $request->query('end_date', ''));
        $endDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate) === 1 && strtotime($endDate) !== false
            ? $endDate
            : '';
        $search = trim((string) $request->query('search', ''));

        return [$status, $startDate, $endDate, $search];
    }

    private function buildFilteredQuery(string $status, string $startDate, string $endDate, string $search = ''): Builder
    {
        $query = Loan::with(['asset', 'borrower', 'approver'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($startDate !== '') {
            $query->whereDate('borrowed_at', '>=', $startDate);
        }

        if ($endDate !== '') {
            $query->whereDate('borrowed_at', '<=', $endDate);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(borrower_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(division) LIKE ?', [$needle])
                    ->orWhereHas('asset', function ($assetQuery) use ($needle) {
                        $assetQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(code) LIKE ?', [$needle]);
                    });
            });
        }

        return $query;
    }

    private function sanitizeCsvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        if ($text !== '' && preg_match('/^\s*[=+\-@\t\r]/', $text) === 1) {
            return "'".$text;
        }

        return $text;
    }
}
