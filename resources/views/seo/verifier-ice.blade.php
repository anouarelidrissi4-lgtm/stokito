{{-- SEO tool page (FR/Maroc), 2026-12-11 — "vérifier ice". Format check only: 15 digits = 9 (entreprise) + 4 (établissement) + 2 (clé).
     The check key and the existence of the ICE are NOT verified (no public API / algorithm confirmed). CGI art. 145-VIII (ICE on invoices). --}}
@php
    $url = route('seo.verifier-ice');
    $faqs = [
        ['Combien de chiffres compte l’ICE ?', 'L’ICE (Identifiant Commun de l’Entreprise) compte 15 chiffres : 9 pour l’entreprise, 4 pour l’établissement et 2 de contrôle.'],
        ['Cet outil prouve-t-il que l’ICE existe ?', 'Non. Il vérifie seulement le format : 15 chiffres, sans lettres. Pour savoir si une entreprise existe vraiment, demandez son attestation d’ICE ou son RC à votre client ou fournisseur.'],
        ['L’ICE est-il obligatoire sur une facture au Maroc ?', 'Oui, l’article 145-VIII du Code général des impôts demande d’indiquer l’ICE du vendeur sur les factures, et celui du client quand il en a un.'],
        ['Mes données sont-elles enregistrées ?', 'Non. La vérification se fait dans votre navigateur, rien n’est envoyé à nos serveurs.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => 'Vérificateur de format ICE (Maroc)', 'url' => $url, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web', 'inLanguage' => 'fr',
         'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD'],
         'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'Vérifier un ICE (Maroc) : format à 15 chiffres, outil gratuit',
    'description' => 'Vérifiez le format d’un ICE marocain (15 chiffres) avant de l’écrire sur une facture. Outil gratuit, sans inscription, dans votre navigateur.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
])
<div class="mx-auto max-w-3xl px-4 py-12 text-zinc-800">
    <h1 class="text-3xl sm:text-4xl font-bold tracking-tight text-zinc-900">Vérifier un ICE (Maroc)</h1>
    <p class="mt-4 text-lg text-zinc-600">Collez l’ICE d’un client ou d’un fournisseur : l’outil contrôle le format avant que vous l’écriviez sur une facture.</p>

    <div class="mt-8 rounded-xl border border-zinc-200 bg-white p-5" x-data="{ v: '', get c() { return this.v.replace(/[\s.\-]/g, ''); }, get ok() { return /^\d{15}$/.test(this.c); } }">
        <label class="block text-sm font-semibold text-zinc-900" for="ice-in">ICE</label>
        <input id="ice-in" x-model="v" inputmode="numeric" autocomplete="off" placeholder="000000000000000" class="mt-1 w-full h-12 rounded-lg border border-zinc-300 bg-white px-3 text-lg tracking-wider text-zinc-900">
        <div x-show="c.length > 0" x-cloak class="mt-4">
            <p x-show="ok" class="rounded-lg bg-green-50 px-4 py-3 text-green-800">✓ Format valide : 15 chiffres.</p>
            <p x-show="!ok" class="rounded-lg bg-amber-50 px-4 py-3 text-amber-800"
               x-text="/\D/.test(c) ? 'L’ICE ne contient que des chiffres.' : 'Un ICE a 15 chiffres : ' + c.length + ' saisis.'"></p>
            <dl x-show="ok" class="mt-4 grid grid-cols-3 gap-3 text-center text-sm">
                <div class="rounded-lg border border-zinc-200 p-3"><dt class="text-zinc-500">Entreprise</dt><dd class="mt-1 font-mono text-base" x-text="c.slice(0, 9)"></dd></div>
                <div class="rounded-lg border border-zinc-200 p-3"><dt class="text-zinc-500">Établissement</dt><dd class="mt-1 font-mono text-base" x-text="c.slice(9, 13)"></dd></div>
                <div class="rounded-lg border border-zinc-200 p-3"><dt class="text-zinc-500">Contrôle</dt><dd class="mt-1 font-mono text-base" x-text="c.slice(13)"></dd></div>
            </dl>
        </div>
        <p class="mt-4 text-sm text-zinc-500">Cet outil vérifie le <strong>format</strong>, pas l’existence de l’entreprise. Rien n’est envoyé à nos serveurs.</p>
    </div>

    <h2 class="mt-14 mb-4 text-2xl font-bold text-zinc-900">Questions fréquentes</h2>
    <div class="space-y-4">
        @foreach ($faqs as $f)
            <div><h3 class="font-semibold text-zinc-900">{{ $f[0] }}</h3><p class="mt-1 text-zinc-700">{{ $f[1] }}</p></div>
        @endforeach
    </div>

    <div class="mt-12 rounded-xl border-l-4 border-amber-300 bg-[#fff8db] px-5 py-4">
        <p>Dans Stokito, l’ICE de chaque client et fournisseur est contrôlé pendant la saisie. <a class="font-semibold underline decoration-amber-400 decoration-2 underline-offset-4" href="{{ route('seo.generateur-facture-maroc') }}">Créer une facture avec ICE gratuitement</a> ou <a class="font-semibold underline decoration-amber-400 decoration-2 underline-offset-4" href="{{ route('blog.show', 'ice-if-rc-facturation-electronique-dgi-2026-maroc') }}">lire le guide ICE, IF, RC</a>.</p>
    </div>
</div>
@endcomponent
