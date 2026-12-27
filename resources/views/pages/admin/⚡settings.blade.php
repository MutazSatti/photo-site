<?php

use App\Models\HomeBlock;
use App\Models\Media;
use App\Models\Setting;
use App\Services\ImageService;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Layout('layouts::admin', ['title' => 'الإعدادات'])] class extends Component
{
    use WithFileUploads;

    #[Url(as: 'tab')]
    public string $tab = 'home';

    /** @var array<string, string> */
    public array $values = [];

    /** @var array<string, string> */
    #[Locked]
    public array $originalValues = [];

    public $portrait = null;

    public $hero = null;

    public $logo = null;

    public $favicon = null;

    public $ogImage = null;

    /** الصفحة الجاري تحرير سيو‌ها في تبويب السيو. */
    public string $seoPage = 'home';

    /** @var array<string, string> */
    public array $seoValues = [];

    /** خيارات مظهر الشعار — مجموعة logo، تُصيَّر داخل بطاقة الشعار. */
    public array $logoOpts = [];

    public array $tabs = [
        'home' => ['label' => 'الصفحة الرئيسية', 'icon' => 'home'],
        'general' => ['label' => 'نبذة وأرقام', 'icon' => 'user'],
        'contact' => ['label' => 'التواصل', 'icon' => 'phone'],
        'social' => ['label' => 'التواصل الاجتماعي', 'icon' => 'instagram-solid'],
        'seo' => ['label' => 'السيو', 'icon' => 'search'],
    ];

    public function mount(): void
    {
        $this->loadValues();
        $this->loadLogoOptions();
        $this->loadSeoValues();
        $this->loadBlockText();
    }

    /** المفاتيح التي يمثّلها مربّع اختيار، فتحتاج boolean لا نصًّا. */
    private const BOOL_OPTIONS = ['logo_adapt_dark'];

    /** الصفحات الثابتة القابلة للتحرير، ومفاتيحها ومساراتها. */
    public function seoPages(): array
    {
        return [
            'home' => ['label' => 'الرئيسية', 'route' => 'home', 'icon' => 'home'],
            'portfolio' => ['label' => 'المعرض', 'route' => 'portfolio', 'icon' => 'images'],
            'about' => ['label' => 'النبذة', 'route' => 'about', 'icon' => 'user'],
            'contact' => ['label' => 'التواصل', 'route' => 'contact', 'icon' => 'phone'],
            'faq' => ['label' => 'الأسئلة', 'route' => 'faq', 'icon' => 'help'],
        ];
    }

    /** مفاتيح الإعدادات لصفحة ما — الرئيسية تستخدم المفاتيح العامة. */
    private function seoKeys(string $page): array
    {
        return $page === 'home'
            ? ['title' => 'seo_title', 'description' => 'seo_description']
            : ['title' => "seo_{$page}_title", 'description' => "seo_{$page}_description"];
    }

    private function loadSeoValues(): void
    {
        $keys = $this->seoKeys($this->seoPage);

        $this->seoValues = [
            'title' => (string) Setting::get($keys['title'], ''),
            'description' => (string) Setting::get($keys['description'], ''),
        ];
    }

    public function updatedSeoPage(): void
    {
        $this->loadSeoValues();
        $this->resetErrorBag();
    }

    public function saveSeoPage(): void
    {
        $this->validate([
            'seoValues.title' => ['nullable', 'string', 'max:120'],
            'seoValues.description' => ['nullable', 'string', 'max:320'],
        ], [
            'seoValues.title.max' => 'العنوان طويل — 120 حرفًا كحد أقصى.',
            'seoValues.description.max' => 'الوصف طويل — 320 حرفًا كحد أقصى.',
        ]);

        $keys = $this->seoKeys($this->seoPage);

        Setting::put($keys['title'], $this->seoValues['title'] ?? '');
        Setting::put($keys['description'], $this->seoValues['description'] ?? '');

        // مفتاحا الرئيسية من مجموعة seo، وهي ضمن values — فلولا هذا لكتب
        // زرّ الحفظ العام فوقهما القيمة التي قُرئت عند فتح الصفحة
        foreach ($keys as $field => $key) {
            if (array_key_exists($key, $this->values)) {
                $this->values[$key] = (string) ($this->seoValues[$field] ?? '');
                $this->originalValues[$key] = $this->values[$key];
            }
        }

        $this->flushCaches();

        $this->dispatch('notify', message: 'حُفظ سيو الصفحة.');
    }

    #[Computed]
    public function ogImageMedia(): ?Media
    {
        return Media::where('usage', 'og_default')->first();
    }

    public function saveOgImage(ImageService $images): void
    {
        $this->validate([
            'ogImage' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max_upload_kb()],
        ], [
            'ogImage.required' => 'اختر صورة أولًا.',
            'ogImage.image' => 'الملف يجب أن يكون صورة.',
        ]);

        $images->replaceForUsage(
            file: $this->ogImage,
            usage: 'og_default',
            alt: config('site.owner_name').' — صورة المشاركة',
        );

        $this->reset('ogImage');
        unset($this->ogImageMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُدّثت صورة المشاركة.');
    }

    public function deleteOgImage(): void
    {
        Media::where('usage', 'og_default')->get()->each->delete();

        unset($this->ogImageMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُذفت صورة المشاركة.');
    }

    private function loadLogoOptions(): void
    {
        $this->logoOpts = Setting::query()
            ->where('group', 'logo')
            ->pluck('value', 'key')
            ->map(fn ($value, $key) => in_array($key, self::BOOL_OPTIONS, true)
                ? $value === '1'
                : (string) $value)
            ->all();
    }

    /**
     * قيم كل تبويبات هذه الشاشة، لا تبويبها الظاهر وحده.
     *
     * كانت تُحمَّل للتبويب الظاهر ثم تُستبدل عند الانتقال إلى غيره، فما كُتب في
     * حقلٍ ولم يُحفظ يُمحى بلا إنذار: يكتب المالك بريدًا جديدًا في «التواصل»،
     * ثم ينتقل إلى «نبذة وأرقام» ليعدّل سنوات الخبرة ويحفظ، فيجد البريد وقد
     * عاد إلى ما كان — ويبدو كأن تعديل السنوات هو الذي غيّره.
     *
     * والتحميل مرّة واحدة يجعل الشاشة نموذجًا واحدًا كما يراها المالك: زرّ
     * الحفظ يحفظ ما كتبه في أي تبويب.
     *
     * ومجموعتا الشعار وسيو الصفحات مستثناتان: لهما نموذجاهما وزرّاهما، وضمّهما
     * هنا يعني أن حفظًا لاحقًا يكتب فوقهما قيمًا قديمة قُرئت عند فتح الصفحة.
     */
    private function loadValues(): void
    {
        $this->values = Setting::query()
            ->whereIn('group', array_keys($this->tabs))
            ->orderBy('sort_order')
            ->pluck('value', 'key')
            ->map(fn ($v) => (string) $v)
            ->all();
        $this->originalValues = $this->values;
    }

    public function updatedTab(): void
    {
        // تبقى التعديلات غير المحفوظة عبر التبويبات؛ ولا تُكتب قيم قديمة لم تُعدّل.
        $this->resetErrorBag();
    }

    #[Computed]
    public function fields()
    {
        return Setting::query()->where('group', $this->tab)->orderBy('sort_order')->get();
    }

    #[Computed]
    public function portraitMedia(): ?Media
    {
        return Media::where('usage', 'owner_portrait')->first();
    }

    #[Computed]
    public function heroMedia(): ?Media
    {
        return Media::where('usage', 'hero')->first();
    }

    #[Computed]
    public function logoMedia(): ?Media
    {
        return Media::where('usage', 'logo')->first();
    }

    #[Computed]
    public function faviconMedia(): ?Media
    {
        return Media::where('usage', 'favicon')->first();
    }

    #[Computed]
    public function homeBlocks()
    {
        return HomeBlock::query()->ordered()->get();
    }

    /**
     * ينقل عنصرًا خطوة، ثم يعيد ترقيم الجميع من الصفر.
     *
     * العنصر المثبّت لا يتحرّك ولا يُتخطّى: الواجهة يجب أن تبقى أوّل ما يراه
     * الزائر، وإتاحة نقلها تحت عناصر أخرى تُنتج صفحة بلا مدخل.
     */
    public function moveBlock(int $id, string $direction): void
    {
        $blocks = HomeBlock::query()->ordered()->get()->values();
        $from = $blocks->search(fn (HomeBlock $b) => $b->id === $id);

        if ($from === false || $blocks[$from]->is_locked) {
            return;
        }

        $to = $direction === 'up' ? $from - 1 : $from + 1;

        if ($to < 0 || $to >= $blocks->count() || $blocks[$to]->is_locked) {
            return;
        }

        $reordered = $blocks->all();
        [$reordered[$from], $reordered[$to]] = [$reordered[$to], $reordered[$from]];

        foreach ($reordered as $position => $block) {
            if ($block->sort_order !== $position) {
                $block->update(['sort_order' => $position]);
            }
        }

        unset($this->homeBlocks);
    }

    public function toggleBlock(int $id): void
    {
        $block = HomeBlock::findOrFail($id);

        if ($block->is_locked) {
            return;
        }

        $block->update(['is_active' => ! $block->is_active]);

        HomeBlock::forget();
        unset($this->homeBlocks);
    }

    /**
     * عناوين العناصر ومقدّماتها، مفهرسة بالمعرّف.
     *
     * تُحمَّل من القاعدة لا من التعريفات: الحقل الفارغ هنا يعني «استعمل
     * المبدئي»، فلو ملأناه بالمبدئي لصار كل عنصر محرَّرًا بمجرد فتح الصفحة
     * وانقطع عن أي تحسين لاحق في نصوص الشيفرة.
     *
     * @var array<int, array{title: string, subtitle: string}>
     */
    public array $blockText = [];

    public function loadBlockText(): void
    {
        foreach (HomeBlock::query()->ordered()->get() as $block) {
            $this->blockText[$block->id] = [
                'title' => (string) $block->title,
                'subtitle' => (string) $block->subtitle,
            ];
        }
    }

    public function saveBlockText(int $id): void
    {
        $block = HomeBlock::findOrFail($id);

        $this->validate([
            'blockText.'.$id.'.title' => ['nullable', 'string', 'max:120'],
            'blockText.'.$id.'.subtitle' => ['nullable', 'string', 'max:400'],
        ], [], [
            'blockText.'.$id.'.title' => 'العنوان',
            'blockText.'.$id.'.subtitle' => 'المقدّمة',
        ]);

        // الفراغ يُحفظ null لا سلسلة فارغة، فيقرأه النموذج «أعد المبدئي»
        $block->update([
            'title' => trim($this->blockText[$id]['title'] ?? '') ?: null,
            'subtitle' => trim($this->blockText[$id]['subtitle'] ?? '') ?: null,
        ]);

        HomeBlock::forget();
        unset($this->homeBlocks);
        $this->loadBlockText();

        $this->dispatch('notify', message: 'حُدّث نصّ العنصر.');
    }

    public function save(): void
    {
        $rules = [];

        $fields = Setting::query()->whereIn('group', array_keys($this->tabs))->get()->keyBy('key');
        $dirty = array_filter($this->values, fn ($value, $key) => $fields->has($key)
            && (string) $value !== (string) ($this->originalValues[$key] ?? ''), ARRAY_FILTER_USE_BOTH);

        foreach ($dirty as $key => $value) {
            $field = $fields->get($key);
            $rules["values.{$key}"] = match ($key) {
                'contact_email' => ['required', 'email:rfc', 'max:254'],
                'contact_phone', 'contact_whatsapp' => ['required', 'string', 'max:30', 'regex:/^[+0-9٠-٩۰-۹()\\s-]+$/u',
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! preg_match('/^[1-9][0-9]{8,14}$/D', contact_digits((string) $value))) {
                            $fail('أدخل رقم هاتف صحيحًا بصيغة محلية أو دولية.');
                        }
                    }],
                'hero_cta_destination', 'header_cta_destination', 'service_cta_destination' => ['required', 'in:contact,whatsapp'],
                'header_cta', 'hero_cta', 'service_cta_label' => ['nullable', 'string', 'max:60', 'not_regex:/@/'],
                'contact_city' => ['required', 'string', 'max:80'],
                default => match ($field->type) {
                    'number' => ['nullable', 'numeric', 'min:0'],
                    'url' => ['nullable', 'url:http,https', 'max:300'],
                    'textarea' => ['nullable', 'string', 'max:5000'],
                    default => ['nullable', 'string', 'max:500'],
                },
            };
        }

        $this->validate($rules, [
            'values.*.url' => 'أدخل رابطًا صحيحًا يبدأ بـ https://',
            'values.*.numeric' => 'أدخل رقمًا صحيحًا.',
        ]);

        /*
         * الكتابة عبر النموذج لا عبر باني الاستعلام.
         *
         * update() على الباني لا يحرّك updated_at، وبصمة المزامنة مع قاعدة
         * بيانات المتصفح تُبنى من MAX(updated_at) في كل جدول — فكان تعديل أي
         * إعداد لا يغيّر البصمة، ويبقى ما في المتصفح قديمًا بلا انتهاء.
         */
        foreach ($dirty as $key => $value) {
            Setting::put($key, $key === 'contact_whatsapp' ? contact_digits((string) $value) : trim((string) $value));
        }
        $this->loadValues();

        $this->flushCaches();

        $images = app(ImageService::class);
        if ($this->hero) {
            $this->saveHero($images);
        }
        if ($this->portrait) {
            $this->savePortrait($images);
        }
        if ($this->logo) {
            $this->saveLogo($images);
        }
        if ($this->favicon) {
            $this->saveFavicon($images);
        }
        if ($this->ogImage) {
            $this->saveOgImage($images);
        }

        $this->dispatch('notify', message: 'حُفظت الإعدادات.');
    }

    public function savePortrait(ImageService $images): void
    {
        $this->validate([
            'portrait' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max_upload_kb()],
        ], [
            'portrait.required' => 'اختر صورة أولًا.',
            'portrait.image' => 'الملف يجب أن يكون صورة.',
        ]);

        $images->replaceForUsage(
            file: $this->portrait,
            usage: 'owner_portrait',
            alt: config('site.owner_name').' — '.config('site.job_title').' في '.site_city(),
        );

        $this->reset('portrait');
        unset($this->portraitMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُدّثت الصورة الشخصية.');
    }

    public function saveHero(ImageService $images): void
    {
        $this->validate([
            'hero' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max_upload_kb()],
        ], [
            'hero.required' => 'اختر صورة أولًا.',
            'hero.image' => 'الملف يجب أن يكون صورة.',
        ]);

        $images->replaceForUsage(
            file: $this->hero,
            usage: 'hero',
            alt: 'تصوير فعالية في قاعة كبرى — '.config('site.owner_name').'، مصور في '.site_city(),
        );

        $this->reset('hero');
        unset($this->heroMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُدّثت صورة الواجهة.');
    }

    public function deleteHero(): void
    {
        Media::where('usage', 'hero')->get()->each->delete();

        unset($this->heroMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُذفت صورة الواجهة.');
    }

    public function deletePortrait(): void
    {
        Media::where('usage', 'owner_portrait')->get()->each->delete();

        unset($this->portraitMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُذفت الصورة الشخصية.');
    }

    public function saveLogo(ImageService $images): void
    {
        $this->validate([
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:'.max_upload_kb()],
        ], [
            'logo.required' => 'اختر صورة أولًا.',
            'logo.image' => 'الملف يجب أن يكون صورة.',
        ]);

        $images->replaceForUsage(
            file: $this->logo,
            usage: 'logo',
            alt: config('site.owner_name').' — شعار الموقع',
        );

        $this->reset('logo');
        unset($this->logoMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُدّث الشعار.');
    }

    public function deleteLogo(): void
    {
        Media::where('usage', 'logo')->get()->each->delete();

        unset($this->logoMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُذف الشعار — عادت الأيقونة الافتراضية.');
    }

    public function saveLogoOptions(): void
    {
        $this->validate([
            'logoOpts.logo_max_height' => ['required', 'integer', 'min:16', 'max:200'],
            'logoOpts.logo_base_color' => ['required', 'in:black,white'],
            'logoOpts.brand_name' => ['nullable', 'string', 'max:60'],
            'logoOpts.brand_tagline' => ['nullable', 'string', 'max:80'],
            'logoOpts.brand_text_header' => ['required', 'in:both,name,none'],
            'logoOpts.brand_text_footer' => ['required', 'in:both,name,none'],
            'logoOpts.brand_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ], [
            'logoOpts.logo_max_height.required' => 'حدّد الارتفاع الأقصى.',
            'logoOpts.logo_max_height.min' => 'الارتفاع الأدنى 16 بكسل.',
            'logoOpts.logo_max_height.max' => 'الارتفاع الأقصى 200 بكسل.',
            'logoOpts.brand_name.max' => 'الاسم طويل — 60 حرفًا كحد أقصى.',
            'logoOpts.brand_tagline.max' => 'الوصف طويل — 80 حرفًا كحد أقصى.',
            'logoOpts.brand_color.regex' => 'اللون بصيغة ست خانات مثل #d9861c.',
        ]);

        // مربّع الاختيار يعيد boolean، وبقية الحقول نصوصًا.
        // التخزين موحَّد كنص ليقرأه Setting::get بلا تحويل.
        foreach ($this->logoOpts as $key => $value) {
            Setting::put($key, is_bool($value) ? ($value ? '1' : '0') : (string) $value);
        }

        $this->flushCaches();

        $this->dispatch('notify', message: 'حُفظت خيارات الشعار.');
    }

    public function saveFavicon(ImageService $images): void
    {
        $this->validate([
            'favicon' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.max_upload_kb()],
        ], [
            'favicon.required' => 'اختر صورة أولًا.',
            'favicon.image' => 'الملف يجب أن يكون صورة.',
        ]);

        $images->replaceForUsage(
            file: $this->favicon,
            usage: 'favicon',
            alt: config('site.owner_name').' — أيقونة الموقع',
        );

        $this->reset('favicon');
        unset($this->faviconMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُدّثت أيقونة الموقع.');
    }

    public function deleteFavicon(): void
    {
        Media::where('usage', 'favicon')->get()->each->delete();

        unset($this->faviconMedia);
        $this->flushCaches();

        $this->dispatch('notify', message: 'حُذفت الأيقونة — عادت الأيقونة الافتراضية.');
    }

    private function flushCaches(): void
    {
        Media::forgetLogo();
        cache()->forget('sync.payload');
        cache()->forget('sync.manifest');
        cache()->forget('feed.llms');
    }
}; ?>

<div>
    <x-admin.page-header
        title="إعدادات الموقع"
        description="النصوص والأرقام وبيانات التواصل التي تظهر في الموقع وفي البيانات المهيكلة."
    />

    <div class="grid gap-6 lg:grid-cols-4">

        {{-- ================= التبويبات ================= --}}
        <nav class="lg:col-span-1" aria-label="أقسام الإعدادات">
            <div class="flex gap-2 overflow-x-auto lg:flex-col scrollbar-none">
                @foreach ($tabs as $key => $meta)
                    <button
                        type="button"
                        wire:click="$set('tab', '{{ $key }}')"
                        class="flex shrink-0 items-center gap-2.5 rounded-xl px-4 py-2.5 text-sm font-bold transition-colors lg:w-full {{ $tab === $key
                            ? 'bg-ink-900 text-white dark:bg-brand-500 dark:text-ink-950'
                            : 'text-ink-700 hover:bg-ink-100 dark:text-ink-300 dark:hover:bg-ink-800' }}"
                    >
                        <x-icon :name="$meta['icon']" :size="16" />
                        {{ $meta['label'] }}
                    </button>
                @endforeach
            </div>
        </nav>

        {{-- ================= الحقول ================= --}}
        <div class="space-y-6 lg:col-span-3">
            <x-admin.card :title="$tabs[$tab]['label']">
                @if ($tab === 'contact' && in_array(config('mail.default'), ['log', 'array'], true))
                    <x-ui.alert variant="warning" class="mb-4">طلبات الحجز تُحفظ في اللوحة. وصول إشعار البريد يتطلب إعداد بريد صادر فعلي على الخادم؛ وضع البريد الحالي تجريبي.</x-ui.alert>
                @endif
                <form wire:submit="save" wire:key="settings-form-{{ $tab }}" class="grid gap-5">
                    @if ($errors->any())
                        <ul class="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-200" role="alert">
                            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    @endif
                    @forelse ($this->fields as $field)
                        <div wire:key="field-wrapper-{{ $tab }}-{{ $field->key }}">
                            <x-ui.field
                                :label="$field->label ?: $field->key"
                                :hint="$field->hint"
                                :error="$errors->first('values.' . $field->key)"
                            >
                                @if ($field->type === 'textarea')
                                    <x-ui.textarea
                                        wire:model="values.{{ $field->key }}"
                                        wire:key="input-{{ $tab }}-{{ $field->key }}"
                                        rows="5"
                                        :invalid="$errors->has('values.' . $field->key)"
                                    />
                                @elseif (in_array($field->key, ['hero_cta_destination', 'header_cta_destination', 'service_cta_destination'], true))
                                    <x-ui.select wire:model="values.{{ $field->key }}" wire:key="input-{{ $tab }}-{{ $field->key }}">
                                        <option value="contact">صفحة التواصل ونموذج الحجز</option>
                                        <option value="whatsapp">محادثة واتساب مباشرة</option>
                                    </x-ui.select>
                                @elseif ($field->type === 'number')
                                    <x-ui.input
                                        wire:model="values.{{ $field->key }}"
                                        wire:key="input-{{ $tab }}-{{ $field->key }}"
                                        type="number"
                                        min="0"
                                        dir="ltr"
                                        :invalid="$errors->has('values.' . $field->key)"
                                    />
                                @elseif ($field->type === 'url')
                                    <x-ui.input
                                        wire:model="values.{{ $field->key }}"
                                        wire:key="input-{{ $tab }}-{{ $field->key }}"
                                        type="url"
                                        dir="ltr"
                                        :invalid="$errors->has('values.' . $field->key)"
                                    />
                                @else
                                    <x-ui.input
                                        wire:model="values.{{ $field->key }}"
                                        wire:key="input-{{ $tab }}-{{ $field->key }}"
                                        :type="$field->key === 'contact_email' ? 'email' : (in_array($field->key, ['contact_phone', 'contact_whatsapp'], true) ? 'tel' : 'text')"
                                        :dir="in_array($field->key, ['contact_phone', 'contact_email', 'contact_whatsapp'], true) ? 'ltr' : 'rtl'"
                                        :invalid="$errors->has('values.' . $field->key)"
                                    />
                                @endif
                            </x-ui.field>
                        </div>
                    @empty
                        <p class="py-8 text-sm text-center text-ink-500 dark:text-ink-400">لا توجد إعدادات في هذا التبويب.</p>
                    @endforelse

                    @if ($this->fields->isNotEmpty())
                        <div class="flex items-center gap-3 pt-2">
                            <x-ui.button type="submit" icon="check" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="save">حفظ الإعدادات</span>
                                <span wire:loading wire:target="save">جارٍ الحفظ…</span>
                            </x-ui.button>
                        </div>
                    @endif
                </form>
            </x-admin.card>

            {{-- ================= ترتيب عناصر الصفحة ================= --}}
            @if ($tab === 'home')
                <x-admin.card
                    title="ترتيب عناصر الصفحة"
                    description="رتّب ما يظهر في الصفحة الرئيسية وأخفِ ما لا تحتاجه. العنصر المخفي لا يُستعلم عنه أصلًا، فإخفاؤه يسرّع الصفحة."
                >
                    <ul class="divide-y divide-ink-200 dark:divide-ink-800">
                        @foreach ($this->homeBlocks as $block)
                            <li class="flex items-center gap-3 py-3">
                                <div class="flex flex-col -my-1">
                                    <button type="button" wire:click="moveBlock({{ $block->id }}, 'up')"
                                        @disabled($loop->first || $block->is_locked)
                                        class="p-0.5 text-ink-400 transition-colors hover:text-ink-700 disabled:opacity-25 dark:hover:text-ink-200"
                                        aria-label="نقل {{ $block->label }} لأعلى">
                                        <x-icon name="chevron-up" :size="15" />
                                    </button>

                                    <button type="button" wire:click="moveBlock({{ $block->id }}, 'down')"
                                        @disabled($loop->last || $block->is_locked)
                                        class="p-0.5 text-ink-400 transition-colors hover:text-ink-700 disabled:opacity-25 dark:hover:text-ink-200"
                                        aria-label="نقل {{ $block->label }} لأسفل">
                                        <x-icon name="chevron-down" :size="15" />
                                    </button>
                                </div>

                                <div class="min-w-0 grow">
                                    <p class="text-sm font-extrabold text-ink-900 dark:text-ink-100">
                                        {{ $block->label }}
                                        @if ($block->is_locked)
                                            <span class="ms-1 text-[11px] font-bold text-ink-400">مثبّت في الأعلى</span>
                                        @endif
                                    </p>
                                    @if ($block->hint)
                                        <p class="mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ $block->hint }}</p>
                                    @endif
                                </div>

                                {{--
                                    التحرير مطويّ خلف زرّ: القائمة أداةُ ترتيبٍ
                                    أولًا، وعشرة حقول مفتوحة فيها تُخفي الترتيب
                                    الذي جاء المالك لأجله.

                                    والواجهة وحدها بلا حقول هنا — عنوانها ونصّها
                                    في بطاقة الإعدادات فوق، لا في العناصر.
                                --}}
                                @if ($block->key !== 'hero')
                                    <button type="button"
                                        x-data
                                        @click="$el.closest('li').nextElementSibling.hidden = ! $el.closest('li').nextElementSibling.hidden"
                                        class="rounded-lg px-2.5 py-1 text-xs font-bold text-ink-600 transition-colors hover:bg-ink-100 dark:text-ink-400 dark:hover:bg-ink-800"
                                    >
                                        النصّ
                                    </button>
                                @endif

                                <button type="button" wire:click="toggleBlock({{ $block->id }})"
                                    @disabled($block->is_locked)
                                    class="rounded-lg px-2.5 py-1 text-xs font-bold transition-colors disabled:opacity-40 {{ $block->is_active
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400'
                                        : 'bg-ink-100 text-ink-500 dark:bg-ink-800' }}">
                                    {{ $block->is_active ? 'ظاهر' : 'مخفي' }}
                                </button>
                            </li>

                            @if ($block->key !== 'hero')
                                <li hidden class="py-4 ps-8">
                                    <div class="grid gap-3 sm:grid-cols-2">
                                        <label class="block">
                                            <span class="block mb-1.5 text-xs font-bold text-ink-700 dark:text-ink-300">العنوان</span>
                                            <input
                                                type="text"
                                                wire:model="blockText.{{ $block->id }}.title"
                                                placeholder="{{ $block->heading() ?? '—' }}"
                                                class="w-full px-3 py-2 text-sm bg-white border rounded-xl border-ink-300 text-ink-900 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none dark:border-ink-700 dark:bg-ink-950 dark:text-ink-100"
                                            >
                                        </label>

                                        <label class="block">
                                            <span class="block mb-1.5 text-xs font-bold text-ink-700 dark:text-ink-300">المقدّمة</span>
                                            <input
                                                type="text"
                                                wire:model="blockText.{{ $block->id }}.subtitle"
                                                placeholder="{{ $block->intro() ?? 'بلا مقدّمة' }}"
                                                class="w-full px-3 py-2 text-sm bg-white border rounded-xl border-ink-300 text-ink-900 placeholder:text-ink-400 focus:border-brand-400 focus:outline-none dark:border-ink-700 dark:bg-ink-950 dark:text-ink-100"
                                            >
                                        </label>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3 mt-3">
                                        <x-ui.button wire:click="saveBlockText({{ $block->id }})" size="sm" icon="check">حفظ النصّ</x-ui.button>

                                        <p class="text-xs text-ink-500 dark:text-ink-400">
                                            اتركه فارغًا ليعود إلى النصّ الأصلي.
                                            <span class="font-bold">‎:city‎</span> تُستبدل باسم المدينة و<span class="font-bold">‎:owner‎</span> باسمك.
                                        </p>
                                    </div>

                                    @error('blockText.'.$block->id.'.title')
                                        <p class="mt-2 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                    @error('blockText.'.$block->id.'.subtitle')
                                        <p class="mt-2 text-xs font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                                    @enderror
                                </li>
                            @endif
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif

            {{-- ================= صورة الواجهة ================= --}}
            @if ($tab === 'home')
                <x-admin.card
                    title="صورة الواجهة"
                    description="الصورة الكبيرة خلف عنوان الصفحة الرئيسية. اختر لقطة أفقية وعميقة — يوضع فوقها تعتيم متدرّج ليبقى النص مقروءًا."
                >
                    <div class="overflow-hidden border rounded-2xl border-ink-200 dark:border-ink-800">
                        <div class="relative bg-ink-900 aspect-21/9">
                            <x-site.picture :media="$this->heroMedia" variant="md" class="size-full" />

                            @if ($this->heroMedia)
                                {{-- معاينة التعتيم كما سيظهر على الموقع فعلًا --}}
                                <div class="absolute inset-0 bg-ink-950/45"></div>
                                <div class="absolute inset-0 bg-gradient-to-l from-ink-950 via-ink-950/70 to-transparent"></div>
                                <div class="absolute inset-y-0 flex items-center px-6 end-0 max-w-md">
                                    <p class="text-lg font-extrabold leading-tight text-white">{{ setting('hero_title') }}</p>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="flex flex-wrap items-start gap-4 mt-5">
                        <label class="flex grow basis-64 flex-col items-center justify-center px-6 py-6 transition-colors border border-dashed cursor-pointer rounded-2xl border-ink-300 hover:border-brand-400 dark:border-ink-700">
                            <input type="file" wire:model="hero" accept="image/*" class="sr-only">
                            <span class="mb-2 text-ink-500 dark:text-ink-400"><x-icon name="upload" :size="22" /></span>
                            <span class="text-sm font-bold text-ink-800 dark:text-ink-200">اختر صورة الواجهة</span>
                            <span class="mt-1 text-xs text-ink-500 dark:text-ink-400">يُفضّل نسبة أفقية عريضة 16:9 أو أوسع</span>
                        </label>

                        <div class="flex flex-col gap-2">
                            @if ($hero)
                                <x-ui.button wire:click="saveHero" icon="check" wire:loading.attr="disabled">
                                    <span wire:loading.remove wire:target="saveHero">حوّل واحفظ</span>
                                    <span wire:loading wire:target="saveHero">جارٍ التحويل…</span>
                                </x-ui.button>
                            @endif

                            @if ($this->heroMedia)
                                <x-ui.button wire:click="deleteHero" wire:confirm="حذف صورة الواجهة؟"
                                    variant="ghost" icon="trash" class="text-red-600 dark:text-red-400">
                                    حذف الحالية
                                </x-ui.button>
                            @endif
                        </div>
                    </div>

                    @error('hero')
                        <p class="mt-3 text-sm font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror

                    <div wire:loading wire:target="hero" class="mt-3 text-sm text-ink-500">جارٍ الرفع…</div>
                </x-admin.card>
            @endif

            {{-- ================= شعار الموقع ================= --}}
            @if ($tab === 'general')
                <x-admin.card
                    title="شعار الموقع"
                    description="يظهر في ترويسة كل صفحة وفي التذييل. يُفضّل صورة مربّعة بخلفية شفافة (PNG أو SVG). عند حذفه تعود أيقونة العدسة الافتراضية."
                >
                    <div class="flex flex-wrap items-start gap-6">
                        <div class="flex items-center justify-center border size-40 rounded-2xl border-ink-200 bg-ink-50 dark:border-ink-800 dark:bg-ink-900">
                            @if ($this->logoMedia)
                                <img src="{{ $this->logoMedia->url('thumb') }}" alt="{{ $this->logoMedia->altText() }}"
                                    class="object-contain size-28">
                            @else
                                <span class="flex items-center justify-center size-16 rounded-2xl bg-brand-500 text-ink-950">
                                    <x-icon name="aperture" :size="32" :stroke="2" />
                                </span>
                            @endif
                        </div>

                        <div class="grow basis-64">
                            <label class="flex flex-col items-center justify-center px-6 py-8 transition-colors border border-dashed cursor-pointer rounded-2xl border-ink-300 hover:border-brand-400 dark:border-ink-700">
                                <input type="file" wire:model="logo" accept="image/*" class="sr-only">
                                <span class="mb-2 text-ink-500 dark:text-ink-400"><x-icon name="upload" :size="22" /></span>
                                <span class="text-sm font-bold text-ink-800 dark:text-ink-200">اختر شعارًا</span>
                                <span class="mt-1 text-xs text-ink-500 dark:text-ink-400">مربّع، بخلفية شفافة</span>
                            </label>

                            @error('logo')
                                <p class="mt-2 text-sm font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            <div wire:loading wire:target="logo" class="mt-2 text-sm text-ink-500">جارٍ الرفع…</div>

                            <div class="flex flex-wrap gap-2 mt-4">
                                @if ($logo)
                                    <x-ui.button wire:click="saveLogo" icon="check" wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="saveLogo">حوّل واحفظ</span>
                                        <span wire:loading wire:target="saveLogo">جارٍ التحويل…</span>
                                    </x-ui.button>
                                @endif

                                @if ($this->logoMedia)
                                    <x-ui.button wire:click="deleteLogo" wire:confirm="حذف الشعار والعودة للأيقونة الافتراضية؟"
                                        variant="ghost" icon="trash" class="text-red-600 dark:text-red-400">
                                        حذف الشعار
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- خيارات المظهر --}}
                    <div class="pt-6 mt-6 border-t border-ink-200 dark:border-ink-800">
                        <h3 class="mb-4 text-sm font-bold text-ink-900 dark:text-ink-100">مظهر الشعار</h3>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <x-ui.field label="أقصى ارتفاع (بكسل)"
                                hint="يُعرض الشعار بنسبته الطبيعية مقيَّدًا بهذا الارتفاع."
                                :error="$errors->first('logoOpts.logo_max_height')">
                                <x-ui.input wire:model="logoOpts.logo_max_height" type="number" min="16" max="200" dir="ltr"
                                    :invalid="$errors->has('logoOpts.logo_max_height')" />
                            </x-ui.field>

                            <x-ui.field label="لون الشعار الأصلي"
                                hint="يُستخدم لمعرفة متى يحتاج الشعار قلبًا ليظهر على الخلفية.">
                                <select wire:model="logoOpts.logo_base_color"
                                    class="w-full px-4 py-2.5 text-sm font-bold transition-colors border rounded-xl border-ink-300 bg-white text-ink-900 focus:border-brand-500 focus:outline-none dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100">
                                    <option value="black">داكن — يظهر على خلفية فاتحة</option>
                                    <option value="white">فاتح — يظهر على خلفية داكنة</option>
                                </select>
                            </x-ui.field>
                        </div>

                        @if ($this->logoMedia && ! $this->logoMedia->hasTransparency())
                            <div class="flex items-start gap-3 p-4 mt-5 border rounded-xl border-amber-300 bg-amber-50 dark:border-amber-800/60 dark:bg-amber-950/30">
                                <span class="mt-0.5 shrink-0 text-amber-600 dark:text-amber-400"><x-icon name="alert" :size="18" /></span>
                                <div>
                                    <p class="text-sm font-bold text-amber-900 dark:text-amber-200">شعارك بخلفية صلبة لا شفافة</p>
                                    <p class="mt-1 text-xs leading-6 text-amber-800 dark:text-amber-300">
                                        سيظهر مربّعًا على أي خلفية تخالف لون خلفيته، ويتحوّل إلى مربّع صلب
                                        إن فعّلت التكييف مع الوضع الداكن أدناه. ارفع نسخة بصيغة PNG أو SVG
                                        بخلفية شفافة ليظهر الشعار وحده.
                                    </p>
                                </div>
                            </div>
                        @endif

                        <label class="flex items-start gap-3 p-4 mt-5 cursor-pointer rounded-xl bg-ink-50 dark:bg-ink-900">
                            <input type="checkbox" wire:model="logoOpts.logo_adapt_dark"
                                class="mt-0.5 size-4 rounded border-ink-300 text-brand-500 focus:ring-brand-500 dark:border-ink-600">
                            <span>
                                <span class="block text-sm font-bold text-ink-900 dark:text-ink-100">تكييف الشعار مع الوضع الداكن</span>
                                <span class="block mt-1 text-xs text-ink-500 dark:text-ink-400">
                                    يُقلب الشعار إلى أبيض أو أسود خالص حسب الوضع. مناسب للشعارات أحادية اللون — الملوّنة تفقد ألوانها.
                                </span>
                            </span>
                        </label>

                        {{-- النص بجانب الشعار --}}
                        <div class="pt-6 mt-6 border-t border-ink-200 dark:border-ink-800">
                            <h3 class="mb-4 text-sm font-bold text-ink-900 dark:text-ink-100">النص بجانب الشعار</h3>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <x-ui.field label="الاسم" hint="اتركه فارغًا لإخفاء النص كليًا."
                                    :error="$errors->first('logoOpts.brand_name')">
                                    <x-ui.input wire:model="logoOpts.brand_name"
                                        :invalid="$errors->has('logoOpts.brand_name')" />
                                </x-ui.field>

                                <x-ui.field label="الوصف تحت الاسم"
                                    :error="$errors->first('logoOpts.brand_tagline')">
                                    <x-ui.input wire:model="logoOpts.brand_tagline"
                                        :invalid="$errors->has('logoOpts.brand_tagline')" />
                                </x-ui.field>

                                <x-ui.field label="ما يظهر في الترويسة">
                                    <select wire:model="logoOpts.brand_text_header"
                                        class="w-full px-4 py-2.5 text-sm font-bold transition-colors border rounded-xl border-ink-300 bg-white text-ink-900 focus:border-brand-500 focus:outline-none dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100">
                                        <option value="both">الاسم والوصف</option>
                                        <option value="name">الاسم فقط</option>
                                        <option value="none">بلا نص — الشعار وحده</option>
                                    </select>
                                </x-ui.field>

                                <x-ui.field label="ما يظهر في التذييل">
                                    <select wire:model="logoOpts.brand_text_footer"
                                        class="w-full px-4 py-2.5 text-sm font-bold transition-colors border rounded-xl border-ink-300 bg-white text-ink-900 focus:border-brand-500 focus:outline-none dark:border-ink-700 dark:bg-ink-900 dark:text-ink-100">
                                        <option value="both">الاسم والوصف</option>
                                        <option value="name">الاسم فقط</option>
                                        <option value="none">بلا نص — الشعار وحده</option>
                                    </select>
                                </x-ui.field>
                            </div>
                        </div>

                        {{-- اللون الرئيسي --}}
                        <div class="pt-6 mt-6 border-t border-ink-200 dark:border-ink-800">
                            <h3 class="mb-1 text-sm font-bold text-ink-900 dark:text-ink-100">اللون الرئيسي</h3>
                            <p class="mb-4 text-xs text-ink-500 dark:text-ink-400">
                                يسري على الأزرار والروابط والأرقام والشارات في الموقع كله.
                                تُشتق منه بقية الدرجات تلقائيًا. اتركه فارغًا للعودة إلى الذهبي الأصلي.
                            </p>

                            <div class="flex flex-wrap items-end gap-4">
                                <input type="color" wire:model.live="logoOpts.brand_color"
                                    class="border rounded-xl size-14 cursor-pointer border-ink-300 bg-transparent dark:border-ink-700"
                                    aria-label="منتقي اللون">

                                <x-ui.field label="القيمة" hint="بصيغة ست خانات مثل #d9861c"
                                    :error="$errors->first('logoOpts.brand_color')">
                                    <x-ui.input wire:model.live="logoOpts.brand_color" dir="ltr" placeholder="#d9861c"
                                        class="w-36" :invalid="$errors->has('logoOpts.brand_color')" />
                                </x-ui.field>

                                @if (trim((string) ($logoOpts['brand_color'] ?? '')) !== '')
                                    <x-ui.button wire:click="$set('logoOpts.brand_color', '')"
                                        variant="ghost" icon="trash" class="text-ink-600 dark:text-ink-400">
                                        إعادة الأصلي
                                    </x-ui.button>
                                @endif
                            </div>

                            {{-- معاينة التدرّج المشتق --}}
                            @php $preview = trim((string) ($logoOpts['brand_color'] ?? '')) ?: '#d9861c'; @endphp
                            <div class="flex mt-4 overflow-hidden rounded-xl" style="--b:{{ preg_match('/^#[0-9a-fA-F]{6}$/', $preview) ? $preview : '#d9861c' }}">
                                @foreach ([['white',95],['white',88],['white',72],['white',50],['white',25],[null,0],['black',15],['black',32],['black',48],['black',60],['black',78]] as [$mix, $pct])
                                    <span class="h-9 grow"
                                        style="background:{{ $mix ? "color-mix(in oklab, var(--b), {$mix} {$pct}%)" : 'var(--b)' }}"></span>
                                @endforeach
                            </div>
                        </div>

                        <div class="mt-5">
                            <x-ui.button wire:click="saveLogoOptions" icon="check" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="saveLogoOptions">حفظ خيارات المظهر</span>
                                <span wire:loading wire:target="saveLogoOptions">جارٍ الحفظ…</span>
                            </x-ui.button>
                        </div>
                    </div>
                </x-admin.card>
            @endif

            {{-- ================= أيقونة الموقع ================= --}}
            @if ($tab === 'general')
                <x-admin.card
                    title="أيقونة الموقع"
                    description="تظهر في تبويب المتصفح وفي المفضّلة وعند إضافة الموقع لشاشة الجوال. يُفضّل صورة مربّعة بسيطة تبقى واضحة بحجم صغير جدًا."
                >
                    <div class="flex flex-wrap items-start gap-6">
                        <div class="flex flex-col items-center gap-3">
                            <div class="flex items-center justify-center border size-24 rounded-2xl border-ink-200 bg-ink-50 dark:border-ink-800 dark:bg-ink-900">
                                @if ($this->faviconMedia)
                                    <img src="{{ $this->faviconMedia->url('thumb') }}" alt="أيقونة الموقع" class="object-contain size-16">
                                @else
                                    <img src="/favicon.svg" alt="الأيقونة الافتراضية" class="object-contain size-16">
                                @endif
                            </div>
                            {{-- معاينة بالحجم الحقيقي في التبويب --}}
                            <div class="flex items-center gap-2 px-3 py-1.5 rounded-lg bg-ink-100 dark:bg-ink-800">
                                <img src="{{ $this->faviconMedia?->url('thumb') ?? '/favicon.svg' }}" alt="" class="object-contain size-4">
                                <span class="text-[11px] text-ink-600 dark:text-ink-400">بحجم التبويب</span>
                            </div>
                        </div>

                        <div class="grow basis-64">
                            <label class="flex flex-col items-center justify-center px-6 py-8 transition-colors border border-dashed cursor-pointer rounded-2xl border-ink-300 hover:border-brand-400 dark:border-ink-700">
                                <input type="file" wire:model="favicon" accept="image/*" class="sr-only">
                                <span class="mb-2 text-ink-500 dark:text-ink-400"><x-icon name="upload" :size="22" /></span>
                                <span class="text-sm font-bold text-ink-800 dark:text-ink-200">اختر أيقونة</span>
                                <span class="mt-1 text-xs text-ink-500 dark:text-ink-400">مربّعة، 512×512 أو أكبر</span>
                            </label>

                            @error('favicon')
                                <p class="mt-2 text-sm font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            <div wire:loading wire:target="favicon" class="mt-2 text-sm text-ink-500">جارٍ الرفع…</div>

                            <div class="flex flex-wrap gap-2 mt-4">
                                @if ($favicon)
                                    <x-ui.button wire:click="saveFavicon" icon="check" wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="saveFavicon">حوّل واحفظ</span>
                                        <span wire:loading wire:target="saveFavicon">جارٍ التحويل…</span>
                                    </x-ui.button>
                                @endif

                                @if ($this->faviconMedia)
                                    <x-ui.button wire:click="deleteFavicon" wire:confirm="حذف الأيقونة والعودة للافتراضية؟"
                                        variant="ghost" icon="trash" class="text-red-600 dark:text-red-400">
                                        حذف الأيقونة
                                    </x-ui.button>
                                @endif
                            </div>

                            <p class="mt-4 text-xs text-ink-500 dark:text-ink-400">
                                قد يحتفظ المتصفح بالأيقونة القديمة في ذاكرته — أعد التحميل بـ Ctrl+Shift+R لرؤية الجديدة.
                            </p>
                        </div>
                    </div>
                </x-admin.card>
            @endif

            {{-- ================= الصورة الشخصية ================= --}}
            @if ($tab === 'general')
                <x-admin.card
                    title="الصورة الشخصية"
                    description="تظهر في صفحة النبذة وتُنشر في بيانات Schema كصورة المصور. تُحوَّل إلى WebP تلقائيًا."
                >
                    <div class="flex flex-wrap items-start gap-6">
                        <div class="overflow-hidden border w-40 rounded-2xl border-ink-200 dark:border-ink-800">
                            <x-site.picture :media="$this->portraitMedia" variant="md" class="w-full aspect-4/5" />
                        </div>

                        <div class="grow basis-64">
                            <label class="flex flex-col items-center justify-center px-6 py-8 transition-colors border border-dashed cursor-pointer rounded-2xl border-ink-300 hover:border-brand-400 dark:border-ink-700">
                                <input type="file" wire:model="portrait" accept="image/*" class="sr-only">
                                <span class="mb-2 text-ink-500 dark:text-ink-400"><x-icon name="upload" :size="22" /></span>
                                <span class="text-sm font-bold text-ink-800 dark:text-ink-200">اختر صورة</span>
                                <span class="mt-1 text-xs text-ink-500 dark:text-ink-400">يُفضّل نسبة عمودية 4:5</span>
                            </label>

                            @error('portrait')
                                <p class="mt-2 text-sm font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            <div wire:loading wire:target="portrait" class="mt-2 text-sm text-ink-500">جارٍ الرفع…</div>

                            <div class="flex flex-wrap gap-2 mt-4">
                                @if ($portrait)
                                    <x-ui.button wire:click="savePortrait" icon="check" wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="savePortrait">حوّل واحفظ</span>
                                        <span wire:loading wire:target="savePortrait">جارٍ التحويل…</span>
                                    </x-ui.button>
                                @endif

                                @if ($this->portraitMedia)
                                    <x-ui.button wire:click="deletePortrait" wire:confirm="حذف الصورة الشخصية؟"
                                        variant="ghost" icon="trash" class="text-red-600 dark:text-red-400">
                                        حذف الحالية
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </div>
                </x-admin.card>
            @endif

            {{-- ================= ملفات الفهرسة ================= --}}
            @if ($tab === 'seo')
                <x-admin.card
                    title="سيو الصفحات"
                    description="العنوان والوصف اللذان يظهران في نتائج البحث وعند مشاركة الرابط. المعاينة تتحدّث مع كتابتك."
                >
                    {{-- اختيار الصفحة --}}
                    <div class="flex flex-wrap gap-2 mb-6">
                        @foreach ($this->seoPages() as $key => $meta)
                            <button type="button" wire:click="$set('seoPage', '{{ $key }}')"
                                @class([
                                    'flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition-colors',
                                    'bg-brand-500 text-ink-950' => $seoPage === $key,
                                    'bg-ink-100 text-ink-700 hover:bg-ink-150 dark:bg-ink-800 dark:text-ink-300' => $seoPage !== $key,
                                ])>
                                <x-icon :name="$meta['icon']" :size="15" />
                                {{ $meta['label'] }}
                            </button>
                        @endforeach
                    </div>

                    <div class="grid gap-5 mb-6">
                        <x-ui.field label="عنوان الصفحة"
                            hint="يظهر في تبويب المتصفح وكعنوان أزرق في نتائج البحث."
                            :error="$errors->first('seoValues.title')">
                            <x-ui.input wire:model.live.debounce.400ms="seoValues.title"
                                :invalid="$errors->has('seoValues.title')" />
                        </x-ui.field>

                        <x-ui.field label="وصف الصفحة"
                            hint="السطران تحت العنوان. اجعله جملة مكتملة تُغري بالنقر."
                            :error="$errors->first('seoValues.description')">
                            <x-ui.textarea wire:model.live.debounce.400ms="seoValues.description" rows="3"
                                :invalid="$errors->has('seoValues.description')" />
                        </x-ui.field>
                    </div>

                    {{-- المعاينات --}}
                    <x-admin.seo-preview
                        :title="$seoValues['title'] ?? ''"
                        :description="$seoValues['description'] ?? ''"
                        :url="route($this->seoPages()[$seoPage]['route'])"
                        :image="$this->ogImageMedia?->url('md')"
                        :siteName="setting('brand_name', config('site.owner_name'))"
                    />

                    <div class="mt-6">
                        <x-ui.button wire:click="saveSeoPage" icon="check" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveSeoPage">حفظ سيو الصفحة</span>
                            <span wire:loading wire:target="saveSeoPage">جارٍ الحفظ…</span>
                        </x-ui.button>
                    </div>
                </x-admin.card>

                {{-- ================= صورة المشاركة ================= --}}
                <x-admin.card
                    title="صورة المشاركة"
                    description="تظهر حين يُشارَك رابط الموقع في واتساب أو فيسبوك أو تويتر. المقاس المثالي 1200×630 بنسبة 1.91:1."
                >
                    <div class="flex flex-wrap items-start gap-6">
                        <div class="w-64 overflow-hidden border rounded-xl border-ink-200 dark:border-ink-800">
                            @if ($this->ogImageMedia)
                                <img src="{{ $this->ogImageMedia->url('md') }}" alt="صورة المشاركة"
                                    class="object-cover w-full aspect-[1.91/1]">
                            @else
                                <div class="flex flex-col items-center justify-center gap-2 w-full aspect-[1.91/1] bg-ink-100 dark:bg-ink-800">
                                    <x-icon name="image" :size="26" class="text-ink-400" />
                                    <span class="text-[11px] text-ink-500">تُستخدم صورة الواجهة حاليًا</span>
                                </div>
                            @endif
                        </div>

                        <div class="grow basis-64">
                            <label class="flex flex-col items-center justify-center px-6 py-8 transition-colors border border-dashed cursor-pointer rounded-2xl border-ink-300 hover:border-brand-400 dark:border-ink-700">
                                <input type="file" wire:model="ogImage" accept="image/*" class="sr-only">
                                <span class="mb-2 text-ink-500 dark:text-ink-400"><x-icon name="upload" :size="22" /></span>
                                <span class="text-sm font-bold text-ink-800 dark:text-ink-200">اختر صورة</span>
                                <span class="mt-1 text-xs text-ink-500 dark:text-ink-400">1200×630 بكسل</span>
                            </label>

                            @error('ogImage')
                                <p class="mt-2 text-sm font-bold text-red-600 dark:text-red-400">{{ $message }}</p>
                            @enderror

                            <div wire:loading wire:target="ogImage" class="mt-2 text-sm text-ink-500">جارٍ الرفع…</div>

                            <div class="flex flex-wrap gap-2 mt-4">
                                @if ($ogImage)
                                    <x-ui.button wire:click="saveOgImage" icon="check" wire:loading.attr="disabled">
                                        <span wire:loading.remove wire:target="saveOgImage">حوّل واحفظ</span>
                                        <span wire:loading wire:target="saveOgImage">جارٍ التحويل…</span>
                                    </x-ui.button>
                                @endif

                                @if ($this->ogImageMedia)
                                    <x-ui.button wire:click="deleteOgImage" wire:confirm="حذف صورة المشاركة؟"
                                        variant="ghost" icon="trash" class="text-red-600 dark:text-red-400">
                                        حذف
                                    </x-ui.button>
                                @endif
                            </div>

                            <p class="mt-4 text-xs leading-6 text-ink-500 dark:text-ink-400">
                                واتساب وفيسبوك يحتفظان بالصورة في ذاكرتهما لأيام. بعد التغيير قد يظل
                                القديم يظهر عند مشاركة الرابط نفسه — جرّب رابطًا بمعامل مختلف للتأكّد.
                            </p>
                        </div>
                    </div>
                </x-admin.card>

                <x-admin.card
                    title="ملفات الزواحف"
                    description="تُولَّد تلقائيًا من محتوى الموقع. افتحها للتأكّد من صحتها بعد أي تعديل كبير."
                >
                    <ul class="grid gap-2 sm:grid-cols-2">
                        @foreach ([
                            ['sitemap', 'خريطة الموقع', 'sitemap.xml — كل الصفحات والصور'],
                            ['feed', 'تغذية RSS', 'feed.xml — أحدث الأعمال'],
                            ['llms', 'ملف llms.txt', 'ملخّص نصي تقرؤه أدوات الذكاء الاصطناعي'],
                            ['robots', 'ملف robots.txt', 'يسمح لزواحف الذكاء الاصطناعي بالوصول'],
                        ] as [$routeName, $label, $desc])
                            <li>
                                <a href="{{ route($routeName) }}" target="_blank" rel="noopener"
                                    class="flex items-center gap-3 p-4 transition-colors border rounded-xl border-ink-200 hover:border-brand-400 dark:border-ink-800 dark:hover:border-brand-600">
                                    <span class="text-ink-400"><x-icon name="document" :size="17" /></span>
                                    <span class="min-w-0">
                                        <span class="block text-sm font-bold text-ink-900 dark:text-ink-100">{{ $label }}</span>
                                        <span class="block mt-0.5 text-xs text-ink-500 dark:text-ink-400">{{ $desc }}</span>
                                    </span>
                                    <span class="text-ink-300 ms-auto dark:text-ink-600"><x-icon name="external-link" :size="15" /></span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </x-admin.card>
            @endif
        </div>
    </div>
</div>
