<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Rekap per Program
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'program', 'tahun' => $reportYear]) }}" class="rounded bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')
            @include('laporan.partials.print-header', ['title' => 'Laporan Rekap per Program'])

            @foreach ($data as $d)
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <div class="font-semibold text-lg mb-1 text-gray-800 dark:text-gray-100">{{ $d['program']->nama }}</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400 mb-4">Sasaran: {{ $d['program']->sasaran ?? '-' }}</div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                                <thead>
                                    <tr class="bg-gray-100 dark:bg-gray-700">
                                        <th class="border dark:border-gray-600 px-4 py-2">Triwulan</th>
                                        <th class="border dark:border-gray-600 px-4 py-2 text-right">Target</th>
                                        <th class="border dark:border-gray-600 px-4 py-2 text-right">Realisasi</th>
                                        <th class="border dark:border-gray-600 px-4 py-2 text-right">Capaian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <tr>
                                            <td class="border dark:border-gray-600 px-4 py-2 text-center">TW {{ $tw }}</td>
                                            <td class="border dark:border-gray-600 px-4 py-2 text-right">{{ number_format($d['rows'][$tw]['target'], 2, ',', '.') }}</td>
                                            <td class="border dark:border-gray-600 px-4 py-2 text-right">{{ number_format($d['rows'][$tw]['realisasi'], 2, ',', '.') }}</td>
                                            <td class="border dark:border-gray-600 px-4 py-2 text-right font-semibold">
                                                {{ $d['rows'][$tw]['capaian'] === null ? '-' : number_format($d['rows'][$tw]['capaian'], 2, ',', '.') . '%' }}
                                            </td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
