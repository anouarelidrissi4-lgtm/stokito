@props(['model' => 'ice'])
{{-- ICE check (Maroc), 2026-12-11: 15 digits + control key (last 2 digits = 97 - ((first 13 digits x 100) mod 97)).
     Key verified on 11 real ICEs. Proves the number is well formed, NOT that the company exists. Warning only, never blocks. --}}
<div x-data="{
        v: $wire.entangle('{{ $model }}'),
        get c() { return String(this.v ?? '').replace(/[\s.\-]/g, ''); },
        get digits() { return /^\d+$/.test(this.c); },
        get full() { return /^\d{15}$/.test(this.c); },
        get keyOk() { var r = 0; for (var i = 0; i < 13; i++) r = (r * 10 + (+this.c[i])) % 97; return (97 - (r * 100) % 97) === +this.c.slice(13); },
     }" x-show="c.length > 0" x-cloak class="mt-1 text-xs">
    <p x-show="full && keyOk" class="text-green-700">✓ ICE valide (15 chiffres, clé de contrôle correcte)</p>
    <p x-show="full && !keyOk" class="text-amber-700">⚠ La clé de contrôle ne correspond pas : un chiffre est sûrement mal recopié, vérifiez l’ICE.</p>
    <p x-show="!full" class="text-amber-700" x-text="!digits ? 'L’ICE ne contient que des chiffres.' : 'L’ICE a 15 chiffres (' + c.length + ' saisis).'"></p>
</div>
