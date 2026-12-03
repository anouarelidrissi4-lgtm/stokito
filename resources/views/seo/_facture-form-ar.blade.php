{{-- Arabic form of the Morocco invoice generator. Same field ids as seo/_facture-form, so public/js/facture-pdf.js drives it;
     public/js/facture-pdf-ar.js gives the Arabic texts, amount in words and PDF drawing. Logo and colour: subscribers only.
     JS-only classes are safelisted in seo/_facture-form. --}}
@php
    $user = auth()->user();
    $member = $user && ! $user->isDemo();
    $unlocked = $member && \App\Support\Plans::current() !== 'free';
    $price = \App\Support\Plans::PRICES['pro']['annee']['MAD'];
    $trial = \App\Support\Plans::TRIAL_MONTHS;
    $company = [];
    if ($member) {
        $s = \App\Models\Societe::current();
        if ($s->exists && $s->country_code === 'MA') {
            $company = [
                'seller_name' => $s->name, 'seller_address' => trim($s->address . ' ' . $s->city), 'seller_email' => $s->email, 'seller_phone' => $s->phone,
                'seller_id' => $s->ice, 'iban' => $s->rib, 'seller_if' => $s->identifiant_fiscal, 'seller_rc' => $s->registre_commerce, 'seller_tp' => $s->patente, 'seller_cnss' => $s->cnss,
            ];
        }
        if ($s->exists && $unlocked) {
            $company['logo'] = $s->logoDataUri();
            $company['color'] = $s->pdfColors()['accent'];
        }
    }
    $input = 'w-full h-11 rounded-lg border-zinc-300 text-[15px] focus:border-zinc-900 focus:ring-zinc-900';
    $area = 'w-full rounded-lg border-zinc-300 text-[15px] focus:border-zinc-900 focus:ring-zinc-900';
    $label = 'block text-sm font-semibold text-zinc-500 mb-1';
    $step = 'text-lg font-bold text-zinc-900';
    $block = 'p-5 sm:p-7 border-b border-zinc-200';
    $check = 'h-5 w-5 rounded border-zinc-300 text-zinc-900 focus:ring-zinc-900';
@endphp
<style>
    #fp-app[data-franchise="1"] .fp-vat, #fp-app[data-franchise="1"] .fp-vat-only, #fp-app[data-type="devis"] .fp-invoice-only { display: none !important; }
