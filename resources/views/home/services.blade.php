{{-- ================= خدمات التصوير ================= --}}
@php($servicesSection = $this->sections->firstWhere('slug', App\Models\Section::SERVICES))

<section data-block="services"
    class="sec-theme border-y border-ink-200 bg-ink-50 dark:border-ink-800 dark:bg-ink-900"
    style="{{ $servicesSection?->colorStyle() }}"
>
    <div class="px-4 py-16 mx-auto max-w-7xl sm:px-6 lg:px-8 lg:py-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="max-w-2xl">
                <h2 class="text-2xl font-extrabold text-ink-900 sm:text-3xl dark:text-ink-50">{{ $block->heading() }}</h2>
                <p class="mt-3 text-base leading-8 text-ink-600 dark:text-ink-300">
                    {{ $block->intro() }}
                </p>
            </div>

            <x-ui.button href="{{ route('section.show', App\Models\Section::SERVICES) }}" variant="outline" icon-after="arrow-left">
                كل الخدمات
            </x-ui.button>
        </div>

        <div class="grid gap-5 mt-10 sm:grid-cols-2">
            @foreach ($this->serviceCategories as $category)
                <a
                    href="{{ $category->url() }}"
                    wire:navigate
                    class="flex flex-col overflow-hidden transition-all bg-white border group rounded-2xl border-ink-200 hover:sec-border hover:shadow-lg hover:shadow-black/5 dark:border-ink-800 dark:bg-ink-950 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-brand-500"
                >
                    <div class="relative overflow-hidden aspect-video bg-ink-100 dark:bg-ink-800">
                        @if ($image = $this->serviceImages[$category->id] ?? null)
                            <x-site.picture :media="$image" variant="md" sizes="(min-width: 1024px) 570px, (min-width: 640px) 48vw, 100vw" :class="'size-full transition-transform duration-500 group-hover:scale-105 '.($category->slug === App\Models\Category::EVENTS && $image->height > $image->width ? 'object-[50%_22%]' : '')" />
                        @else
                            {{-- No unverified photography: use the existing geometric service artwork until a real image is uploaded. --}}
                            <x-site.cover-art :seed="$category->slug" :icon="$category->icon" class="size-full" />
                        @endif
                        <span class="absolute top-3 end-3 flex items-center justify-center size-10 rounded-xl bg-ink-950/80 text-white">
                            <x-icon :name="$category->icon" :size="20" />
                        </span>
                    </div>

                    <div class="min-w-0 grow p-5 sm:p-6">
                        <div class="flex items-center gap-2">
                            <h3 class="text-base font-extrabold text-ink-900 dark:text-ink-50">{{ $category->name }}</h3>
                            @if ($category->posts_count)
                                <x-ui.badge>{{ $category->posts_count }}</x-ui.badge>
                            @endif
                        </div>

                        <p class="mt-1 text-sm font-bold sec-text">{{ $category->tagline }}</p>
                        <p class="mt-2 text-sm leading-7 text-ink-600 dark:text-ink-300">{{ $category->description }}</p>

                        {{--
                            نصّ الرابط يسمّي الخدمة لا التصنيف: البطاقة كلها رابط،
                            و«الفعاليات» وحدها لا تقول إلى أين تمضي. وكل قسم يأخذ
                            عنوانه في نتائج البحث، فلا يتكرّر النصّ نفسه في البطاقات.
                        --}}
                        <span class="inline-flex items-center gap-1.5 mt-3 text-xs font-bold sec-text">
                            {{ $category->metaTitle() }}
                            <x-icon name="arrow-left" :size="13" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

