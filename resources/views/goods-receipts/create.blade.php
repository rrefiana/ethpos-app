<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ isset($purchase) ? __('Edit Invoice Penerimaan Supplier') : __('Penerimaan Barang dari Supplier') }}
        </h2>
    </x-slot>

    @php
        $oldItems = old('items', isset($purchase)
            ? $purchase->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'product_unit_id' => $item->product_unit_id,
                'qty' => $item->qty,
                'price' => $item->price,
            ])->values()->all()
            : [['product_id' => '', 'product_unit_id' => '', 'qty' => 1, 'price' => '']]);
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-5xl sm:px-6 lg:px-8">
            <div class="rounded-lg border border-emerald-100 bg-white p-6 shadow-sm">
                @if (session('status'))
                    <div role="status" class="mb-4 rounded border border-emerald-300 bg-emerald-50 p-4 text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-4 text-red-800">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-5 rounded bg-emerald-50 p-3 text-emerald-950">
                    Barang dari supplier wajib diterima dan didata admin di <strong>{{ $warehouse->name }}</strong>
                    sebelum dimutasi ke cabang. Stok dan kartu stok diperbarui dalam satu transaksi.
                </div>
                <div class="no-print mb-5">
                    <a href="{{ route('reports.documents') }}" class="font-medium text-emerald-800 underline">
                        Buka laporan invoice dan surat jalan
                    </a>
                </div>

                <form method="POST"
                    action="{{ isset($purchase) ? route('goods-receipts.update', $purchase) : route('goods-receipts.store') }}"
                    class="space-y-5">
                    @csrf
                    @if (isset($purchase))
                        @method('PATCH')
                    @endif

                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="invoice_number" class="block text-sm font-medium">Nomor invoice / surat jalan</label>
                            <input id="invoice_number" name="invoice_number" value="{{ old('invoice_number', $purchase->invoice_number ?? '') }}"
                                maxlength="100" required class="mt-1 w-full rounded border-gray-300">
                        </div>
                        <div>
                            <label for="supplier_id" class="block text-sm font-medium">Supplier</label>
                            <select id="supplier_id" name="supplier_id" required class="mt-1 w-full rounded border-gray-300">
                                <option value="">Pilih supplier</option>
                                @foreach ($suppliers as $supplier)
                                    <option value="{{ $supplier->id }}" @selected(old('supplier_id', $purchase->supplier_id ?? '') == $supplier->id)>
                                        {{ $supplier->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="purchase_date" class="block text-sm font-medium">Tanggal diterima</label>
                            <input id="purchase_date" type="date" name="purchase_date"
                                value="{{ old('purchase_date', isset($purchase) ? $purchase->purchase_date->toDateString() : today()->toDateString()) }}" required
                                class="mt-1 w-full rounded border-gray-300">
                        </div>
                    </div>

                    @if (isset($purchase))
                        <div>
                            <label for="edit_reason" class="block text-sm font-medium">Alasan perubahan invoice</label>
                            <textarea id="edit_reason" name="edit_reason" rows="2" minlength="3" maxlength="2000"
                                required class="mt-1 w-full rounded border-gray-300">{{ old('edit_reason') }}</textarea>
                        </div>
                    @endif

                    <div x-data='{"items": @json($oldItems)}' class="space-y-4">
                        <h3 class="font-semibold text-gray-900">Rincian barang</h3>
                        <template x-for="(item, index) in items" :key="index">
                            <div class="grid gap-3 rounded border border-gray-200 p-4 md:grid-cols-5">
                                <div>
                                    <label class="block text-sm font-medium">Produk</label>
                                    <select :name="`items[${index}][product_id]`" x-model="item.product_id" required
                                        class="mt-1 w-full rounded border-gray-300 text-sm">
                                        <option value="">Pilih produk</option>
                                        @foreach ($products as $product)
                                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium">Satuan</label>
                                    <select :name="`items[${index}][product_unit_id]`" x-model="item.product_unit_id" required
                                        class="mt-1 w-full rounded border-gray-300 text-sm">
                                        <option value="">Pilih satuan</option>
                                        @foreach ($products as $product)
                                            @foreach ($product->units as $unit)
                                                <option value="{{ $unit->id }}">
                                                    {{ $product->name }} — {{ $unit->unit_code }} ({{ $unit->conversion_value }} PCS)
                                                </option>
                                            @endforeach
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium">Jumlah</label>
                                    <input type="number" :name="`items[${index}][qty]`" x-model="item.qty"
                                        min="1" required class="mt-1 w-full rounded border-gray-300 text-sm">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium">Harga per satuan</label>
                                    <input type="number" :name="`items[${index}][price]`" x-model="item.price"
                                        min="0" step="0.01" required class="mt-1 w-full rounded border-gray-300 text-sm">
                                </div>
                                <div class="flex items-end">
                                    <button type="button" @click="items.splice(index, 1)" :disabled="items.length === 1"
                                        class="rounded border border-amber-300 px-3 py-2 text-sm text-amber-800 disabled:opacity-40">
                                        Hapus baris
                                    </button>
                                </div>
                            </div>
                        </template>

                        <button type="button" @click="items.push({ product_id: '', product_unit_id: '', qty: 1, price: '' })"
                            class="rounded border border-emerald-700 px-3 py-2 text-sm font-medium text-emerald-800">
                            Tambah barang
                        </button>
                    </div>

                    <x-primary-button>
                        {{ isset($purchase) ? 'Simpan Perubahan Invoice' : 'Catat Penerimaan' }}
                    </x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
