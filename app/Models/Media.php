<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int|null $post_id
 * @property string|null $usage
 * @property string $disk
 * @property string $path
 * @property array<string, string>|null $variants
 * @property int|null $width
 * @property int|null $height
 * @property int|null $size
 * @property string|null $original_name
 * @property string|null $alt
 * @property string|null $caption
 * @property bool $is_cover
 * @property bool $is_public
 * @property int $sort_order
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Post|null $post
 */
class Media extends Model
{
    protected $table = 'media';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'is_cover' => 'boolean',
            'is_public' => 'boolean',
            'width' => 'integer',
            'height' => 'integer',
            'size' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Post, $this> */
    /** الشعار محمَّل لهذا الطلب — يُطلب في الترويسة والتذييل معًا. */
    private static ?self $logoMemo = null;

    private static bool $logoLoaded = false;

    /**
     * شعار الموقع، أو null إن لم يُرفع شعار فتُعرض الأيقونة الافتراضية.
     *
     * محفوظ داخل الطلب فقط: تخزين كائن Eloquent في الكاش المشترك يتطلب
     * تسلسله، وفكّه قبل تحميل الصنف يعطي __PHP_Incomplete_Class.
     * والاستعلام نفسه سطر واحد على فهرس usage.
     */
    public static function logo(): ?self
    {
        if (! self::$logoLoaded) {
            self::$logoMemo = static::where('usage', 'logo')->first();
            self::$logoLoaded = true;
        }

        return self::$logoMemo;
    }

    /** الأيقونة محمَّلة لهذا الطلب. */
    private static ?self $faviconMemo = null;

    private static bool $faviconLoaded = false;

    /**
     * أيقونة الموقع المرفوعة، أو null فتُستخدم الملفات الثابتة في public.
     */
    public static function favicon(): ?self
    {
        if (! self::$faviconLoaded) {
            self::$faviconMemo = static::where('usage', 'favicon')->first();
            self::$faviconLoaded = true;
        }

        return self::$faviconMemo;
    }

    /**
     * هل في الصورة شفافية فعلية؟ يُفحص بأخذ عيّنة من الزوايا الأربع.
     *
     * الشعار ذو الخلفية الصلبة يبدو سليمًا على خلفية بلونها، ويظهر
     * مربّعًا على غيرها — ويتحوّل إلى مربّع صلب إن فُعّل قلب الألوان.
     * يُستعمل هذا في لوحة التحكم للتحذير قبل وقوع المفاجأة.
     */
    public function hasTransparency(): bool
    {
        $path = Storage::disk($this->disk)->path($this->path);

        if (! is_file($path) || ! function_exists('imagecreatefromwebp')) {
            return true; // لا نحذّر بلا يقين
        }

        $image = @imagecreatefromwebp($path);

        if (! $image) {
            return true;
        }

        $w = imagesx($image);
        $h = imagesy($image);
        $corners = [[1, 1], [$w - 2, 1], [1, $h - 2], [$w - 2, $h - 2]];

        foreach ($corners as [$x, $y]) {
            if (((imagecolorat($image, $x, $y) >> 24) & 0x7F) > 100) {
                imagedestroy($image);

                return true;
            }
        }

        imagedestroy($image);

        return false;
    }

    /** يُستدعى بعد كل تغيير على الشعار أو الأيقونة. */
    public static function forgetLogo(): void
    {
        self::$logoMemo = null;
        self::$logoLoaded = false;
        self::$faviconMemo = null;
        self::$faviconLoaded = false;
    }

    /** بادئة usage لصور واجهات الصفحات: header:{مفتاح الصفحة}. */
    public const HEADER_USAGE_PREFIX = 'header:';

    /** @var array<string, self>|null */
    private static ?array $headerMemo = null;

