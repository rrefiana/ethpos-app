<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Persetujuan Permintaan Mutasi') }}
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

            <div class="overflow-x-auto rounded-lg bg-white p-6 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50">
                        <tr>
                            <th class="px-4 py-3 text-left">Permintaan</th>
                            <th class="px-4 py-3 text-left">Pemohon</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Jumlah</th>
                            <th class="px-4 py-3 text-left">Catatan</th>
                            <th class="px-4 py-3 text-left">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($requests as $transfer)
                            <tr>
                                <td class="px-4 py-4">
                                    <div class="font-medium">{{ $transfer->transfer_code }}</div>
                                    <div class="text-sm text-gray-600">
                                        {{ $transfer->fromStore->name }} → {{ $transfer->toStore->name }}
                                    </div>
                                    <a class="text-sm font-medium text-emerald-800 underline"
                                        href="{{ route('stock-transfers.document', $transfer) }}">Lihat order transfer</a>
                                </td>
                                <td class="px-4 py-4">{{ $transfer->requester->name }}</td>
                                <td class="px-4 py-4">{{ $transfer->product->name }}</td>
                                <td class="px-4 py-4">
                                    {{ number_format($transfer->qty) }} {{ $transfer->productUnit->unit_code }}
                                    <div class="text-sm text-gray-600">{{ number_format($transfer->total_pcs) }} PCS</div>
                                </td>
                                <td class="px-4 py-4">{{ $transfer->request_notes ?: '—' }}</td>
                                <td class="px-4 py-4">
                                    <form method="POST" action="{{ route('stock-transfers.approve', $transfer) }}" class="mb-3 space-y-2">
                                        @csrf
                                        <input name="approval_notes" maxlength="2000" placeholder="Catatan persetujuan (opsional)"
                                            class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                                            Setujui & kirim
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('stock-transfers.reject', $transfer) }}" class="space-y-2">
                                        @csrf
                                        <input name="approval_notes" required minlength="3" maxlength="2000"
                                            placeholder="Alasan penolakan" class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-amber-700 px-3 py-2 text-sm font-semibold text-white">
                                            Tolak permintaan
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                    Tidak ada permintaan yang menunggu persetujuan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $requests->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
