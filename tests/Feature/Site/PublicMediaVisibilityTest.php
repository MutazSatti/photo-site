<?php

namespace Tests\Feature\Site;

use App\Models\Media;
use App\Models\Post;
use Database\Seeders\PostSeeder;
use Database\Seeders\SectionSeeder;
use Database\Seeders\SettingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicMediaVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_hidden_images_remain_in_admin_but_not_public_cover_gallery_or_sitemap(): void
    {
        $this->seed([SectionSeeder::class, SettingSeeder::class, PostSeeder::class]);
        $post = Post::published()->firstOrFail();
        $hidden = Media::create([
            'post_id' => $post->id, 'disk' => 'public', 'path' => 'test/hidden-photo.webp',
            'is_cover' => true, 'is_public' => false,
        ]);
        $visible = Media::create([
            'post_id' => $post->id, 'disk' => 'public', 'path' => 'test/visible-photo.webp',
            'is_cover' => false,
        ]);

        $post = $post->fresh('media');
        $this->assertFalse($post->media->contains($hidden));
        $this->assertTrue($post->allMedia()->whereKey($hidden->id)->exists());
        $this->assertSame($visible->id, $post->coverImage()->id);
        $this->get($post->url())->assertOk()
            ->assertSee('visible-photo.webp', false)
            ->assertDontSee('hidden-photo.webp', false);
        $this->get(route('sitemap'))->assertOk()
            ->assertSee('visible-photo.webp', false)
            ->assertDontSee('hidden-photo.webp', false);
    }
}
