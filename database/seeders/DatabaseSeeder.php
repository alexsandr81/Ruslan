<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Администратор для первого входа. СМЕНИТЕ ПАРОЛЬ и email после установки!
        // firstOrCreate: при повторном запуске сида уже изменённый пароль не сбрасывается.
        User::firstOrCreate(
            ['email' => 'admin@shop.local'],
            ['name' => 'Admin', 'password' => Hash::make('admin12345'), 'is_admin' => true]
        );

        // Стартовое дерево категорий магазина одежды (переименовать/удалить — Админка → Категории)
        $tree = [
            ['zhinkam', 'Жінкам', 'Женщинам', [
                ['zhinkam-sukni', 'Сукні', 'Платья'],
                ['zhinkam-futbolky', 'Футболки та топи', 'Футболки и топы'],
                ['zhinkam-hudi', 'Худі та світшоти', 'Худи и свитшоты'],
            ]],
            ['cholovikam', 'Чоловікам', 'Мужчинам', [
                ['cholovikam-futbolky', 'Футболки', 'Футболки'],
                ['cholovikam-hudi', 'Худі та світшоти', 'Худи и свитшоты'],
                ['cholovikam-dzhynsy', 'Джинси та штани', 'Джинсы и брюки'],
            ]],
            ['aksesuary', 'Аксесуари', 'Аксессуары', []],
        ];

        $ids = [];
        foreach ($tree as $i => [$slug, $uk, $ru, $children]) {
            $parent = Category::firstOrCreate(
                ['slug' => $slug],
                ['name_uk' => $uk, 'name_ru' => $ru, 'sort' => $i, 'sku_start' => Category::nextSkuStart(null)]
            );
            $ids[$slug] = $parent;
            foreach ($children as $j => [$cSlug, $cUk, $cRu]) {
                $ids[$cSlug] = Category::firstOrCreate(
                    ['slug' => $cSlug],
                    ['parent_id' => $parent->id, 'name_uk' => $cUk, 'name_ru' => $cRu, 'sort' => $j, 'sku_start' => Category::nextSkuStart($parent->id)]
                );
            }
        }

        // Несколько демо-товаров, чтобы сразу увидеть размеры, фильтры и оформление заказа.
        // Перед запуском магазина удалите их (Админка → Товары).
        $letters = ['XS' => 3, 'S' => 5, 'M' => 8, 'L' => 6, 'XL' => 2];
        $products = [
            ['zhinkam-futbolky', 'demo-futbolka-bazova', 'Футболка базова (демо)', 'Футболка базовая (демо)', 450, null, $letters],
            ['zhinkam-sukni', 'demo-suknia-midi', 'Сукня міді (демо)', 'Платье миди (демо)', 1690, 1990, ['42' => 2, '44' => 4, '46' => 3, '48' => 0]],
            ['cholovikam-hudi', 'demo-hudi-oversize', 'Худі оверсайз (демо)', 'Худи оверсайз (демо)', 1290, null, ['S' => 4, 'M' => 6, 'L' => 5, 'XL' => 3, 'XXL' => 1]],
            ['cholovikam-dzhynsy', 'demo-dzhynsy-pryami', 'Джинси прямі (демо)', 'Джинсы прямые (демо)', 1450, null, ['28' => 1, '30' => 3, '31' => 4, '32' => 4, '34' => 2]],
            ['aksesuary', 'demo-shapka', 'Шапка в’язана (демо)', 'Шапка вязаная (демо)', 390, null, []],
        ];

        foreach ($products as [$cat, $slug, $nameUk, $nameRu, $price, $old, $sizes]) {
            if (Product::where('slug', $slug)->exists()) {
                continue; // повторный запуск не затирает то, что изменено в админке
            }
            $product = Product::create([
                'category_id' => $ids[$cat]->id,
                'sku' => $ids[$cat]->nextSku(),
                'slug' => $slug,
                'name_uk' => $nameUk,
                'name_ru' => $nameRu,
                'description_uk' => "Демо-товар. Замініть опис, фото та розміри в адмінці.\n\nСклад: 100% бавовна. Прання при 30 °C.",
                'description_ru' => "Демо-товар. Замените описание, фото и размеры в админке.\n\nСостав: 100% хлопок. Стирка при 30 °C.",
                'price' => $price,
                'old_price' => $old,
                'stock' => $sizes ? 0 : 15,
                'is_active' => true,
            ]);
            $sort = 0;
            foreach ($sizes as $size => $stock) {
                $product->sizes()->create(['size' => (string) $size, 'stock' => $stock, 'sort' => $sort++]);
            }
            $product->syncStockFromSizes();
        }

        $this->call(ContentSeeder::class);
    }
}