</style>
<div id="fp-app" data-franchise="0" data-type="facture" class="rounded-2xl bg-white text-zinc-900 shadow-2xl shadow-black/30 overflow-hidden text-start">

    <div class="{{ $block }}">
        <p class="{{ $step }}">1. الوثيقة</p>
        <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl bg-amber-50 border border-amber-200 p-3">
            <label class="font-semibold text-zinc-900" for="fp-invlang">لغة الفاتورة</label>
            <select id="fp-invlang" class="h-11 rounded-lg border-zinc-300 text-[15px] focus:border-zinc-900 focus:ring-zinc-900">
                <option value="fr" selected>الفرنسية (Français)</option>
                <option value="ar">العربية</option>
            </select>
            <p class="text-sm text-zinc-600">في الفاتورة بالفرنسية اكتب الأسماء والعناوين والسلع بالحروف اللاتينية.</p>
        </div>
        <div class="mt-3 grid grid-cols-2 lg:grid-cols-6 gap-3">
            <div>
                <label class="{{ $label }}" for="fp-type">النوع</label>
                <select id="fp-type" class="{{ $input }}">
                    <option value="facture">فاتورة</option>
                    <option value="devis">عرض الأثمان</option>
                    <option value="proforma">فاتورة أولية</option>
                </select>
            </div>
            <div><label class="{{ $label }}" for="fp-number">الرقم</label><input id="fp-number" maxlength="40" dir="ltr" class="{{ $input }}"></div>
            <div><label class="{{ $label }}" for="fp-date">التاريخ</label><input id="fp-date" type="date" class="{{ $input }}"></div>
            <div><label class="{{ $label }}" for="fp-due" id="fp-due-label">تاريخ الاستحقاق</label><input id="fp-due" type="date" class="{{ $input }}"></div>
            <div class="fp-invoice-only"><label class="{{ $label }}" for="fp-service">تاريخ البيع أو الخدمة</label><input id="fp-service" type="date" class="{{ $input }}"></div>
            <div>
                <label class="{{ $label }}" for="fp-currency">العملة</label>
                <select id="fp-currency" class="{{ $input }}">
                    <option value="MAD">درهم</option>
                    <option value="EUR">أورو</option>
                </select>
            </div>
        </div>
        <div class="mt-3"><label class="{{ $label }}" for="fp-object">الموضوع (اختياري)</label><input id="fp-object" maxlength="200" dir="auto" class="{{ $input }}"></div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 border-b border-zinc-200">
        <div class="p-5 sm:p-7 lg:border-e border-b lg:border-b-0 border-zinc-200 min-w-0">
            <p class="{{ $step }}">2. البائع (أنت)</p>
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div class="col-span-2"><label class="{{ $label }}" for="fp-seller_name">الاسم أو اسم الشركة</label><input id="fp-seller_name" maxlength="120" dir="auto" autocomplete="organization" class="{{ $input }}"></div>
                <div class="col-span-2"><label class="{{ $label }}" for="fp-seller_address">العنوان</label><textarea id="fp-seller_address" rows="2" maxlength="300" dir="auto" class="{{ $area }}"></textarea></div>
                <div><label class="{{ $label }}" for="fp-seller_id">التعريف الموحد (ICE)</label><input id="fp-seller_id" maxlength="20" inputmode="numeric" dir="ltr" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="fp-seller_if">التعريف الضريبي (IF)</label><input id="fp-seller_if" maxlength="30" dir="ltr" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="fp-seller_tp">الرسم المهني (TP)</label><input id="fp-seller_tp" maxlength="30" dir="ltr" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="fp-seller_rc">السجل التجاري (RC)</label><input id="fp-seller_rc" maxlength="30" dir="auto" class="{{ $input }}"></div>
                <div class="col-span-2 sm:col-span-1"><label class="{{ $label }}" for="fp-seller_cnss">الضمان الاجتماعي (اختياري)</label><input id="fp-seller_cnss" maxlength="30" dir="ltr" class="{{ $input }}"></div>
                <div class="col-span-2 sm:col-span-1"><label class="{{ $label }}" for="fp-seller_phone">الهاتف</label><input id="fp-seller_phone" type="tel" maxlength="40" dir="ltr" class="{{ $input }}"></div>
                <div class="col-span-2"><label class="{{ $label }}" for="fp-seller_email">البريد الإلكتروني</label><input id="fp-seller_email" type="email" maxlength="120" dir="ltr" class="{{ $input }}"></div>
            </div>
        </div>
        <div class="p-5 sm:p-7 min-w-0">
            <p class="{{ $step }}">3. الزبون</p>
            <div class="mt-3 grid grid-cols-1 gap-3">
                <div><label class="{{ $label }}" for="fp-client_name">اسم الزبون</label><input id="fp-client_name" maxlength="120" dir="auto" class="{{ $input }}"></div>
                <div><label class="{{ $label }}" for="fp-client_address">العنوان</label><textarea id="fp-client_address" rows="2" maxlength="300" dir="auto" class="{{ $area }}"></textarea></div>
                <div><label class="{{ $label }}" for="fp-client_id">التعريف الموحد للزبون (ICE)</label><input id="fp-client_id" maxlength="20" inputmode="numeric" dir="ltr" class="{{ $input }}"></div>
            </div>
        </div>
    </div>

    <div class="{{ $block }}">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="{{ $step }}">4. السلع أو الخدمات</p>
            <label class="flex items-center gap-2 text-sm text-zinc-700 cursor-pointer"><input id="fp-franchise" type="checkbox" class="{{ $check }}"> فاتورة بدون ضريبة</label>
        </div>
        <div class="mt-3 hidden sm:grid grid-cols-[minmax(0,1fr)_64px_70px_96px_64px_74px_36px] gap-2 text-xs font-semibold text-zinc-500" aria-hidden="true"><span>البيان</span><span>الكمية</span><span>الوحدة</span><span>ثمن الوحدة</span><span>التخفيض %</span><span class="fp-vat">ض.ق.م %</span><span></span></div>
        <div id="fp-rows"></div>
        <button id="fp-add" type="button" class="mt-3 h-10 px-4 rounded-lg border border-zinc-300 text-sm font-semibold hover:border-zinc-900">+ إضافة سطر</button>

        <div class="mt-5 ms-auto max-w-sm rounded-xl border border-zinc-200 bg-zinc-50 p-4 text-[15px]">
            <div class="flex justify-between gap-3 fp-vat-only"><span class="text-zinc-500">المجموع دون الرسوم</span><span id="fp-t-ht" class="font-semibold"></span></div>
            <div class="flex justify-between gap-3 fp-vat-only"><span class="text-zinc-500">الضريبة على القيمة المضافة</span><span id="fp-t-tva" class="font-semibold"></span></div>
            <div class="flex justify-between gap-3"><span class="text-zinc-500">المجموع باحتساب الرسوم</span><span id="fp-t-ttc" class="font-semibold"></span></div>
            <label class="fp-invoice-only mt-2 flex items-center justify-between gap-3"><span class="text-zinc-500">المبلغ المؤدى سلفا</span><input id="fp-paid" inputmode="decimal" placeholder="0" dir="ltr" class="w-32 h-9 rounded-md border-zinc-300 text-sm text-end focus:border-zinc-900 focus:ring-zinc-900"></label>
            <div class="fp-invoice-only mt-3 pt-3 border-t border-zinc-200 flex justify-between gap-3 text-lg font-bold"><span>الصافي للأداء</span><span id="fp-t-due"></span></div>
            <p id="fp-t-words" class="mt-2 text-sm leading-relaxed text-zinc-500"></p>
        </div>
    </div>

    <div class="{{ $block }}">
        <p class="{{ $step }}">5. الأداء والملاحظات</p>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
                <label class="{{ $label }}" for="fp-payment_mode">طريقة الأداء</label>
                <select id="fp-payment_mode" class="{{ $input }}">
                    <option value="">—</option>
                    <option value="Espèces">نقدا</option>
                    <option value="Virement bancaire" selected>تحويل بنكي</option>
                    <option value="Chèque">شيك</option>
                    <option value="Effet de commerce">كمبيالة</option>
                    <option value="Carte bancaire">بطاقة بنكية</option>
                </select>
            </div>
            <div><label class="{{ $label }}" for="fp-iban">الحساب البنكي RIB (اختياري)</label><input id="fp-iban" maxlength="60" dir="ltr" class="{{ $input }}"></div>
            <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-terms">شروط الأداء</label><input id="fp-terms" maxlength="200" dir="auto" value="Paiement à 30 jours." class="{{ $input }}"></div>
            <div class="sm:col-span-2"><label class="{{ $label }}" for="fp-notes">ملاحظات (اختياري)</label><textarea id="fp-notes" rows="2" maxlength="600" dir="auto" class="{{ $area }}"></textarea></div>
        </div>
        <label class="mt-4 flex items-center gap-2 text-sm text-zinc-700 cursor-pointer"><input id="fp-words" type="checkbox" checked class="{{ $check }}"> كتابة المبلغ بالحروف</label>
    </div>

    <div id="personnalisation" class="{{ $block }} bg-amber-50 scroll-mt-24">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="{{ $step }}">6. شعارك ولونك</p>
            <span class="rounded-full bg-zinc-900 text-white text-xs font-semibold px-3 py-1">{{ $unlocked ? 'مفعل' : 'خاص بالمشتركين' }}</span>
        </div>
        <div class="mt-3 flex flex-wrap items-end gap-4 {{ $unlocked ? '' : 'opacity-50' }}">
            <div class="min-w-0">
                <label class="{{ $label }}" for="fp-logo">الشعار (PNG أو JPG أو WebP)</label>
                <input id="fp-logo" type="file" accept="image/png,image/jpeg,image/webp" class="block max-w-full text-sm" @disabled(! $unlocked)>
            </div>
            <img id="fp-logo-preview" alt="معاينة الشعار" class="hidden h-12 w-auto max-w-[160px] object-contain bg-white border border-zinc-200 rounded-md p-1">
            @if ($unlocked)
                <button id="fp-logo-remove" type="button" class="hidden h-10 px-3 rounded-lg text-sm font-semibold text-zinc-500 hover:text-red-600">إزالة</button>
            @endif
            <div>
                <label class="{{ $label }}" for="fp-color">اللون</label>
                <input id="fp-color" type="color" value="#ffcc00" class="h-11 w-20 rounded-lg border border-zinc-300 bg-white p-1" @disabled(! $unlocked)>
            </div>
        </div>
        @unless ($unlocked)
            <p class="mt-4 text-[15px] leading-relaxed text-zinc-700">
                @if ($member)
                    حسابك في الباقة المجانية. إضافة الشعار واللون في هذه الأداة ضمن الاشتراكات (Pro: {{ $price }} درهم في السنة).
                @else
                    الشعار واللون خاصان بالمشتركين: {{ $trial }} أشهر من Premium مجانا عند التسجيل دون بطاقة بنكية، ثم Pro بـ {{ $price }} درهم في السنة. بعد تسجيل الدخول ارجع إلى هذه الصفحة: ما كتبته محفوظ في متصفحك.
                @endif
            </p>
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($member)
                    <a href="{{ route('abonnement') }}" class="ind-btn bg-zinc-900 text-white">عرض الاشتراكات</a>
                @else
                    <a href="{{ route('register') }}" class="ind-btn bg-zinc-900 text-white">أنشئ حسابك وفعل الشعار</a>
                    <a href="{{ route('login') }}" class="ind-btn bg-white text-zinc-900 border border-zinc-300">لدي حساب</a>
                @endif
            </div>
            <p class="mt-3 text-xs text-zinc-500">داخل برنامج Stokito نفسه يمكن للحساب المجاني أيضا إضافة شعاره، مع {{ \App\Support\Plans::FREE_INVOICES_PER_MONTH }} فواتير في الشهر.</p>
        @endunless
    </div>

    <div class="p-5 sm:p-7 flex flex-col sm:flex-row sm:items-center gap-3">
        <button id="fp-download" type="button" class="h-12 px-7 rounded-lg bg-[#ffcc00] text-zinc-900 font-bold hover:brightness-95">تحميل الفاتورة PDF</button>
        <button id="fp-reset" type="button" class="h-12 px-4 rounded-lg text-sm font-semibold text-zinc-500 hover:text-red-600">مسح الكل</button>
        <p id="fp-msg" role="status" class="text-sm data-[level=error]:text-red-600 data-[level=ok]:text-zinc-600"></p>
    </div>
</div>
<?php $stkConfig = ['country' => 'MA', 'lang' => 'ar', 'unlocked' => $unlocked, 'company' => (object) $company]; ?>
<script>window.STK_FACTURE = @json($stkConfig);</script>
<script src="/js/jspdf-4.2.1.min.js" defer></script>
<script src="/js/jspdf-autotable-5.0.9.min.js" defer></script>
<script src="/js/facture-pdf-ar.js?v=20261203c" defer></script>
<script src="/js/facture-pdf.js?v=20261203c" defer></script>
