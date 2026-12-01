<div
    class="fixed top-[84px] right-5 z-[60] flex flex-col gap-2.5 w-full max-w-sm pointer-events-none"
    x-data
>
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-x-6 scale-95"
            x-transition:enter-end="opacity-100 translate-x-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-x-0"
            x-transition:leave-end="opacity-0 translate-x-6"
            class="pointer-events-auto glass-surface-strong rounded-2xl p-4 flex items-start gap-3 border"
            :class="{
                'border-emerald-300/60': toast.type === 'success',
                'border-rose-300/70': toast.type === 'error',
                'border-purple-300/60': toast.type === 'info'
            }"
        >
            <div
                class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 text-sm font-bold"
                :class="{
                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/25 dark:text-emerald-200': toast.type === 'success',
                    'bg-rose-100 text-rose-700 dark:bg-rose-500/25 dark:text-rose-200': toast.type === 'error',
                    'bg-purple-100 text-purple-700 dark:bg-purple-500/25 dark:text-purple-200': toast.type === 'info'
                }"
            >
                <span x-show="toast.type === 'success'">✓</span>
                <span x-show="toast.type === 'error'">!</span>
                <span x-show="toast.type === 'info'">i</span>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-xs font-bold" style="color: var(--text-primary);" x-text="toast.title || (toast.type === 'error' ? 'Perhatian' : (toast.type === 'info' ? 'Informasi' : 'Berhasil'))"></p>
                <p class="text-xs mt-0.5 leading-relaxed" style="color: var(--text-secondary);" x-text="toast.message"></p>
            </div>
            <button type="button" @click="$store.toasts.remove(toast.id)" class="text-xs opacity-60 hover:opacity-100 cursor-pointer" style="color: var(--text-secondary);">✕</button>
        </div>
    </template>
</div>

@if(session('toast_success') || session('toast_error') || session('toast_info'))
    <script>
        document.addEventListener('alpine:init', () => {
            setTimeout(() => {
                @if(session('toast_success'))
                    Alpine.store('toasts').add(@json(session('toast_success')), 'success', 'Berhasil');
                @endif
                @if(session('toast_error'))
                    Alpine.store('toasts').add(@json(session('toast_error')), 'error', 'Gagal');
                @endif
                @if(session('toast_info'))
                    Alpine.store('toasts').add(@json(session('toast_info')), 'info', 'Informasi');
                @endif
            }, 80);
        });
    </script>
@endif
