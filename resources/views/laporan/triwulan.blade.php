<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Capaian per Triwulan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'triwulan', 'tahun' => $reportYear]) }}" class="rounded bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')
            @include('laporan.partials.print-header', ['title' => 'Laporan Capaian per Triwulan'])

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="min-w-full border dark:border-gray-700 text-sm text-gray-700 dark:text-gray-300">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-4 py-2 text-left">Subkegiatan</th>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-4 py-2 text-center" colspan="3">TW {{ $tw }}</th>
                                    @endfor
                                </tr>
                                <tr class="bg-gray-50 dark:bg-gray-700/60">
                                    <th class="border dark:border-gray-600 px-4 py-2"></th>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Target</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Realisasi</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Capaian</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subs as $s)
                                    <tr>
                                        <td class="border dark:border-gray-600 px-4 py-2">
                                            <div class="font-medium text-gray-800 dark:text-gray-100">{{ $s->nama }}</div>
                                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $s->kegiatan->program->nama ?? '' }} ({{ $s->satuan ?? '-' }})</div>
                                        </td>
                                        @for ($tw = 1; $tw <= 4; $tw++)
                                            @php
                                                $t = $s->targetTriwulan($tw);
                                                $r = $s->realisasiTriwulans->firstWhere('triwulan', $tw);
                                                $c = $s->capaian($tw);
                                            @endphp
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ $t === null ? '-' : number_format($t, 2, ',', '.') }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ $r?->reported_at ? number_format((float) $r->realisasi, 2, ',', '.') : '-' }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right font-semibold">{{ $t === null ? 'Tidak ada target' : ($c === null ? '-' : number_format($c, 2, ',', '.') . '%') }}</td>
                                        @endfor
                                    </tr>
                                @empty
                                    <tr><td colspan="13" class="border dark:border-gray-600 px-4 py-4 text-center text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
