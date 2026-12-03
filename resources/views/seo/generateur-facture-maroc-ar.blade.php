{{-- SEO tool page (AR, Maroc) « نموذج فاتورة المغرب » (2026-12-03). Arabic keywords: نموذج فاتورة المغرب، إنشاء فاتورة مجانا، فاتورة المقاول الذاتي،
     عرض الأثمان، المبلغ بالحروف (no search volumes known). Legal facts: CGI 2026 (French official text, finances.gov.ma), art. 99, 145-III/VIII/IX/XI;
     the Arabic wording here is our own translation, said on the page. Tool: seo/_facture-form-ar. --}}
@php
    $url = route('seo.generateur-facture-maroc-ar');
    $french = route('seo.generateur-facture-maroc');
    $free = \App\Support\Plans::FREE_INVOICES_PER_MONTH;
    $price = \App\Support\Plans::PRICES['pro']['annee']['MAD'];
    $trial = \App\Support\Plans::TRIAL_MONTHS;
    $cgi = 'https://www.finances.gov.ma/Publication/dgi/2025/CGI-2026-FR.pdf';
    $faqs = [
        ['كيف أنشئ فاتورة في المغرب مجانا؟', 'املأ النموذج أعلى هذه الصفحة: معلوماتك (التعريف الموحد والتعريف الضريبي والرسم المهني)، ثم الزبون وتعريفه الموحد، ثم السلع أو الخدمات وطريقة الأداء، واضغط على «تحميل الفاتورة PDF». الخدمة مجانية ودون تسجيل.'],
        ['هل تكون الفاتورة بالفرنسية أم بالعربية؟', 'تختار بنفسك. الفاتورة تخرج بالفرنسية في البداية، وهو ما يستعمله كثير من الزبناء، ويمكنك اختيار العربية من خانة «لغة الفاتورة». في الفاتورة بالفرنسية اكتب الأسماء والسلع بالحروف اللاتينية.'],
        ['ما هي البيانات الإلزامية في الفاتورة بالمغرب؟', 'تنص المادة 145 من المدونة العامة للضرائب على: هوية البائع، ورقم تعريفه الضريبي ورقم الرسم المهني، وتاريخ العملية، واسم الزبون وعنوانه وتعريفه الموحد، والأثمنة والكميات وطبيعة السلع أو الخدمات، ومبلغ الضريبة على القيمة المضافة بشكل منفصل، ومراجع وطريقة الأداء. كما يجب ذكر التعريف الموحد للمقاولة للبائع.'],
        ['ما هي نسبة الضريبة على القيمة المضافة في الفاتورة؟', 'تحدد المادة 99 من المدونة العامة للضرائب لسنة 2026 نسبتين: 20% و10% (الإيواء والمطاعم مثلا). وبعض العمليات معفاة: في هذه الحالة يشار إلى الإعفاء بدل الضريبة.'],
        ['هل تسري هذه البيانات على المقاول الذاتي؟', 'تنص المادة 145 على أنها لا تطبق على الأشخاص الذاتيين الخاضعين لنظام المساهمة المهنية الموحدة أو نظام المقاول الذاتي. ومع ذلك قد يطلب منك زبون مهني وثيقة كاملة: استشر مصلحة الضرائب التابع لها.'],
        ['كيف أضيف شعاري إلى الفاتورة؟', 'الشعار واللون خاصان بالمشتركين: أنشئ حسابا (' . $trial . ' أشهر من Premium مجانا دون بطاقة بنكية)، ثم ارجع إلى هذه الصفحة وأضفهما. بعد ذلك تكلف باقة Pro ' . $price . ' درهم في السنة.'],
        ['هل ترسل معلوماتي إلى Stokito؟', 'لا. يتم إنشاء ملف PDF داخل متصفحك، وما تكتبه لا يرسل إلى خادمنا.'],
    ];
    $jsonLd = json_encode(['@context' => 'https://schema.org', '@graph' => [
        ['@type' => 'WebApplication', 'name' => 'نموذج فاتورة المغرب', 'url' => $url, 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Tous (navigateur web)', 'inLanguage' => 'ar-MA', 'isAccessibleForFree' => true,
            'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'MAD'], 'publisher' => ['@type' => 'Organization', '@id' => 'https://stokito.com/#org', 'name' => 'Stokito', 'url' => url('/')]],
        ['@type' => 'BreadcrumbList', 'itemListElement' => [
            ['@type' => 'ListItem', 'position' => 1, 'name' => 'الرئيسية', 'item' => url('/')],
            ['@type' => 'ListItem', 'position' => 2, 'name' => 'نموذج فاتورة المغرب', 'item' => $url],
        ]],
        ['@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f[1]]], $faqs)],
    ]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
@endphp
@component('layouts.public', [
    'title' => 'نموذج فاتورة المغرب PDF: أنشئ فاتورة مجانا | Stokito',
    'description' => 'نموذج فاتورة جاهز للتعبئة بالمغرب: التعريف الموحد، الضريبة على القيمة المضافة 20% أو 10%، المبلغ بالحروف بالدرهم. حمل الفاتورة PDF مجانا ودون تسجيل.',
    'canonical' => $url,
    'jsonLd' => $jsonLd,
    'alternates' => ['ar-MA' => $url, 'fr-MA' => $french],
])
<div>
    <section class="bg-zinc-900 text-white">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 pt-10 pb-14">
            <nav aria-label="breadcrumb" class="text-sm text-zinc-400"><a href="{{ url('/') }}" class="hover:text-white">الرئيسية</a> <span aria-hidden="true">/</span> <span class="text-zinc-300">نموذج فاتورة المغرب</span></nav>
            <p class="mt-8 text-sm font-semibold text-amber-300">المغرب · بالدرهم · مجانا · دون تسجيل · <a href="{{ $french }}" hreflang="fr" lang="fr" class="underline">Version française</a></p>
            <h1 class="mt-3 text-4xl sm:text-5xl font-extrabold leading-[1.25]">نموذج فاتورة المغرب: <span class="text-amber-300">أنشئ فاتورتك PDF مجانا</span></h1>
            <p class="mt-5 mb-8 max-w-3xl text-lg text-zinc-300 leading-loose">املأ النموذج بالعربية وحمل فاتورتك بالفرنسية أو بالعربية: التعريف الموحد للمقاولة، التعريف الضريبي، الرسم المهني، الضريبة على القيمة المضافة، طريقة الأداء والمبلغ بالحروف. تصلح أيضا لعرض الأثمان والفاتورة الأولية.</p>
            @include('seo._facture-form-ar')
        </div>
    </section>

    <article class="max-w-3xl mx-auto px-4 sm:px-6 py-12 text-[18px] leading-loose text-zinc-700 [&_h2]:font-bold [&_h2]:text-zinc-900 [&_h2]:text-2xl [&_h2]:mt-12 [&_h2]:mb-4 [&_h2]:pt-4 [&_h2]:border-t [&_h2]:border-zinc-200 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-zinc-900 [&_h3]:mt-8 [&_h3]:mb-2 [&_p]:mb-4 [&_strong]:text-zinc-900 [&_ul]:list-disc [&_ul]:ps-6 [&_ul]:mb-6 [&_ul]:space-y-2 [&_ol]:list-decimal [&_ol]:ps-6 [&_ol]:mb-6 [&_ol]:space-y-2 [&_a]:font-semibold [&_a]:text-zinc-900 [&_a]:underline [&_a]:decoration-[#ffcc00] [&_a]:decoration-2 [&_a]:underline-offset-4">

        <h2 id="mentions" class="!mt-0 !border-0 !pt-0">البيانات الإلزامية في الفاتورة بالمغرب</h2>
        <p>تنص <strong>المادة 145-III</strong> من المدونة العامة للضرائب لسنة 2026 على فواتير <strong>مرقمة مسبقا ومستخرجة من سلسلة متصلة</strong> (أو صادرة عن نظام معلوماتي حسب سلسلة متصلة)، تتضمن إضافة إلى البيانات التجارية المعتادة:</p>
        <ol>
            <li>هوية البائع؛</li>
            <li>رقم التعريف الضريبي ورقم الرسم المهني؛</li>
            <li>تاريخ العملية؛</li>
            <li>الاسم أو العنوان التجاري للزبون وعنوانه، مع <strong>التعريف الموحد للمقاولة</strong> الخاص به؛</li>
            <li>الأثمنة والكمية وطبيعة السلع المبيعة أو الأشغال أو الخدمات؛</li>
            <li>مبلغ الضريبة على القيمة المضافة بشكل منفصل (أو الإشارة إلى الإعفاء أو النظام الواقف)؛</li>
            <li>مراجع و<strong>طريقة الأداء</strong>؛</li>
            <li>كل البيانات الأخرى التي تنص عليها القوانين.</li>
        </ol>
        <p>وتضيف <strong>المادة 145-VIII</strong> إلزامية ذكر <strong>التعريف الموحد للمقاولة الخاص بك</strong> في الفواتير والوثائق التي تقوم مقامها. وفي البيع للأفراد يمكن أن تقوم تذكرة الصندوق مقام الفاتورة.</p>

        <h2 id="tva">الضريبة على القيمة المضافة: 20% أو 10%</h2>
        <p>تحدد المادة 99 نسبة <strong>20%</strong>، أو <strong>10%</strong> للعمليات التي تعددها (كالإيواء والمطاعم). تأكد من النسبة الخاصة بنشاطك قبل إصدار الفاتورة. وبالنسبة لعملية معفاة اختر «فاتورة بدون ضريبة» واكتب السبب في الملاحظات.</p>

        <h2 id="auto">فاتورة المقاول الذاتي</h2>
        <p>تنص المادة 145-XI على أن هذه المادة لا تطبق على الأشخاص الذاتيين الخاضعين لنظام <strong>المقاول الذاتي</strong> أو المساهمة المهنية الموحدة. يمكنك استعمال النموذج لتقديم وثيقة واضحة لزبونك، مع اختيار «فاتورة بدون ضريبة» إن كنت لا تفوترها.</p>

        <h2 id="informatique">الفوترة المعلوماتية</h2>
        <p>تنص المادة 145-IX على أن تتوفر المقاولات المعنية على <strong>نظام معلوماتي للفوترة</strong> يستجيب لمعايير تقنية تحددها الإدارة، وتحدد كيفيات التطبيق بنص تنظيمي حسب أنشطة كل قطاع. هذه الأداة لا نقدمها على أنها مطابقة لتلك المعايير.</p>

        <h2 id="logiciel">هل تصدر الفواتير باستمرار؟</h2>
        <p>هذه الأداة تنشئ وثيقة واحدة في كل مرة: لا تتبع ترقيم الفواتير ولا الأداءات ولا ديون الزبناء. الباقة المجانية في Stokito تشمل عروض الأثمان وأذونات التسليم والمخزون و{{ $free }} فواتير في الشهر، مع تتبع الشيكات والكمبيالات؛ وباقة Pro ({{ $price }} درهم في السنة) تجعل الفواتير غير محدودة.</p>
        <div class="my-8 flex flex-wrap gap-3">
            <a href="{{ route('register') }}" class="ind-btn bg-[#ffcc00] !text-[#111] !no-underline">أنشئ حسابا مجانيا</a>
            <a href="https://wa.me/212676035777" target="_blank" rel="noopener" class="ind-btn bg-zinc-900 !text-white !no-underline">راسلنا على واتساب</a>
        </div>

        <h2 id="faq">أسئلة شائعة</h2>
        @foreach ($faqs as [$q, $a])
            <h3>{{ $q }}</h3>
            <p>{{ $a }}</p>
        @endforeach
        <p class="text-sm text-zinc-500">المصدر: <a href="{{ $cgi }}" target="_blank" rel="noopener">المدونة العامة للضرائب 2026 (النسخة الفرنسية، finances.gov.ma)</a>، المادتان 99 و145، تم الاطلاع عليها في 3 دجنبر 2026. الصياغة العربية أعلاه ترجمة من إعدادنا وليست نصا رسميا. تساعدك هذه الأداة على تنسيق الوثيقة وتبقى مسؤولا عن محتواها، ولا تغني عن رأي محاسب.</p>
    </article>
</div>
@endcomponent
