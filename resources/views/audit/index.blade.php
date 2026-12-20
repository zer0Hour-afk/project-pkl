<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-100">Riwayat Perubahan</h2>
    </x-slot>

    @php
        $fieldLabels = [
            'id' => 'ID',
            'kode' => 'Kode',
            'nama' => 'Nama',
            'sasaran' => 'Sasaran',
            'indikator' => 'Indikator',
            'satuan' => 'Satuan',
            'target_tahunan' => 'Target tahunan',
            'tahun' => 'Tahun',
            'tujuan_id' => 'Tujuan',
            'program_id' => 'Program',
            'kegiatan_id' => 'Kegiatan',
            'sub_kegiatan_id' => 'Sub kegiatan',
            'triwulan' => 'Triwulan',
            'target' => 'Target',
            'realisasi' => 'Realisasi',
            'keterangan' => 'Keterangan',
            'reported_at' => 'Waktu pelaporan',
            'role' => 'Peran pengguna',
            'email' => 'Email',
            'email_verified_at' => 'Verifikasi email',
            'faktor_penghambat' => 'Faktor penghambat',
            'faktor_pendorong' => 'Faktor pendorong',
            'rekomendasi' => 'Rekomendasi',
            'penanggung_jawab' => 'Penanggung jawab',
            'link_bukti_dukung' => 'Link bukti dukung',
        ];
        $formatValue = static function ($value): string {
            if ($value === null || $value === '') {
                return '—';
            }

            if (is_bool($value)) {
                return $value ? 'Ya' : 'Tidak';
            }

            if (is_array($value) || is_object($value)) {
                return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '—';
            }

            return (string) $value;
        };
    @endphp

    <div class="py-6">
        <div class="mx-auto max-w-7xl space-y-5 sm:px-6 lg:px-8">
            <form method="GET" action="{{ route('audit.index') }}" class="rounded-2xl bg-white p-4 shadow-sm dark:bg-gray-800 sm:p-5">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
                    <div class="sm:col-span-2 lg:col-span-2">
                        <label for="q" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Pencarian</label>
                        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}"
                               placeholder="Nama pengguna, ID data, bidang, atau nilai"
                               class="block min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                    </div>
                    <div>
                        <label for="type" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Jenis data</label>
                        <select id="type" name="type" class="block min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            <option value="">Semua jenis</option>
                            @foreach ($typeLabels as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['type'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="event" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Aksi</label>
                        <select id="event" name="event" class="block min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                            <option value="">Semua aksi</option>
                            @foreach ($eventLabels as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['event'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="from" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Dari tanggal</label>
                        <input id="from" name="from" type="date" value="{{ $filters['from'] ?? '' }}"
                               class="block min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                    </div>
                    <div>
                        <label for="to" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-200">Sampai tanggal</label>
                        <input id="to" name="to" type="date" value="{{ $filters['to'] ?? '' }}"
                               class="block min-h-11 w-full rounded-lg border-gray-300 text-sm shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100">
                    </div>
                </div>

                @if ($errors->any())
                    <p class="mt-3 text-sm text-red-600 dark:text-red-400">Periksa kembali filter tanggal yang dipilih.</p>
                @endif

                <div class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">
                        Cari riwayat
                    </button>
                    <a href="{{ route('audit.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-gray-100 px-4 py-2 font-medium text-gray-700 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600">
                        Hapus filter
                    </a>
                </div>
            </form>

            <div class="text-sm text-gray-600 dark:text-gray-300">
                Menampilkan {{ $logs->firstItem() ?? 0 }}–{{ $logs->lastItem() ?? 0 }} dari {{ $logs->total() }} riwayat.
            </div>

            <div class="space-y-4">
                @forelse ($logs as $log)
                    @php
                        $changes = collect($log->changes ?? [])->except(['created_at', 'updated_at'])->all();
                    @endphp
                    <article class="overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800">
                        <div class="grid grid-cols-1 gap-3 border-b border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800/70 sm:grid-cols-2 lg:grid-cols-4">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Waktu</p>
                                <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $log->created_at->format('d/m/Y H:i:s') }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Pengguna</p>
                                <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $log->user?->name ?? 'Akun dihapus' }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Aksi</p>
                                <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">{{ $eventLabels[$log->event] ?? ucfirst($log->event) }}</p>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">Data</p>
                                <p class="mt-1 font-medium text-gray-900 dark:text-gray-100">
                                    {{ $typeLabels[$log->auditable_type] ?? $log->auditable_type }} #{{ $log->auditable_id ?? '—' }}
                                </p>
                            </div>
                        </div>

                        <div class="p-4">
                            <h3 class="mb-3 text-sm font-semibold text-gray-800 dark:text-gray-100">Rincian perubahan</h3>
                            @if ($changes === [])
                                <p class="text-sm text-gray-500 dark:text-gray-400">Tidak ada rincian perubahan yang tersimpan.</p>
                            @else
                                <div class="space-y-3">
                                    @foreach ($changes as $field => $change)
                                        @php
                                            $isUpdate = is_array($change) && array_key_exists('before', $change) && array_key_exists('after', $change);
                                            $before = $isUpdate ? $change['before'] : ($log->event === 'deleted' ? $change : null);
                                            $after = $isUpdate ? $change['after'] : ($log->event === 'deleted' ? null : $change);
                                        @endphp
                                        <div class="grid grid-cols-1 gap-2 rounded-xl border border-gray-100 p-3 dark:border-gray-700 sm:grid-cols-3 sm:gap-4">
                                            <div class="font-medium text-gray-800 dark:text-gray-100">
                                                {{ $fieldLabels[$field] ?? ucfirst(str_replace('_', ' ', $field)) }}
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Sebelum</p>
                                                <p class="mt-1 break-words text-sm text-gray-700 dark:text-gray-200">{{ $formatValue($before) }}</p>
                                            </div>
                                            <div class="min-w-0">
                                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Sesudah</p>
                                                <p class="mt-1 break-words text-sm font-medium text-gray-900 dark:text-gray-100">{{ $formatValue($after) }}</p>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl bg-white px-4 py-10 text-center shadow-sm dark:bg-gray-800">
                        <p class="font-medium text-gray-800 dark:text-gray-100">Tidak ada riwayat yang cocok.</p>
                        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Coba ubah kata pencarian atau rentang tanggal.</p>
                    </div>
                @endforelse
            </div>

            <div>{{ $logs->onEachSide(1)->links() }}</div>
        </div>
    </div>
</x-app-layout>
