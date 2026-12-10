<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SIREMON | Kabupaten Banjar</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('images/banjar.jpg') }}">

        <script>
            (function () {
                const theme = localStorage.getItem('theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            })();
        </script>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="guest-shell min-h-screen flex flex-col justify-center items-center px-4 py-10 sm:px-6 sm:py-12 bg-gray-100 dark:bg-gray-900">
            <button type="button" onclick="toggleTheme()" aria-label="Ganti tema terang atau gelap" title="Mode gelap / terang"
                    class="absolute top-4 right-4 inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-300 hover:text-gray-500 dark:hover:text-gray-100 hover:bg-gray-200 dark:hover:bg-gray-700 focus:outline-none transition duration-150 ease-in-out">
                <svg class="icon-moon h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                </svg>
                <svg class="icon-sun h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.7-.7M6.34 6.34l-.7-.7m12.02 0l-.7.7M6.34 17.66l-.7.7M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
            </button>

            <div class="guest-brand">
                <a href="/">
                    <x-application-logo class="h-24 w-24 rounded-2xl object-contain shadow-sm" />
                </a>
                <p class="mt-4 text-center text-sm font-semibold tracking-wide text-slate-600 dark:text-slate-300">SIREMON <span class="font-normal text-slate-500 dark:text-slate-400">· Kabupaten Banjar</span></p>
            </div>

            <div class="guest-card mt-6 w-full max-w-md rounded-2xl border border-slate-200 bg-white px-6 py-6 shadow-xl shadow-slate-900/5 dark:border-slate-700 dark:bg-gray-800 sm:px-8 sm:py-8">
                {{ $slot }}
            </div>
        </div>

        <script>
            function toggleTheme() {
                const el = document.documentElement;
                const dark = el.classList.toggle('dark');
                localStorage.setItem('theme', dark ? 'dark' : 'light');
                syncThemeIcon();
            }
            function syncThemeIcon() {
                const dark = document.documentElement.classList.contains('dark');
                document.querySelectorAll('.icon-moon').forEach(e => e.classList.toggle('hidden', dark));
                document.querySelectorAll('.icon-sun').forEach(e => e.classList.toggle('hidden', !dark));
            }
            document.addEventListener('DOMContentLoaded', syncThemeIcon);
        </script>
    </body>
</html>
