<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">Data Kegiatan</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded bg-green-100 dark:bg-green-900/60 px-4 py-3 text-green-800 dark:text-green-200">{{ session('success') }}</div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <form method="GET" action="{{ route('kegiatan.index') }}" class="flex w-full gap-2 sm:max-w-xl">
                            <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode, kegiatan, sasaran, atau program..." aria-label="Cari kegiatan" class="min-w-0 flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">Cari</button>
                            @if ($q !== '')
                                <a href="{{ route('kegiatan.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-200">Reset</a>
                            @endif
                        </form>
                        @if (auth()->user()->canManageData())
                            <a href="{{ route('kegiatan.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">+ Tambah Data</a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">No</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Kode</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Nama Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Program</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($kegiatans as $i => $kegiatan)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $kegiatans->firstItem() + $i }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $kegiatan->kode ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $kegiatan->nama }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $kegiatan->program->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                            @if (auth()->user()->canManageData())
                                                <a href="{{ route('kegiatan.edit', $kegiatan) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Ubah</a>
                                                <x-delete-confirmation :action="route('kegiatan.destroy', $kegiatan)" :name="$kegiatan->nama" />
                                            @else
                                                <span class="text-gray-400">Lihat saja</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="border dark:border-gray-600 px-4 py-6 text-center text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                            @if ($q !== '')
                                                <p>Tidak ada kegiatan yang cocok dengan pencarian.</p>
                                                <a href="{{ route('kegiatan.index') }}" class="mt-2 inline-flex font-medium text-blue-700 underline dark:text-blue-300">Hapus pencarian</a>
                                            @elseif (!$hasPrograms)
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Program perlu dibuat lebih dulu</h3>
                                                    <p class="mt-1">Setiap kegiatan harus terhubung ke program.</p>
                                                    <a href="{{ route('program.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-blue-300 px-4 py-2 font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-gray-700">Buka data program</a>
                                                </div>
                                            @else
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Belum ada data kegiatan</h3>
                                                    <p class="mt-1">Tambahkan kegiatan dan pilih program induknya.</p>
                                                    @if (auth()->user()->canManageData())
                                                        <a href="{{ route('kegiatan.create') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Tambah kegiatan pertama</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $kegiatans->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
