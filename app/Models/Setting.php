<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

/** Настройки сайта (название, контакты и т. п.), редактируются в админке. */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Значения по умолчанию, пока в админке ничего не сохранено */
    public const DEFAULTS = [
        'site_name' => 'Ruslan Store',
        'tagline_uk' => 'магазин одягу',
        'tagline_ru' => 'магазин одежды',
        'description_uk' => 'Сучасний одяг на кожен день: футболки, худі, сукні, джинси та аксесуари. Зручні розміри, чесні ціни, швидка доставка по всій Україні.',
        'description_ru' => 'Современная одежда на каждый день: футболки, худи, платья, джинсы и аксессуары. Удобные размеры, честные цены, быстрая доставка по всей Украине.',
        'phone' => '+380 00 000 00 00', // можно несколько, каждый с новой строки
        'email' => '',
        'notify_email' => '', // куда присылать уведомления о новых заказах (если пусто — на email магазина)
        'address' => '',
        // Шрифты (админка → Настройки → Шрифты): system, либо ключ из App\Support\Fonts::LIST; для заголовков и названия ещё same
        'font_body' => 'jost', 'font_heading' => 'same', 'font_logo' => 'same', // Jost — современный шрифт без засечек с кириллицей
        // Новая Почта: данные отправителя для накладных
        'np_sender_ref' => '', 'np_contact_ref' => '', 'np_sender_phone' => '',
        'np_city_ref' => '', 'np_city_title' => '', 'np_wh_ref' => '', 'np_wh_title' => '',
        'np_weight' => '0.5', 'np_length' => '30', 'np_width' => '25', 'np_height' => '5', 'np_description' => 'Одяг',
    ];

    private static ?array $cache = null;

    public static function get(string $key): string
    {
        if (self::$cache === null) {
            self::$cache = Schema::hasTable('settings') ? self::pluck('value', 'key')->all() : [];
        }

        $value = self::$cache[$key] ?? null;

        // Email и адрес показываются ровно такими, как введены в админке (пусто — не показываются)
        if ($value === null || $value === '') {
            return self::DEFAULTS[$key] ?? '';
        }

        return (string) $value;
    }

    public static function put(string $key, ?string $value): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $value]);
        self::$cache = null;
    }

    /** Название магазина: «Ruslan Store» */
    public static function siteName(): string
    {
        return self::get('site_name');
    }

    /** Подпись под названием на языке сайта: «магазин одежды» */
    public static function tagline(): string
    {
        $primary = app()->getLocale() === 'ru' ? 'tagline_ru' : 'tagline_uk';
        $other = $primary === 'tagline_ru' ? 'tagline_uk' : 'tagline_ru';

        return self::get($primary) ?: self::get($other);
    }

    /** Описание магазина на языке сайта (для главной и поисковиков) */
    public static function description(): string
    {
        $primary = app()->getLocale() === 'ru' ? 'description_ru' : 'description_uk';
        $other = $primary === 'description_ru' ? 'description_uk' : 'description_ru';

        return self::get($primary) ?: self::get($other);
    }

    /** Список телефонов (до 5): каждый телефон — отдельная строка в настройках */
    public static function phones(): array
    {
        $lines = preg_split('/\R+/u', self::get('phone')) ?: [];

        return array_slice(array_values(array_filter(array_map('trim', $lines))), 0, 5);
    }

    /**
     * Телефон в международном виде только из цифр: «066 421 94 97» -> «380664219497».
     * null, если из строки нельзя получить номер (тогда ссылки не показываются).
     */
    public static function digits(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 10 && $digits[0] === '0') {
            $digits = '38' . $digits;
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '80')) {
            $digits = '3' . $digits;
        }

        return strlen($digits) >= 11 && strlen($digits) <= 13 ? $digits : null;
    }
}
