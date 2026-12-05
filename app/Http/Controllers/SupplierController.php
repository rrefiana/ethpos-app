<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * Menampilkan master supplier untuk administrasi pembelian.
     */
    public function index(): View
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::withCount('purchases')->orderBy('name')->paginate(25),
        ]);
    }

    /**
     * Menampilkan form supplier baru.
     */
    public function create(): View
    {
        return view('suppliers.form', ['supplier' => new Supplier]);
    }

    /**
     * Menyimpan supplier baru.
     */
    public function store(Request $request): RedirectResponse
    {
        Supplier::create($this->validateSupplier($request));

        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit supplier.
     */
    public function edit(Supplier $supplier): View
    {
        return view('suppliers.form', compact('supplier'));
    }

    /**
     * Memperbarui informasi kontak supplier.
     */
    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($this->validateSupplier($request, $supplier));

        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil diperbarui.');
    }

    /**
     * Menghapus supplier yang belum memiliki transaksi pembelian.
     */
    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists()) {
            throw ValidationException::withMessages([
                'supplier' => 'Supplier memiliki invoice pembelian dan tidak dapat dihapus.',
            ]);
        }

        $supplier->delete();

        return redirect()->route('suppliers.index')->with('status', 'Supplier berhasil dihapus.');
    }

    /**
     * Memvalidasi informasi master supplier.
     */
    private function validateSupplier(Request $request, ?Supplier $supplier = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('suppliers', 'name')->ignore($supplier)],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
