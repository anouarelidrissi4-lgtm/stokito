{{-- platform links, in their own section at the very bottom of the sidebar (2026-12-05) --}}
@php $saOn = request()->routeIs('inscriptions.index', 'projects.index', 'blog-admin.*'); @endphp
<div class="sp-superadmin pt-3 mt-3 border-t border-zinc-200" x-data="{ open: {{ $saOn || ! $user->project_id ? 'true' : 'false' }} }">
    <button type="button" @click="open = !open"
        class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-[14px] font-semibold {{ $saOn ? 'text-zinc-900' : 'text-zinc-700' }} hover:bg-zinc-100">
        <x-sp-icon name="chart" class="w-[18px] h-[18px]" />
        <span class="flex-1 text-start">{{ __('Superadmin') }}</span>
        <x-sp-icon name="chevron" class="w-4 h-4 text-slate-400 transition-transform {{ $rtl ? 'rotate-180' : '' }}" x-bind:class="open && '{{ $rtl ? '!-rotate-90' : 'rotate-90' }}'" />
    </button>
    <div x-show="open" x-cloak x-collapse.duration.150ms class="mt-0.5 space-y-0.5 {{ $rtl ? 'pr-7' : 'pl-7' }}">
        <a href="{{ route('inscriptions.index') }}" wire:navigate class="{{ $linkClass(request()->routeIs('inscriptions.index')) }} !py-1.5">{{ __('Inscriptions') }}</a>
        <a href="{{ route('projects.index') }}" wire:navigate class="{{ $linkClass(request()->routeIs('projects.index')) }} !py-1.5">{{ __('Projets') }}</a>
        <a href="{{ route('blog-admin.index') }}" wire:navigate class="{{ $linkClass(request()->routeIs('blog-admin.*')) }} !py-1.5">{{ __('Blog (site public)') }}</a>
    </div>
</div>