    /**
     * صور واجهات الصفحات المرفوعة من اللوحة، مفهرسة بمفتاح الصفحة.
     *
     * تُحمَّل كلها باستعلام واحد لا استعلامًا لكل صفحة: الترويسة تسأل عن
     * مفتاحها مرّتين في الصفحة الواحدة (للصورة ولشكل الأزرار)، والعدد كلّه
     * صفٌّ لكل صفحة في الموقع — أرخص من فحص وجود صفٍّ في كل مرة.
     *
     * @return array<string, self>
     */
    public static function headers(): array
    {
        if (self::$headerMemo === null) {
            self::$headerMemo = static::query()
                ->where('usage', 'like', self::HEADER_USAGE_PREFIX.'%')
                ->get()
                ->keyBy(fn (self $m) => substr((string) $m->usage, strlen(self::HEADER_USAGE_PREFIX)))
                ->all();
        }

        return self::$headerMemo;
    }

    /** يُستدعى بعد كل رفع أو حذف لصورة واجهة. */
    public static function forgetHeaders(): void
    {
        self::$headerMemo = null;
    }

    /** @return BelongsTo<Post, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(Post::class);
    }

    /**
     * مسارات المقاسات كمصفوفة دائمًا — العمود قد يكون null لسجل قديم أو مستورد.
     *
     * @return array<string, string>
     */
    public function variantPaths(): array
    {
        return is_array($this->variants) ? $this->variants : [];
    }

    /** الرابط العام لمقاس محدّد، مع الرجوع إلى النسخة الكاملة إن لم يوجد. */
    public function url(string $variant = 'lg'): string
    {
        $path = $this->variantPaths()[$variant] ?? $this->path;
        $diskName = $this->disk ?: 'public';

        if ($diskName === 'public') {
            return asset('storage/'.ltrim($path, '/'));
        }

        return Storage::disk($diskName)->url($path);
    }

    /**
     * سمة srcset كاملة ليختار المتصفح المقاس المناسب للشاشة.
     *
     * الواصف يحمل العرض الحقيقي للملف لا المقاس المستهدف. التصغير لا يكبّر أبدًا،
     * فصورة أصلها 1200 بكسل تُنتج ملفًا واحدًا بـ1200 مهما بلغت المقاسات المطلوبة.
     * لو أعلنّا عنه 1600 لصدّق المتصفح ذلك واختاره لمساحة أوسع مما يحتمل، فظهر
     * ناعم الحواف — وهو بالضبط ما يُفترض بـ srcset أن يمنعه.
     *
     * الفهرسة بالعرض تُسقط التكرار تلقائيًا حين يتطابق مقاسان في ملف واحد.
     */
    public function srcset(): string
    {
        $targets = [
            'thumb' => 400,
            'md' => 800,
            'lg' => 1600,
            'full' => (int) config('site.images.max_width', 2400),
        ];

        $paths = $this->variantPaths();
        $isPublic = ! $this->disk || $this->disk === 'public';
        $disk = $isPublic ? null : Storage::disk($this->disk);

        $entries = [];

        foreach ($targets as $variant => $target) {
            if (! isset($paths[$variant])) {
                continue;
            }

            $width = $this->width ? min($target, $this->width) : $target;
            $url = $isPublic
                ? asset('storage/'.ltrim($paths[$variant], '/'))
                : $disk->url($paths[$variant]);

            $entries[$width] = "{$url} {$width}w";
        }

        ksort($entries);

        return implode(', ', $entries);
    }

    /** نسبة العرض إلى الارتفاع — تمنع قفزة التخطيط أثناء تحميل الصورة. */
    public function aspectRatio(): string
    {
        if (! $this->width || ! $this->height) {
            return '4 / 3';
        }

        return "{$this->width} / {$this->height}";
    }

    /**
     * النص البديل للصورة.
     *
     * ImageService يملأ alt عند الرفع (من عنوان العنصر أو اسم الملف)،
     * ولوحة التحكم تفرض تعبئته عند التعديل — فلا حاجة لتحميل العلاقة هنا،
     * وتجنّبها يمنع استعلامًا إضافيًا لكل صورة في شبكة المعرض.
     */
    public function altText(): string
    {
        return $this->alt ?: config('site.owner_name');
    }

    /** يحذف كل ملفات المقاسات من القرص عند حذف السجل. */
    protected static function booted(): void
    {
        static::deleting(function (self $media) {
            $disk = Storage::disk($media->disk ?: 'public');

            foreach (array_merge([$media->path], array_values($media->variantPaths())) as $path) {
                if ($path && $disk->exists($path)) {
                    $disk->delete($path);
                }
            }
        });
    }
}
