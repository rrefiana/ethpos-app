<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ Auth::user()->isManager() ? __('Dashboard Manager') : __('Ringkasan Operasional Inventaris') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="mb-6 rounded-lg bg-white p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900">
                    Selamat datang, {{ Auth::user()->name }}
                </h3>
                <p class="mt-1 text-sm text-gray-600">
                    Peran:
                    {{ Auth::user()->isAdmin() ? 'Admin pusat' : (Auth::user()->isManager() ? 'Manager' : 'Staf toko') }}
                    <span class="mx-1">|</span>
                    Lokasi:
                    {{ Auth::user()->isAdmin() ? 'Akses seluruh toko' : (Auth::user()->store?->name ?? 'Pusat / lintas toko') }}
                </p>
            </div>

            <div class="grid gap-4 md:grid-cols-2">
                <a href="{{ route('stock-transfers.receiving') }}"
                    class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                    <h3 class="font-semibold text-gray-900">Penerimaan mutasi</h3>
                    <p class="mt-2 text-sm text-gray-600">
                        Lihat permintaan, cocokkan barang kiriman, dan catat penerimaan aktual.
                    </p>
                </a>

                @if (Auth::user()->isStoreStaff())
                    <a href="{{ route('products.index') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Lihat stok toko</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Periksa saldo barang di {{ Auth::user()->store?->name }} dalam satuan PCS.
                        </p>
                    </a>
                    <a href="{{ route('stock-transfers.request.create') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Ajukan permintaan stok</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Minta pasokan dari Gudang Utama. Stok belum berubah sampai manager menyetujui.
                        </p>
                    </a>
                    <a href="{{ route('stock-opnames.create') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Stock opname</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Catat hitung fisik dan ajukan selisih untuk ditinjau manager.
                        </p>
                    </a>
                @endif

                @if (Auth::user()->isAdmin())
                    <a href="{{ route('suppliers.index') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Master supplier</h3>
                        <p class="mt-2 text-sm text-gray-600">Kelola data kontak supplier untuk pencatatan pembelian dan retur.</p>
                    </a>
                    <a href="{{ route('stores.index') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Master Gudang & Toko</h3>
                        <p class="mt-2 text-sm text-gray-600">Kelola Gudang Utama dan cabang toko.</p>
                    </a>
                    <a href="{{ route('products.index') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Kelola produk & pantau stok</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Kelola master produk dan lihat akumulasi saldo Gudang Utama serta cabang.
                        </p>
                    </a>
                    <a href="{{ route('goods-receipts.create') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Penerimaan supplier - Gudang Utama</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Admin mencatat barang dari supplier ke gudang utama sebelum didistribusikan ke cabang.
                        </p>
                    </a>
                @endif

                @if (Auth::user()->isAdmin() || Auth::user()->isManager())
                    <a href="{{ route('reports.documents') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Laporan dokumen & invoice</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Audit invoice supplier dan surat jalan / transfer order sesuai cakupan toko Anda.
                        </p>
                    </a>
                @endif
                @if (Auth::user()->isManager())
                    <a href="{{ route('purchase-returns.approvals') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Approval retur pembelian</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Tinjau pengajuan admin sebelum stok Gudang Utama dikurangi untuk retur ke supplier.
                        </p>
                    </a>
                    <a href="{{ route('stock-transfers.approvals') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Persetujuan mutasi</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Tinjau permintaan cabang sebelum stok gudang dikurangi dan dikirim.
                        </p>
                    </a>
                    <a href="{{ route('products.index') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Master produk</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Lihat daftar produk dan konversi satuan dasarnya.
                        </p>
                    </a>
                    <a href="{{ route('stock-opnames.approvals') }}"
                        class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm transition hover:border-emerald-400">
                        <h3 class="font-semibold text-gray-900">Persetujuan stock opname</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            Tinjau hasil hitung cabang sebelum saldo persediaan disesuaikan.
                        </p>
                    </a>
                @endif
            </div>

            <div class="mt-6 rounded-lg border border-blue-100 bg-blue-50 p-4 text-sm text-blue-900">
                Semua jumlah persediaan dan pergerakan stok dicatat dalam satuan dasar PCS.
                Mutasi dengan selisih penerimaan wajib disertai catatan.
            </div>
                </div>
        </div>
    </div>
</x-app-layout>
