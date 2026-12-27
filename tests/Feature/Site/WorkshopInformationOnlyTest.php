<?php

namespace Tests\Feature\Site;

use App\Models\Post;
use App\Models\Section;
use App\Support\Schema;
use Database\Seeders\PostSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WorkshopInformationOnlyTest extends TestCase
{
    use RefreshDatabase;

    public function test_workshop_pages_do_not_advertise_price_or_duration(): void
    {
        $this->seed([SectionSeeder::class, SettingSeeder::class, PostSeeder::class]);
        $post = Post::inSection(Section::WORKSHOPS)->firstOrFail();
        $post->update(['price' => 1450, 'duration' => 'مدة اختبار فريدة', 'seats' => 8, 'event_date' => now()->addWeek()]);
        $this->get($post->url())->assertOk()
            ->assertDontSee('مدة اختبار فريدة')
            ->assertDontSee('رسوم الاشتراك')
            ->assertSee('استفسر عن الورشة');
        $this->get(route('section.show', Section::WORKSHOPS))->assertOk()
            ->assertDontSee('مدة اختبار فريدة');
        $this->get('/')->assertOk()->assertDontSee('مدة اختبار فريدة');
        $schema = Schema::post($post->fresh(['section', 'media']));
        $this->assertSame('Course', $schema['@type']);
        $this->assertArrayNotHasKey('offers', $schema);
        $this->assertArrayNotHasKey('hasCourseInstance', $schema);
    }
}
