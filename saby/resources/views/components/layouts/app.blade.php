@props(['title' => null, 'heading' => null])
@php $user = auth()->user(); @endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <x-layouts.head :title="$title ?? $heading" />
</head>
<body class="bg-sidebar overscroll-none">
<div x-data="sidebarShell" x-on:keydown.window.ctrl.b.prevent="toggle()" x-on:keydown.window.meta.b.prevent="toggle()"
     class="group/sidebar-wrapper flex min-h-svh w-full [--header-height:calc(var(--spacing)*12)] [--sidebar-width:calc(var(--spacing)*72)]"
     :data-state="open ? 'expanded' : 'collapsed'" data-state="expanded">

    {{-- Desktop sidebar (variant="inset", collapsible="offcanvas") --}}
    <div class="group peer text-sidebar-foreground hidden md:block" :data-state="open ? 'expanded' : 'collapsed'" data-variant="inset">
        <div class="relative w-(--sidebar-width) bg-transparent transition-[width] duration-200 ease-linear" :class="open ? '' : '!w-0'"></div>
        <div class="fixed inset-y-0 start-0 z-10 hidden h-svh w-(--sidebar-width) p-2 transition-[inset-inline-start] duration-200 ease-linear md:flex"
             :class="open ? '' : '!start-[calc(var(--sidebar-width)*-1)]'">
            <x-app.sidebar :user="$user" :sidebar="$sidebar ?? []" />
        </div>
    </div>

    {{-- Mobile sidebar (sheet) --}}
    <div x-cloak x-show="mobileOpen" class="fixed inset-0 z-50 md:hidden" role="dialog" aria-modal="true">
        <div x-show="mobileOpen" x-transition.opacity class="absolute inset-0 bg-black/50" @click="mobileOpen = false"></div>
        <div x-show="mobileOpen" x-trap.noscroll="mobileOpen"
             x-transition:enter="transition ease-out duration-300" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
             class="bg-sidebar absolute inset-y-0 start-0 flex w-(--sidebar-width) max-w-[85vw] p-2 shadow-lg">
            <x-app.sidebar :user="$user" :sidebar="$sidebar ?? []" />
        </div>
    </div>

    <main data-slot="sidebar-inset" class="bg-background relative flex w-full min-w-0 flex-1 flex-col md:m-2 md:ms-0 md:rounded-xl md:shadow-sm md:peer-data-[state=collapsed]:ms-2">
        <x-app.site-header :heading="$heading">
            @isset($actions){{ $actions }}@endisset
        </x-app.site-header>
        <div class="flex flex-1 flex-col">
            <div class="@container/main flex flex-1 flex-col gap-2">
                <div class="flex flex-col gap-4 py-4 md:gap-6 md:py-6">
                    @if ($user->isParent())
                        <div class="px-4 lg:px-6"><x-app.medical-disclaimer /></div>
                    @endif
                    {{ $slot }}
                </div>
            </div>
        </div>
    </main>
</div>
<x-app.toaster />
@stack('scripts')
</body>
</html>
