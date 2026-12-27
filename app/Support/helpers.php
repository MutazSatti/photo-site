<?php

use App\Models\Category;
use App\Models\Media;
use App\Models\Setting;
use App\Support\Seo;

if (! function_exists('seo')) {
    /**
     * حامل بيانات السيو للصفحة الحالية.
     * يُستدعى من mount() في صفحات Livewire ومن قالب <head>.
     */
    function seo(): Seo
    {
        return app(Seo::class);
    }
}

if (! function_exists('setting')) {
    /**
     * قيمة إعداد من لوحة التحكم، مع قيمة افتراضية عند غيابها.
     */
    function setting(string $key, mixed $default = null): mixed
    {
        return Setting::get($key, $default);
    }
}

if (! function_exists('contact_digits')) {
    /** توحيد الأرقام العربية والمحلية والدولية إلى رقم دولي دون علامة +. */
    function contact_digits(?string $value): string
    {
        $value = strtr((string) $value, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        ]);
        $number = preg_replace('/[^0-9]/', '', $value) ?? '';

        if (str_starts_with($number, '00')) {
            $number = substr($number, 2);
        }

        if (preg_match('/^0[1-9][0-9]{8}$/D', $number)) {
            $number = '966'.substr($number, 1);
        }

        return $number;
    }
}

if (! function_exists('site_phone')) {
    function site_phone(): string
    {
        return '+'.contact_digits((string) setting('contact_phone', config('site.phone')));
    }
}

if (! function_exists('site_city')) {
    function site_city(): string
    {
        return (string) setting('contact_city', config('site.location.city'));
    }
}

if (! function_exists('site_booking_uses_whatsapp')) {
    function site_booking_uses_whatsapp(string $placement): bool
    {
        return setting($placement.'_cta_destination', in_array($placement, ['hero', 'service'], true) ? 'whatsapp' : 'contact') === 'whatsapp';
    }
}

if (! function_exists('site_booking_url')) {
    function site_booking_url(string $placement, ?string $message = null, ?string $service = null): string
    {
        return site_booking_uses_whatsapp($placement)
            ? whatsapp_url($message)
            : route('contact', $service ? ['service' => $service] : []);
    }
}

if (! function_exists('whatsapp_url')) {
    /**
     * رابط محادثة واتساب مع رسالة جاهزة — يقلّل احتكاك التواصل كثيرًا.
     */
    function whatsapp_url(?string $message = null): string
    {
        $number = contact_digits((string) setting('contact_whatsapp', config('site.whatsapp')));

        $message ??= (string) setting('booking_message', 'السلام عليكم، وصلت من موقعك وأرغب في الاستفسار عن خدمات التصوير.');

        return 'https://wa.me/'.$number.'?text='.rawurlencode($message);
    }
}

if (! function_exists('site_social_links')) {
    /** @return array<string, array<string, string>> */
    function site_social_links(): array
    {
        $links = [];
        $values = Setting::all_values();

        foreach ((array) config('site.social') as $key => $item) {
            $settingKey = 'social_'.$key;
            $url = array_key_exists($settingKey, $values) ? $values[$settingKey] : $item['url'];
            if (is_string($url) && preg_match('~^https?://~i', $url)) {
                $links[$key] = [...$item, 'url' => $url];
            }
        }

        return $links;
    }
}

