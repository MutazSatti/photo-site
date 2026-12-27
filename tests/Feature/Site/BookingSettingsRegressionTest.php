<?php

namespace Tests\Feature\Site;

use App\Mail\BookingRequestReceived;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\PageBlock;
use App\Models\Setting;
use App\Models\User;
use App\Support\Schema;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class BookingSettingsRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SectionSeeder::class, SettingSeeder::class]);
    }

    public function test_stale_settings_screen_cannot_overwrite_contact_changes_and_public_links_follow_the_same_values(): void
    {
        $this->actingAs(User::factory()->create());

        $first = Livewire::test('pages::admin.settings');
        $second = Livewire::test('pages::admin.settings');
        $first->set('tab', 'contact')
            ->set('values.contact_phone', '0501234567')
            ->set('values.contact_whatsapp', '+966 50 123 4567')
            ->set('values.contact_email', 'studio@example.com')
            ->set('values.header_cta_destination', 'whatsapp')
            ->set('values.header_cta', 'احجز التصوير')
            ->call('save')->assertHasNoErrors();

        $second->set('tab', 'contact')
            ->set('values.contact_city', 'الرياض')
            ->call('save')->assertHasNoErrors();

        $this->assertSame('0501234567', Setting::get('contact_phone'));
        $this->assertSame('966501234567', Setting::get('contact_whatsapp'));
        $this->assertSame('studio@example.com', Setting::get('contact_email'));
        $this->assertSame('whatsapp', Setting::get('header_cta_destination'));
        $this->assertSame('+966501234567', Schema::business()['telephone']);
        $this->assertSame('الرياض', Schema::address()['addressLocality']);
        $this->assertArrayNotHasKey('geo', Schema::business());

        auth()->logout();
        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('tel:+966501234567', false)
            ->assertSee('https://wa.me/966501234567', false)
            ->assertSee('mailto:studio@example.com', false)
            ->assertSee('احجز التصوير')
            ->assertSee('الرياض');
    }

    public function test_service_booking_target_and_prefilled_form_follow_the_settings(): void
    {
        $category = Category::where('slug', Category::REAL_ESTATE)->firstOrFail();
        $this->actingAs(User::factory()->create());
        Livewire::test('pages::admin.settings')
            ->set('tab', 'contact')
            ->set('values.service_cta_destination', 'contact')
            ->set('values.service_cta_label', 'اطلب تسعير العقار')
            ->call('save')->assertHasNoErrors();
        auth()->logout();
        $this->get($category->url())->assertOk()
            ->assertSee('اطلب تسعير العقار')
            ->assertSee(route('contact', ['service' => $category->name]), false);
        Livewire::withQueryParams(['service' => $category->name])->test('pages::contact')
            ->assertSet('service', $category->name);
    }

    public function test_invalid_contact_values_are_not_saved(): void
    {
        $this->actingAs(User::factory()->create());
        Livewire::test('pages::admin.settings')
            ->set('tab', 'contact')
            ->set('values.contact_email', 'not-an-email')
            ->set('values.contact_phone', 'abc')
            ->call('save')
            ->assertHasErrors(['values.contact_email', 'values.contact_phone']);
        $this->assertNotSame('not-an-email', Setting::get('contact_email'));
    }

    public function test_real_estate_uses_page_editor_content_and_can_hide_a_block(): void
    {
        $this->actingAs(User::factory()->create());
        $hero = PageBlock::where('page', PageBlock::REAL_ESTATE)->where('key', 'hero')->firstOrFail();
        $tracks = PageBlock::where('page', PageBlock::REAL_ESTATE)->where('key', 'tracks')->firstOrFail();

        Livewire::test('pages::admin.pages')
            ->set('page', PageBlock::REAL_ESTATE)
            ->assertSee('واجهة التصوير العقاري')
            ->set('blockText.'.$hero->id.'.title', 'تصوير العقار حسب احتياجك')
            ->call('saveBlockText', $hero->id)
            ->assertHasNoErrors();
        $this->get(route('services.real-estate'))->assertOk()
            ->assertSee('تصوير العقار حسب احتياجك')
            ->assertSee('ما الذي تصوّره؟')
            ->assertDontSee('تسليم خلال 3 أيام')
            ->assertDontSee('تسليم خلال أسبوع');

        $tracks->update(['is_active' => false]);
        $this->get(route('services.real-estate'))->assertOk()->assertDontSee('ما الذي تصوّره؟');
    }

    public function test_booking_notifies_the_configured_owner_without_losing_the_request_if_mail_fails(): void
    {
        Setting::put('contact_email', 'studio@example.com');
        Mail::fake();

        Livewire::test('pages::contact')
            ->set('name', 'عميل تجريبي')
            ->set('phone', '0501234567')
            ->set('message', 'استفسار تجريبي عن تصوير عقار.')
            ->call('submit')->assertSet('sent', true);
        Mail::assertSent(BookingRequestReceived::class, fn ($mail) => $mail->hasTo('studio@example.com'));

        Mail::shouldReceive('to')->andThrow(new \RuntimeException('test email failure'));
        Livewire::test('pages::contact')
            ->set('name', 'عميل اختبار')
            ->set('phone', '0501234568')
            ->set('message', 'طلب آخر لاختبار سلامة الحفظ.')
            ->call('submit')->assertSet('sent', true);
        $this->assertSame(2, ContactMessage::count());
    }

    public function test_empty_social_link_is_not_rendered_or_published_as_structured_data(): void
    {
        Setting::put('social_tiktok', '');
        $this->assertArrayNotHasKey('tiktok', site_social_links());
        $this->assertNotContains(config('site.social.tiktok.url'), Schema::socialLinks());
    }
}
