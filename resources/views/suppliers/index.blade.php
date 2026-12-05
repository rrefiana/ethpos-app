<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-gray-800 leading-tight">Master Supplier</h2></x-slot>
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
                <a href="{{ route('suppliers.create') }}" class="rounded bg-emerald-800 px-4 py-2 font-semibold text-white">Tambah supplier</a>
            </div>
            <div class="overflow-x-auto rounded-lg bg-white p-5 shadow-sm">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-emerald-50"><tr>
                        <th class="px-4 py-3 text-left">Nama</th><th class="px-4 py-3 text-left">Telepon</th>
                        <th class="px-4 py-3 text-left">Alamat</th><th class="px-4 py-3 text-left">Invoice</th>
                        <th class="px-4 py-3 text-left">Aksi</th>
                    </tr></thead>
                    <tbody class="divide-y divide-gray-200">
                        @forelse ($suppliers as $supplier)
                            <tr>
                                <td class="px-4 py-3 font-medium">{{ $supplier->name }}</td>
                                <td class="px-4 py-3">{{ $supplier->phone ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $supplier->address ?: '—' }}</td>
                                <td class="px-4 py-3">{{ $supplier->purchases_count }}</td>
                                <td class="px-4 py-3">
                                    <a class="text-emerald-800 underline" href="{{ route('suppliers.edit', $supplier) }}">Edit</a>
                                    @if ($supplier->purchases_count === 0)
                                        <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="mt-1"
                                            onsubmit="return confirm('Hapus supplier ini?');">
                                            @csrf @method('DELETE')
                                            <button class="text-red-700 underline">Hapus</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-5 text-center text-gray-500">Belum ada supplier.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-4">{{ $suppliers->links() }}</div>
            </div>
        </div>
    </div>
</x-app-layout>
