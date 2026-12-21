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
                        <table class="border dark:border-gray-700 text-xs text-gray-700 dark:text-gray-300" style="min-width: 2600px; width: 100%;">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">No</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Tujuan / Sasaran Strategis</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Program</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Kegiatan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Subkegiatan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Sasaran</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Indikator</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Satuan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Target Tahunan</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Penanggung Jawab</th>
                                    <th class="border dark:border-gray-600 px-2 py-2" rowspan="2">Link Bukti Dukung</th>
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-2 py-2 text-center" colspan="6">TW {{ $tw }}</th>
                                    @endfor
                                </tr>
                                <tr class="bg-gray-50 dark:bg-gray-700/60">
                                    @for ($tw = 1; $tw <= 4; $tw++)
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Target</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Realisasi</th>
                                        <th class="border dark:border-gray-600 px-2 py-2 text-right">Capaian</th>
                                        <th class="border dark:border-gray-600 px-2 py-2">Faktor Penghambat</th>
                                        <th class="border dark:border-gray-600 px-2 py-2">Faktor Pendorong</th>
                                        <th class="border dark:border-gray-600 px-2 py-2">Rekomendasi</th>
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
                                        <td class="border dark:border-gray-600 px-2 py-2 text-right">{{ $s->targetTahunan() === null ? '-' : number_format($s->targetTahunan(), 2, ',', '.') }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">{{ $s->penanggung_jawab ?: '-' }}</td>
                                        <td class="border dark:border-gray-600 px-2 py-2">
                                            @if ($s->link_bukti_dukung && preg_match('/^https?:\/\//i', $s->link_bukti_dukung))
                                                <a href="{{ $s->link_bukti_dukung }}" target="_blank" rel="noopener noreferrer" class="text-blue-700 underline dark:text-blue-300">Buka bukti</a>
                                            @else
                                                -
                                            @endif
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
                                            <td class="border dark:border-gray-600 px-2 py-2">{{ $r?->faktor_penghambat ?: '-' }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2">{{ $r?->faktor_pendorong ?: '-' }}</td>
                                            <td class="border dark:border-gray-600 px-2 py-2">{{ $r?->rekomendasi ?: '-' }}</td>
                                        @endfor
                                    </tr>
                                @empty
                                    <tr><td colspan="35" class="border dark:border-gray-600 px-4 py-4 text-center text-gray-500 dark:text-gray-400">Belum ada data.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
