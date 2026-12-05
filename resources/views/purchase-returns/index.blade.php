<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Retur Pembelian') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto space-y-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded border border-emerald-300 bg-emerald-50 p-4 text-emerald-900">
                    {{ session('status') }}
                </div>
            @endif

            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                Admin memilih lokasi barang saat mengajukan retur. Stok lokasi tersebut baru berkurang setelah manager menyetujui pengajuan.
            </div>

            <div class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Invoice / Supplier</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Jumlah invoice</th>
                            <th class="px-4 py-3 text-left">Riwayat retur</th>
                            <th class="px-4 py-3 text-left">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($purchases as $purchase)
                            @foreach ($purchase->items as $item)
                                @php($approvedPcs = $item->returns->where('status', 'approved')->sum('total_pcs_returned'))
                                @php($pendingPcs = $item->returns->where('status', 'pending')->sum('total_pcs_returned'))
                                @php($reservedPcs = $approvedPcs + $pendingPcs)
                                <tr>
                                    <td class="px-4 py-4">
                                        <a class="font-medium text-emerald-800 underline"
                                            href="{{ route('goods-receipts.show', $purchase) }}">
                                            {{ $purchase->invoice_number }}
                                        </a>
                                        <div class="text-sm text-gray-600">{{ $purchase->supplier->name }}</div>
                                    </td>
                                    <td class="px-4 py-4 font-medium">{{ $item->product->name }}</td>
                                    <td class="px-4 py-4">
                                        {{ number_format($item->qty) }} {{ $item->productUnit->unit_code }}
                                        <div class="text-sm text-gray-600">{{ number_format($item->total_pcs) }} PCS</div>
                                    </td>
                                    <td class="px-4 py-4 text-sm">
                                        @forelse ($item->returns as $purchaseReturn)
                                            <div>
                                                {{ $purchaseReturn->status === 'pending' ? 'Menunggu persetujuan' : ($purchaseReturn->status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                                                — {{ number_format($purchaseReturn->total_pcs_returned) }} PCS
                                                di {{ $purchaseReturn->store->name }}
                                            </div>
                                        @empty
                                            <span class="text-gray-500">Belum ada pengajuan</span>
                                        @endforelse
                                        <div class="mt-1 text-gray-600">
                                            Disetujui {{ number_format($approvedPcs) }} / {{ number_format($item->total_pcs) }} PCS
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        @if ($reservedPcs < $item->total_pcs)
                                            <a class="inline-flex rounded bg-amber-700 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-800"
                                                href="{{ route('purchase-returns.create', [$purchase, $item]) }}">
                                                Ajukan retur
                                            </a>
                                        @else
                                            <span class="text-sm text-gray-500">Jumlah retur sudah maksimal</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                    Belum ada invoice penerimaan Gudang Utama.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $purchases->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
