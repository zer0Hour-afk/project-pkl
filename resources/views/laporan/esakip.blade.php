<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Bahan E-SAKIP Triwulanan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-full mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'esakip', 'tahun' => $reportYear]) }}" class="rounded bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')
            @include('laporan.partials.print-header', ['title' => 'Laporan Bahan E-SAKIP Triwulanan'])

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                        <table class="border dark:border-gray-700 text-xs text-gray-700 dark:text-gray-300" style="min-width: 1600px; width: 100%;">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">No</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Tujuan / Sasaran Strategis</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Program</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Sub Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Sasaran</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Indikator</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Satuan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Target Tahunan</th>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-2 py-2 text-center" colspan="3">TW {{ $tw }}</th>
                                    @endfor
                                </tr>
                                <tr class="bg-gray-50 dark:bg-gray-700/60">
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Target</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Realisasi</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Capaian</th>
                                    @endfor
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($subs as $i => $s)
                                    <tr>
                                        <td class="border dark:border-gray-600 px-2 py-2 text-center">{{ $i + 1 }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->kegiatan->program->tujuan->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->kegiatan->program->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->kegiatan->nama ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2 font-medium text-gray-800 dark:text-gray-100">{{ $s->nama }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->sasaran ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->indikator ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2 text-center">{{ $s->satuan ?? '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ number_format((float) $s->target_tahunan, 2, ',', '.') }}</td>
                                        @for ($tw = 1; $tw <= 4; $tw++)
                                            @php
                                                $t = $s->targetTriwulans->firstWhere('triwulan', $tw)->target ?? 0;
                                                $r = $s->realisasiTriwulans->firstWhere('triwulan', $tw);
                                                $c = $s->capaian($tw);
                                            @endphp
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ number_format((float) $t, 2, ',', '.') }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ $r?->reported_at ? number_format((float) $r->realisasi, 2, ',', '.') : '-' }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2 text-right font-semibold">{{ $c === null ? '-' : number_format($c, 2, ',', '.') . '%' }}</td>
                                        @endfor
                                    </tr>
                                @empty
                                    <tr><td colspan="21" class="border dark:border-gray-600 px-4 py-4 text-center text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
