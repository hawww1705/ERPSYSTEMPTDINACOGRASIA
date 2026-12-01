@props([
    'name',
    'title' => '',
    'subtitle' => null,
    'maxWidth' => 'max-w-2xl',
])

<div
    x-data="{
        open: false,
        show() {
            this.open = true;
            document.body.classList.add('overflow-hidden');
            this.$nextTick(() => window.refreshIcons && window.refreshIcons());
        },
        hide() {
            this.open = false;
            this.$nextTick(() => {
                if (!document.querySelector('[data-erp-portal][data-open=\'true\']')) {
                    document.body.classList.remove('overflow-hidden');
                }
            });
        }
    }"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') show()"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') hide()"
    x-on:keydown.escape.window="if (open) hide()"
    class="contents"
>
    <template x-teleport="body">
        <div
            data-erp-portal="modal"
            :data-open="open ? 'true' : 'false'"
            x-show="open"
            x-cloak
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-[100] overflow-y-auto p-4 sm:p-6 flex items-center justify-center text-left whitespace-normal"
        >
            {{-- Backdrop --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                @click="hide()"
                class="fixed inset-0 bg-[#4A2C4A]/35 dark:bg-[#100918]/70 backdrop-blur-md"
            ></div>

            {{-- Modal Card --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-250"
                x-transition:enter-start="opacity-0 scale-95 translate-y-3"
                x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                x-transition:leave-end="opacity-0 scale-95 translate-y-2"
                class="relative w-full {{ $maxWidth }} my-auto max-h-[88vh] overflow-y-auto glass-surface-strong rounded-[26px] p-6 z-10 shadow-2xl"
                @click.stop
            >
                <div class="flex items-start justify-between gap-4 pb-4 mb-5 border-b" style="border-color: var(--table-divider);">
                    <div class="min-w-0">
                        <h3 class="text-lg font-bold leading-snug" style="color: var(--text-primary);">{{ $title }}</h3>
                        @if($subtitle)
                            <p class="text-xs mt-0.5" style="color: var(--text-secondary);">{{ $subtitle }}</p>
                        @endif
                    </div>
                    <button
                        type="button"
                        @click="hide()"
                        class="w-8 h-8 rounded-xl flex items-center justify-center shrink-0 hover:bg-pink-100/60 dark:hover:bg-pink-500/20 transition-colors cursor-pointer"
                        style="color: var(--text-secondary);"
                        aria-label="Tutup modal"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{ $slot }}
            </div>
        </div>
    </template>
</div>
