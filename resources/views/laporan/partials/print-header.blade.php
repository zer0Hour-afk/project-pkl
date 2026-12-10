<div class="report-print-header mb-6 border-b-2 border-slate-800 pb-4 text-slate-900">
    <p class="text-sm font-semibold uppercase tracking-[0.16em]">SIREMON · Kabupaten Banjar</p>
    <h1 class="mt-2 text-2xl font-bold">{{ $title }}</h1>
    <p class="mt-1 text-sm">Periode: {{ $reportYear === 'all' ? 'Semua tahun' : $reportYear }}</p>
    <p class="mt-1 text-xs text-gray-600">Dicetak {{ now()->format('d/m/Y H:i') }} WITA</p>
</div>
