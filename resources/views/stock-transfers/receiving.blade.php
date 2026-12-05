<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Mutasi & Penerimaan Barang') }}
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
                            <th class="px-4 py-3 text-left">Permintaan / Mutasi</th>
                            <th class="px-4 py-3 text-left">Asal</th>
                            <th class="px-4 py-3 text-left">Tujuan</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-left">Jumlah</th>
                            <th class="px-4 py-3 text-left">Status / Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($transfers as $transfer)
                            <tr>
                                <td class="px-4 py-4">
                                    <div class="font-medium">{{ $transfer->transfer_code }}</div>
                                    <div class="text-sm text-gray-600">{{ $transfer->transfer_date->format('d M Y') }}</div>
                                    <a class="text-sm font-medium text-emerald-800 underline"
                                        href="{{ route('stock-transfers.document', $transfer) }}">
                                        {{ in_array($transfer->status, ['shipped', 'received'], true) ? 'Lihat Surat Jalan' : 'Lihat Order Transfer' }}
                                    </a>
                                </td>
                                <td class="px-4 py-4">{{ $transfer->fromStore->name }}</td>
                                <td class="px-4 py-4">{{ $transfer->toStore->name }}</td>
                                <td class="px-4 py-4">{{ $transfer->product->name }}</td>
                                <td class="px-4 py-4">
                                    {{ number_format($transfer->qty) }} {{ $transfer->productUnit->unit_code }}
                                    <div class="text-sm text-gray-600">{{ number_format($transfer->total_pcs) }} PCS</div>
                                </td>
                                <td class="px-4 py-4">
                                    @if ($transfer->status === 'pending')
                                        <span class="font-semibold text-amber-700">Menunggu persetujuan manager</span>
                                    @elseif ($transfer->status === 'shipped')
                                        <span class="mb-2 inline-block font-semibold text-emerald-700">Disetujui / dalam perjalanan</span>
                                        @if (Auth::user()->isStoreStaff())
                                            <form method="POST" action="{{ route('stock-transfers.receive', $transfer) }}" class="space-y-2">
                                                @csrf
                                                <label class="block text-sm" for="received_pcs_{{ $transfer->id }}">
                                                    Jumlah diterima (PCS)
                                                </label>
                                                <input id="received_pcs_{{ $transfer->id }}" type="number" min="0"
                                                    max="2147483647" name="received_pcs" required
                                                    class="w-32 rounded border-gray-300 text-sm">
                                                <input type="text" name="receiving_notes" maxlength="2000"
                                                    placeholder="Catatan jika ada selisih"
                                                    class="block w-full rounded border-gray-300 text-sm">
                                                <button type="submit" class="rounded bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                                                    Terima Barang
                                                </button>
                                            </form>
                                        @else
                                            <p class="text-sm text-gray-600">Menunggu penerimaan fisik oleh staf cabang tujuan.</p>
                                        @endif
                                    @else
                                        <span class="font-semibold {{ $transfer->status === 'rejected' ? 'text-red-700' : 'text-emerald-700' }}">
                                            {{ $transfer->status === 'received' ? 'Diterima' : 'Ditolak' }}
                                        </span>
                                        @if ($transfer->received_pcs !== null)
                                            <div>{{ number_format($transfer->received_pcs) }} PCS diterima</div>
                                        @endif
                                        @if ($transfer->approval_notes)
                                            <div class="mt-1 text-sm text-gray-600">Approval: {{ $transfer->approval_notes }}</div>
                                        @endif
                                        @if ($transfer->receiving_notes)
                                            <div class="mt-1 text-sm text-gray-600">Penerimaan: {{ $transfer->receiving_notes }}</div>
                                        @endif
                                    @endif
                                    @if ($transfer->request_notes)
                                        <div class="mt-1 text-sm text-gray-600">Catatan permintaan: {{ $transfer->request_notes }}</div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-6 text-center text-gray-500">
                                    Belum ada permintaan atau mutasi untuk toko ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $transfers->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
