@props([
    'align' => 'right', // 'left' | 'right'
    'width' => 'w-56',
])

@php
    $alignmentClasses = $align === 'left' ? 'left-0 origin-top-left' : 'right-0 origin-top-right';
@endphp

<div class="relative inline-block text-left" data-ui-dropdown>
    <!-- Trigger Element -->
    <div data-dropdown-trigger>
        {{ $trigger }}
    </div>

    <!-- Dropdown Menu Content Panel -->
    <div data-dropdown-panel
         class="hidden absolute z-50 mt-2 {{ $width }} rounded-2xl bg-white shadow-xl border border-slate-100 p-1.5 focus:outline-none {{ $alignmentClasses }}">
        <div class="space-y-0.5 text-xs text-slate-700">
            {{ $content ?? $slot }}
        </div>
    </div>
</div>

