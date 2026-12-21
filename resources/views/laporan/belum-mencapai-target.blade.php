<style>
@media print {
    nav, .no-print { display: none !important; }
    html.dark { color-scheme: light; }
    html.dark body > div { background: #fff !important; }
    html.dark [class*="dark:bg-gray-800"],
    html.dark [class*="dark:bg-gray-900"],
    html.dark [class*="dark:bg-gray-700"] { background-color: #fff !important; }
    html.dark [class*="dark:text-"] { color: #111827 !important; }
    html.dark [class*="dark:border-"] { border-color: #e5e7eb !important; }
}
</style>
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-100 leading-tight">
            Laporan Subkegiatan Belum Mencapai Target
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="no-print mb-4 flex flex-wrap gap-2">
                <button onclick="window.print()" class="min-h-11 rounded-lg bg-gray-700 px-4 py-2 text-white hover:bg-gray-800">Cetak / Simpan PDF</button>
                <a href="{{ route('laporan.export', ['report' => 'belum-mencapai-target', 'tahun' => $reportYear]) }}" class="rounded bg-emerald-700 px-4 py-2 text-white hover:bg-emerald-800">Unduh CSV</a>
                <a href="{{ route('laporan.index', ['tahun' => $reportYear]) }}" class="rounded bg-gray-200 dark:bg-gray-700 px-4 py-2 text-gray-700 dark:text-gray-200 hover:bg-gray-300 dark:hover:bg-gray-600">Kembali</a>
            </div>
            @include('laporan.partials.period-filter')
            @include('laporan.partials.print-header', ['title' => 'Subkegiatan Belum Mencapai Target'])

            <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-200">
                Baca laporan ini setelah TW IV. Daftar ini membandingkan target tahunan dengan realisasi dari triwulan terakhir yang sudah dilaporkan. Data yang belum dilaporkan tidak dianggap bernilai nol.
            </div>

            <div class="overflow-hidden rounded-lg bg-white shadow-sm dark:bg-gray-800">
                <div class="overflow-x-auto p-4 sm:p-6">
                    <table class="min-w-full border text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
                        <thead>
                            <tr class="bg-gray-100 dark:bg-gray-700">
                                <th class="border px-3 py-2 text-left dark:border-gray-600">Subkegiatan</th>
                                <th class="border px-3 py-2 text-left dark:border-gray-600">Program / Kegiatan</th>
                                <th class="border px-3 py-2 text-center dark:border-gray-600">TW Terakhir</th>
                                <th class="border px-3 py-2 text-right dark:border-gray-600">Target Tahunan</th>
                                <th class="border px-3 py-2 text-right dark:border-gray-600">Realisasi Tahunan</th>
                                <th class="border px-3 py-2 text-right dark:border-gray-600">Capaian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $row)
                                <tr>
                                    <td class="border px-3 py-2 dark:border-gray-600">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">{{ $row['sub']->nama }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $row['sub']->kode ?? '-' }}</div>
                                    </td>
                                    <td class="border px-3 py-2 dark:border-gray-600">
                                        <div>{{ $row['sub']->kegiatan->program->nama ?? '-' }}</div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">{{ $row['sub']->kegiatan->nama ?? '-' }}</div>
                                    </td>
                                    <td class="border px-3 py-2 text-center dark:border-gray-600">TW {{ $row['triwulan'] }}</td>
                                    <td class="border px-3 py-2 text-right dark:border-gray-600">{{ number_format((float) $row['sub']->target_tahunan, 2, ',', '.') }}</td>
                                    <td class="border px-3 py-2 text-right dark:border-gray-600">{{ number_format($row['realisasi'], 2, ',', '.') }}</td>
                                    <td class="border px-3 py-2 text-right font-semibold text-red-700 dark:border-gray-600 dark:text-red-300">{{ number_format($row['capaian'], 2, ',', '.') }}%</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="border px-4 py-6 text-center text-gray-500 dark:border-gray-600 dark:text-gray-400">Tidak ada subkegiatan terlapor yang berada di bawah target untuk periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
