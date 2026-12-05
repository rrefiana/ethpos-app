<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Invoice {{ $purchase->invoice_number }} — {{ config('app.name') }}</title>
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
        <main class="mx-auto max-w-4xl px-4 py-8">
            <div class="no-print mb-4 flex justify-between">
                <a href="{{ route('reports.documents') }}" class="text-emerald-800 underline">Kembali ke laporan dokumen</a>
                <div class="flex gap-2">
                    @if (Auth::user()->isAdmin() && $canEdit)
                        <a href="{{ route('goods-receipts.edit', $purchase) }}"
                            class="rounded border border-emerald-800 px-4 py-2 font-semibold text-emerald-900">Edit invoice</a>
                    @endif
                    <button onclick="window.print()" class="rounded bg-emerald-800 px-4 py-2 font-semibold text-white">
                        Cetak invoice
                    </button>
                </div>
            </div>

            <article class="document rounded-lg border border-slate-200 bg-white p-8 shadow-sm">
                @if (session('status'))
                    <div class="no-print mb-4 rounded bg-emerald-50 p-3 text-emerald-900">{{ session('status') }}</div>
                @endif
                <header class="flex flex-wrap justify-between gap-6 border-b border-slate-300 pb-6">
                    <div>
                        <p class="text-sm font-semibold uppercase tracking-widest text-emerald-800">ETHPOS • Gudang Utama</p>
                        <h1 class="mt-2 text-3xl font-bold">Invoice Penerimaan</h1>
                        <p class="mt-2 text-slate-600">Nomor: <strong>{{ $purchase->invoice_number }}</strong></p>
                    </div>
                    <div class="text-sm">
                        <p><span class="text-slate-500">Tanggal:</span> {{ $purchase->purchase_date->format('d M Y') }}</p>
                        <p class="mt-1"><span class="text-slate-500">Lokasi:</span> {{ $purchase->store->name }}</p>
                        <p class="mt-1"><span class="text-slate-500">Dicatat oleh:</span> {{ $purchase->recorder->name }}</p>
                    </div>
                </header>

                <section class="grid gap-4 border-b border-slate-200 py-6 sm:grid-cols-2">
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Supplier</h2>
                        <p class="mt-1 font-semibold">{{ $purchase->supplier->name }}</p>
                        @if ($purchase->supplier->phone)
                            <p class="text-sm text-slate-600">{{ $purchase->supplier->phone }}</p>
                        @endif
                        @if ($purchase->supplier->address)
                            <p class="text-sm text-slate-600">{{ $purchase->supplier->address }}</p>
                        @endif
                    </div>
                    <div>
                        <h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tujuan penerimaan</h2>
                        <p class="mt-1 font-semibold">{{ $purchase->store->name }}</p>
                        <p class="text-sm text-slate-600">Barang diterima dari supplier ke Gudang Utama.</p>
                    </div>
                </section>

                <table class="my-6 w-full text-sm">
                    <thead>
                        <tr class="border-b border-slate-300 text-left">
                            <th class="py-3 pr-3">Produk</th>
                            <th class="py-3 px-3 text-right">Jumlah</th>
                            <th class="py-3 px-3 text-right">Konversi</th>
                            <th class="py-3 px-3 text-right">Harga/unit</th>
                            <th class="py-3 pl-3 text-right">Subtotal</th>
                            <th class="py-3 pl-3 text-right no-print">Retur</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($purchase->items as $item)
                            <tr class="border-b border-slate-100">
                                <td class="py-3 pr-3">
                                    <div class="font-medium">{{ $item->product->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->product->barcode ?: $item->product->code }}</div>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    {{ number_format($item->qty) }} {{ $item->productUnit->unit_code }}
                                </td>
                                <td class="py-3 px-3 text-right">{{ number_format($item->total_pcs) }} PCS</td>
                                <td class="py-3 px-3 text-right">Rp {{ number_format((float) $item->price, 2, ',', '.') }}</td>
                                <td class="py-3 pl-3 text-right">Rp {{ number_format((float) $item->subtotal, 2, ',', '.') }}</td>
                                <td class="py-3 pl-3 text-right no-print">
                                    @php($approvedPcs = $item->returns->where('status', 'approved')->sum('total_pcs_returned'))
                                    @php($reservedPcs = $item->returns->whereIn('status', ['pending', 'approved'])->sum('total_pcs_returned'))
                                    <div>Disetujui: {{ number_format($approvedPcs) }} / {{ number_format($item->total_pcs) }} PCS</div>
                                    @foreach ($item->returns as $purchaseReturn)
                                        <div class="mt-1 text-xs text-gray-600">
                                            {{ $purchaseReturn->status === 'pending' ? 'Menunggu persetujuan' : ($purchaseReturn->status === 'approved' ? 'Disetujui' : 'Ditolak') }}:
                                            {{ number_format($purchaseReturn->total_pcs_returned) }} PCS
                                            di {{ $purchaseReturn->store->name }}
                                            — {{ $purchaseReturn->reason }}
                                            @if ($purchaseReturn->review_notes)
                                                <span class="block">Catatan manager: {{ $purchaseReturn->review_notes }}</span>
                                            @endif
                                        </div>
                                    @endforeach
                                    @if (Auth::user()->isAdmin() && $reservedPcs < $item->total_pcs)
                                        <a class="text-amber-800 underline"
                                            href="{{ route('purchase-returns.create', [$purchase, $item]) }}">Ajukan retur</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="ml-auto max-w-xs border-t border-slate-300 pt-4 text-right">
                    <span class="text-slate-600">Total invoice</span>
                    <p class="text-2xl font-bold text-emerald-900">
                        Rp {{ number_format((float) $purchase->total_amount, 2, ',', '.') }}
                    </p>
                </div>

                @if ($purchase->revisions->isNotEmpty())
                    <section class="mt-8 border-t border-slate-200 pt-5">
                        <h2 class="font-semibold text-slate-900">Riwayat perubahan invoice</h2>
                        @foreach ($purchase->revisions as $revision)
                            <div class="mt-3 rounded bg-slate-50 p-3 text-sm">
                                <p><strong>{{ $revision->created_at->format('d M Y H:i') }}</strong> — {{ $revision->editor->name }}</p>
                                <p class="mt-1">Alasan: {{ $revision->edit_reason }}</p>
                            </div>
                        @endforeach
                    </section>
                @endif

                <footer class="mt-16 grid grid-cols-2 gap-10 text-center text-sm">
                    <div>
                        <p>Supplier</p>
                        <div class="mt-16 border-t border-slate-400 pt-2">{{ $purchase->supplier->name }}</div>
                    </div>
                    <div>
                        <p>Admin penerima</p>
                        <div class="mt-16 border-t border-slate-400 pt-2">{{ $purchase->recorder->name }}</div>
                    </div>
                </footer>
            </article>
        </main>
    </body>
</html>
