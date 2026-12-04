<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Loan;
use App\Rules\SafeText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ApprovalController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'admin', 'manager']), 403);

        $search = trim((string) $request->query('search', ''));

        $applySearch = function ($query) use ($search) {
            if ($search === '') {
                return $query;
            }

            $needle = '%'.mb_strtolower($search).'%';

            return $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(borrower_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(division) LIKE ?', [$needle])
                    ->orWhereHas('asset', function ($assetQuery) use ($needle) {
                        $assetQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(code) LIKE ?', [$needle]);
                    });
            });
        };

        $pendingLoansQuery = $applySearch(
            Loan::with(['asset', 'borrower'])
                ->where('status', 'pending')
                ->latest()
        );

        $pendingExtensionsQuery = $applySearch(
            Loan::with(['asset', 'borrower'])
                ->where('status', 'approved')
                ->where('extension_status', 'pending')
                ->latest()
        );

        $historyLoansQuery = $applySearch(
            Loan::with(['asset', 'borrower', 'approver'])
                ->where('status', '!=', 'pending')
                ->latest()
        );

        return Inertia::render('Approvals/Index', [
            'pendingLoans' => $pendingLoansQuery->get(),
            'pendingExtensions' => $pendingExtensionsQuery->get(),
            'historyLoans' => $historyLoansQuery->limit(20)->get(),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function approve(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'admin', 'manager']), 403);

        $minDate = $loan->borrowed_at?->toDateString() ?? today()->toDateString();
        $validated = $request->validate([
            'due_at' => ['required', 'date', 'after_or_equal:'.$minDate],
        ], [
            'due_at.required' => 'Tanggal jatuh tempo wajib diisi saat menyetujui peminjaman.',
            'due_at.date' => 'Format tanggal jatuh tempo tidak valid.',
            'due_at.after_or_equal' => 'Tanggal jatuh tempo harus sama atau setelah tanggal pinjam.',
        ]);

        $approved = DB::transaction(function () use ($request, $loan, $validated) {
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);
            $asset = Asset::lockForUpdate()->findOrFail($freshLoan->asset_id);

            $qty = max(1, (int) $freshLoan->quantity);

            if ($freshLoan->status !== 'pending' || $asset->status !== 'available' || $asset->available_quantity < $qty) {
                return false;
            }

            $freshLoan->update([
                'status' => 'approved',
                'approved_by' => $request->user()->id,
                'due_at' => $validated['due_at'],
            ]);

            $newAvailable = max(0, $asset->available_quantity - $qty);
            $asset->update([
                'available_quantity' => $newAvailable,
                'status' => $newAvailable === 0 ? 'borrowed' : 'available',
            ]);

            return true;
        });

        if (! $approved) {
            return redirect()->back()->with('error', 'Pengajuan peminjaman tidak dapat disetujui karena status sudah berubah atau stok aset tidak mencukupi.');
        }

        return redirect()->back()->with('success', 'Pengajuan peminjaman berhasil disetujui.');
    }

    public function reject(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'admin', 'manager']), 403);

        $validated = $request->validate([
            'rejection_reason' => ['nullable', 'string', 'max:500', new SafeText],
        ]);

        $rejected = DB::transaction(function () use ($request, $loan, $validated): bool {
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($freshLoan->status !== 'pending') {
                return false;
            }

            $freshLoan->update([
                'status' => 'rejected',
                'approved_by' => $request->user()->id,
                'rejection_reason' => $validated['rejection_reason'] ?? null,
            ]);

            return true;
        });

        if (! $rejected) {
            return redirect()->back()->with('error', 'Hanya pengajuan peminjaman yang masih menunggu yang dapat ditolak.');
        }

        return redirect()->back()->with('success', 'Pengajuan peminjaman berhasil ditolak.');
    }

    public function approveExtension(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'admin', 'manager']), 403);

        if ($loan->status !== 'approved' || $loan->extension_status !== 'pending') {
            return redirect()->back()->with('error', 'Pengajuan perpanjangan tidak valid atau sudah diproses.');
        }

        $minDate = $loan->due_at?->toDateString() ?? today()->toDateString();

        $validated = $request->validate([
            'due_at' => ['required', 'date', 'after:'.$minDate],
        ], [
            'due_at.required' => 'Tanggal jatuh tempo baru wajib diisi.',
            'due_at.date' => 'Format tanggal jatuh tempo baru tidak valid.',
            'due_at.after' => 'Tanggal jatuh tempo baru harus setelah tanggal jatuh tempo saat ini.',
        ]);

        $approved = DB::transaction(function () use ($loan, $validated): bool {
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($freshLoan->status !== 'approved' || $freshLoan->extension_status !== 'pending') {
                return false;
            }

            $freshLoan->update([
                'due_at' => $validated['due_at'],
                'extension_status' => 'approved',
            ]);

            return true;
        });

        if (! $approved) {
            return redirect()->back()->with('error', 'Pengajuan perpanjangan tidak valid atau sudah diproses.');
        }

        return redirect()->back()->with('success', 'Pengajuan perpanjangan jatuh tempo berhasil disetujui.');
    }

    public function rejectExtension(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($request->user()->hasAnyRole(['owner', 'admin', 'manager']), 403);

        $rejected = DB::transaction(function () use ($loan): bool {
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($freshLoan->status !== 'approved' || $freshLoan->extension_status !== 'pending') {
                return false;
            }

            $freshLoan->update([
                'extension_status' => 'rejected',
            ]);

            return true;
        });

        if (! $rejected) {
            return redirect()->back()->with('error', 'Pengajuan perpanjangan tidak valid atau sudah diproses.');
        }

        return redirect()->back()->with('success', 'Pengajuan perpanjangan jatuh tempo berhasil ditolak.');
    }
}
