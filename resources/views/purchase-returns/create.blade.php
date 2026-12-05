<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Retur Pembelian ke Supplier</h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
            <form method="POST"
                action="{{ route('purchase-returns.store', [$purchase, $item]) }}"
                class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                @csrf

                @if ($errors->any())
                    <div role="alert" class="rounded border border-red-300 bg-red-50 p-4 text-red-800">
                        <ul class="list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="rounded bg-amber-50 p-4 text-sm text-amber-950">
                    <p>Invoice: <strong>{{ $purchase->invoice_number }}</strong></p>
                    <p>Lokasi asal invoice: <strong>{{ $purchase->store->name }}</strong></p>
                    <p>Produk: <strong>{{ $item->product->name }}</strong></p>
                    <p>Pembelian: {{ number_format($item->qty) }} {{ $item->productUnit->unit_code }}
                        ({{ number_format($item->total_pcs) }} PCS)</p>
                    <p>Sisa yang dapat diretur: <strong>{{ number_format($remainingPcs) }} PCS</strong></p>
                </div>

                <div>
                    <label for="store_id" class="block text-sm font-medium">Lokasi barang yang akan diretur</label>
                    <select id="store_id" name="store_id" required class="mt-1 w-full rounded border-gray-300">
                        <option value="">Pilih gudang atau toko</option>
                        @foreach ($stores as $store)
                            @php($availableStock = (int) ($stockByStoreId->get($store->id)?->stock_qty ?? 0))
                            <option value="{{ $store->id }}"
                                @selected(old('store_id', $purchase->store_id) == $store->id)>
                                {{ $store->name }} — stok {{ number_format($availableStock) }} PCS
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="qty_returned" class="block text-sm font-medium">Jumlah retur dalam PCS</label>
                    <input id="qty_returned" name="qty_returned" type="number" min="1" max="{{ $remainingPcs }}"
                        value="{{ old('qty_returned', 1) }}" required class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label for="reason" class="block text-sm font-medium">Alasan retur</label>
                    <textarea id="reason" name="reason" rows="3" maxlength="2000" required
                        class="mt-1 w-full rounded border-gray-300">{{ old('reason') }}</textarea>
                </div>

                <div class="flex gap-3">
                    <x-primary-button>Ajukan retur</x-primary-button>
                    <a href="{{ route('goods-receipts.show', $purchase) }}" class="rounded border px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
