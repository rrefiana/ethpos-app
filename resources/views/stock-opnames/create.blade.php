<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Stock Opname Cabang') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-5xl space-y-6 sm:px-6 lg:px-8">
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

                <form method="POST" action="{{ route('stock-opnames.store') }}" class="grid gap-4 md:grid-cols-2">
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
                        <label for="physical_qty_pcs" class="block text-sm font-medium">Hasil hitung fisik (PCS)</label>
                        <input id="physical_qty_pcs" type="number" name="physical_qty_pcs" min="0"
                            value="{{ old('physical_qty_pcs') }}" required class="mt-1 w-full rounded border-gray-300">
                    </div>
                    <div class="md:col-span-2">
                        <label for="notes" class="block text-sm font-medium">Catatan / penjelasan selisih</label>
                        <textarea id="notes" name="notes" rows="3" maxlength="2000"
                            class="mt-1 w-full rounded border-gray-300">{{ old('notes') }}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <x-primary-button>Ajukan Hasil Opname</x-primary-button>
                        <p class="mt-2 text-sm text-gray-600">
                            Selisih stok tidak mengubah saldo aktif sebelum manager menyetujui hasil hitung.
                        </p>
                    </div>
                </form>
            </div>

            <div class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-semibold">Riwayat penghitungan cabang</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Sistem</th>
                            <th class="px-4 py-3 text-left">Fisik</th>
                            <th class="px-4 py-3 text-left">Selisih</th>
                            <th class="px-4 py-3 text-left">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($opnames as $opname)
                            <tr>
                                <td class="px-4 py-3">{{ $opname->created_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $opname->product->name }}</td>
                                <td class="px-4 py-3">{{ number_format($opname->system_qty_pcs) }} PCS</td>
                                <td class="px-4 py-3">{{ number_format($opname->physical_qty_pcs) }} PCS</td>
                                <td class="px-4 py-3">{{ number_format($opname->difference_pcs) }} PCS</td>
                                <td class="px-4 py-3">{{ ucfirst($opname->status) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-gray-500">Belum ada hasil opname.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $opnames->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
