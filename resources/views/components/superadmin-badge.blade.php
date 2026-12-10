{{-- The owner's gold badge in the header (2026-12-08): it shines, and holds the platform pages (no longer at the bottom of the sidebar). --}}
<style>
    .sp-roi { position: relative; overflow: hidden; background: linear-gradient(135deg, #fff1a8 0%, #e9c341 28%, #b8860b 55%, #f6d96b 78%, #c99a1e 100%); border: 1px solid #a8790a; color: #2b1d00; box-shadow: 0 0 0 1px rgba(255, 236, 150, .55) inset, 0 2px 10px rgba(212, 175, 55, .55); }
    .sp-roi::after { content: ''; position: absolute; top: -60%; bottom: -60%; width: 36%; left: -60%; transform: rotate(20deg); background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .9), transparent); animation: sp-roi-eclat 2.8s ease-in-out infinite; pointer-events: none; }
    .sp-roi svg { filter: drop-shadow(0 1px 0 rgba(255, 245, 190, .9)); }
    .sp-roi-halo { animation: sp-roi-halo 2.8s ease-in-out infinite; }
    @keyframes sp-roi-eclat { 0% { left: -60%; } 55%, 100% { left: 130%; } }
    @keyframes sp-roi-halo { 0%, 100% { filter: drop-shadow(0 0 2px rgba(212, 175, 55, .35)); } 50% { filter: drop-shadow(0 0 9px rgba(255, 205, 40, .95)); } }
    @media (prefers-reduced-motion: reduce) { .sp-roi::after { display: none; } .sp-roi-halo { animation: none; } }
</style>
<div class="relative shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" data-sp="superadmin-badge">
    <div class="sp-roi-halo">
        <button type="button" @click="open = ! open" title="Super Admin" aria-label="Super Admin" class="sp-roi flex items-center gap-1.5 h-9 w-9 sm:w-auto sm:px-3 justify-center rounded-full text-[13px] font-extrabold uppercase tracking-wide">
            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3 7.5l4.4 3.4L12 4l4.6 6.9L21 7.5l-1.7 10.2H4.7L3 7.5z"/><rect x="4.7" y="19" width="14.6" height="2" rx="1"/></svg>
            <span class="hidden sm:inline">Super Admin</span>
        </button>
    </div>
    <div x-show="open" x-cloak class="absolute start-0 mt-2 w-52 overflow-hidden rounded-xl border border-[#d4af37] bg-zinc-900 shadow-xl z-50 text-sm">
        <p class="px-4 py-2 text-xs font-bold text-[#f6d96b] border-b border-white/10 truncate">👑 {{ auth()->user()->name }}</p>
        @foreach ([['inscriptions.index', 'inscriptions.index', 'Inscriptions'], ['prospects.index', 'prospects.index', 'Prospects'], ['cheques.formats', 'cheques.formats', 'Formats de chèques'], ['projects.index', 'projects.index', 'Projets'], ['blog-admin.index', 'blog-admin.*', 'Blog (site public)']] as [$to, $on, $label])
            <a href="{{ route($to) }}" wire:navigate class="block px-4 py-2.5 hover:bg-white/10 {{ request()->routeIs($on) ? 'font-bold text-[#f6d96b]' : 'text-white' }}">{{ __($label) }}</a>
        @endforeach
    </div>
</div>
