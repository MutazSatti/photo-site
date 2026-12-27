<?php

use App\Models\Category;
use App\Models\Client;
use App\Models\Faq;
use App\Models\HomeBlock;
use App\Models\Media;
use App\Models\Post;
use App\Models\Section;
use App\Models\Testimonial;
use App\Support\Schema;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public function mount(): void
    {
        $city = site_city();
        $owner = config('site.owner_name');

        seo()
            ->set(
                title: setting('seo_title', "{$owner} | مصور فوتوغرافي محترف في {$city}"),
                description: setting('seo_description'),
                imageMedia: $this->heroImage,
                type: 'website',
            )
            ->addGraph(
                [
                    '@type' => 'WebPage',
                    '@id' => route('home').'#page',
                    'url' => route('home'),
                    'name' => setting('seo_title'),
                    'description' => setting('seo_description'),
                    'inLanguage' => 'ar',
                    'isPartOf' => ['@id' => Schema::websiteId()],
                    'about' => ['@id' => Schema::businessId()],
                    ...($this->heroImage ? [
                        'primaryImageOfPage' => [
                            '@type' => 'ImageObject',
                            'contentUrl' => $this->heroImage->url('lg'),
                            'caption' => $this->heroImage->altText(),
                            'width' => $this->heroImage->width,
                            'height' => $this->heroImage->height,
                            'creator' => ['@id' => Schema::personId()],
                        ],
                    ] : []),
                ],
                Schema::faqPage($this->faqs, route('home')) ?? [],
            );
    }

    /**
     * العناصر المعروضة بترتيبها كما ضبطه المالك، بعناوينها ومقدّماتها.
     *
     * @return \Illuminate\Support\Collection<int, HomeBlock>
     */
    #[Computed]
    public function blocks()
    {
        return HomeBlock::visible();
    }

    /** صورة واجهة الصفحة الرئيسية — تُرفع من إعدادات لوحة التحكم. */
    #[Computed]
    public function heroImage(): ?Media
    {
        return Media::where('usage', 'hero')->first();
    }

    #[Computed]
    public function sections()
    {
        return Section::query()->active()->ordered()->with('activeCategories')->get();
    }

    #[Computed]
    public function serviceCategories()
    {
        return Category::query()
            ->active()
            ->ordered()
            ->whereHas('section', fn ($q) => $q->where('slug', Section::SERVICES))
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->get();
    }

    #[Computed]
    public function serviceWorks()
    {
        // Owner-selected featured work wins within its category; drafts never appear.
        return Post::query()
            ->published()
            ->inSection(Section::SERVICES)
            ->whereHas('category', fn ($query) => $query->active())
            ->whereHas('media')
            ->orderByDesc('is_featured')
            ->ordered()
            ->with(['section:id,slug,name', 'category:id,slug,name,section_id', 'media'])
            ->get();
    }

    #[Computed]
    public function featured()
    {
        $candidates = $this->serviceWorks;
        $selected = $this->serviceCategories
            ->map(fn (Category $category) => $candidates->firstWhere('category_id', $category->id))
            ->filter()
            ->values();

        return $selected->concat($candidates->reject(fn (Post $post) => $selected->contains('id', $post->id)))
            ->take(4)
            ->values();
    }

    /** @return array<int, Media> */
    #[Computed]
    public function serviceImages(): array
    {
        $headers = Media::whereIn('usage', ['ev_hero', 'ac_hero', 're_hero', 'aerial_hero'])->get()->keyBy('usage');
        $usage = [
            Category::EVENTS => 'ev_hero',
            Category::ACTIVITIES => 'ac_hero',
            Category::REAL_ESTATE => 're_hero',
            Category::AERIAL => 'aerial_hero',
        ];

        $images = [];
        foreach ($this->serviceCategories as $category) {
            $featuredCover = $this->serviceWorks->firstWhere('category_id', $category->id)?->coverImage();
            $header = $headers->get($usage[$category->slug] ?? '');

            // Portraits show the actual wedding photography, rather than a
            // tightly cropped car from the full-page header.
            $cover = $category->slug === Category::EVENTS
                ? ($featuredCover ?? $header)
                : ($header ?? $featuredCover);
            if ($cover) {
                $images[$category->id] = $cover;
            }
        }

        return $images;
    }

    #[Computed]
    public function latestWorks()
    {
        return Post::query()
            ->published()
            ->inSection(Section::SERVICES)
            ->ordered()
            ->with(['section:id,slug,name', 'category:id,slug,name,section_id', 'media'])
            ->take(4)
            ->get();
    }

    #[Computed]
    public function latestReading()
    {
        return Post::query()
            ->published()
            ->whereHas('section', fn ($q) => $q->whereIn('slug', [Section::ARTICLES, Section::TIPS]))
            ->ordered()
            ->with(['section:id,slug,name', 'media'])
            ->take(4)
            ->get();
    }

    #[Computed]
    public function workshops()
    {
        return Post::query()
            ->published()
            ->inSection(Section::WORKSHOPS)
            ->ordered()
            ->with(['section:id,slug,name', 'media'])
            ->take(3)
            ->get();
    }

    #[Computed]
    public function clients()
    {
        return Client::query()->active()->ordered()->with('logo')->get();
    }

    #[Computed]
    /**
     * كل الآراء المنشورة لا ثلاثة منها: القسم صار يبدّلها تلقائيًا، فحصرها في
     * ثلاثة كان يُخفي بقيتها خلف رابط Google بلا سبب.
     */
    public function testimonials()
    {
        return Testimonial::query()->active()->ordered()->get();
    }

    #[Computed]
    public function faqs()
    {
        return Faq::query()->active()->ordered()->take(6)->get();
    }
}; ?>


<div>
    {{--
        ترتيب العناصر وظهورها يأتيان من جدول home_blocks لا من هذا الملف،
        فيتحكّم بهما المالك من لوحة التحكم. كل مفتاح يقابل ملفًا في
        resources/views/home/، و@includeIf يتجاهل بأمان أي مفتاح بلا ملف.

        الإدراج هنا لا مكوّن Blade: الأجزاء تقرأ الخصائص المحسوبة عبر $this،
        وهي متاحة داخل @include لأنه يُصيَّر في سياق مكوّن Livewire نفسه. وميزة
        ذلك أن استعلام كل عنصر لا ينفَّذ إلا إذا كان العنصر معروضًا فعلًا.
    --}}
    @foreach ($this->blocks as $block)
        @includeIf('home.'.$block->key, ['block' => $block])
    @endforeach
</div>
