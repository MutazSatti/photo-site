<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $owner = config('site.owner_name');
        $city = config('site.location.city');

        $settings = [
            // ---------- الصفحة الرئيسية ----------
            ['key' => 'hero_title', 'group' => 'home', 'type' => 'text', 'label' => 'عنوان الواجهة', 'sort_order' => 1,
                'value' => "{$owner} — مصور فوتوغرافي محترف في {$city}"],
            ['key' => 'hero_subtitle', 'group' => 'home', 'type' => 'textarea', 'label' => 'نص الواجهة', 'sort_order' => 2,
                'value' => 'أوثّق المناسبات والفعاليات والمعارض والعقارات بصورة تحكي القصة كما حدثت. خبرة ميدانية، تسليم سريع، وجودة لا تُساوم.'],
            ['key' => 'hero_cta', 'group' => 'home', 'type' => 'text', 'label' => 'نصّ زرّ الحجز في الواجهة', 'sort_order' => 3,
                'hint' => 'الزرّ الكبير فوق صورة الواجهة. وزرّ الترويسة الذي يظهر في كل صفحة يُحرَّر من تبويب «التواصل».',
                'value' => 'احجز موعد تصوير'],
            ['key' => 'hero_cta_destination', 'group' => 'home', 'type' => 'select', 'label' => 'وجهة زر الواجهة', 'sort_order' => 4, 'value' => 'whatsapp'],

            // ---------- نبذة ----------
            ['key' => 'about_title', 'group' => 'general', 'type' => 'text', 'label' => 'عنوان النبذة', 'sort_order' => 1,
                'value' => 'نبذة عني'],
            ['key' => 'about_body', 'group' => 'general', 'type' => 'textarea', 'label' => 'نص النبذة', 'sort_order' => 2,
                'value' => "أنا {$owner}، مصور فوتوغرافي محترف مقيم في {$city}. بدأت رحلتي مع الكاميرا شغفًا، وتحوّلت مع السنوات إلى عمل يومي أوثّق فيه المناسبات والمؤتمرات والمعارض والدورات التدريبية والعقارات.\n\nأؤمن أن الصورة الجيدة ليست الأكثر فلترة، بل الأصدق في نقل اللحظة. لذلك أعمل على الضوء الطبيعي قدر الإمكان، وأتجنّب المبالغة في المعالجة، وأركّز على التفاصيل التي تصنع الفرق: نظرة، حركة يد، أو زاوية تُظهر المكان على حقيقته.\n\nإضافة إلى العمل الميداني، أقدّم ورشًا تدريبية لمن يريد تعلّم التصوير من الأساس، وأنشر مقالات ومنشورات تعليمية تختصر على المصور المبتدئ سنوات من التجربة."],
            ['key' => 'about_years', 'group' => 'general', 'type' => 'number', 'label' => 'سنوات الخبرة', 'sort_order' => 3, 'value' => '10'],

            // أرقام الواجهة (المشاريع والعملاء والورش) ليست هنا: صارت بطاقات
            // تُحرَّر نصًّا ورقمًا من «محتوى الصفحات ← الصفحة الرئيسية». وسنوات
            // الخبرة تبقى لأن صفحة «نبذة» تعرضها.

            // ---------- سيو الصفحات الداخلية ----------
            // مجموعة منفصلة: تُصيَّر في محرّر مخصّص بمعاينات، لا كحقول عادية.
            ['key' => 'seo_portfolio_title', 'group' => 'seo_pages', 'type' => 'text', 'label' => 'المعرض — العنوان', 'sort_order' => 1,
                'value' => 'معرض الأعمال'],
            ['key' => 'seo_portfolio_description', 'group' => 'seo_pages', 'type' => 'textarea', 'label' => 'المعرض — الوصف', 'sort_order' => 2,
                'value' => "معرض أعمال التصوير الفوتوغرافي في {$city}: تغطيات المناسبات والفعاليات والمؤتمرات والمعارض والتصوير العقاري، إضافة إلى الورش التدريبية والمقالات."],

            ['key' => 'seo_about_title', 'group' => 'seo_pages', 'type' => 'text', 'label' => 'النبذة — العنوان', 'sort_order' => 3,
                'value' => "نبذة عن {$owner}"],
            ['key' => 'seo_about_description', 'group' => 'seo_pages', 'type' => 'textarea', 'label' => 'النبذة — الوصف', 'sort_order' => 4,
                'value' => "تعرّف على {$owner}، مصور فوتوغرافي محترف في {$city} بخبرة في تصوير المناسبات والفعاليات والمؤتمرات والمعارض والعقارات، ومدرّب في ورش التصوير الفوتوغرافي."],

            ['key' => 'seo_contact_title', 'group' => 'seo_pages', 'type' => 'text', 'label' => 'التواصل — العنوان', 'sort_order' => 5,
                'value' => 'التواصل والحجز'],
            ['key' => 'seo_contact_description', 'group' => 'seo_pages', 'type' => 'textarea', 'label' => 'التواصل — الوصف', 'sort_order' => 6,
                'value' => "تواصل مع {$owner} لحجز تصوير في {$city}. الرد سريع عبر الواتساب."],

            ['key' => 'seo_faq_title', 'group' => 'seo_pages', 'type' => 'text', 'label' => 'الأسئلة — العنوان', 'sort_order' => 7,
                'value' => 'الأسئلة الشائعة'],
            ['key' => 'seo_faq_description', 'group' => 'seo_pages', 'type' => 'textarea', 'label' => 'الأسئلة — الوصف', 'sort_order' => 8,
                'value' => "إجابات مباشرة عن أكثر ما يُسأل عنه قبل حجز مصور في {$city}: الأسعار، مدة التسليم، أنواع التصوير، نطاق التغطية، وطريقة الحجز مع {$owner}."],

            // ---------- الشعار ----------
            // مجموعة منفصلة لا تظهر في تبويبات الإعدادات، لأن هذه الخيارات
            // تُصيَّر يدويًا داخل بطاقة الشعار بجوار المعاينة.
            ['key' => 'logo_max_height', 'group' => 'logo', 'type' => 'number', 'label' => 'أقصى ارتفاع للشعار (بكسل)', 'sort_order' => 1, 'value' => '40'],
            ['key' => 'logo_adapt_dark', 'group' => 'logo', 'type' => 'boolean', 'label' => 'تكييف الشعار مع الوضع الداكن', 'sort_order' => 2, 'value' => '0'],
            ['key' => 'logo_base_color', 'group' => 'logo', 'type' => 'select', 'label' => 'لون الشعار الأصلي', 'sort_order' => 3, 'value' => 'black'],

            // ---------- النص بجانب الشعار ----------
            ['key' => 'brand_name', 'group' => 'logo', 'type' => 'text', 'label' => 'الاسم بجانب الشعار', 'sort_order' => 4, 'value' => $owner],
            ['key' => 'brand_tagline', 'group' => 'logo', 'type' => 'text', 'label' => 'الوصف تحت الاسم', 'sort_order' => 5,
                'value' => "مصور فوتوغرافي — {$city}"],
            ['key' => 'brand_text_header', 'group' => 'logo', 'type' => 'select', 'label' => 'النص في الترويسة', 'sort_order' => 6, 'value' => 'both'],
            ['key' => 'brand_text_footer', 'group' => 'logo', 'type' => 'select', 'label' => 'النص في التذييل', 'sort_order' => 7, 'value' => 'name'],

            // ---------- اللون الرئيسي ----------
            // فارغ = التدرّج الذهبي الأصلي المصمَّم يدويًا في app.css.
            // أي قيمة hex هنا تُولّد تدرّجًا كاملًا يتجاوزه.
            ['key' => 'brand_color', 'group' => 'logo', 'type' => 'color', 'label' => 'اللون الرئيسي', 'sort_order' => 8, 'value' => ''],

            // ---------- التواصل ----------
            ['key' => 'contact_phone', 'group' => 'contact', 'type' => 'text', 'label' => 'رقم الجوال', 'sort_order' => 1,
                'value' => config('site.phone_local')],
            ['key' => 'contact_whatsapp', 'group' => 'contact', 'type' => 'text', 'label' => 'رقم الواتساب (دولي بدون +)', 'sort_order' => 2,
                'value' => config('site.whatsapp')],
            ['key' => 'contact_email', 'group' => 'contact', 'type' => 'text', 'label' => 'البريد الإلكتروني', 'sort_order' => 3,
                'value' => config('site.email')],
            ['key' => 'contact_city', 'group' => 'contact', 'type' => 'text', 'label' => 'المدينة', 'sort_order' => 4, 'value' => $city],
            ['key' => 'google_reviews_url', 'group' => 'contact', 'type' => 'url', 'label' => 'رابط تقييماتك على Google', 'sort_order' => 6,
                'hint' => 'من بطاقة نشاطك على خرائط Google: مشاركة ← نسخ الرابط. يظهر كزر أسفل آراء العملاء، ويرسل زوّارك إلى بطاقتك — وهو أحد ما تقيسه Google في ترتيب النتائج المحلية.',
                'value' => null],
            ['key' => 'contact_note', 'group' => 'contact', 'type' => 'textarea', 'label' => 'ملاحظة صفحة التواصل', 'sort_order' => 5,
                'value' => 'الواتساب هو أسرع وسيلة للوصول إليّ. أرجو ذكر نوع المناسبة وتاريخها ومكانها في أول رسالة ليصلك عرض دقيق مباشرة.'],
            ['key' => 'header_cta', 'group' => 'contact', 'type' => 'text', 'label' => 'نصّ زرّ الحجز في الترويسة', 'sort_order' => 7,
                'hint' => 'الزرّ الداكن في أعلى كل صفحة، ويقود إلى صفحة التواصل والحجز. اتركه قصيرًا — الشريط العلوي ضيّق.',
                'value' => 'احجز موعد'],
            ['key' => 'header_cta_destination', 'group' => 'contact', 'type' => 'select', 'label' => 'وجهة زر الحجز في الترويسة', 'sort_order' => 8, 'value' => 'contact'],
            ['key' => 'booking_message', 'group' => 'contact', 'type' => 'textarea', 'label' => 'رسالة واتساب الجاهزة', 'sort_order' => 9, 'value' => 'السلام عليكم، وصلت من موقعك وأرغب في الاستفسار عن خدمات التصوير.'],
            ['key' => 'service_cta_label', 'group' => 'contact', 'type' => 'text', 'label' => 'نص زر الطلب في صفحات الخدمات', 'sort_order' => 10, 'value' => 'اطلب عرض سعر'],
            ['key' => 'service_cta_destination', 'group' => 'contact', 'type' => 'select', 'label' => 'وجهة زر الطلب في صفحات الخدمات', 'sort_order' => 11, 'value' => 'whatsapp'],
            ['key' => 'service_areas', 'group' => 'contact', 'type' => 'textarea', 'label' => 'نطاق الخدمة', 'sort_order' => 6,
                'hint' => 'المدن التي تغطّيها، مدينة في كل سطر أو مفصولة بفواصل. تظهر في صفحتي التواصل ونبذة وفي شريط الحجز، وتُنشر في البيانات المهيكلة التي تقرؤها Google. لا تذكر مدينة لا تغطّيها: الوعد بها يجلب طلبات ترفضها.',
                'value' => $city],

            // ---------- التواصل الاجتماعي ----------
            ['key' => 'social_instagram', 'group' => 'social', 'type' => 'url', 'label' => 'إنستقرام', 'sort_order' => 1,
                'value' => config('site.social.instagram.url')],
            ['key' => 'social_youtube', 'group' => 'social', 'type' => 'url', 'label' => 'يوتيوب', 'sort_order' => 2,
                'value' => config('site.social.youtube.url')],
            ['key' => 'social_tiktok', 'group' => 'social', 'type' => 'url', 'label' => 'تيك توك', 'sort_order' => 3,
                'value' => config('site.social.tiktok.url')],
            ['key' => 'social_snapchat', 'group' => 'social', 'type' => 'url', 'label' => 'سناب شات', 'sort_order' => 4,
                'value' => config('site.social.snapchat.url')],

            // ---------- السيو ----------
            ['key' => 'seo_title', 'group' => 'seo', 'type' => 'text', 'label' => 'عنوان الصفحة الرئيسية', 'sort_order' => 1,
                'hint' => 'يظهر في تبويب المتصفح وفي نتائج البحث. الأمثل 50-60 حرفًا.',
                'value' => "{$owner} | مصور فوتوغرافي محترف في {$city}"],
            ['key' => 'seo_description', 'group' => 'seo', 'type' => 'textarea', 'label' => 'وصف الصفحة الرئيسية', 'sort_order' => 2,
                'hint' => 'السطران تحت العنوان في نتائج البحث. الأمثل 120-155 حرفًا.',
                'value' => "{$owner} مصور فوتوغرافي محترف في {$city}، متخصص في تصوير المناسبات والفعاليات والمؤتمرات والمعارض والعقارات، ويقدّم ورشًا تدريبية في التصوير."],
            ['key' => 'seo_keywords', 'group' => 'seo', 'type' => 'textarea', 'label' => 'الكلمات المفتاحية', 'sort_order' => 3,
                'hint' => 'مفصولة بفواصل. أثرها محدود اليوم لكنها لا تضر.',
                'value' => "مصور {$city}، مصور فوتوغرافي، تصوير مناسبات، تصوير فعاليات، مصور فعاليات، تصوير مؤتمرات، تصوير معارض، تصوير عقارات، تصوير جوي، مصور درون، ورش تصوير، مصور محترف السعودية، {$owner}"],
        ];

        foreach ($settings as $data) {
            // القيمة تُكتب عند الإنشاء وحده. البذرة تُشغَّل مع كل نشر، وكتابتها
            // في كل مرة كانت تمسح ما حرّره المالك من اللوحة وتعيده إلى نصّ
            // الشيفرة بصمت — أما الوصف والتلميح والترتيب فتُحدَّث دائمًا لأنها
            // شرحُ الحقل لا محتواه.
            $value = $data['value'] ?? null;
            unset($data['value']);

            Setting::updateOrCreate(
                ['key' => $data['key']],
                [...$data, ...(Setting::where('key', $data['key'])->exists() ? [] : ['value' => $value])],
            );
        }

        Setting::flush();
    }
}
