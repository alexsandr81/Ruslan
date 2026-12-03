@extends('admin.layout')

@php $isNew = !$product->exists; @endphp

@section('title', $isNew ? 'Новый товар' : 'Редактирование товара')

@section('content')
<h1>{{ $isNew ? 'Новый товар' : 'Редактирование товара' }}</h1>

<form action="{{ $isNew ? route('admin.products.store') : route('admin.products.update', $product) }}"
      method="POST" enctype="multipart/form-data" class="form form--wide">
    @csrf
    @unless($isNew) @method('PUT') @endunless

    <div class="form__cols">
        <label>Название (укр.)
            <input type="text" name="name_uk" value="{{ old('name_uk', $product->name_uk) }}" required>
        </label>
        <label>Название (рус.)
            <input type="text" name="name_ru" value="{{ old('name_ru', $product->name_ru) }}" required>
        </label>
    </div>

    <div class="form__cols">
        <label>Описание (укр.)
            <textarea name="description_uk" rows="5">{{ old('description_uk', $product->description_uk) }}</textarea>
        </label>
        <label>Описание (рус.)
            <textarea name="description_ru" rows="5">{{ old('description_ru', $product->description_ru) }}</textarea>
        </label>
    </div>

    @php
        // Категория и подкатегория выбираются отдельно. Значения: id | new (создать новую) | self (товар прямо в категории)
        $tops = $categories->whereNull('parent_id')->values();
        $kids = $categories->whereNotNull('parent_id')->groupBy('parent_id');
        $curId = (int) old('category_id', $product->category_id);
        $cur = $categories->firstWhere('id', $curId);
        $topSel = old('category_top', $cur ? ($cur->parent_id ?: $cur->id) : ($tops->first()->id ?? 'new'));
        $subRaw = old('category_id');
        $subSel = in_array($subRaw, ['self', 'new'], true) ? $subRaw : (($cur && $cur->parent_id) ? (string) $cur->id : 'self');
        $kidsJs = $kids->map(fn ($g) => $g->map(fn ($c) => ['id' => $c->id, 'name' => $c->name_ru])->values())->all();
    @endphp
    <div class="form__stack">
        <label>Категория
            <select name="category_top" id="cat-top" required>
                @foreach($tops as $c)
                    <option value="{{ $c->id }}" @selected((string) $topSel === (string) $c->id)>{{ $c->name_ru }}</option>
                @endforeach
                <option value="new" @selected($topSel === 'new')>＋ Новая категория…</option>
            </select>
        </label>
        <label id="cat-sub-wrap"><span>Подкатегория <span class="muted">(необязательно)</span></span>
            <select name="category_id" id="cat-sub" required>
                <option value="self" @selected($subSel === 'self')>— без подкатегории (товар прямо в категории) —</option>
                @foreach(($topSel === 'new' ? collect() : ($kids[(int) $topSel] ?? collect())) as $c)
                    <option value="{{ $c->id }}" @selected($subSel === (string) $c->id)>{{ $c->name_ru }}</option>
                @endforeach
                <option value="new" @selected($subSel === 'new')>＋ Новая подкатегория…</option>
            </select>
        </label>
    </div>
    <div class="form__cols" id="new-cat" hidden>
        <label>Новая категория (укр.) <input type="text" name="new_cat_uk" value="{{ old('new_cat_uk') }}" maxlength="255"></label>
        <label>Новая категория (рус.) <input type="text" name="new_cat_ru" value="{{ old('new_cat_ru') }}" maxlength="255"></label>
    </div>
    <div class="form__cols" id="new-sub" hidden>
        <label>Новая подкатегория (укр.) <input type="text" name="new_sub_uk" value="{{ old('new_sub_uk') }}" maxlength="255"></label>
        <label>Новая подкатегория (рус.) <input type="text" name="new_sub_ru" value="{{ old('new_sub_ru') }}" maxlength="255"></label>
    </div>
    @if($errors->hasAny(['category_top', 'category_id', 'new_cat_uk', 'new_cat_ru', 'new_sub_uk', 'new_sub_ru']))
        <p class="text-warn">{{ $errors->first('category_top') ?: ($errors->first('new_cat_uk') ?: ($errors->first('new_cat_ru') ?: ($errors->first('new_sub_uk') ?: ($errors->first('new_sub_ru') ?: $errors->first('category_id'))))) }}</p>
    @endif
    <script>
    (function () {
        var kids = @json($kidsJs), top = document.getElementById('cat-top'), sub = document.getElementById('cat-sub');
        var newCat = document.getElementById('new-cat'), newSub = document.getElementById('new-sub');
        function opt(value, text) { var o = document.createElement('option'); o.value = value; o.textContent = text; return o; }
        function toggleBox(box, on) {
            box.hidden = !on;
            box.querySelectorAll('input').forEach(function (i) { i.disabled = !on; i.required = on; });
        }
        function sync() {
            toggleBox(newCat, top.value === 'new');
            toggleBox(newSub, sub.value === 'new');
        }
        function fill() {
            var list = top.value === 'new' ? [] : (kids[top.value] || []);
            sub.innerHTML = '';
            sub.appendChild(opt('self', '— без подкатегории (товар прямо в категории) —'));
            list.forEach(function (c) { sub.appendChild(opt(c.id, c.name)); });
            sub.appendChild(opt('new', '＋ Новая подкатегория…'));
            sync();
        }
        top.addEventListener('change', fill);
        sub.addEventListener('change', sync);
        sync();
    })();
    </script>

    <div class="form__cols form__cols--narrow">
        <label>Цена, грн
            <input type="number" step="0.01" min="0.01" name="price" value="{{ old('price', $product->price > 0 ? $product->price : '') }}" @if(auth()->user()->is_admin) required @endif>
            @unless(auth()->user()->is_admin)<span class="muted">Можно оставить пустой: на сайте будет «Цена уточняется».</span>@endunless
        </label>
        <label>Старая цена (для скидки)
            <input type="number" step="0.01" name="old_price" value="{{ old('old_price', $product->old_price) }}">
        </label>
    </div>

    <div class="form__stack">
        <label>Артикул
            <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" placeholder="Автоматически (по категории)">
            <span class="muted">Пусто — номер присвоится сам по категории: чтобы перенумеровать товар после переноса, сотрите артикул и сохраните. При переносе товара в другую категорию или подкатегорию номер сам заменится на номер из её блока (если вы его не меняли вручную), а папка на Google Диске переименуется и переедет.</span>
        </label>
    </div>

    @php
        // Строки размеров: после ошибки валидации — то, что ввели; иначе — из базы
        $sizeRows = old('sizes') !== null
            ? array_values(array_filter((array) old('sizes'), fn ($r) => is_array($r)))
            : $product->sizes->map(fn ($s) => ['size' => $s->size, 'stock' => $s->stock])->all();
    @endphp
    <fieldset class="sizes-box">
        <legend>Размеры и остатки</legend>
        <input type="hidden" name="sizes_present" value="1">
        <p class="muted">Для одежды и обуви добавьте размеры — у каждого свой остаток, покупатель выбирает размер на странице товара, в каталоге работает фильтр по размеру.
            Для аксессуаров без размера оставьте список пустым и укажите общий остаток ниже.</p>
        <div class="sizes-presets">
            <span class="muted">Быстро добавить сетку:</span>
            @foreach(\App\Models\ProductSize::PRESETS as $label => $list)
                <button type="button" class="btn btn--sm" data-sizes="{{ implode(',', $list) }}">{{ $label }}</button>
            @endforeach
        </div>
        <table class="table sizes-table" id="sizes-table">
            <thead><tr><th>Размер</th><th>Остаток, шт.</th><th></th></tr></thead>
            <tbody>
            @foreach($sizeRows as $i => $row)
                <tr>
                    <td><input type="text" name="sizes[{{ $i }}][size]" value="{{ $row['size'] ?? '' }}" maxlength="20" placeholder="M"></td>
                    <td><input type="number" name="sizes[{{ $i }}][stock]" value="{{ $row['stock'] ?? 0 }}" min="0"></td>
                    <td><button type="button" class="link-btn link-btn--danger" data-del-size title="Убрать размер">✕</button></td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @error('sizes')<p class="text-warn">{{ $message }}</p>@enderror
        @foreach($errors->get('sizes.*') as $msgs)<p class="text-warn">{{ $msgs[0] }}</p>@endforeach
        <button type="button" class="btn btn--sm" id="add-size">＋ Размер</button>
        <button type="button" class="link-btn link-btn--danger" id="clear-sizes">Убрать все размеры</button>
    </fieldset>
    <template id="size-row-tpl">
        <tr>
            <td><input type="text" name="sizes[__i__][size]" maxlength="20" placeholder="M"></td>
            <td><input type="number" name="sizes[__i__][stock]" value="0" min="0"></td>
            <td><button type="button" class="link-btn link-btn--danger" data-del-size title="Убрать размер">✕</button></td>
        </tr>
    </template>

    <div class="form__cols form__cols--4">
        <label>Остаток (общий)
            <input type="number" min="0" name="stock" id="stock-input" value="{{ old('stock', $product->stock) }}">
            <span class="muted" id="stock-hint" hidden>Считается сам — сумма по размерам</span>
        </label>
        <label class="check">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Показывать на сайте
        </label>
    </div>
    <script>
    (function () {
        var table = document.getElementById('sizes-table'), body = table.tBodies[0];
        var tpl = document.getElementById('size-row-tpl').innerHTML;
        var stock = document.getElementById('stock-input'), hint = document.getElementById('stock-hint');
        var next = body.rows.length;
        function addRow(size) {
            body.insertAdjacentHTML('beforeend', tpl.replace(/__i__/g, next++));
            var input = body.rows[body.rows.length - 1].querySelector('input');
            if (size) input.value = size; else input.focus();
        }
        function existing() {
            return Array.prototype.map.call(body.querySelectorAll('input[name$="[size]"]'), function (i) { return i.value.trim().toUpperCase(); });
        }
        // Если размеры есть — общий остаток = сумма, поле только для чтения
        function recalc() {
            var rows = body.rows.length, sum = 0;
            body.querySelectorAll('input[name$="[stock]"]').forEach(function (i) { sum += Math.max(0, parseInt(i.value, 10) || 0); });
            table.hidden = rows === 0;
            stock.readOnly = rows > 0;
            hint.hidden = rows === 0;
            if (rows > 0) stock.value = sum;
        }
        document.getElementById('add-size').addEventListener('click', function () { addRow(''); recalc(); });
        document.getElementById('clear-sizes').addEventListener('click', function () {
            if (body.rows.length && confirm('Убрать все размеры? Останется только общий остаток.')) { body.innerHTML = ''; recalc(); }
        });
        document.querySelectorAll('[data-sizes]').forEach(function (b) {
            b.addEventListener('click', function () {
                var have = existing();
                b.dataset.sizes.split(',').forEach(function (s) { if (have.indexOf(s.toUpperCase()) < 0) addRow(s); });
                recalc();
            });
        });
        table.addEventListener('click', function (e) {
            if (e.target.closest('[data-del-size]')) { e.target.closest('tr').remove(); recalc(); }
        });
        table.addEventListener('input', recalc);
        recalc();
    })();
    </script>

    @if(! $isNew && $product->needs_review)
        <div class="review-box">
            ⏳ <strong>Ждёт проверки.</strong>
            @if($product->modifier)Последним менял: {{ $product->modifier->name }}.@endif
            @if(auth()->user()->is_admin)
                <label class="check"><input type="checkbox" name="reviewed" value="1" @checked(old('reviewed', false))> Проверено (поставьте галочку и сохраните, чтобы снять метку)</label>
            @else
                <span class="muted">После ваших изменений администратор ещё раз проверит товар.</span>
            @endif
        </div>
    @endif

    @if(! $isNew && ! $product->needs_review && auth()->user()->is_admin)
        <div class="review-box">
            <label class="check"><input type="checkbox" name="to_review" value="1" @checked(old('to_review'))> ⏳ Отправить на проверку (вернуться к товару позже)</label>
        </div>
    @endif

    <div>
        <strong>Праздники и поводы</strong> <span class="muted">(можно выбрать несколько — по ним работает фильтр в каталоге)</span>
        @php $chosenHol = old('holidays') !== null ? array_map('intval', (array) old('holidays')) : $selectedHolidays; @endphp
        <div class="holiday-pick">
            @foreach($holidays as $h)
                <label class="check"><input type="checkbox" name="holidays[]" value="{{ $h->id }}" @checked(in_array($h->id, $chosenHol, true))> {{ $h->name_ru }}</label>
            @endforeach
            <button type="button" class="link-btn" id="new-holiday-btn">＋ Новый праздник</button>
        </div>
        <div class="form__cols" id="new-holiday" @if(!old('new_holiday_uk') && !old('new_holiday_ru')) hidden @endif>
            <label>Новый праздник (укр.) <input type="text" name="new_holiday_uk" value="{{ old('new_holiday_uk') }}" maxlength="255"></label>
            <label>Новый праздник (рус.) <input type="text" name="new_holiday_ru" value="{{ old('new_holiday_ru') }}" maxlength="255"></label>
        </div>
        @error('new_holiday_uk')<p class="text-warn">{{ $message }}</p>@enderror
        @error('new_holiday_ru')<p class="text-warn">{{ $message }}</p>@enderror
    </div>
    <script>
        document.getElementById('new-holiday-btn').addEventListener('click', function () {
            var box = document.getElementById('new-holiday');
            box.hidden = !box.hidden;
            if (!box.hidden) box.querySelector('input').focus();
        });
    </script>

    @if($characteristics->isNotEmpty())
        @php
            // После ошибки валидации показываем то, что человек уже выбрал
            $chosen = old('char') !== null
                ? array_map('intval', array_filter((array) old('char'), 'is_numeric'))
                : $selectedValues;
        @endphp
        <div>
            <strong>Характеристики</strong>
            <div class="form__cols form__cols--4 specs-edit">
                @foreach($characteristics as $characteristic)
                    @php $valNew = old('char.' . $characteristic->id) === 'new'; @endphp
                    <div class="spec-field">
                        <label>{{ $characteristic->name_ru }}
                            <select name="char[{{ $characteristic->id }}]" data-newval="nv-{{ $characteristic->id }}">
                                <option value="">— не выбрано —</option>
                                @foreach($characteristic->values as $value)
                                    <option value="{{ $value->id }}" @selected(in_array($value->id, $chosen, true))>{{ $value->value_ru }}</option>
                                @endforeach
                                <option value="new" @selected($valNew)>＋ Новое значение…</option>
                            </select>
                        </label>
                        <div class="spec-new" id="nv-{{ $characteristic->id }}" @unless($valNew) hidden @endunless>
                            <input type="text" name="new_val[{{ $characteristic->id }}][uk]" value="{{ old('new_val.' . $characteristic->id . '.uk') }}" placeholder="Новое значение (укр.)" maxlength="255">
                            <input type="text" name="new_val[{{ $characteristic->id }}][ru]" value="{{ old('new_val.' . $characteristic->id . '.ru') }}" placeholder="Новое значение (рус.)" maxlength="255">
                            @error('new_val.' . $characteristic->id . '.uk')<span class="text-warn">{{ $message }}</span>@enderror
                            @error('new_val.' . $characteristic->id . '.ru')<span class="text-warn">{{ $message }}</span>@enderror
                        </div>
                    </div>
                @endforeach
            </div>
            @php $openChar = old('new_char_name_uk') || old('new_char_name_ru') || old('new_char_val_uk') || old('new_char_val_ru'); @endphp
            <p><button type="button" class="link-btn" id="new-char-btn">＋ Новая характеристика</button></p>
            <div class="form__cols form__cols--4" id="new-char" @unless($openChar) hidden @endunless>
                <label>Название (укр.) <input type="text" name="new_char_name_uk" value="{{ old('new_char_name_uk') }}" maxlength="255" placeholder="Напр.: Розмір"></label>
                <label>Название (рус.) <input type="text" name="new_char_name_ru" value="{{ old('new_char_name_ru') }}" maxlength="255" placeholder="Напр.: Размер"></label>
                <label>Значение (укр.) <input type="text" name="new_char_val_uk" value="{{ old('new_char_val_uk') }}" maxlength="255"></label>
                <label>Значение (рус.) <input type="text" name="new_char_val_ru" value="{{ old('new_char_val_ru') }}" maxlength="255"></label>
            </div>
            @foreach(['new_char_name_uk', 'new_char_name_ru', 'new_char_val_uk', 'new_char_val_ru'] as $f)
                @error($f)<p class="text-warn">{{ $message }}</p>@enderror
            @endforeach
            <p class="muted">Новое значение или характеристика сразу появятся в списках и в фильтре каталога (фильтр включается автоматически).</p>
        </div>
        <script>
            document.querySelectorAll('select[data-newval]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    var box = document.getElementById(sel.dataset.newval);
                    box.hidden = sel.value !== 'new';
                    if (!box.hidden) box.querySelector('input').focus();
                });
            });
            document.getElementById('new-char-btn').addEventListener('click', function () {
                var box = document.getElementById('new-char');
                box.hidden = !box.hidden;
                if (!box.hidden) box.querySelector('input').focus();
            });
        </script>
    @endif

    @if(!$isNew && !empty($product->images))
        <div>
            <strong>Текущие фото</strong> (выберите главное — оно будет первым в каталоге и на карточке; отметьте, чтобы удалить)
            <div class="thumbs-edit">
                @foreach($product->images as $path)
                    <div class="thumbs-edit__item">
                        <img src="{{ \App\Support\ImageStore::url($path) }}" alt="">
                        <label><input type="radio" name="main_choice" value="{{ $path }}" @checked(old('main_choice', $product->images[0]) === $path)> главное</label>
                        <label><input type="checkbox" name="remove_images[]" value="{{ $path }}"> удалить</label>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <label>Новые фото (до 5, JPG/PNG/WebP, до 20 МБ)
        <input type="file" name="images[]" id="product-files" multiple accept="image/jpeg,image/png,image/webp">
    </label>
    <p class="muted" id="main-hint">Главное фото (обложка) выбирается под превью: по умолчанию первое из загруженных. Оно показывается в каталоге и первым на карточке товара.</p>

    <div>
        <button type="submit" class="btn btn--accent btn--lg">Сохранить</button>
        <a href="{{ route('admin.products.index') }}" class="btn">Отмена</a>
    </div>
</form>
<script>
(function () {
    var input = document.getElementById('product-files');
    if (!input) return;
    var box = document.createElement('div');
    box.className = 'preview-row';
    input.closest('label').after(box);
    input.addEventListener('change', function () {
        box.innerHTML = '';
        var hasExisting = !!document.querySelector('input[name="main_choice"]:not([value^="new:"])');
        Array.prototype.forEach.call(input.files, function (f, i) {
            var item = document.createElement('label');
            item.className = 'preview-item';
            var im = document.createElement('img');
            im.src = URL.createObjectURL(f);
            im.className = 'preview-thumb';
            var r = document.createElement('input');
            r.type = 'radio';
            r.name = 'main_choice';
            r.value = 'new:' + i;
            r.checked = !hasExisting && i === 0;
            item.appendChild(im);
            item.appendChild(r);
            item.appendChild(document.createTextNode(' главное'));
            box.appendChild(item);
        });
    });
})();
</script>
@endsection
