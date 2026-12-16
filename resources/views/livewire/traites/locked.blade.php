{{-- Écrire une traite outside the Premium plan (2026-12-16) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8">
    @include('livewire.partials.cheques-tabs', ['tab' => 'traites'])
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 max-w-2xl">
        <div class="flex items-center gap-3">
            <span class="grid place-items-center w-11 h-11 rounded-xl bg-[#ffcc00] text-zinc-900"><x-sp-icon name="printer" class="w-6 h-6" /></span>
            <div>
                <p class="text-lg font-bold text-slate-900">Écrire et imprimer des traites est réservé au plan Premium</p>
                <p class="text-sm text-slate-500">Le suivi de vos traites reste là, dans la liste « Traites ».</p>
            </div>
        </div>
        <ul class="mt-5 space-y-2 text-sm text-slate-700">
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> Le montant en lettres calculé, sans faute</li>
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> Le client rempli depuis votre fichier</li>
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> La traite prête à imprimer en PDF</li>
        </ul>
        <a href="{{ route('abonnement') }}" wire:navigate class="mt-6 inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Voir le plan Premium</a>
    </div>
</div>
