<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">Data Sub Kegiatan</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 rounded bg-green-100 dark:bg-green-900/60 px-4 py-3 text-green-800 dark:text-green-200">{{ session('success') }}</div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <form method="GET" action="{{ route('sub-kegiatan.index') }}" class="flex w-full gap-2 sm:max-w-xl">
                            <input type="search" name="q" value="{{ $q }}" placeholder="Cari kode, sub kegiatan, indikator, atau kegiatan..." aria-label="Cari sub kegiatan" class="min-w-0 flex-1 rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <button type="submit" class="rounded-lg bg-slate-800 px-4 py-2 text-white hover:bg-slate-700">Cari</button>
                            @if ($q !== '')
                                <a href="{{ route('sub-kegiatan.index') }}" class="inline-flex items-center rounded-lg border border-gray-300 px-3 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-200">Reset</a>
                            @endif
                        </form>
                        @if (auth()->user()->canManageData())
                            <a href="{{ route('sub-kegiatan.create') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 text-white hover:bg-blue-700">+ Tambah Data</a>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">No</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Kode</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Nama Sub Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Indikator</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-center">Satuan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-right">Target Tahunan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subKegiatans as $i => $sub)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $subKegiatans->firstItem() + $i }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $sub->kode ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $sub->nama }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $sub->kegiatan->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2">{{ $sub->indikator ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center">{{ $sub->satuan ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-right">{{ number_format((float) $sub->target_tahunan, 2, ',', '.') }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-center whitespace-nowrap">
                                            @if (auth()->user()->canManageData())
                                                <a href="{{ route('sub-kegiatan.edit', $sub) }}" class="text-blue-600 dark:text-blue-400 hover:underline">Ubah</a>
                                                <x-delete-confirmation :action="route('sub-kegiatan.destroy', $sub)" :name="$sub->nama" />
                                            @else
                                                <span class="text-gray-400">Lihat saja</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="border dark:border-gray-600 px-4 py-6 text-center text-gray-500 dark:border-gray-600 dark:text-gray-400">
                                            @if ($q !== '')
                                                <p>Tidak ada sub kegiatan yang cocok dengan pencarian.</p>
                                                <a href="{{ route('sub-kegiatan.index') }}" class="mt-2 inline-flex font-medium text-blue-700 underline dark:text-blue-300">Hapus pencarian</a>
                                            @elseif (!$hasKegiatans)
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Kegiatan perlu dibuat lebih dulu</h3>
                                                    <p class="mt-1">Setiap sub kegiatan harus terhubung ke kegiatan.</p>
                                                    <a href="{{ route('kegiatan.index') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg border border-blue-300 px-4 py-2 font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-800 dark:text-blue-300 dark:hover:bg-gray-700">Buka data kegiatan</a>
                                                </div>
                                            @else
                                                <div class="mx-auto max-w-lg">
                                                    <h3 class="font-semibold text-gray-800 dark:text-gray-100">Belum ada data sub kegiatan</h3>
                                                    <p class="mt-1">Tambahkan sub kegiatan untuk mulai mengisi target dan realisasi triwulan.</p>
                                                    @if (auth()->user()->canManageData())
                                                        <a href="{{ route('sub-kegiatan.create') }}" class="mt-3 inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 py-2 font-semibold text-white hover:bg-blue-700">Tambah sub kegiatan pertama</a>
                                                    @endif
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">{{ $subKegiatans->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
