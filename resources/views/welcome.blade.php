<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'ETHPOS') }} — Inventory & Warehouse</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-950 text-white antialiased">
        <main class="relative isolate flex min-h-screen items-center overflow-hidden">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-emerald-950 via-slate-950 to-slate-900"></div>
            <div class="absolute -right-32 -top-32 -z-10 h-96 w-96 rounded-full bg-amber-400/10 blur-3xl"></div>

            <div class="mx-auto grid w-full max-w-7xl gap-12 px-6 py-20 lg:grid-cols-2 lg:items-center lg:px-8">
                <section>
                    <p class="mb-5 inline-flex rounded-full border border-amber-400/40 bg-amber-400/10 px-4 py-2 text-sm font-medium text-amber-200">
                        Purchasing & Inventory Management System
                    </p>
                    <h1 class="text-5xl font-bold tracking-tight sm:text-6xl">
                        <span class="text-emerald-300">ETHPOS</span>
                        <span class="mt-2 block text-white">Inventory, terkendali.</span>
                    </h1>
                    <p class="mt-6 max-w-xl text-lg leading-8 text-slate-300">
                        Kendalikan stok Gudang Utama dan cabang melalui penerimaan barang, persetujuan mutasi,
                        pencatatan kartu stok, serta stock opname yang dapat diaudit.
                    </p>
                    <div class="mt-9 flex flex-wrap gap-4">
                        @auth
                            <a href="{{ route('dashboard') }}"
                                class="rounded-md bg-emerald-700 px-5 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                                Buka Dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}"
                                class="rounded-md bg-emerald-700 px-5 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-600">
                                Masuk ke ETHPOS
                            </a>
                        @endauth
                    </div>
                </section>

                <section class="grid gap-4 sm:grid-cols-2" aria-label="Fitur inventaris ETHPOS">
                    <article class="rounded-xl border border-emerald-800 bg-emerald-950/60 p-6">
                        <div class="text-sm font-semibold uppercase tracking-wide text-amber-300">Inbound</div>
                        <h2 class="mt-3 text-xl font-semibold">Penerimaan supplier</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Catat invoice dan tambahkan barang ke saldo Gudang Utama.</p>
                    </article>
                    <article class="rounded-xl border border-amber-700/60 bg-slate-900/80 p-6">
                        <div class="text-sm font-semibold uppercase tracking-wide text-amber-300">Approval</div>
                        <h2 class="mt-3 text-xl font-semibold">Mutasi terkendali</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Permintaan cabang menunggu keputusan manager sebelum stok dikirim.</p>
                    </article>
                    <article class="rounded-xl border border-amber-700/60 bg-slate-900/80 p-6">
                        <div class="text-sm font-semibold uppercase tracking-wide text-amber-300">Audit</div>
                        <h2 class="mt-3 text-xl font-semibold">Stock opname</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Selisih fisik tercatat dan baru mengubah saldo setelah disetujui.</p>
                    </article>
                    <article class="rounded-xl border border-emerald-800 bg-emerald-950/60 p-6">
                        <div class="text-sm font-semibold uppercase tracking-wide text-amber-300">Traceability</div>
                        <h2 class="mt-3 text-xl font-semibold">Kartu stok</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-300">Lacak setiap barang masuk, keluar, dan penyesuaian dalam PCS.</p>
                    </article>
                </section>
            </div>
        </main>
    </body>
</html>
