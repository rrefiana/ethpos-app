<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Ajukan Permintaan Stok') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-3xl sm:px-6 lg:px-8">
            <div class="rounded-lg border border-emerald-100 bg-white p-6 shadow-sm">
                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded border border-red-300 bg-red-50 p-4 text-red-800">
                        <ul class="list-disc list-inside">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-5 grid gap-3 sm:grid-cols-2">
                    <div class="rounded bg-emerald-50 p-3">
                        <span class="block text-xs uppercase text-emerald-700">Gudang sumber</span>
                        <span class="font-medium text-emerald-950">{{ $warehouse->name }}</span>
                    </div>
                    <div class="rounded bg-amber-50 p-3">
                        <span class="block text-xs uppercase text-amber-700">Cabang pemohon</span>
                        <span class="font-medium text-amber-950">{{ Auth::user()->store->name }}</span>
                    </div>
                </div>

                <form method="POST" action="{{ route('stock-transfers.request') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="product_id" class="block text-sm font-medium">Produk</label>
                        <select id="product_id" name="product_id" required class="mt-1 w-full rounded border-gray-300">
                            <option value="">Pilih produk</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>
                                    {{ $product->name }} ({{ $product->barcode ?: $product->code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="product_unit_id" class="block text-sm font-medium">Satuan permintaan</label>
                        <select id="product_unit_id" name="product_unit_id" required class="mt-1 w-full rounded border-gray-300">
                            <option value="">Pilih satuan</option>
                            @foreach ($products as $product)
                                @foreach ($product->units as $unit)
                                    <option value="{{ $unit->id }}" @selected(old('product_unit_id') == $unit->id)>
                                        {{ $product->name }} — {{ $unit->unit_code }} ({{ $unit->conversion_value }} PCS)
                                    </option>
                                @endforeach
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="qty" class="block text-sm font-medium">Jumlah diminta</label>
                        <input id="qty" type="number" name="qty" min="1" max="2147483647"
                            value="{{ old('qty') }}" required class="mt-1 w-full rounded border-gray-300">
                    </div>

                    <div>
                        <label for="request_notes" class="block text-sm font-medium">Alasan / catatan</label>
                        <textarea id="request_notes" name="request_notes" rows="3" maxlength="2000"
                            class="mt-1 w-full rounded border-gray-300">{{ old('request_notes') }}</textarea>
                    </div>

                    <p class="text-sm text-gray-600">
                        Permintaan menunggu persetujuan manager. Stok gudang dan stok cabang belum berubah sampai permintaan disetujui dan barang diterima.
                    </p>

                    <x-primary-button>
                        Ajukan Permintaan
                    </x-primary-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
