<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // حساب الإدارة الوحيد — غيّر كلمة المرور فور أول دخول.
        // البريد بأحرف صغيرة لأن Fortify يحوّل اسم المستخدم إلى lowercase عند الدخول.
        $email = Str::lower((string) config('site.admin.email'));
        if (! User::where('email', $email)->exists()) {
            $password = app()->environment('testing') ? Str::random(32) : config('site.admin.password');
            if (! is_string($password) || strlen($password) < 12) {
                throw new \RuntimeException('Set ADMIN_PASSWORD securely before creating the first administrator.');
            }
            (new User)->forceFill([
                'email' => $email,
                'name' => config('site.owner_name'),
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ])->save();
        }

        $this->call([
            LogoSeeder::class,
            SectionSeeder::class,
            SettingSeeder::class,
            HomeBlockSeeder::class,
            FaqSeeder::class,
            TestimonialSeeder::class,
            ClientSeeder::class,
            PostSeeder::class,
            WorkSeeder::class,
        ]);

        /*
         * مجموعات صفحتَي التصوير العقاري والزواجات تُنشئها هجرتا محتوى، وهما تعملان على تثبيت
         * جديد قبل بذر الأقسام فتجد القسم غائبًا وتنسحب. فتُستدعى هنا بعد وجوده.
         *
         * على تثبيت قائم لا أثر لهذا: الهجرة أنشأتها وقت الترحيل، والاستدعاء
         * مبنيّ على updateOrCreate فلا يكرّر ولا يستبدل.
         */
        (require database_path('migrations/2026_09_03_000002_build_real_estate_service_page.php'))->up();
        (require database_path('migrations/2026_09_17_000002_build_events_service_page.php'))->up();

        // بعد المجموعات والأعمال والجهات لأنها تعلّق صورها بها كلها
        $this->call(SiteMediaSeeder::class);
    }
}
