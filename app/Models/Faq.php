<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $section_id
 * @property int|null $category_id
 * @property string $question
 * @property string $answer
 * @property int $sort_order
 * @property bool $is_active
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Section|null $section
 * @property-read Category|null $category
 */
class Faq extends Model
{
    protected $guarded = [];

    /** تفسير وسوم بيانات التواصل وقت العرض؛ يبقى النص الأصلي قابلًا للتحرير. */
    public function renderedAnswer(): string
    {
        return strtr($this->answer, [
            ':phone' => (string) setting('contact_phone', config('site.phone_local')),
            ':whatsapp' => '+'.contact_digits((string) setting('contact_whatsapp', config('site.whatsapp'))),
            ':email' => (string) setting('contact_email', config('site.email')),
            ':city' => site_city(),
            ':areas' => implode('، ', service_areas()),
            ':years' => (string) setting('about_years', 10),
        ]);
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return BelongsTo<Section, $this> */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }
}
