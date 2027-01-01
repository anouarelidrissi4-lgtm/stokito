{{-- Internal links to the trade pages (2027-01-01). « sauf » hides the current page, « bloc » gives the block its own width. --}}
@props(['sauf' => null, 'bloc' => false])
@php
    $metiers = [
        'seo.pos-droguerie' => ['POS droguerie et quincaillerie', 'Caisse code-barres, vente au mètre et crédit clients.'],
        'seo.marchand-fer' => ['Logiciel marchand de fer', 'Achat au kilo et poids des aciers.'],
        'seo.marchand-bois' => ['Logiciel marchand de bois', 'Mètre linéaire, m² et crédit des menuisiers.'],
        'seo.parapharmacie' => ['Logiciel parapharmacie', 'Stock par marque et étiquettes code-barres.'],
        'seo.superette' => ['Logiciel de caisse supérette', 'Carnet de crédit, inventaire et clôture.'],
    ];
@endphp
<div @class(['max-w-3xl mx-auto px-4 sm:px-6' => $bloc])>
    <nav aria-label="Stokito par métier" class="my-10 border-t border-zinc-200 pt-8">
        <p class="!mb-4 text-xl font-bold text-zinc-900">Stokito par métier au Maroc</p>
        <div class="grid sm:grid-cols-2 gap-3">
            @foreach ($metiers as $route => [$titre, $texte])
                @continue($route === $sauf)
                <a href="{{ route($route) }}" class="block rounded-lg border border-zinc-200 bg-white px-4 py-3 !no-underline hover:border-[#ffcc00]">
                    <span class="block text-[15px] font-bold text-zinc-900">{{ $titre }}</span>
                    <span class="block text-sm font-normal leading-snug text-zinc-600">{{ $texte }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</div>
