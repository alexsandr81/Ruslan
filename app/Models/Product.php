<?php

namespace App\Models;

use App\Models\Concerns\Localized;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use Localized;

    /** Размеры нужны почти везде (карточки, корзина, кнопка «купить») — грузим сразу, одним запросом на список */
    protected $with = ['sizes'];

    protected $fillable = [
        'category_id', 'sku', 'slug', 'name_uk', 'name_ru',
        'description_uk', 'description_ru', 'price', 'old_price',
        'stock', 'is_active', 'images',
        'needs_review', 'modified_by',
    ];

    protected function casts(): array
    {
        return [
            'images' => 'array',
            'is_active' => 'boolean',
            'needs_review' => 'boolean',
            'price' => 'decimal:2',
            'old_price' => 'decimal:2',
        ];
    }

    public function getNameAttribute(): ?string
    {
        return $this->localized('name');
    }

    public function getDescriptionAttribute(): ?string
    {
        return $this->localized('description');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** Выбранные значения характеристик (Материал: Фанера, Цвет: Тёмный...) */
    public function characteristicValues(): BelongsToMany
    {
        return $this->belongsToMany(CharacteristicValue::class, 'characteristic_value_product');
    }

    /** Праздники и поводы, к которым подходит товар */
    public function holidays(): BelongsToMany
    {
        return $this->belongsToMany(Holiday::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->reviews()->where('status', 'approved');
    }

    /** Добавляет reviews_count и reviews_avg (только опубликованные отзывы) — для звёзд на карточках */
    public function scopeWithRating(Builder $query): Builder
    {
        return $query
            ->withCount(['reviews as reviews_count' => fn ($r) => $r->where('status', 'approved')])
            ->withAvg(['reviews as reviews_avg' => fn ($r) => $r->where('status', 'approved')], 'rating');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /** Список URL картинок; если нет ни одной — заглушка */
    public function getImageUrlsAttribute(): array
    {
        $urls = collect($this->images ?? [])
            ->map(fn ($path) => \App\Support\ImageStore::url($path))
            ->all();

        return $urls ?: [asset('img/placeholder.svg')];
    }

    public function getMainImageAttribute(): string
    {
        return $this->image_urls[0];
    }

    public function getHasDiscountAttribute(): bool
    {
        return $this->old_price !== null && (float) $this->old_price > (float) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (!$this->has_discount) {
            return 0;
        }

        return (int) round((1 - $this->price / $this->old_price) * 100);
    }

    /** Цена задана (товар от модератора появляется без цены — «цена уточняется») */
    public function getHasPriceAttribute(): bool
    {
        return (float) $this->price > 0;
    }

    /** Можно ли купить: есть цена и остаток */
    public function getPurchasableAttribute(): bool
    {
        return $this->has_price && $this->in_stock;
    }

    public function modifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modified_by');
    }

    public function getInStockAttribute(): bool
    {
        return $this->stock > 0;
    }

    /** Размеры товара (S, M, L… со своим остатком), в порядке из админки */
    public function sizes(): HasMany
    {
        return $this->hasMany(ProductSize::class)->orderBy('sort')->orderBy('id');
    }

    /** У товара есть размерная сетка — при покупке нужно выбрать размер */
    public function getHasSizesAttribute(): bool
    {
        return $this->sizes->isNotEmpty();
    }

    /** Размеры, которые есть в наличии: ['S', 'M'] */
    public function getSizesInStockAttribute(): array
    {
        return $this->sizes->where('stock', '>', 0)->pluck('size')->values()->all();
    }

    /** Остаток конкретного размера (или всего товара, если размер не указан) */
    public function stockFor(?string $size): int
    {
        if ($size === null || $size === '') {
            return $this->has_sizes ? 0 : (int) $this->stock;
        }

        return (int) ($this->sizes->firstWhere('size', $size)?->stock ?? 0);
    }

    /**
     * Списать со склада (заказ) или вернуть (отмена, удаление заказа): $delta < 0 — списание, > 0 — возврат.
     * Если у позиции есть размер — меняется остаток размера, а общий остаток товара пересчитывается как сумма.
     */
    public function adjustStock(?string $size, int $delta): void
    {
        if ($size !== null && $size !== '') {
            $row = $this->sizes()->where('size', $size)->first();
            if ($row) {
                $row->update(['stock' => max(0, $row->stock + $delta)]);
                $this->syncStockFromSizes();

                return;
            }
        }

        $this->update(['stock' => max(0, (int) $this->stock + $delta)]);
    }

    /** Общий остаток = сумма остатков по размерам (если размеры заданы) */
    public function syncStockFromSizes(): void
    {
        $this->unsetRelation('sizes');
        if ($this->sizes()->exists()) {
            $this->forceFill(['stock' => (int) $this->sizes()->sum('stock')])->saveQuietly();
        }
    }
}
