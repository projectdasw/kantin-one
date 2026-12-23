<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->foreignUuid('category_id')
                ->nullable()
                ->after('outlet_id')
                ->constrained('categories')
                ->restrictOnDelete();
            $table->foreignUuid('showcase_id')
                ->nullable()
                ->after('category_id')
                ->constrained('showcases')
                ->restrictOnDelete();
            $table->index(['category_id', 'is_active']);
            $table->index(['showcase_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropConstrainedForeignId('showcase_id');
            $table->dropConstrainedForeignId('category_id');
        });
    }
};
