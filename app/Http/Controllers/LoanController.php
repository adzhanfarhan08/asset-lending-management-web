<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\Loan;
use App\Rules\SafeText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $loansQuery = Loan::with(['asset', 'borrower', 'approver'])->latest();

        if (! $user->can('loans.approve')) {
            $loansQuery->where('user_id', $user->id);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $loansQuery->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(borrower_name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(division) LIKE ?', [$needle])
                    ->orWhereHas('asset', function ($assetQuery) use ($needle) {
                        $assetQuery->whereRaw('LOWER(name) LIKE ?', [$needle])
                            ->orWhereRaw('LOWER(code) LIKE ?', [$needle]);
                    });
            });
        }

        if (in_array($status, ['pending', 'approved', 'returned', 'rejected', 'cancelled'], true)) {
            $loansQuery->where('status', $status);
        }

        return Inertia::render('Loans/Index', [
            'loans' => $loansQuery->get(),
            'availableAssets' => Asset::where('status', 'available')
                ->where('available_quantity', '>', 0)
                ->orderBy('code')
                ->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $canApprove = $request->user()->hasAnyRole(['owner', 'admin', 'manager']) && $request->user()->can('loans.approve');

        $rules = [
            'division' => ['required', 'string', 'max:255', new SafeText],
            'borrowed_at' => ['required', 'date'],
            'asset_id' => ['required', 'exists:assets,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'notes' => ['nullable', 'string', new SafeText],
        ];

        $messages = [
            'division.required' => 'Divisi wajib diisi.',
            'borrowed_at.required' => 'Tanggal pinjam wajib diisi.',
            'borrowed_at.date' => 'Format tanggal pinjam tidak valid.',
            'asset_id.required' => 'Aset wajib dipilih.',
            'asset_id.exists' => 'Aset yang dipilih tidak ditemukan.',
            'quantity.required' => 'Jumlah pinjam wajib diisi.',
            'quantity.integer' => 'Jumlah pinjam harus berupa angka bulat.',
            'quantity.min' => 'Jumlah pinjam minimal 1.',
        ];

        if ($canApprove) {
            $rules['due_at'] = ['required', 'date', 'after_or_equal:borrowed_at'];
            $messages['due_at.required'] = 'Tanggal jatuh tempo wajib diisi.';
            $messages['due_at.date'] = 'Format tanggal jatuh tempo tidak valid.';
            $messages['due_at.after_or_equal'] = 'Tanggal jatuh tempo harus sama atau setelah tanggal pinjam.';
        }

        $validated = $request->validate($rules, $messages);

        DB::transaction(function () use ($request, $validated, $canApprove) {
            $asset = Asset::whereKey($validated['asset_id'])->lockForUpdate()->firstOrFail();

            if ($asset->status !== 'available' || $asset->available_quantity <= 0) {
                throw ValidationException::withMessages([
                    'asset_id' => 'Aset tidak tersedia atau sedang dipinjam.',
                ]);
            }

            $qty = (int) $validated['quantity'];

            if ($asset->available_quantity < $qty) {
                throw ValidationException::withMessages([
                    'quantity' => "Stok tidak mencukupi. Tersedia hanya {$asset->available_quantity} unit.",
                ]);
            }

            if (! $canApprove) {
                $pendingQtyByUser = (int) Loan::where('asset_id', $asset->id)
                    ->where('user_id', $request->user()->id)
                    ->where('status', 'pending')
                    ->sum('quantity');

                if (($pendingQtyByUser + $qty) > $asset->available_quantity) {
                    throw ValidationException::withMessages([
                        'quantity' => "Total pengajuan menunggu Anda melebihi stok tersedia. Tersedia {$asset->available_quantity} unit, sedang menunggu {$pendingQtyByUser} unit.",
                    ]);
                }

                Loan::create([
                    'asset_id' => $validated['asset_id'],
                    'quantity' => $qty,
                    'user_id' => $request->user()->id,
                    'borrower_name' => $request->user()->name,
                    'division' => $validated['division'],
                    'approved_by' => null,
                    'borrowed_at' => $validated['borrowed_at'],
                    'due_at' => null,
                    'notes' => $validated['notes'] ?? null,
                    'status' => 'pending',
                ]);

                return;
            }

            Loan::create([
                'asset_id' => $validated['asset_id'],
                'quantity' => $qty,
                'user_id' => $request->user()->id,
                'borrower_name' => $request->user()->name,
                'division' => $validated['division'],
                'approved_by' => $request->user()->id,
                'borrowed_at' => $validated['borrowed_at'],
                'due_at' => $validated['due_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'status' => 'approved',
            ]);

            $newAvailable = max(0, $asset->available_quantity - $qty);
            $assetUpdate = ['available_quantity' => $newAvailable];

            if ($newAvailable === 0) {
                $assetUpdate['status'] = 'borrowed';
            }

            $asset->update($assetUpdate);
        });

        if (! $canApprove) {
            return redirect()->back()->with('success', 'Pengajuan peminjaman berhasil dikirim dan menunggu persetujuan dari atasan');
        }

        return redirect()->back()->with('success', 'Peminjaman aset berhasil dicatat dan disetujui.');
    }

    public function returnAsset(Request $request, Loan $loan): RedirectResponse
    {
        $remaining = max(0, (int) $loan->quantity - (int) $loan->returned_quantity);

        if ($loan->status === 'returned' || $remaining === 0) {
            return redirect()->back()->with('error', 'Barang ini sudah dikembalikan seluruhnya.');
        }

        if ($loan->status !== 'approved') {
            return redirect()->back()->with('error', 'Hanya peminjaman yang sudah disetujui yang dapat dikembalikan.');
        }

        $validated = $request->validate([
            'return_quantity' => ['required', 'integer', 'min:1', 'max:'.$remaining],
            'return_condition' => ['required', 'in:good,fair,damaged'],
            'return_notes' => ['nullable', 'string', 'max:500', new SafeText],
        ], [
            'return_quantity.required' => 'Jumlah dikembalikan wajib diisi.',
            'return_quantity.integer' => 'Jumlah dikembalikan harus berupa angka bulat.',
            'return_quantity.min' => 'Jumlah dikembalikan minimal 1.',
            'return_quantity.max' => "Jumlah dikembalikan melebihi sisa yang dipinjam ({$remaining} unit).",
            'return_condition.required' => 'Kondisi barang saat dikembalikan wajib dipilih.',
            'return_condition.in' => 'Kondisi barang tidak valid.',
        ]);

        $message = DB::transaction(function () use ($loan, $validated) {
            $asset = Asset::lockForUpdate()->findOrFail($loan->asset_id);
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($freshLoan->status !== 'approved') {
                throw ValidationException::withMessages([
                    'return_quantity' => 'Hanya peminjaman yang sudah disetujui yang dapat dikembalikan.',
                ]);
            }

            $freshRemaining = max(0, (int) $freshLoan->quantity - (int) $freshLoan->returned_quantity);
            $qty = (int) $validated['return_quantity'];

            if ($freshRemaining < $qty) {
                throw ValidationException::withMessages([
                    'return_quantity' => "Jumlah dikembalikan melebihi sisa yang dipinjam ({$freshRemaining} unit).",
                ]);
            }

            $newReturnedQty = (int) $freshLoan->returned_quantity + $qty;

            $loanUpdate = [
                'returned_quantity' => $newReturnedQty,
                'return_condition' => $validated['return_condition'],
                'return_notes' => $validated['return_notes'] ?? null,
            ];

            if ($newReturnedQty >= (int) $freshLoan->quantity) {
                $loanUpdate['status'] = 'returned';
                $loanUpdate['returned_at'] = now();
            }

            $freshLoan->update($loanUpdate);

            $sisa = max(0, (int) $freshLoan->quantity - $newReturnedQty);
            $sisaInfo = $sisa > 0 ? " Sisa yang masih dipinjam: {$sisa} unit." : '';

            if ($validated['return_condition'] === 'damaged') {
                $newDamaged = min($asset->quantity, $asset->damaged_quantity + $qty);
                $otherActive = (int) $asset->loans()
                    ->where('status', 'approved')
                    ->where('id', '!=', $freshLoan->id)
                    ->get()
                    ->sum(fn ($l) => max(0, (int) $l->quantity - (int) $l->returned_quantity));
                $newStatus = ($asset->available_quantity === 0 && ($otherActive + $sisa) === 0) ? 'damaged' : $asset->status;

                $asset->update([
                    'damaged_quantity' => $newDamaged,
                    'status' => $newStatus,
                    'condition' => $newStatus === 'damaged' ? 'damaged' : $asset->condition,
                ]);

                return "Barang {$asset->name} ({$qty} unit) telah dikembalikan dengan kondisi Rusak. Data kerusakan aset diperbarui.{$sisaInfo}";
            }

            $maxGood = max(0, $asset->quantity - $asset->damaged_quantity);
            $newAvailable = min($maxGood, $asset->available_quantity + $qty);

            $asset->update([
                'available_quantity' => $newAvailable,
                'condition' => $validated['return_condition'],
                'status' => 'available',
            ]);

            $label = $validated['return_condition'] === 'good' ? 'Baik' : 'Cukup';

            return "Barang {$asset->name} ({$qty} unit) telah berhasil dikembalikan dalam kondisi {$label}. Stok aset diperbarui.{$sisaInfo}";
        });

        return redirect()->back()->with('success', $message);
    }

    public function requestExtension(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($loan->user_id === $request->user()->id || $request->user()->can('loans.approve'), 403);

        if ($loan->status !== 'approved') {
            return redirect()->back()->with('error', 'Hanya peminjaman aktif yang dapat diajukan perpanjangan.');
        }

        if ($loan->extension_status === 'pending') {
            return redirect()->back()->with('error', 'Pengajuan perpanjangan jatuh tempo masih menunggu persetujuan.');
        }

        $minDate = $loan->due_at?->toDateString() ?? today()->toDateString();

        $validated = $request->validate([
            'requested_due_at' => ['required', 'date', 'after:'.$minDate],
            'extension_reason' => ['required', 'string', 'max:500', new SafeText],
        ], [
            'requested_due_at.required' => 'Tanggal jatuh tempo baru wajib diisi.',
            'requested_due_at.date' => 'Format tanggal jatuh tempo baru tidak valid.',
            'requested_due_at.after' => 'Tanggal jatuh tempo baru harus setelah tanggal jatuh tempo saat ini.',
            'extension_reason.required' => 'Alasan perpanjangan wajib diisi.',
        ]);

        $loan->update([
            'requested_due_at' => $validated['requested_due_at'],
            'extension_reason' => $validated['extension_reason'],
            'extension_status' => 'pending',
        ]);

        return redirect()->back()->with('success', 'Pengajuan perpanjangan jatuh tempo berhasil dikirim dan menunggu persetujuan dari atasan.');
    }

    public function cancel(Request $request, Loan $loan): RedirectResponse
    {
        abort_unless($loan->user_id === $request->user()->id, 403);

        $cancelled = DB::transaction(function () use ($loan): bool {
            $freshLoan = Loan::lockForUpdate()->findOrFail($loan->id);

            if ($freshLoan->status !== 'pending') {
                return false;
            }

            $freshLoan->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return redirect()->back()->with('error', 'Hanya pengajuan yang masih menunggu yang dapat dibatalkan.');
        }

        return redirect()->back()->with('success', 'Pengajuan peminjaman berhasil dibatalkan.');
    }
}
