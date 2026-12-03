<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Размер товара (S, M, 46, 38…) со своим остатком */
class ProductSize extends Model
{
    protected $fillable = ['product_id', 'size', 'stock', 'sort'];

    protected function casts(): array
    {
        return ['stock' => 'integer', 'sort' => 'integer'];
    }

    /** Готовые размерные сетки для кнопок в форме товара */
    public const PRESETS = [
        'Одежда (буквы)' => ['XS', 'S', 'M', 'L', 'XL', 'XXL'],
        'Одежда (цифры)' => ['42', '44', '46', '48', '50', '52', '54', '56'],
        'Джинсы (W)' => ['26', '27', '28', '29', '30', '31', '32', '33', '34', '36'],
        'Обувь' => ['36', '37', '38', '39', '40', '41', '42', '43', '44', '45'],
        'Детское (рост)' => ['92', '98', '104', '110', '116', '122', '128', '134', '140'],
        'Один размер' => ['One size'],
    ];

    /** Порядок букв, чтобы в фильтре каталога размеры шли XS, S, M… а не по алфавиту */
    private const LETTER_ORDER = ['XXS', 'XS', 'S', 'M', 'L', 'XL', 'XXL', '2XL', 'XXXL', '3XL', '4XL', '5XL', 'ONE SIZE'];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Ключ сортировки размеров: буквы по порядку, потом числа по возрастанию, потом остальное */
    public static function sortKey(string $size): string
    {
        $upper = mb_strtoupper(trim($size));
        $i = array_search($upper, self::LETTER_ORDER, true);
        if ($i !== false) {
            return sprintf('0-%03d', $i);
        }
        if (is_numeric(str_replace(',', '.', $upper))) {
            return sprintf('1-%010.2f', (float) str_replace(',', '.', $upper));
        }

        return '2-' . $upper;
    }
}
