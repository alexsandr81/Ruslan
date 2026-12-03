<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Корзина в сессии: [ключ позиции => количество].
 * Ключ позиции — «id товара» или «id товара|размер» (одна футболка в размерах M и L — две разные позиции).
 * Цены и остатки всегда берутся из базы, в сессии хранятся только ключи и количество.
 */
class Cart
{
    private const KEY = 'cart';
    private const MAX_QTY = 99;
    public const SEP = '|';

    /** true, если корзина уже очищена от удалённых/скрытых товаров в этом запросе */
    private bool $pruned = false;

    /** «12|M» → [12, 'M'];  «12» → [12, null] */
    public static function parse(string|int $line): array
    {
        $parts = explode(self::SEP, (string) $line, 2);

        return [(int) $parts[0], isset($parts[1]) && $parts[1] !== '' ? $parts[1] : null];
    }

    public static function line(int $productId, ?string $size): string
    {
        return $size === null || $size === '' ? (string) $productId : $productId . self::SEP . $size;
    }

    /**
     * Содержимое корзины. Позиции товаров, которых больше нет (удалены, скрыты, пропал размер),
     * сразу убираются — иначе значок «🛒 1» остаётся висеть без товара.
     */
    public function raw(): array
    {
        $cart = session(self::KEY, []);

        if ($cart && !$this->pruned) {
            $this->pruned = true;
            $ids = array_unique(array_map(fn ($line) => self::parse($line)[0], array_keys($cart)));
            $products = Product::active()->with('sizes')->whereIn('id', $ids)->get()->keyBy('id');
            $clean = array_filter($cart, function ($qty, $line) use ($products) {
                [$id, $size] = self::parse($line);
                $p = $products->get($id);
                if (!$p) {
                    return false;
                }

                // Размер должен существовать у товара; товар с размерами нельзя держать в корзине без размера
                return $size === null ? !$p->has_sizes : $p->sizes->contains('size', $size);
            }, ARRAY_FILTER_USE_BOTH);
            if (count($clean) !== count($cart)) {
                session([self::KEY => $clean]);
                $cart = $clean;
            }
        }

        return $cart;
    }

    public function has(string $line): bool
    {
        return array_key_exists($line, $this->raw());
    }

    public function add(Product $product, int $qty = 1, ?string $size = null): void
    {
        $cart = $this->raw();
        $line = self::line($product->id, $size);
        $cart[$line] = $this->clamp(($cart[$line] ?? 0) + $qty, $product, $size);
        session([self::KEY => $cart]);
        $this->pruned = false;
    }

    public function set(string $line, int $qty): void
    {
        if ($qty < 1) {
            $this->remove($line);
            return;
        }
        [$id, $size] = self::parse($line);
        $product = Product::with('sizes')->find($id);
        if (!$product) {
            $this->remove($line);
            return;
        }
        $cart = $this->raw();
        $cart[self::line($id, $size)] = $this->clamp($qty, $product, $size);
        session([self::KEY => $cart]);
        $this->pruned = false;
    }

    public function remove(string $line): void
    {
        $cart = $this->raw();
        unset($cart[$line]);
        session([self::KEY => $cart]);
        $this->pruned = false;
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
        $this->pruned = false;
    }

    public function count(): int
    {
        return array_sum($this->raw());
    }

    /** @return Collection<int, array{line: string, product: Product, size: ?string, quantity: int, subtotal: float, max: int}> */
    public function items(): Collection
    {
        $cart = $this->raw();
        if (!$cart) {
            return collect();
        }

        $ids = array_unique(array_map(fn ($line) => self::parse($line)[0], array_keys($cart)));
        $products = Product::active()->with('sizes')
            ->where('price', '>', 0)
            ->whereIn('id', $ids)
            ->get()
            ->keyBy('id');

        return collect($cart)
            ->map(function ($qty, $line) use ($products) {
                [$id, $size] = self::parse($line);
                $p = $products->get($id);

                return $p ? [
                    'line' => (string) $line,
                    'product' => $p,
                    'size' => $size,
                    'quantity' => $qty,
                    'subtotal' => (float) $p->price * $qty,
                    'max' => min(self::MAX_QTY, max($p->stockFor($size), 1)),
                ] : null;
            })
            ->filter()
            ->values();
    }

    public function total(): float
    {
        return (float) $this->items()->sum('subtotal');
    }

    private function clamp(int $qty, Product $product, ?string $size): int
    {
        return max(1, min($qty, self::MAX_QTY, max($product->stockFor($size), 1)));
    }
}
