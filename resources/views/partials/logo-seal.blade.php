{{--
  Логотип: монограмма из инициалов названия магазина («Ruslan Store» → «RS») шрифтом Bodoni Moda.
  Название меняется в админке → Настройки, инициалы подстраиваются сами.
  Параметры: $variant = 'mini' (шапка и подвал) или 'full' (страницы входа: монограмма + название под ней),
             $size — размер в пикселях, $logoLabel — подпись для скринридеров (нужна, если рядом нет названия сайта).
  Шрифт подключается в layouts/app.blade.php; без интернета буквы нарисуются запасным шрифтом Georgia.
--}}
@php
    $variant = $variant ?? 'mini';
    $size = $size ?? 44;
    $logoName = \App\Models\Setting::siteName();
    $words = preg_split('/\s+/u', trim($logoName), -1, PREG_SPLIT_NO_EMPTY);
    $initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 2)))) ?: 'S';
    $logoFont = "'Bodoni Moda', Georgia, serif";
@endphp
@if($variant === 'full')
<svg class="logo-seal" width="{{ $size }}" height="{{ round($size * 1.25) }}" viewBox="0 0 200 250" xmlns="http://www.w3.org/2000/svg"
     @if(!empty($logoLabel)) role="img" aria-label="{{ $logoLabel }}" @else aria-hidden="true" @endif focusable="false">
    <rect x="20" y="0" width="160" height="160" rx="22" fill="#1d1c1f"/>
    <rect x="30" y="10" width="140" height="140" rx="16" fill="none" stroke="#b8553a" stroke-width="2"/>
    <text x="100" y="104" text-anchor="middle" style="font-family:{{ $logoFont }};font-size:{{ mb_strlen($initials) > 1 ? 64 : 84 }}px;font-weight:600;letter-spacing:2px;fill:#f7f5f2">{{ $initials }}</text>
    {{-- длинное название сжимается до ширины логотипа (textLength), короткое остаётся как есть --}}
    <text x="100" y="206" text-anchor="middle" @if(mb_strlen($logoName) > 9) textLength="190" lengthAdjust="spacingAndGlyphs" @endif style="font-family:{{ $logoFont }};font-size:20px;font-weight:600;letter-spacing:3px;fill:currentColor">{{ mb_strtoupper($logoName) }}</text>
    <line x1="75" y1="224" x2="125" y2="224" stroke="#b8553a" stroke-width="2"/>
</svg>
@else
<svg class="logo-seal" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"
     @if(!empty($logoLabel)) role="img" aria-label="{{ $logoLabel }}" @else aria-hidden="true" @endif focusable="false">
    <rect width="100" height="100" rx="16" fill="#1d1c1f"/>
    <rect x="6" y="6" width="88" height="88" rx="11" fill="none" stroke="#b8553a" stroke-width="1.5"/>
    <text x="50" y="64" text-anchor="middle" style="font-family:{{ $logoFont }};font-size:{{ mb_strlen($initials) > 1 ? 40 : 52 }}px;font-weight:600;letter-spacing:1px;fill:#f7f5f2">{{ $initials }}</text>
</svg>
@endif
