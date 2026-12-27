<?php

namespace Tests\Feature\Site;

use App\Models\Category;
use App\Models\HomeBlock;
use App\Models\Media;
use App\Models\Post;
use App\Models\Section;
use Database\Seeders\FaqSeeder;
use Database\Seeders\HomeBlockSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePhotographyLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_keeps_crawlable_links_and_selects_published_varied_work(): void
    {
        $this->seed([SectionSeeder::class, SettingSeeder::class, FaqSeeder::class, HomeBlockSeeder::class]);
        $section = Section::where('slug', Section::SERVICES)->firstOrFail();
        foreach (Category::where('section_id', $section->id)->get() as $category) {
            $post = Post::create([
                'section_id' => $section->id,
                'category_id' => $category->id,
                'slug' => 'work-'.$category->slug,
                'title' => 'Work '.$category->slug,
                'status' => 'published',
                'published_at' => now()->subDay(),
                'is_featured' => true,
            ]);
            Media::create([
                'post_id' => $post->id,
                'disk' => 'public',
                'path' => 'test/'.$category->slug.'.webp',
                'width' => 800,
                'height' => 600,
                'alt' => 'Photo '.$category->slug,
                'is_cover' => true,
            ]);
        }

        $draft = Post::create([
            'section_id' => $section->id,
            'category_id' => Category::where('slug', Category::EVENTS)->firstOrFail()->id,
            'slug' => 'private-draft',
            'title' => 'Private draft',
            'status' => 'draft',
            'is_featured' => true,
        ]);
        Media::create(['post_id' => $draft->id, 'disk' => 'public', 'path' => 'test/draft.webp', 'is_cover' => true]);

        $response = $this->get(route('home'))->assertOk()
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('"@type": "FAQPage"', false)
            ->assertSee('name="robots"', false)
            ->assertDontSee('Private draft');

        foreach (Category::where('section_id', $section->id)->get() as $category) {
            $response->assertSee($category->url(), false)
                ->assertSee('Work '.$category->slug)
                ->assertSee('alt="Photo '.$category->slug.'"', false);
        }

        $this->assertSame(['hero', 'services', 'featured', 'clients', 'testimonials', 'sections', 'workshops', 'reading', 'faq', 'cta'], HomeBlock::visibleKeys());
    }
}
