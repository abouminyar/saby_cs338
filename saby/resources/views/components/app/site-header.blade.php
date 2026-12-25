@props(['heading' => null])
<header class="flex h-(--header-height) shrink-0 items-center gap-2 border-b transition-[width,height] ease-linear">
    <div class="flex w-full items-center gap-1 px-4 lg:gap-2 lg:px-6">
        <x-ui.button variant="ghost" size="icon" class="-ms-1 size-7" @click="toggle()" title="إظهار/إخفاء الشريط الجانبي (Ctrl+B)">
            <x-ui.icon name="panel-right" />
            <span class="sr-only">الشريط الجانبي</span>
        </x-ui.button>
        <x-ui.separator orientation="vertical" class="mx-2 !h-4" />
        <h1 class="text-base font-medium">{{ $heading }}</h1>
        <div class="ms-auto flex items-center gap-2">
            {{ $slot }}
        </div>
    </div>
</header>
