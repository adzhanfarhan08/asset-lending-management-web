<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Rules\SafeText;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AssetController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $sort = (string) $request->query('sort', 'latest');

        $allowedSorts = ['latest', 'code_asc', 'code_desc', 'name_asc', 'name_desc', 'stock_desc'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = 'latest';
        }

        $query = Asset::query();

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(function ($q) use ($needle) {
                $q->whereRaw('LOWER(name) LIKE ?', [$needle])
                    ->orWhereRaw('LOWER(code) LIKE ?', [$needle]);
            });
        }

        if (in_array($status, ['available', 'borrowed', 'damaged'], true)) {
            $query->where('status', $status);
        }

        match ($sort) {
            'code_asc' => $query->orderBy('code', 'asc'),
            'code_desc' => $query->orderBy('code', 'desc'),
            'name_asc' => $query->orderBy('name', 'asc'),
            'name_desc' => $query->orderBy('name', 'desc'),
            'stock_desc' => $query->orderBy('available_quantity', 'desc'),
            default => $query->latest(),
        };

        return Inertia::render('Assets/Index', [
            'assets' => $query->get(),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/', 'unique:assets,code'],
            'name' => ['required', 'string', 'max:255', new SafeText],
            'category' => ['required', 'string', 'max:255', new SafeText],
            'quantity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:available,borrowed,damaged'],
            'description' => ['nullable', 'string', new SafeText],
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'category.required' => 'Kategori wajib diisi.',
            'code.required' => 'Kode aset wajib diisi.',
            'code.regex' => 'Kode aset hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'code.unique' => 'Kode aset sudah digunakan.',
            'quantity.required' => 'Jumlah aset wajib diisi.',
            'quantity.integer' => 'Jumlah aset harus berupa angka bulat.',
            'quantity.min' => 'Jumlah aset minimal 1.',
            'status.required' => 'Status aset wajib dipilih.',
            'status.in' => 'Status aset tidak valid.',
        ]);

        $quantity = (int) $validated['quantity'];

        Asset::create([
            ...$validated,
            'quantity' => $quantity,
            'available_quantity' => $validated['status'] === 'available' ? $quantity : 0,
            'condition' => $validated['status'] === 'damaged' ? 'damaged' : 'good',
        ]);

        return redirect()->back()->with('success', 'Aset berhasil ditambahkan.');
    }

    public function update(Request $request, Asset $asset): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('assets', 'code')->ignore($asset->id)],
            'name' => ['required', 'string', 'max:255', new SafeText],
            'category' => ['required', 'string', 'max:255', new SafeText],
            'quantity' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:available,borrowed,damaged'],
            'description' => ['nullable', 'string', new SafeText],
        ], [
            'name.required' => 'Nama barang wajib diisi.',
            'category.required' => 'Kategori wajib diisi.',
            'code.required' => 'Kode aset wajib diisi.',
            'code.regex' => 'Kode aset hanya boleh berisi huruf, angka, titik, strip, dan garis bawah.',
            'code.unique' => 'Kode aset sudah digunakan.',
            'quantity.required' => 'Jumlah aset wajib diisi.',
            'quantity.integer' => 'Jumlah aset harus berupa angka bulat.',
            'quantity.min' => 'Jumlah aset minimal 1.',
            'status.required' => 'Status aset wajib dipilih.',
            'status.in' => 'Status aset tidak valid.',
        ]);

        $quantity = (int) $validated['quantity'];
        $activeLoans = (int) $asset->loans()
            ->where('status', 'approved')
            ->get()
            ->sum(fn ($l) => max(0, (int) $l->quantity - (int) $l->returned_quantity));
        $damagedQty = (int) $asset->damaged_quantity;
        $minRequired = $activeLoans + $damagedQty;

        if ($quantity < $minRequired) {
            throw ValidationException::withMessages([
                'quantity' => "Jumlah aset tidak boleh kurang dari total unit dipinjam dan rusak ({$minRequired} unit).",
            ]);
        }

        if ($activeLoans > 0 && ($validated['status'] === 'damaged' || ($validated['status'] !== 'borrowed' && $quantity === $activeLoans))) {
            throw ValidationException::withMessages([
                'status' => 'Status aset tidak dapat diubah saat masih memiliki peminjaman aktif.',
            ]);
        }

        $availableQuantity = $validated['status'] === 'damaged'
            ? 0
            : ($validated['status'] === 'borrowed' && $activeLoans === 0
                ? 0
                : max(0, $quantity - $activeLoans - $damagedQty));

        $status = $validated['status'];
        if ($activeLoans > 0 && $availableQuantity === 0) {
            $status = 'borrowed';
        } elseif ($activeLoans > 0 && $availableQuantity > 0) {
            $status = 'available';
        }

        $asset->update([
            ...$validated,
            'quantity' => $quantity,
            'available_quantity' => $availableQuantity,
            'status' => $status,
            'condition' => $status === 'damaged' ? 'damaged' : 'good',
        ]);

        return redirect()->back()->with('success', 'Data aset berhasil diperbarui.');
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        if ($asset->status === 'borrowed') {
            return redirect()->back()->with('error', 'Aset yang sedang dipinjam tidak dapat dihapus.');
        }

        if ($asset->loans()->exists()) {
            return redirect()->back()->with('error', 'Aset yang sudah memiliki riwayat peminjaman tidak dapat dihapus demi menjaga integritas laporan.');
        }

        $asset->delete();

        return redirect()->back()->with('success', 'Aset berhasil dihapus.');
    }
}
