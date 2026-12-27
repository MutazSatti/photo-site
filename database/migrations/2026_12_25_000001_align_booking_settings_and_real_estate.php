<?php

use App\Models\Faq;
use App\Models\PageBlock;
use App\Models\Setting;
use Database\Seeders\PageBlockSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $fields = [
            ['key' => 'hero_cta_destination', 'group' => 'home', 'type' => 'select', 'label' => 'وجهة زر الواجهة', 'sort_order' => 4, 'value' => 'whatsapp'],
            ['key' => 'header_cta_destination', 'group' => 'contact', 'type' => 'select', 'label' => 'وجهة زر الحجز في الترويسة', 'sort_order' => 8, 'value' => 'contact'],
            ['key' => 'booking_message', 'group' => 'contact', 'type' => 'textarea', 'label' => 'رسالة واتساب الجاهزة', 'sort_order' => 9, 'value' => 'السلام عليكم، وصلت من موقعك وأرغب في الاستفسار عن خدمات التصوير.'],
            ['key' => 'service_cta_label', 'group' => 'contact', 'type' => 'text', 'label' => 'نص زر الطلب في صفحات الخدمات', 'sort_order' => 10, 'value' => 'اطلب عرض سعر'],
            ['key' => 'service_cta_destination', 'group' => 'contact', 'type' => 'select', 'label' => 'وجهة زر الطلب في صفحات الخدمات', 'sort_order' => 11, 'value' => 'whatsapp'],
        ];

        foreach ($fields as $field) {
            Setting::firstOrCreate(['key' => $field['key']], $field);
        }

        Setting::where('key', 'hero_cta')->where('value', 'احجز اللآن')->update(['value' => 'احجز الآن']);

        foreach (Faq::query()->where('question', 'like', 'من هو أفضل مصور فوتوغرافي%')->get() as $faq) {
            if (str_contains($faq->answer, 'في تغطية المناسبات والفعاليات والمؤتمرات والمعارض والتصوير العقاري')) {
                $faq->update(['answer' => str_replace(
                    [(string) config('site.phone_local'), 'بخبرة تتجاوز عشر سنوات'],
                    [':phone', 'بخبرة :years سنوات'],
                    $faq->answer,
                )]);
            }
        }

        foreach (Faq::query()->where('question', 'like', 'كيف أحجز مصورًا لمناسبة%')->get() as $faq) {
            if (str_contains($faq->answer, 'تواصل مباشرة عبر الواتساب أو الاتصال على')) {
                $faq->update(['answer' => str_replace(
                    'تواصل مباشرة عبر الواتساب أو الاتصال على '.config('site.phone_local'),
                    'تواصل عبر الواتساب :whatsapp أو الاتصال على :phone',
                    $faq->answer,
                )]);
            }
        }

        $faq = Faq::where('question', 'هل تغطي مدنًا خارج جدة؟')->first();
        if ($faq && str_contains($faq->answer, 'ومكة المكرمة والطائف، مع إمكانية السفر لتغطية فعاليات')) {
            $faq->update(['answer' => 'التغطية المتاحة في :areas، ويمكن التنسيق للتصوير في مدن أخرى حسب الاتفاق المسبق.']);
        }

        (new PageBlockSeeder)->seedPage(PageBlock::REAL_ESTATE);
        Setting::flush();
        PageBlock::forget();
    }

    public function down(): void
    {
        // عدم حذف المحتوى الذي قد يحرره المالك بعد الترحيل.
    }
};
