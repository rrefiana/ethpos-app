<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Persetujuan Stock Opname') }}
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
                            <th class="px-4 py-3 text-left">Cabang / Produk</th>
                            <th class="px-4 py-3 text-left">Pengaju</th>
                            <th class="px-4 py-3 text-left">Sistem</th>
                            <th class="px-4 py-3 text-left">Fisik / Selisih</th>
                            <th class="px-4 py-3 text-left">Catatan & keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($opnames as $opname)
                            <tr>
                                <td class="px-4 py-4">
                                    <div class="font-medium">{{ $opname->store->name }}</div>
                                    <div>{{ $opname->product->name }}</div>
                                </td>
                                <td class="px-4 py-4">{{ $opname->requester->name }}</td>
                                <td class="px-4 py-4">{{ number_format($opname->system_qty_pcs) }} PCS</td>
                                <td class="px-4 py-4">
                                    {{ number_format($opname->physical_qty_pcs) }} PCS
                                    <div class="{{ $opname->difference_pcs < 0 ? 'text-red-700' : 'text-amber-700' }}">
                                        Selisih {{ number_format($opname->difference_pcs) }} PCS
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <p class="mb-2 text-sm text-gray-600">{{ $opname->notes ?: '—' }}</p>
                                    <form method="POST" action="{{ route('stock-opnames.approve', $opname) }}" class="mb-3 space-y-2">
                                        @csrf
                                        <input name="review_notes" maxlength="2000" placeholder="Catatan persetujuan (opsional)"
                                            class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-emerald-700 px-3 py-2 text-sm font-semibold text-white">
                                            Setujui & sesuaikan stok
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('stock-opnames.reject', $opname) }}" class="space-y-2">
                                        @csrf
                                        <input name="review_notes" required minlength="3" maxlength="2000"
                                            placeholder="Alasan penolakan" class="w-full rounded border-gray-300 text-sm">
                                        <button class="rounded bg-amber-700 px-3 py-2 text-sm font-semibold text-white">
                                            Tolak hasil
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-6 text-center text-gray-500">
                                    Tidak ada stock opname yang menunggu persetujuan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $opnames->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
