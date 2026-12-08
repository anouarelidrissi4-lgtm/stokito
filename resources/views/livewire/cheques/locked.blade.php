{{-- Écrire un chèque outside the Premium plan: what it does and where to upgrade (2026-12-08) --}}
<div class="py-6 px-4 sm:px-6 lg:px-8">
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 sm:p-8 max-w-2xl">
        <div class="flex items-center gap-3">
            <span class="grid place-items-center w-11 h-11 rounded-xl bg-[#ffcc00] text-zinc-900"><x-sp-icon name="printer" class="w-6 h-6" /></span>
            <div>
                <p class="text-lg font-bold text-slate-900">Écrire et imprimer des chèques est réservé au plan Premium</p>
                <p class="text-sm text-slate-500">Vos chèques enregistrés restent là, dans « Chèques / effets ».</p>
            </div>
        </div>
        <ul class="mt-5 space-y-2 text-sm text-slate-700">
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> Un assistant qui remplit le chèque avec vous</li>
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> Le montant en lettres calculé, sans faute</li>
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> L’impression sur le chèque de votre banque</li>
            <li class="flex gap-2"><span class="text-[#16a34a] font-bold">✓</span> Le scanner IA des chèques reçus et des factures, et le Copilot</li>
        </ul>
        <a href="{{ route('abonnement') }}" wire:navigate class="mt-6 inline-flex items-center gap-2 h-11 px-5 rounded-lg bg-[#16a34a] text-white text-sm font-semibold hover:bg-[#15803d]">Voir le plan Premium</a>
    </div>
</div>
