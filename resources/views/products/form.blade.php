<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $product->exists ? 'Edit Produk' : 'Tambah Produk' }}
        </h2>
    </x-slot>

    @php
        $units = old('units', $product->exists
            ? $product->units->map(fn ($unit) => [
                'id' => $unit->id,
                'unit_code' => $unit->unit_code,
                'conversion_value' => $unit->conversion_value,
            ])->values()->all()
            : [['unit_code' => 'PCS', 'conversion_value' => 1]]);
    @endphp

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}"
                class="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($product->exists)
                    @method('PUT')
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

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="code" class="block text-sm font-medium">Kode produk</label>
                        <input id="code" name="code" required maxlength="100" value="{{ old('code', $product->code) }}"
                            class="mt-1 w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label for="barcode" class="block text-sm font-medium">Barcode</label>
                        <input id="barcode" name="barcode" maxlength="100" value="{{ old('barcode', $product->barcode) }}"
                            class="mt-1 w-full rounded border-gray-300">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="name" class="block text-sm font-medium">Nama produk</label>
                        <input id="name" name="name" required maxlength="255" value="{{ old('name', $product->name) }}"
                            class="mt-1 w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label for="purchase_price" class="block text-sm font-medium">Harga beli dasar (PCS)</label>
                        <input id="purchase_price" type="number" step="0.01" min="0" name="purchase_price" required
                            value="{{ old('purchase_price', $product->purchase_price ?? 0) }}"
                            class="mt-1 w-full rounded border-gray-300">
                    </div>
                    <div>
                        <label for="selling_price" class="block text-sm font-medium">Harga jual dasar (PCS)</label>
                        <input id="selling_price" type="number" step="0.01" min="0" name="selling_price" required
                            value="{{ old('selling_price', $product->selling_price ?? 0) }}"
                            class="mt-1 w-full rounded border-gray-300">
                    </div>
                </div>

                <section x-data='{"units": @json($units)}' class="space-y-3">
                    <h3 class="font-semibold text-emerald-900">Satuan & konversi ke PCS</h3>
                    <template x-for="(unit, index) in units" :key="unit.id || index">
                        <div class="grid items-end gap-3 rounded border border-gray-200 p-3 sm:grid-cols-3">
                            <input type="hidden" :name="`units[${index}][id]`" x-model="unit.id">
                            <div>
                                <label class="block text-sm font-medium">Kode satuan</label>
                                <input :name="`units[${index}][unit_code]`" x-model="unit.unit_code" required maxlength="30"
                                    class="mt-1 w-full rounded border-gray-300">
                            </div>
                            <div>
                                <label class="block text-sm font-medium">Jumlah PCS</label>
                                <input type="number" :name="`units[${index}][conversion_value]`"
                                    x-model="unit.conversion_value" min="1" required
                                    class="mt-1 w-full rounded border-gray-300">
                            </div>
                            <button type="button" @click="units.splice(index, 1)" :disabled="units.length === 1"
                                class="rounded border border-red-300 px-3 py-2 text-sm text-red-700 disabled:opacity-40">
                                Hapus satuan
                            </button>
                        </div>
                    </template>
                    <p class="text-xs text-gray-600">Wajib ada PCS = 1. Kode/konversi satuan yang sudah dipakai transaksi tidak dapat diubah.</p>
                    <button type="button" @click="units.push({ unit_code: '', conversion_value: 1 })"
                        class="rounded border border-emerald-700 px-3 py-2 text-sm font-medium text-emerald-800">
                        Tambah satuan
                    </button>
                </section>

                <div class="flex gap-3">
                    <x-primary-button>{{ $product->exists ? 'Simpan perubahan' : 'Simpan produk' }}</x-primary-button>
                    <a href="{{ route('products.index') }}" class="rounded border px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
