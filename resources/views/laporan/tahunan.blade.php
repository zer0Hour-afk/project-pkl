<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Target vs Realisasi Tahunan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'tahunan', 'tahun' => $reportYear]) }}" class="rounded bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')
            @include('laporan.partials.print-header', ['title' => 'Laporan Target vs Realisasi Tahunan'])

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Subkegiatan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-right">Target Tahunan</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-right">Realisasi tahunan (triwulan terakhir dilaporkan)</th>
                                    <th class="border dark:border-gray-600 px-4 py-2 text-right">Capaian Tahunan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $d)
                                    <tr>
                                        <td class="border dark:border-gray-600 px-4 py-2">
                                            <div class="font-medium text-gray-800 dark:text-gray-100">{{ $d['sub']->nama }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $d['sub']->kegiatan->program->nama ?? '' }} ({{ $d['sub']->satuan ?? '-' }})</div>
                                        </td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-right">{{ $d['sub']->targetTahunan() === null ? '-' : number_format($d['sub']->targetTahunan(), 2, ',', '.') }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-right">{{ $d['total_realisasi'] === null ? 'Belum ada data' : number_format($d['total_realisasi'], 2, ',', '.') }}</td>
                                        <td class="border dark:border-gray-600 px-4 py-2 text-right font-semibold">{{ $d['sub']->targetTahunan() === null ? 'Tidak ada target' : ($d['capaian'] === null ? '-' : number_format($d['capaian'], 2, ',', '.') . '%') }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="border dark:border-gray-600 px-4 py-4 text-center text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
