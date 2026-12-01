@props([
    'name',
    'title' => '',
    'subtitle' => null,
    'width' => 'max-w-lg',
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
    x-on:open-drawer.window="if ($event.detail === '{{ $name }}') show()"
    x-on:close-drawer.window="if ($event.detail === '{{ $name }}') hide()"
    x-on:keydown.escape.window="if (open) hide()"
    class="contents"
>
    <template x-teleport="body">
        <div
            data-erp-portal="drawer"
            :data-open="open ? 'true' : 'false'"
            x-show="open"
            x-cloak
            role="dialog"
            aria-modal="true"
            class="fixed inset-0 z-[100] flex justify-end text-left whitespace-normal"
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

            {{-- Drawer Panel --}}
            <div
                x-show="open"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="relative w-full {{ $width }} h-full overflow-y-auto glass-surface-strong rounded-l-[28px] p-6 z-10 shadow-2xl"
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
                        aria-label="Tutup panel"
                    >
                        <i data-lucide="x" class="w-4 h-4"></i>
                    </button>
                </div>

                {{ $slot }}
            </div>
        </div>
    </template>
</div>
