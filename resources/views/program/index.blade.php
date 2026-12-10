<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">Data Program</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded bg-green-100 dark:bg-green-900/60 px-4 py-3 text-green-800 dark:text-green-200">{{ session('success') }}</div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <form method="GET" action="{{ route('program.index') }}" class="flex w-full gap-2 sm:max-w-xl">
                            <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode, program, sasaran, atau tujuan..." aria-label="Cari program" class="min-w-0 flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">Cari</button>
                            @if ($q !== '')
                                <a href="{{ route('program.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-200">Reset</a>
                            @endif
                        </form>
                        @if (auth()->user()->canManageData())
                            <a href="{{ route('program.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">+ Tambah Data</a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">No</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Kode</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Nama Program</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Tujuan / Sasaran Strategis</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($programs as $i => $program)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $programs->firstItem() + $i }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $program->kode ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $program->nama }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $program->tujuan->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                            @if (auth()->user()->canManageData())
                                                <a href="{{ route('program.edit', $program) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Ubah</a>
                                                <x-delete-confirmation :action="route('program.destroy', $program)" :name="$program->nama" />
                                            @else
                                                <span class="text-gray-400">Lihat saja</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border dark:border-gray-600 px-4 py-6 text-center text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                            @if ($q !== '')
                                                <p>Tidak ada program yang cocok dengan pencarian.</p>
                                                <a href="{{ route('program.index') }}" class="mt-2 inline-flex font-medium text-blue-700 underline dark:text-blue-300">Hapus pencarian</a>
                                            @elseif (!$hasTujuans)
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Tujuan perlu dibuat lebih dulu</h3>
                                                    <p class="mt-1">Setiap program harus terhubung ke tujuan.</p>
                                                    <a href="{{ route('tujuan.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-blue-300 px-4 py-2 font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-gray-700">Buka data tujuan</a>
                                                </div>
                                            @else
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Belum ada data program</h3>
                                                    <p class="mt-1">Tambahkan program dan hubungkan dengan tujuan yang sesuai.</p>
                                                    @if (auth()->user()->canManageData())
                                                        <a href="{{ route('program.create') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Tambah program pertama</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $programs->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
