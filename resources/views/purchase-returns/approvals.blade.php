<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Approval Retur Pembelian') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

            <div class="mb-4 rounded border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                Jika disetujui, sistem otomatis mengurangi stok di lokasi yang dipilih admin dan mencatat pergerakannya pada kartu stok.
            </div>

            <div class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Invoice / Supplier</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Pengaju</th>
                            <th class="px-4 py-3 text-left">Jumlah</th>
                            <th class="px-4 py-3 text-left">Alasan & keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($returns as $purchaseReturn)
                            <tr>
                                <td class="px-4 py-4">
                                    @if (Auth::user()->store_id === null || Auth::user()->store_id === $purchaseReturn->purchase->store_id)
                                        <a class="font-medium text-emerald-800 underline"
                                            href="{{ route('goods-receipts.show', $purchaseReturn->purchase) }}">
                                            {{ $purchaseReturn->purchase->invoice_number }}
                                        </a>
                                    @else
                                        <div class="font-medium">{{ $purchaseReturn->purchase->invoice_number }}</div>
                                    @endif
                                    <div>{{ $purchaseReturn->purchase->supplier->name }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="font-medium">{{ $purchaseReturn->product->name }}</div>
                                    <div class="text-sm text-gray-600">Lokasi retur: {{ $purchaseReturn->store->name }}</div>
                                </td>
                                <td class="px-4 py-4">{{ $purchaseReturn->requester->name }}</td>
                                <td class="px-4 py-4">
                                    {{ number_format($purchaseReturn->total_pcs_returned) }} PCS
                                </td>
                                <td class="px-4 py-4">
                                    <p class="mb-2 text-sm text-gray-700">{{ $purchaseReturn->reason }}</p>
                                    <form method="POST"
                                        action="{{ route('purchase-returns.approve', $purchaseReturn) }}"
                                        class="mb-3 space-y-2">
                                        @csrf
                                        <input name="review_notes" maxlength="2000"
                                            placeholder="Catatan persetujuan (opsional)"
                                            class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                                            Setujui & kurangi stok
                                        </button>
                                    </form>
                                    <form method="POST"
                                        action="{{ route('purchase-returns.reject', $purchaseReturn) }}"
                                        class="space-y-2">
                                        @csrf
                                        <input name="review_notes" required minlength="3" maxlength="2000"
                                            placeholder="Alasan penolakan"
                                            class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-amber-700 px-3 py-2 text-sm font-semibold text-white">
                                            Tolak pengajuan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                    Tidak ada pengajuan retur yang menunggu persetujuan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $returns->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
