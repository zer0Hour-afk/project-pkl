@props(['action', 'name'])

<div x-data class="inline">
    <button type="button" @click="$refs.confirmation.showModal()" class="ml-2 text-red-600 hover:underline dark:text-red-400">
        Hapus
    </button>

    <dialog x-ref="confirmation" aria-labelledby="delete-confirmation-title" class="delete-dialog w-[calc(100%-2rem)] max-w-md rounded-2xl bg-white p-0 text-slate-900 shadow-2xl backdrop:bg-slate-950/50 dark:bg-gray-800 dark:text-white">
        <div class="p-6">
            <h2 id="delete-confirmation-title" class="text-lg font-bold">Hapus data ini?</h2>
            <p class="mt-2 break-words text-sm text-slate-600 dark:text-slate-300">
                <span class="font-semibold">{{ $name }}</span> akan dihapus. Data turunannya mungkin ikut terhapus dan tindakan ini tidak dapat dibatalkan.
            </p>
            <form action="{{ $action }}" method="POST" class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                @csrf
                @method('DELETE')
                <button type="button" autofocus @click="$refs.confirmation.close()" class="min-h-11 rounded-lg border border-slate-300 px-4 py-2 font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                    Batal
                </button>
                <button type="submit" class="min-h-11 rounded-lg bg-red-600 px-4 py-2 font-semibold text-white hover:bg-red-700">
                    Ya, hapus
                </button>
            </form>
        </div>
    </dialog>
</div>
