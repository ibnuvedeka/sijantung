@props(['menu', 'depth' => 0])

@php
    $hasChildren = isset($menu->children) && $menu->children->isNotEmpty();
    $cleanPath = ($menu->path && $menu->path !== '#') ? ltrim($menu->path, '/') : '';
    $isActive = false;
    if ($cleanPath !== '') {
        $isActive = request()->is($cleanPath) || request()->is($cleanPath . '/*');
    }

    $isDescendantActive = false;
    if ($hasChildren) {
        $checkDescendant = function($item) use (&$checkDescendant) {
            foreach ($item->children as $child) {
                $p = ($child->path && $child->path !== '#') ? ltrim($child->path, '/') : '';
                if ($p !== '' && (request()->is($p) || request()->is($p . '/*'))) {
                    return true;
                }
                if (isset($child->children) && $child->children->isNotEmpty() && $checkDescendant($child)) {
                    return true;
                }
            }
            return false;
        };
        $isDescendantActive = $checkDescendant($menu);
    }

    $shouldExpand = $isActive || $isDescendantActive;
@endphp

@if($hasChildren)
    <div x-data="{ open: {{ $shouldExpand ? 'true' : 'false' }} }">
        <button type="button" @click="open = !open"
            class="w-full flex items-center justify-between px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ $shouldExpand ? 'border-l-2 border-[#FFC000] bg-slate-100 dark:bg-slate-800/80 text-[#001F5B] dark:text-[#FFC000] font-semibold' : 'border-l-2 border-transparent text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] hover:bg-slate-50 dark:hover:bg-slate-800/50' }}"
            style="padding-left: {{ 12 + ($depth * 14) }}px;">
            <div class="flex items-center gap-3 truncate">
                @if($depth > 0 && empty($menu->icon_name))
                    <span class="w-2 h-2 rounded-full bg-[#FFC000] shrink-0"></span>
                @else
                    <span class="w-5 h-5 shrink-0 flex items-center justify-center text-slate-400 dark:text-slate-400 [&>svg]:w-5 [&>svg]:h-5">
                        @include('layouts.menu-icon', ['icon' => $menu->icon_name])
                    </span>
                @endif
                <span class="truncate">{{ $menu->name }}</span>
            </div>
            <svg class="w-4 h-4 shrink-0 transition-transform text-slate-400" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </button>
        <div x-show="open" x-cloak class="mt-1 space-y-1">
            @foreach($menu->children as $child)
                @include('layouts.sidebar-menu-item', ['menu' => $child, 'depth' => $depth + 1])
            @endforeach
        </div>
    </div>
@else
    <a href="{{ ($menu->path && $menu->path !== '#') ? url($menu->path) : '#' }}" @if($menu->path && $menu->path !== '#') wire:navigate @endif
       class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ $isActive ? 'border-l-2 border-[#FFC000] bg-slate-100 dark:bg-slate-800/80 text-[#001F5B] dark:text-[#FFC000] font-semibold' : 'border-l-2 border-transparent text-slate-600 dark:text-slate-300 hover:text-[#001F5B] dark:hover:text-[#FFC000] hover:bg-slate-50 dark:hover:bg-slate-800/50' }}"
       style="padding-left: {{ 12 + ($depth * 14) }}px;">
        @if($depth > 0 && empty($menu->icon_name))
            <span class="w-2 h-2 rounded-full bg-[#FFC000] shrink-0"></span>
        @else
            <span class="w-5 h-5 shrink-0 flex items-center justify-center text-slate-400 dark:text-slate-400 [&>svg]:w-5 [&>svg]:h-5">
                @include('layouts.menu-icon', ['icon' => $menu->icon_name])
            </span>
        @endif
        <span class="truncate">{{ $menu->name }}</span>
    </a>
@endif
