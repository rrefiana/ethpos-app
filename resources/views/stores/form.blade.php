<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ $store->exists ? 'Edit Lokasi' : 'Tambah Lokasi' }}</h2>
    </x-slot>
    <div class="py-8">
        <div class="mx-auto max-w-2xl sm:px-6 lg:px-8">
            <form method="POST" action="{{ $store->exists ? route('stores.update', $store) : route('stores.store') }}"
                class="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                @csrf
                @if ($store->exists) @method('PUT') @endif
                @if ($errors->any())
                    <div role="alert" class="rounded bg-red-50 p-4 text-red-800">
                        <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif
                <div>
                    <label for="name" class="block text-sm font-medium">Nama lokasi</label>
                    <input id="name" name="name" value="{{ old('name', $store->name) }}" required maxlength="255"
                        class="mt-1 w-full rounded border-gray-300">
                </div>
                <div>
                    <label for="type" class="block text-sm font-medium">Jenis lokasi</label>
                    <select id="type" name="type" required class="mt-1 w-full rounded border-gray-300">
                        <option value="warehouse" @selected(old('type', $store->type) === 'warehouse')>Gudang Utama</option>
                        <option value="branch" @selected(old('type', $store->type) === 'branch')>Toko Cabang</option>
                    </select>
                </div>
                <div>
                    <label for="address" class="block text-sm font-medium">Alamat</label>
                    <textarea id="address" name="address" rows="3" maxlength="2000"
                        class="mt-1 w-full rounded border-gray-300">{{ old('address', $store->address) }}</textarea>
                </div>
                <div class="flex gap-3">
                    <x-primary-button>{{ $store->exists ? 'Simpan perubahan' : 'Simpan lokasi' }}</x-primary-button>
                    <a href="{{ route('stores.index') }}" class="rounded border px-4 py-2 text-sm">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
