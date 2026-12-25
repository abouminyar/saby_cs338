{{-- shadcn AlertDialog, driven by Alpine.store('confirm') --}}
<div x-data x-cloak x-show="$store.confirm.open" class="fixed inset-0 z-[90] flex items-center justify-center p-4" role="alertdialog" aria-modal="true"
     @keydown.escape.window="$store.confirm.cancel()">
    <div x-show="$store.confirm.open" x-transition.opacity class="absolute inset-0 bg-black/50" @click="$store.confirm.cancel()"></div>
    <div x-show="$store.confirm.open" x-trap.noscroll="$store.confirm.open" x-transition.scale.95.opacity
         class="bg-background relative grid w-full max-w-lg gap-4 rounded-lg border p-6 shadow-lg">
        <div class="flex flex-col gap-2 text-center sm:text-start">
            <h2 class="text-lg font-semibold" x-text="$store.confirm.title"></h2>
            <p class="text-muted-foreground text-sm" x-text="$store.confirm.description"></p>
        </div>
        <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
            <x-ui.button variant="outline" @click="$store.confirm.cancel()">إلغاء</x-ui.button>
            <x-ui.button x-bind:class="$store.confirm.destructive ? '!bg-destructive !text-white hover:!bg-destructive/90' : ''" @click="$store.confirm.accept()">
                <span x-text="$store.confirm.confirmLabel"></span>
            </x-ui.button>
        </div>
    </div>
</div>
