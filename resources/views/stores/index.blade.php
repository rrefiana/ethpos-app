<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Gudang & Toko</h2></x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-6xl space-y-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div role="status" class="rounded bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="rounded bg-red-50 p-4 text-red-800">
                    <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            <div class="flex justify-end">
                <a href="{{ route('stores.create') }}" class="rounded bg-emerald-800 px-4 py-2 font-semibold text-white">Tambah lokasi</a>
            </div>
            <div class="overflow-x-auto rounded-lg bg-white p-5 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50"><tr>
                        <th class="px-4 py-3 text-left">Nama lokasi</th><th class="px-4 py-3 text-left">Jenis</th>
                        <th class="px-4 py-3 text-left">Alamat</th><th class="px-4 py-3 text-left">Akun</th>
                        <th class="px-4 py-3 text-left">Baris stok</th><th class="px-4 py-3 text-left">Aksi</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($stores as $store)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $store->name }}</td>
                                <td class="px-4 py-3">{{ $store->type === 'warehouse' ? 'Gudang Utama' : 'Toko Cabang' }}</td>
                                <td class="px-4 py-3">{{ $store->address ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $store->users_count }}</td>
                                <td class="px-4 py-3">{{ $store->stocks_count }}</td>
                                <td class="px-4 py-3">
                                    <a class="text-emerald-800 underline" href="{{ route('stores.edit', $store) }}">Edit</a>
                                    @if ($store->type !== 'warehouse' && $store->users_count === 0 && $store->stocks_count === 0)
                                        <form method="POST" action="{{ route('stores.destroy', $store) }}" class="mt-1"
                                            onsubmit="return confirm('Hapus lokasi ini?');">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 underline">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-5 text-center text-gray-500">Belum ada lokasi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $stores->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
