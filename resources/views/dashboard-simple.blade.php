<x-app-layout>
    @php
        $u = auth()->user();
        $ar = app()->getLocale() === 'ar';
        $t = fn (string $fr, string $arTxt) => $ar ? $arTxt : $fr;
        $n = fn ($v) => \App\Support\Fmt::money($v);
        $q = fn ($v) => \App\Support\Fmt::qty($v);
        $big = 'group flex flex-col justify-between min-h-[7.5rem] p-4 rounded-2xl border border-zinc-200 bg-white shadow-sm active:scale-[0.98] transition border-t-4';
        $buttons = [
            [route('caisse.pos'), $t('Vente', 'بيع'), 'border-t-emerald-600', 'text-emerald-700 bg-emerald-50', 'M3 3h2l.4 2M7 13h10l3-8H5.4M7 13 5.4 5M7 13l-2 4h12M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2Zm8 0a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z'],
            [route('commande-fournisseurs.create'), $t('Arrivage', 'وارد'), 'border-t-amber-500', 'text-amber-700 bg-amber-50', 'M12 4v12m0 0-4-4m4 4 4-4M4 20h16'],
            [route($storesOn ? 'transferts.index' : 'magasins.index'), $t('Transfert', 'نقل'), 'border-t-cyan-500', 'text-cyan-700 bg-cyan-50', 'M7 8h12m0 0-3-3m3 3-3 3M17 16H5m0 0 3-3m-3 3 3 3'],
            [route('inventaire.create'), $t('Ajustement', 'تعديل'), 'border-t-blue-600', 'text-blue-700 bg-blue-50', 'M12 6v12M6 12h12'],
        ];
        $names = ['jour' => $t('Aujourd’hui', 'اليوم'), 'semaine' => $t('7 derniers jours', 'آخر 7 أيام'), 'annee' => $t('Cette année', 'هذه السنة')];
        $tot = $stock['total'];
    @endphp

    <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-3xl mx-auto">

        <div class="grid grid-cols-2 gap-3">
            @foreach ($buttons as [$href, $label, $border, $iconCls, $path])
                <a href="{{ $href }}" wire:navigate class="{{ $big }} {{ $border }}">
                    <span class="inline-flex items-center justify-center w-11 h-11 rounded-xl {{ $iconCls }}">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $path }}"/></svg>
                    </span>
                    <span class="text-lg font-bold text-zinc-900 mt-3">{{ $label }}</span>
                </a>
            @endforeach
        </div>

        {{-- sales of the day / week / year --}}
        <section class="bg-white border border-zinc-200 rounded-2xl shadow-sm p-4">
            <h2 class="text-sm font-semibold text-zinc-500 mb-3">{{ $t('Ventes et encaissements', 'المبيعات والتحصيل') }}</h2>
            <div class="divide-y divide-zinc-100">
                @foreach ($periods as $key => $p)
                    <div class="py-3 flex items-center justify-between gap-3">
                        <div>
                            <div class="font-semibold text-zinc-900">{{ $names[$key] }}</div>
                            <div class="text-xs text-zinc-500 tabular-nums">{{ $q($p['pieces']) }} {{ $t('pièce(s) vendue(s)', 'قطعة مباعة') }}</div>
                        </div>
                        <div class="text-end tabular-nums">
                            <div class="font-bold text-zinc-900">{{ $n($p['ventes']) }} <span class="text-xs font-medium text-zinc-400">{{ $currency }}</span></div>
                            <div class="text-xs text-emerald-700">{{ $t('Encaissé', 'المحصَّل') }} {{ $n($p['encaisse']) }}</div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- stock of the whole shop --}}
        <section class="bg-white border border-zinc-200 rounded-2xl shadow-sm p-4">
            <div class="flex items-center justify-between mb-3">
                <h2 class="text-sm font-semibold text-zinc-500">{{ $t('Stock du magasin', 'مخزون المحل') }}</h2>
                <a href="{{ route('products.index') }}" wire:navigate class="text-sm font-medium text-zinc-700 underline">{{ $t('Voir les produits', 'عرض المنتجات') }}</a>
            </div>
            @php
                $rows = [
                    [$t('Pièces en stock', 'عدد القطع'), $q($tot['pieces']), null],
                    [$t('Références (modèles)', 'عدد المراجع'), $q($tot['refs']), null],
                    [$t('Capital (prix d’achat)', 'رأس المال (الشراء)'), $n($tot['achat']), $currency],
                    [$t('Valeur de vente', 'قيمة البيع'), $n($tot['vente']), $currency],
                    [$t('Bénéfice (vente − achat)', 'الربح (البيع − الشراء)'), $n($tot['profit']), $currency],
                ];
            @endphp
            <dl class="divide-y divide-zinc-100">
                @foreach ($rows as [$label, $value, $cur])
                    <div class="py-2.5 flex items-center justify-between gap-3">
                        <dt class="text-zinc-600">{{ $label }}</dt>
                        <dd class="font-bold tabular-nums text-zinc-900 {{ $loop->last ? ($tot['profit'] < 0 ? '!text-red-600' : '!text-emerald-700') : '' }}">{{ $value }} @if ($cur)<span class="text-xs font-medium text-zinc-400">{{ $cur }}</span>@endif</dd>
                    </div>
                @endforeach
            </dl>

            @if (count($stock['stores']) > 1)
                <h3 class="text-sm font-semibold text-zinc-500 mt-5 mb-2">{{ $t('Par magasin', 'حسب المحل') }}</h3>
                <div class="space-y-2">
                    @foreach ($stock['stores'] as $s)
                        <div class="rounded-xl bg-zinc-50 border border-zinc-100 p-3">
                            <div class="font-semibold text-zinc-900">{{ $s['name'] }}</div>
                            <div class="mt-1 grid grid-cols-2 gap-x-3 gap-y-0.5 text-sm text-zinc-600 tabular-nums">
                                <span>{{ $q($s['pieces']) }} {{ $t('pièces', 'قطعة') }}</span>
                                <span>{{ $q($s['refs']) }} {{ $t('réf.', 'مرجع') }}</span>
                                <span>{{ $t('Achat', 'الشراء') }} {{ $n($s['achat']) }}</span>
                                <span>{{ $t('Vente', 'البيع') }} {{ $n($s['vente']) }}</span>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
