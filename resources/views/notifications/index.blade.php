<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-gray-800 dark:text-gray-100">Notifikasi</h2>
    </x-slot>

    <div class="py-6">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div role="status" class="mb-4 rounded-lg bg-green-100 px-4 py-3 text-green-800 dark:bg-green-900/60 dark:text-green-200">{{ session('success') }}</div>
            @endif

            <div class="mb-4 flex items-center justify-between gap-3">
                <p class="text-sm text-gray-600 dark:text-gray-300">Pengingat realisasi dan status backup terjadwal.</p>
                @if (auth()->user()->unreadNotifications()->exists())
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="min-h-10 rounded-lg border border-blue-300 px-4 text-sm font-semibold text-blue-700 hover:bg-blue-50 dark:border-blue-700 dark:text-blue-300 dark:hover:bg-gray-700">Tandai semua dibaca</button>
                    </form>
                @endif
            </div>

            <div class="space-y-3">
                @forelse ($notifications as $notification)
                    @php $data = $notification->data; @endphp
                    <article class="rounded-xl border p-5 shadow-sm {{ $notification->read_at ? 'border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800' : 'border-blue-300 bg-blue-50 dark:border-blue-700 dark:bg-blue-950/40' }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <h3 class="font-semibold text-gray-900 dark:text-gray-100">{{ $data['title'] ?? 'Notifikasi SIREMON' }}</h3>
                                <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">{{ $data['message'] ?? '' }}</p>
                                @if (!empty($data['due_date']))
                                    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Batas laporan: {{ \Illuminate\Support\Carbon::parse($data['due_date'])->locale('id')->translatedFormat('d F Y') }}</p>
                                @endif
                                @if (!empty($data['error']))
                                    <p class="mt-2 break-words text-xs text-red-700 dark:text-red-300">{{ $data['error'] }}</p>
                                @endif
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">{{ $notification->created_at->locale('id')->translatedFormat('d F Y H:i') }}</p>
                            </div>
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button class="min-h-10 rounded-lg bg-blue-700 px-4 text-sm font-semibold text-white hover:bg-blue-800">
                                    {{ $notification->read_at ? 'Buka' : 'Tandai dibaca & buka' }}
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl bg-white p-8 text-center text-gray-500 shadow-sm dark:bg-gray-800 dark:text-gray-400">Belum ada notifikasi.</div>
                @endforelse
            </div>

            <div class="mt-5">{{ $notifications->links() }}</div>
        </div>
    </div>
</x-app-layout>