if (! function_exists('service_areas')) {
    /**
     * المدن التي تُعرض كنطاق خدمة، مرتّبةً كما كتبها المالك.
     *
     * تُحرَّر من لوحة التحكم لا من ملف الشيفرة: نطاق العمل يتغيّر بتغيّر
     * ارتباطات المصوّر، ووعدٌ بمدينة لا يغطّيها يجلب طلبات يرفضها.
     *
     * الفواصل الثلاث مقبولة — سطر جديد، وفاصلة عربية، ولاتينية — فلا يضطرّ
     * المالك إلى تذكّر صيغة. والرجوع إلى قائمة الشيفرة عند فراغ الإعداد
     * يمنع أن تخلو صفحة التواصل من نطاق خدمة بسبب حقل مُسح سهوًا.
     *
     * @return array<int, string>
     */
    function service_areas(): array
    {
        $raw = setting('service_areas');

        if ($raw !== null) {
            // preg_split ترجع false عند فشل النمط، وهو ما يعامَل هنا كقائمة
            // فارغة فترجع الدالة إلى قائمة الشيفرة بدل أن تنشر false نصًّا
            $parts = preg_split('/[\r\n،,]+/u', (string) $raw) ?: [];

            $areas = array_values(array_filter(
                array_map(trim(...), $parts),
                static fn (string $area): bool => $area !== '',
            ));

            if ($areas !== []) {
                return $areas;
            }
        }

        /** @var array<int, string> $fallback */
        $fallback = (array) config('site.service_areas', []);

        return $fallback;
    }
}

if (! function_exists('accreditations')) {
    /**
     * الاعتمادات الرسمية بأوصافها جاهزةً للعرض.
     *
     * ‎:owner‎ يُستبدل هنا لا في الملف، فيبقى اسم المالك في مصدر واحد
     * (config/site.php أو متغيّر البيئة) ولا يُكتب ثلاث مرات في الأوصاف.
     *
     * @return array<int, array<string, string>>
     */
    function accreditations(): array
    {
        $owner = config('site.owner_name');

        /** @var array<int, array<string, string>> $items */
        $items = config('site.accreditations', []);

        return array_map(function (array $a) use ($owner): array {
            if (isset($a['description'])) {
                $a['description'] = str_replace(':owner', (string) $owner, $a['description']);
            }

            return $a;
        }, $items);
    }
}

if (! function_exists('header_photo')) {
    /**
     * صورة ترويسة الصفحة إن وُجدت لهذا المفتاح، وإلا null.
     *
     * مصدران بترتيب أولوية:
     *
     * ١. ما رفعه المالك من اللوحة — سجلّ Media بـ usage = header:{المفتاح}.
     * ٢. الملف المشحون مع الشيفرة في public/images/headers/{المفتاح}.webp.
     *
     * الملف هو الافتراضي لا القاعدة: يرحل مع المستودع فيصل مع أول نشر بلا
     * هجرة ولا بذرة، ويبقى شبكةَ أمان يعود إليها الموقع إن حذف المالك رفعه.
     * والرفع يعلو عليه لأنه قرار صاحب الموقع لا قرارنا.
     *
     * الاستدعاء يتكرر في الصفحة الواحدة (مرة للترويسة ومرة لاختيار شكل
     * الأزرار)، والرفع يُقرأ من ذاكرة Media::headers لا من ذاكرة هنا: تلك
     * يُبطلها حذفُ الصورة من اللوحة، وذاكرةٌ محلية هنا كانت ستبقى بعده
     * فتعرض صورةً محذوفة. والمحفوظ هنا وجودُ الملف وحده — وهو لا يتغيّر
     * أثناء تنفيذ الطلب.
     */
    function header_photo(?string $key): ?string
    {
        if ($key === null || preg_match('/^[a-z0-9-]+$/', $key) !== 1) {
            return null;
        }

        $uploaded = Media::headers()[$key] ?? null;

        return $uploaded?->url('full') ?? header_photo_default($key);
    }
}

if (! function_exists('header_photo_default')) {
    /**
     * الصورة المشحونة مع الشيفرة لهذا المفتاح، بصرف النظر عمّا رُفع فوقها.
     *
     * تحتاجها اللوحة وحدها: لتقول للمالك إن لهذه الصفحة صورةً أصلية يعود
     * إليها الموقع لو حذف رفعه — فيحذف وهو مطمئنّ أن الصفحة لن تفرغ.
     */
    function header_photo_default(?string $key): ?string
    {
        /** @var array<string, bool> $exists */
        static $exists = [];

        // المفتاح يأتي من slug في قاعدة البيانات، والحصر هنا يمنع أن يتحوّل
        // أي مفتاح غريب إلى مسار يخرج من المجلد
        if ($key === null || preg_match('/^[a-z0-9-]+$/', $key) !== 1) {
            return null;
        }

        $file = 'images/headers/'.$key.'.webp';

        $exists[$key] ??= file_exists(public_path($file));

        return $exists[$key] ? asset($file) : null;
    }
}

