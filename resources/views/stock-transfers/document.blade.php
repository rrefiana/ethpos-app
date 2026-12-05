<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Transfer {{ $stockTransfer->transfer_code }} — {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
            @media print {
                .no-print { display: none !important; }
                body { background: white !important; }
                main { max-width: none !important; padding: 0 !important; }
                .document { border: 0 !important; box-shadow: none !important; }
            }
        </style>
    </head>
    <body class="bg-slate-100 text-slate-900">
        @php
            $isShipped = in_array($stockTransfer->status, ['shipped', 'received'], true);
        @endphp

        <main class="mx-auto max-w-4xl px-4 py-8">
            <div class="no-print mb-4 flex justify-between">
                <a href="{{ route('stock-transfers.receiving') }}" class="text-emerald-800 underline">Kembali ke mutasi</a>
                <button onclick="window.print()" class="rounded bg-emerald-800 px-4 py-2 font-semibold text-white">
                    Cetak dokumen
                </button>
            </div>

            <article class="document rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
                <header class="flex flex-wrap justify-between gap-6 border-b border-slate-300 pb-6">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-widest text-emerald-800">ETHPOS • Logistik</p>
                        <h1 class="mt-2 text-3xl font-bold">
                            {{ $isShipped ? 'Surat Jalan / Transfer Order' : 'Order Permintaan Transfer' }}
                        </h1>
                        <p class="mt-2 text-slate-600">
                            Nomor dokumen: <strong>{{ $stockTransfer->transfer_code }}</strong>
                        </p>
                    </div>
                    <div class="text-sm">
                        <p><span class="text-slate-500">Tanggal permintaan:</span> {{ $stockTransfer->transfer_date->format('d M Y') }}</p>
                        <p class="mt-1"><span class="text-slate-500">Status:</span> {{ ucfirst($stockTransfer->status) }}</p>
                        @if ($stockTransfer->approved_at)
                            <p class="mt-1"><span class="text-slate-500">Tanggal disetujui/kirim:</span> {{ $stockTransfer->approved_at->format('d M Y H:i') }}</p>
                        @endif
                    </div>
                </header>

                <section class="grid gap-6 border-b border-slate-200 py-6 sm:grid-cols-2">
                    <div class="rounded bg-slate-50 p-4">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dikirim dari</h2>
                        <p class="mt-2 text-lg font-semibold">{{ $stockTransfer->fromStore->name }}</p>
                    </div>
                    <div class="rounded bg-emerald-50 p-4">
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-emerald-700">Dikirim ke</h2>
                        <p class="mt-2 text-lg font-semibold">{{ $stockTransfer->toStore->name }}</p>
                    </div>
                </section>

                <table class="my-6 w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-300 text-left">
                            <th class="py-3 pr-3">Produk</th>
                            <th class="py-3 px-3 text-right">Jumlah diminta</th>
                            <th class="py-3 pl-3 text-right">Jumlah transfer</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="border-b border-slate-100">
                            <td class="py-3 pr-3">
                                <div class="font-medium">{{ $stockTransfer->product->name }}</div>
                                <div class="text-xs text-slate-500">{{ $stockTransfer->product->barcode ?: $stockTransfer->product->code }}</div>
                            </td>
                            <td class="py-3 px-3 text-right">
                                {{ number_format($stockTransfer->qty) }} {{ $stockTransfer->productUnit->unit_code }}
                            </td>
                            <td class="py-3 pl-3 text-right font-semibold">{{ number_format($stockTransfer->total_pcs) }} PCS</td>
                        </tr>
                    </tbody>
                </table>

                @if ($stockTransfer->request_notes || $stockTransfer->approval_notes || $stockTransfer->receiving_notes)
                    <section class="space-y-2 border-t border-slate-200 pt-4 text-sm">
                        @if ($stockTransfer->request_notes)
                            <p><strong>Catatan permintaan:</strong> {{ $stockTransfer->request_notes }}</p>
                        @endif
                        @if ($stockTransfer->approval_notes)
                            <p><strong>Catatan approval:</strong> {{ $stockTransfer->approval_notes }}</p>
                        @endif
                        @if ($stockTransfer->receiving_notes)
                            <p><strong>Catatan penerimaan:</strong> {{ $stockTransfer->receiving_notes }}</p>
                        @endif
                    </section>
                @endif

                @if ($stockTransfer->status === 'received')
                    <section class="mt-5 rounded bg-amber-50 p-4">
                        <h2 class="font-semibold text-amber-900">Konfirmasi penerimaan cabang</h2>
                        <p class="mt-1 text-sm">
                            Diterima: <strong>{{ number_format($stockTransfer->received_pcs) }} PCS</strong>
                            @if ($stockTransfer->received_at)
                                pada {{ $stockTransfer->received_at->format('d M Y H:i') }}
                            @endif
                            @if ($stockTransfer->receiver)
                                oleh {{ $stockTransfer->receiver->name }}
                            @endif
                        </p>
                    </section>
                @endif

                <footer class="mt-16 grid grid-cols-3 gap-6 text-center text-sm">
                    <div>
                        <p>Pemohon</p>
                        <div class="mt-16 border-t border-slate-400 pt-2">{{ $stockTransfer->requester->name }}</div>
                    </div>
                    <div>
                        <p>Disetujui oleh</p>
                        <div class="mt-16 border-t border-slate-400 pt-2">{{ $stockTransfer->approver?->name ?? 'Belum disetujui' }}</div>
                    </div>
                    <div>
                        <p>Diterima oleh</p>
                        <div class="mt-16 border-t border-slate-400 pt-2">{{ $stockTransfer->receiver?->name ?? 'Belum diterima' }}</div>
                    </div>
                </footer>
            </article>
        </main>
    </body>
</html>
