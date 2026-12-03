<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Размеры одежды: у товара может быть сетка размеров (S, M, L… или 44, 46, 48…), у каждого свой остаток.
    // Если размеров нет (аксессуары, «один размер»), работает обычный остаток товара products.stock.
    // Когда размеры есть, products.stock = сумма остатков по размерам (поддерживается автоматически).
    public function up(): void
    {
        if (! Schema::hasTable('product_sizes')) {
            Schema::create('product_sizes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained()->cascadeOnDelete();
                $table->string('size', 20);
                $table->unsignedInteger('stock')->default(0);
                $table->unsignedInteger('sort')->default(0);
                $table->timestamps();
                $table->unique(['product_id', 'size']);
            });
        }

        if (! Schema::hasColumn('order_items', 'size')) {
            Schema::table('order_items', function (Blueprint $table) {
                $table->string('size', 20)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_sizes');
        if (Schema::hasColumn('order_items', 'size')) {
            Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('size'));
        }
    }
};