if (! function_exists('photo_count')) {
    /**
     * عدد الصور بصيغته الصحيحة في العربية.
     *
     * «6 صورة» خطأ يقرؤه كل زائر: العدد من ثلاثة إلى عشرة يُميَّز بجمع القلة،
     * وما فوقها بالمفرد. والصفحة التي تعتني بتصحيح المنظور في الصور أولى بأن
     * تعتني بجملة تحتها.
     */
    function photo_count(int $count): string
    {
        return match (true) {
            $count === 1 => 'صورة واحدة',
            $count === 2 => 'صورتان',
            $count >= 3 && $count <= 10 => $count.' صور',
            default => $count.' صورة',
        };
    }
}

if (! function_exists('category_anchor')) {
    /**
     * نصّ الرابط العائد من عملٍ إلى قسمه.
     *
     * يدور على نصوص القسم بمعرّف العمل، فلا يتكرّر النصّ نفسه في كل صفحة —
     * وتكرارُه حرفيًا في عشرات الصفحات إشارةٌ آلية لا تفيد القسم المقصود.
     */
    function category_anchor(Category $category, int $seed = 0): string
    {
        /** @var array<int, string> $anchors */
        $anchors = (array) config('site.category_anchors.'.$category->slug, []);

        if ($anchors === []) {
            $anchors = [$category->metaTitle()];
        }

        $text = (string) $anchors[abs($seed) % count($anchors)];

        return strtr($text, [':city' => site_city()]);
    }
}

if (! function_exists('max_upload_kb')) {
    /**
     * أكبر حجم صورة يصل فعلًا: أصغرُ ما يقبله التطبيق وما يقبله الخادم.
     *
     * الحدّ المكتوب في الإعدادات وعدٌ لا يملك التطبيق الوفاء به. الملف الأكبر
     * من upload_max_filesize لا يبلغ لارافيل أصلًا — يرفضه PHP قبله — فلا تعمل
     * قاعدة التحقّق ولا تظهر رسالة، ويسقط الطلب صامتًا فيظنّ المالك أن الصور
     * رُفعت. وأن نقول له الرقم الذي يقبله خادمه أصدق من رقم نتمنّاه.
     *
     * post_max_size محسوب معه لأن الرفع طلبٌ يحمل الملف وترويسته، فالحدّ
     * الأدنى بينهما هو ما يمرّ.
     */
    function max_upload_kb(): int
    {
        $limits = [(int) config('site.images.max_upload_kb', 12288)];

        foreach (['upload_max_filesize', 'post_max_size'] as $directive) {
            $raw = trim((string) ini_get($directive));

            if ($raw === '') {
                continue;
            }

            $unit = strtolower(substr($raw, -1));
            $number = (float) $raw;

            $bytes = match ($unit) {
                'g' => $number * 1024 ** 3,
                'm' => $number * 1024 ** 2,
                'k' => $number * 1024,
                default => $number,
            };

            // صفر أو سالب يعني «بلا حدّ» في PHP، فلا يُحسب قيدًا
            if ($bytes > 0) {
                $limits[] = (int) ($bytes / 1024);
            }
        }

        return max(1, min($limits));
    }
}

if (! function_exists('max_upload_mb')) {
    /** الحدّ نفسه بالميجابايت، للعرض لا للتحقّق. */
    function max_upload_mb(): int
    {
        return max(1, (int) floor(max_upload_kb() / 1024));
    }
}
