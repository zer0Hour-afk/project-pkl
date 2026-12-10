<form method="GET" action="{{ route(request()->route()->getName()) }}" class="no-print mb-4 flex flex-col gap-3 rounded-xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:flex-row sm:items-end sm:justify-between">
    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
        Periode laporan
        <select name="tahun" class="mt-1 block w-full min-w-48 rounded-lg border-gray-300 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="all" @selected($reportYear === 'all')>Semua tahun</option>
            @foreach ($years as $year)
                <option value="{{ $year }}" @selected((string) $year === $reportYear)>{{ $year }}</option>
            @endforeach
        </select>
    </label>
    <button type="submit" class="min-h-11 rounded-lg bg-[#12345a] px-5 py-2 text-sm font-semibold text-white hover:bg-[#174b78]">Terapkan periode</button>
</form>
