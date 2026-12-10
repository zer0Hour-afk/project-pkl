<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Rekap per Sasaran Strategis
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'strategis', 'tahun' => $reportYear, 'tujuan_id' => $selectedTujuanId]) }}" class="inline-flex min-h-11 items-center rounded-lg bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')

            <form method="GET" action="{{ route('laporan.strategis') }}" class="no-print mb-6 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:flex-row sm:items-end">
                <input type="hidden" name="tahun" value="{{ $reportYear }}">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Tujuan / sasaran strategis
                    <select name="tujuan_id" class="mt-1 block w-full min-w-64 rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                        <option value="">Semua tujuan</option>
                        @foreach ($tujuans as $tujuan)
                            <option value="{{ $tujuan->id }}" @selected($selectedTujuanId === $tujuan->id)>{{ $tujuan->nama }}</option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="min-h-11 rounded-lg bg-[#12345a] px-5 py-2 text-sm font-semibold text-white hover:bg-[#174b78]">Terapkan filter</button>
                @if ($selectedTujuanId !== null)
                    <a href="{{ route('laporan.strategis', ['tahun' => $reportYear]) }}" class="inline-flex min-h-11 items-center rounded-lg border border-gray-300 px-4 py-2 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-200">Reset filter</a>
                @endif
            </form>

            @include('laporan.partials.print-header', ['title' => 'Laporan Rekap per Sasaran Strategis'])

            @if ($data->isEmpty())
                <div class="rounded-2xl border border-dashed border-gray-300 bg-white p-8 text-center text-gray-600 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                    <h3 class="font-semibold text-gray-900 dark:text-white">Belum ada data untuk filter ini</h3>
                    <p class="mt-1 text-sm">Pilih tahun atau tujuan lain, atau tambahkan data sub kegiatan pada periode tersebut.</p>
                </div>
            @endif

            @foreach ($data as $d)
                <div class="report-section mb-6 rounded-2xl bg-white shadow-sm dark:bg-gray-800">
                    <div class="p-6">
                        <div class="font-semibold text-lg mb-4 text-gray-800 dark:text-gray-100">{{ $d['tujuan']->nama }}</div>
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
