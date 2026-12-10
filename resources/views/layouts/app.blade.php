<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>SIREMON | Kabupaten Banjar</title>
        <link rel="icon" type="image/jpeg" href="{{ asset('images/banjar.jpg') }}">

        <!-- Mencegah kedip terang saat tema gelap aktif -->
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
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100 dark:bg-gray-900">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="page-heading bg-white dark:bg-gray-800 shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="page-shell">
                {{ $slot }}
            </main>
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
