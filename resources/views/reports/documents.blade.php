<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Laporan Invoice & Dokumen Mutasi') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto max-w-7xl space-y-8 sm:px-6 lg:px-8">
            <section class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-emerald-900">Invoice penerimaan supplier</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Nomor invoice / surat jalan</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Supplier</th>
                            <th class="px-4 py-3 text-left">Lokasi</th>
                            <th class="px-4 py-3 text-left">Total</th>
                            <th class="px-4 py-3 text-left">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($invoices as $invoice)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $invoice->invoice_number }}</td>
                                <td class="px-4 py-3">{{ $invoice->purchase_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">{{ $invoice->supplier->name }}</td>
                                <td class="px-4 py-3">{{ $invoice->store->name }}</td>
                                <td class="px-4 py-3">Rp {{ number_format((float) $invoice->total_amount, 2, ',', '.') }}</td>
                                <td class="px-4 py-3">
                                    <a class="font-medium text-emerald-800 underline"
                                        href="{{ route('goods-receipts.show', $invoice) }}">Lihat / cetak invoice</a>
                                    @if (Auth::user()->isAdmin())
                                        <div class="mt-1">
                                            @if ($invoice->active_returns_count === 0)
                                                <a class="font-medium text-amber-800 underline"
                                                    href="{{ route('goods-receipts.edit', $invoice) }}">Edit barang masuk</a>
                                            @else
                                                <span class="text-xs text-gray-500">Terkunci: invoice sudah diretur</span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-gray-500">
                                    Belum ada invoice penerimaan pada cakupan toko Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $invoices->links() }}</div>
            </section>

            <section class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <h3 class="mb-4 text-lg font-semibold text-emerald-900">Surat jalan / transfer order</h3>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Nomor dokumen</th>
                            <th class="px-4 py-3 text-left">Tanggal</th>
                            <th class="px-4 py-3 text-left">Asal → tujuan</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Status</th>
                            <th class="px-4 py-3 text-left">Dokumen</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($transfers as $transfer)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $transfer->transfer_code }}</td>
                                <td class="px-4 py-3">{{ $transfer->transfer_date->format('d M Y') }}</td>
                                <td class="px-4 py-3">{{ $transfer->fromStore->name }} → {{ $transfer->toStore->name }}</td>
                                <td class="px-4 py-3">
                                    {{ $transfer->product->name }} ({{ number_format($transfer->total_pcs) }} PCS)
                                </td>
                                <td class="px-4 py-3">{{ ucfirst($transfer->status) }}</td>
                                <td class="px-4 py-3">
                                    <a class="font-medium text-emerald-800 underline"
                                        href="{{ route('stock-transfers.document', $transfer) }}">Lihat / cetak</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-5 text-center text-gray-500">
                                    Belum ada dokumen transfer pada cakupan toko Anda.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $transfers->links() }}</div>
            </section>

            <section class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <h3 class="mb-1 text-lg font-semibold text-emerald-900">Kartu stok & audit pergerakan</h3>
                <p class="mb-4 text-sm text-gray-600">Setiap jumlah masuk dan keluar disimpan dalam PCS, termasuk koreksi invoice dan retur.</p>
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Waktu</th>
                            <th class="px-4 py-3 text-left">Lokasi</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Referensi</th>
                            <th class="px-4 py-3 text-right">Masuk (PCS)</th>
                            <th class="px-4 py-3 text-right">Keluar (PCS)</th>
                            <th class="px-4 py-3 text-right">Saldo (PCS)</th>
                            <th class="px-4 py-3 text-left">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($stockCards as $card)
                            <tr>
                                <td class="px-4 py-3">{{ $card->created_at->format('d M Y H:i') }}</td>
                                <td class="px-4 py-3">{{ $card->store->name }}</td>
                                <td class="px-4 py-3">{{ $card->product->name }}</td>
                                <td class="px-4 py-3">{{ $card->reference_type }} / {{ $card->reference_code }}</td>
                                <td class="px-4 py-3 text-right text-emerald-800">{{ number_format($card->qty_in) }}</td>
                                <td class="px-4 py-3 text-right text-red-700">{{ number_format($card->qty_out) }}</td>
                                <td class="px-4 py-3 text-right font-semibold">{{ number_format($card->balance_pcs) }}</td>
                                <td class="px-4 py-3">{{ $card->description }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="px-4 py-5 text-center text-gray-500">Belum ada riwayat kartu stok.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $stockCards->links() }}</div>
            </section>
        </div>
    </div>
</x-app-layout>
