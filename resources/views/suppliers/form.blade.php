<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $supplier->exists ? 'Edit Supplier' : 'Tambah Supplier' }}</h2>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
            <form method="POST" action="{{ $supplier->exists ? route('suppliers.update', $supplier) : route('suppliers.store') }}"
                class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($supplier->exists) @method('PUT') @endif
                @if ($errors->any())
                    <div role="alert" class="rounded bg-red-50 p-4 text-red-800">
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <div>
                    <label for="name" class="block text-sm font-medium">Nama supplier</label>
                    <input id="name" name="name" value="{{ old('name', $supplier->name) }}" required maxlength="255"
                        class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label for="phone" class="block text-sm font-medium">Telepon</label>
                    <input id="phone" name="phone" value="{{ old('phone', $supplier->phone) }}" maxlength="50"
                        class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label for="address" class="block text-sm font-medium">Alamat</label>
                    <textarea id="address" name="address" rows="3" maxlength="2000"
                        class="mt-1 w-full rounded border-gray-300">{{ old('address', $supplier->address) }}</textarea>
                </div>
                <div class="flex gap-3">
                    <x-primary-button>{{ $supplier->exists ? 'Simpan perubahan' : 'Simpan supplier' }}</x-primary-button>
                    <a href="{{ route('suppliers.index') }}" class="rounded border px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
