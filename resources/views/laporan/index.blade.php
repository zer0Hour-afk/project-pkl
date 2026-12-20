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
            Laporan
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('laporan.partials.period-filter')
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @php
                    $menus = [
                        ['program', 'Rekap per Program', 'Target vs realisasi per triwulan yang diagregasi per program.'],
                        ['triwulan', 'Capaian per Triwulan', 'Rincian capaian tiap sub kegiatan per triwulan.'],
                        ['tahunan', 'Target vs Realisasi Tahunan', 'Perbandingan target tahunan dengan realisasi triwulan terakhir yang dilaporkan.'],
                        ['strategis', 'Rekap per Sasaran Strategis', 'Agregasi capaian per tujuan/sasaran strategis.'],
                        ['esakip', 'Bahan E-SAKIP', 'Rekap format E-SAKIP triwulanan siap cetak.'],
                        ['belum-mencapai-target', 'Belum Mencapai Target', 'Daftar sub kegiatan dengan realisasi terakhir di bawah target tahunan.'],
                    ];
                @endphp
                @foreach ($menus as [$slug, $judul, $deskripsi])
                    <a href="{{ route('laporan.' . $slug, ['tahun' => $reportYear]) }}"
                       class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6 hover:shadow-md block">
                        <div class="font-semibold text-lg text-gray-800 dark:text-gray-100">{{ $judul }}</div>
                        <div class="text-sm text-gray-500 dark:text-gray-400 mt-1">{{ $deskripsi }}</div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
