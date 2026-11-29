<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('sku', 64)->unique();
            $table->string('name', 255);
            $table->text('description');
            $table->bigInteger('price_minor');
            $table->char('currency', 3);
            $table->boolean('active')->default(true);
            $table->timestamps(6);
            $table->index(['active', 'created_at'], 'products_active_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
