<?php

namespace App\Http\Controllers;

use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StoreController extends Controller
{
    /**
     * Menampilkan daftar cabang dan Gudang Utama.
     */
    public function index(): View
    {
        return view('stores.index', [
            'stores' => Store::withCount(['users', 'stocks'])->orderBy('type')->orderBy('name')->paginate(25),
        ]);
    }

    /**
     * Menampilkan form lokasi baru.
     */
    public function create(): View
    {
        return view('stores.form', ['store' => new Store]);
    }

    /**
     * Menyimpan lokasi toko atau gudang.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateStore($request);
        $this->ensureSingleWarehouse($data['type']);
        Store::create($data);

        return redirect()->route('stores.index')->with('status', 'Lokasi berhasil ditambahkan.');
    }

    /**
     * Menampilkan form edit lokasi.
     */
    public function edit(Store $store): View
    {
        return view('stores.form', compact('store'));
    }

    /**
     * Memperbarui lokasi tanpa mengizinkan lebih dari satu Gudang Utama.
     */
    public function update(Request $request, Store $store): RedirectResponse
    {
        $data = $this->validateStore($request);
        if ($store->type === 'warehouse' && $data['type'] !== 'warehouse') {
            throw ValidationException::withMessages([
                'type' => 'Gudang Utama wajib tetap menjadi lokasi gudang dalam sistem.',
            ]);
        }

        $this->ensureSingleWarehouse($data['type'], $store);
        $store->update($data);

        return redirect()->route('stores.index')->with('status', 'Lokasi berhasil diperbarui.');
    }

    /**
     * Menghapus lokasi hanya jika tidak dipakai stok, transaksi, atau akun pengguna.
     */
    public function destroy(Store $store): RedirectResponse
    {
        $hasHistory = $store->users()->exists()
            || $store->stocks()->exists()
            || DB::table('purchases')->where('store_id', $store->id)->exists()
            || DB::table('stock_transfers')->where(function ($query) use ($store): void {
                $query->where('from_store_id', $store->id)->orWhere('to_store_id', $store->id);
            })->exists()
            || DB::table('stock_cards')->where('store_id', $store->id)->exists()
            || DB::table('stock_opnames')->where('store_id', $store->id)->exists();

        if ($hasHistory || $store->type === 'warehouse') {
            throw ValidationException::withMessages([
                'store' => 'Lokasi memiliki riwayat/akun terkait atau merupakan Gudang Utama sehingga tidak dapat dihapus.',
            ]);
        }

        $store->delete();

        return redirect()->route('stores.index')->with('status', 'Lokasi berhasil dihapus.');
    }

    /**
     * Memvalidasi identitas dan tipe lokasi.
     */
    private function validateStore(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', 'in:warehouse,branch'],
        ]);
    }

    /**
     * Menjamin sistem hanya memiliki satu Gudang Utama.
     */
    private function ensureSingleWarehouse(string $type, ?Store $store = null): void
    {
        if ($type === 'warehouse'
            && Store::query()->where('type', 'warehouse')
                ->when($store, fn ($query) => $query->where('id', '!=', $store->id))
                ->exists()) {
            throw ValidationException::withMessages([
                'type' => 'Gudang Utama sudah terdaftar. Lokasi gudang kedua tidak dapat dibuat.',
            ]);
        }
    }
}
