@props(['user', 'sidebar'])
@php
    $menuButton = 'peer/menu-button flex w-full items-center gap-2 overflow-hidden rounded-md p-2 text-start text-sm outline-hidden ring-sidebar-ring transition-[width,height,padding] hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:ring-2 active:bg-sidebar-accent data-[active=true]:bg-sidebar-accent data-[active=true]:font-medium data-[active=true]:text-sidebar-accent-foreground [&>span:last-child]:truncate [&>svg]:size-4 [&>svg]:shrink-0 h-8';
@endphp
<div data-sidebar="sidebar" class="bg-sidebar flex h-full w-full flex-col">
    {{-- SidebarHeader --}}
    <div data-sidebar="header" class="flex flex-col gap-2 p-2">
        <ul class="flex w-full min-w-0 flex-col gap-1">
            <li>
                <a href="{{ route('home') }}" class="{{ $menuButton }} !p-1.5">
                    <span class="bg-sidebar-primary text-sidebar-primary-foreground flex size-6 items-center justify-center rounded-md">
                        <x-ui.icon name="audio-waveform" class="size-3.5" />
                    </span>
                    <span class="text-base font-semibold">SABY</span>
                </a>
            </li>
        </ul>
    </div>

    {{-- SidebarContent --}}
    <div data-sidebar="content" class="flex min-h-0 flex-1 flex-col gap-2 overflow-auto">
        {{-- NavMain --}}
        <div data-sidebar="group" class="relative flex w-full min-w-0 flex-col p-2">
            <div class="flex flex-col gap-2">
                <ul class="flex w-full min-w-0 flex-col gap-1">
                    @foreach ($sidebar['main'] ?? [] as $item)
                        <li>
                            <a href="{{ route($item['route']) }}" data-active="{{ request()->routeIs($item['route']) ? 'true' : 'false' }}" @if (request()->routeIs($item['route'])) aria-current="page" @endif class="{{ $menuButton }}">
                                <x-ui.icon :name="$item['icon']" />
                                <span>{{ $item['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- NavDocuments --}}
        @if (! empty($sidebar['group']))
            <div data-sidebar="group" class="relative flex w-full min-w-0 flex-col p-2">
                <div class="text-sidebar-foreground/70 flex h-8 shrink-0 items-center rounded-md px-2 text-xs font-medium">{{ $sidebar['groupLabel'] }}</div>
                <ul class="flex w-full min-w-0 flex-col gap-1">
                    @foreach ($sidebar['group'] as $item)
                        <li>
                            <a href="{{ $item['href'] }}" data-active="{{ url()->full() === $item['href'] ? 'true' : 'false' }}" class="{{ $menuButton }}">
                                <x-ui.icon :name="$item['icon']" />
                                <span class="flex-1 truncate">{{ $item['label'] }}</span>
                                <x-ui.status-dot :tone="$item['online'] ? 'success' : 'muted'" :pulse="$item['online']" class="shrink-0" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- NavSecondary --}}
        <div data-sidebar="group" class="relative mt-auto flex w-full min-w-0 flex-col p-2">
            <ul class="flex w-full min-w-0 flex-col gap-1">
                <li x-data>
                    <button type="button" class="{{ $menuButton }}" @click="$store.theme.toggle()">
                        <x-ui.icon name="sun" class="hidden dark:block" />
                        <x-ui.icon name="moon" class="dark:hidden" />
                        <span x-text="$store.theme.dark ? 'الوضع الفاتح' : 'الوضع الداكن'">الوضع الداكن</span>
                    </button>
                </li>
            </ul>
        </div>
    </div>

    {{-- SidebarFooter / NavUser --}}
    <div data-sidebar="footer" class="flex flex-col gap-2 p-2">
        <x-ui.dropdown side="top" align="start" width="w-(--sidebar-width) max-w-[calc(100vw-2rem)] md:w-56">
            <x-slot:trigger>
                <button type="button" class="{{ $menuButton }} h-12 data-[state=open]:bg-sidebar-accent">
                    <x-ui.avatar :name="$user->name" class="grayscale" />
                    <span class="grid flex-1 text-start text-sm leading-tight">
                        <span class="truncate font-medium">{{ $user->name }}</span>
                        <span class="text-muted-foreground truncate text-xs">{{ $user->email }}</span>
                    </span>
                    <x-ui.icon name="ellipsis-vertical" class="ms-auto size-4" />
                </button>
            </x-slot:trigger>
            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                <x-ui.avatar :name="$user->name" />
                <div class="grid flex-1 text-start text-sm leading-tight">
                    <span class="truncate font-medium">{{ $user->name }}</span>
                    <span class="text-muted-foreground truncate text-xs">{{ $user->role->label() }}</span>
                </div>
            </div>
            <div class="bg-border -mx-1 my-1 h-px"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <x-ui.dropdown-item type="submit">
                    <x-ui.icon name="log-out" /> تسجيل الخروج
                </x-ui.dropdown-item>
            </form>
        </x-ui.dropdown>
    </div>
</div>
