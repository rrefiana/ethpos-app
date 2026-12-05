<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ Auth::user()->isStoreStaff() ? __('Stok Barang Toko') : __('Master Produk & Stok Inventaris') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded border border-emerald-300 bg-emerald-50 p-4 text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded border border-red-300 bg-red-50 p-4 text-red-800">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="text-lg font-semibold text-emerald-950">
                        {{ Auth::user()->isStoreStaff() ? 'Stok ' . Auth::user()->store?->name : 'Stok selalu terakumulasi per produk dalam PCS' }}
                    </h3>
                    <p class="text-sm text-gray-600">
                        {{ Auth::user()->isStoreStaff() ? 'Data hanya menampilkan stok toko tempat Anda bertugas.' : 'Penerimaan dengan invoice berbeda menambah saldo produk yang sama.' }}
                    </p>
                </div>
                @if (Auth::user()->isAdmin())
                    <a href="{{ route('products.create') }}"
                        class="rounded bg-emerald-800 px-4 py-2 font-semibold text-white hover:bg-emerald-900">
                        Tambah produk
                    </a>
                @endif
            </div>

            <div class="overflow-x-auto rounded-lg bg-white p-5 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Barcode / Kode</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            @unless (Auth::user()->isStoreStaff())
                                <th class="px-4 py-3 text-left">Harga beli/jual per PCS</th>
                            @endunless
                            <th class="px-4 py-3 text-left">Satuan</th>
                            <th class="px-4 py-3 text-left">Stok aktif per lokasi</th>
                            <th class="px-4 py-3 text-left">Dalam perjalanan</th>
                            <th class="px-4 py-3 text-right">
                                {{ Auth::user()->isStoreStaff() ? 'Total stok toko (PCS)' : 'Total cakupan (PCS)' }}
                            </th>
                            @if (Auth::user()->isAdmin())
                                <th class="px-4 py-3 text-left">Aksi</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($products as $product)
                            <tr>
                                <td class="px-4 py-4">
                                    <div>{{ $product->barcode ?: '—' }}</div>
                                    <div class="text-xs text-gray-500">{{ $product->code }}</div>
                                </td>
                                <td class="px-4 py-4 font-semibold">{{ $product->name }}</td>
                                @unless (Auth::user()->isStoreStaff())
                                    <td class="px-4 py-4">
                                        <div>Beli: Rp {{ number_format((float) $product->purchase_price, 2, ',', '.') }}</div>
                                        <div>Jual: Rp {{ number_format((float) $product->selling_price, 2, ',', '.') }}</div>
                                    </td>
                                @endunless
                                <td class="px-4 py-4">
                                    @foreach ($product->units as $unit)
                                        <div>{{ $unit->unit_code }} = {{ number_format($unit->conversion_value) }} PCS</div>
                                    @endforeach
                                </td>
                                <td class="px-4 py-4">
                                    @forelse ($product->stocks as $stock)
                                        <div>{{ $stock->store->name }}: <strong>{{ number_format($stock->stock_qty) }} PCS</strong></div>
                                    @empty
                                        <span class="text-gray-500">Belum ada saldo stok</span>
                                    @endforelse
                                </td>
                                <td class="px-4 py-4">
                                    @forelse ($product->stockTransfers as $transfer)
                                        <div>
                                            {{ $transfer->toStore->name }}:
                                            <strong>{{ number_format($transfer->total_pcs) }} PCS</strong>
                                        </div>
                                    @empty
                                        <span class="text-gray-500">Tidak ada</span>
                                    @endforelse
                                </td>
                                <td class="px-4 py-4 text-right font-semibold">
                                    {{ number_format($product->stocks->sum('stock_qty')) }} PCS
                                </td>
                                @if (Auth::user()->isAdmin())
                                    <td class="px-4 py-4">
                                        <a class="font-medium text-emerald-800 underline"
                                            href="{{ route('products.edit', $product) }}">Edit</a>
                                        <form method="POST" action="{{ route('products.destroy', $product) }}"
                                            class="mt-2" onsubmit="return confirm('Hapus produk ini? Produk berstok atau ber-riwayat tidak dapat dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-700 underline">Hapus</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ Auth::user()->isAdmin() ? 8 : (Auth::user()->isStoreStaff() ? 6 : 7) }}" class="px-4 py-6 text-center text-gray-500">
                                    Belum ada produk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $products->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
