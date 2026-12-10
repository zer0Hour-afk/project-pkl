<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#12345a">
        <title>SIREMON | Kabupaten Banjar</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('images/banjar.jpg') }}">
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <div class="relative isolate min-h-screen overflow-hidden">
            <div class="absolute inset-x-0 top-0 -z-10 h-[34rem] bg-gradient-to-br from-[#102f55] via-[#164c7d] to-[#147b78]"></div>
            <div class="absolute -right-20 top-24 -z-10 h-72 w-72 rounded-full bg-emerald-300/20 blur-3xl"></div>

            <header class="mx-auto flex w-full max-w-7xl items-center justify-between px-5 py-5 sm:px-8 lg:px-10">
                <a href="/" class="flex min-w-0 items-center gap-3 text-white">
                    <img src="{{ asset('images/banjar.jpg') }}" alt="Lambang Kabupaten Banjar" class="h-12 w-12 shrink-0 rounded-xl bg-white p-1 object-contain shadow-lg">
                    <span class="min-w-0">
                        <span class="block truncate text-sm font-extrabold tracking-wide sm:text-base">SIREMON</span>
                        <span class="block text-xs text-blue-100">Kabupaten Banjar</span>
                    </span>
                </a>

                <nav class="flex shrink-0 items-center gap-2 sm:gap-3">
                    @if (Route::has('login'))
                        @auth
                            <a href="{{ url('/dashboard') }}" class="rounded-full bg-white px-4 py-2.5 text-sm font-semibold text-[#12345a] shadow-lg transition hover:-translate-y-0.5 hover:bg-blue-50 sm:px-5">
                                Buka dashboard
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="rounded-full border border-white/30 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-white/10 sm:px-5">
                                Masuk
                            </a>
                        @endauth
                    @endif
                </nav>
            </header>

            <main class="mx-auto grid w-full max-w-7xl items-center gap-12 px-5 pb-16 pt-12 sm:px-8 sm:pt-16 lg:grid-cols-[1.15fr_0.85fr] lg:px-10 lg:pb-24 lg:pt-20">
                <section class="max-w-3xl text-white">
                    <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3.5 py-2 text-xs font-semibold tracking-wide text-emerald-50 backdrop-blur sm:text-sm">
                        <span class="h-2 w-2 rounded-full bg-amber-300"></span>
                        Sistem Informasi Rekapitulasi dan Monitoring
                    </span>
                    <h1 class="mt-6 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">
                        Pantau kinerja.<br class="hidden sm:block">
                        <span class="text-emerald-200">Dorong kemajuan Banjar.</span>
                    </h1>
                    <p class="mt-6 max-w-2xl text-base leading-7 text-blue-100 sm:text-lg sm:leading-8">
                        SIREMON membantu memantau tujuan, program, kegiatan, dan capaian triwulanan dalam satu sistem yang mudah diakses.
                    </p>
                    <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:items-center">
                        @auth
                            <a href="{{ url('/dashboard') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-amber-300 px-6 py-3 text-sm font-bold text-[#172033] shadow-xl transition hover:-translate-y-0.5 hover:bg-amber-200">
                                Lihat dashboard
                                <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="inline-flex min-h-12 items-center justify-center rounded-full bg-amber-300 px-6 py-3 text-sm font-bold text-[#172033] shadow-xl transition hover:-translate-y-0.5 hover:bg-amber-200">
                                Masuk ke sistem
                                <span class="ml-2" aria-hidden="true">→</span>
                            </a>
                        @endauth
                        <span class="text-sm text-blue-100">Informasi kinerja yang lebih terarah dan transparan</span>
                    </div>
                </section>

                <aside class="mx-auto w-full max-w-md lg:ml-auto">
                    <div class="rounded-[2rem] border border-white/60 bg-white/95 p-6 shadow-2xl shadow-slate-950/20 backdrop-blur sm:p-8">
                        <div class="flex items-center gap-4 border-b border-slate-100 pb-6">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl bg-slate-50 p-2 ring-1 ring-slate-100">
                                <img src="{{ asset('images/banjar.jpg') }}" alt="Lambang Kabupaten Banjar" class="h-full w-full object-contain">
                            </div>
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.16em] text-emerald-700">Kabupaten</p>
                                <h2 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900">Banjar</h2>
                                <p class="mt-1 text-sm text-slate-500">Kalimantan Selatan</p>
                            </div>
                        </div>

                        <div class="pt-6">
                            <h3 class="text-lg font-bold text-slate-900">Pantau dalam satu tempat</h3>
                            <p class="mt-2 text-sm leading-6 text-slate-600">Kelola data perencanaan dan lihat ringkasan progres dengan lebih praktis.</p>
                            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div class="rounded-2xl bg-blue-50 p-4">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 text-lg text-blue-800" aria-hidden="true">⌁</span>
                                    <p class="mt-3 text-sm font-bold text-slate-800">Data terstruktur</p>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">Tujuan hingga sub kegiatan</p>
                                </div>
                                <div class="rounded-2xl bg-emerald-50 p-4">
                                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 text-lg text-emerald-800" aria-hidden="true">↗</span>
                                    <p class="mt-3 text-sm font-bold text-slate-800">Capaian terpantau</p>
                                    <p class="mt-1 text-xs leading-5 text-slate-500">Ringkasan per triwulan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    <p class="mt-5 text-center text-xs text-blue-100/80">Sistem Informasi Rekapitulasi dan Monitoring Kabupaten Banjar</p>
                </aside>
            </main>
        </div>
    </body>
</html>
