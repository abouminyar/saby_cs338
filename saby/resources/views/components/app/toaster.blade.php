{{-- Sonner-style toasts driven by Alpine.store('toasts') --}}
<div x-data x-init="@if (session('toast')) $store.toasts.push(@js(session('toast')), 'success') @endif"
     class="pointer-events-none fixed bottom-4 z-[100] flex w-full flex-col items-center gap-2 px-4 sm:start-4 sm:w-[356px] sm:items-stretch sm:px-0"
     aria-live="polite">
    <template x-for="toast in $store.toasts.items" :key="toast.id">
        <div x-show="toast.visible" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-end="opacity-0"
             class="bg-popover text-popover-foreground pointer-events-auto flex w-full items-center gap-3 rounded-lg border p-4 text-sm shadow-lg">
            <span class="flex size-5 shrink-0 items-center justify-center rounded-full"
                  :class="{ 'text-success': toast.type === 'success', 'text-destructive': toast.type === 'error', 'text-muted-foreground': toast.type === 'info' }">
                <svg x-show="toast.type === 'success'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                <svg x-show="toast.type === 'error'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/></svg>
                <svg x-show="toast.type === 'info'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </span>
            <p class="flex-1 leading-snug" x-text="toast.message"></p>
            <button type="button" class="text-muted-foreground hover:text-foreground" @click="$store.toasts.dismiss(toast.id)"><span class="sr-only">إغلاق</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-3.5"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
            </button>
        </div>
    </template>
</div>
