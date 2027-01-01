<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignUuid('canteen_id')
                ->nullable()
                ->after('outlet_id')
                ->constrained('canteens')
                ->nullOnDelete();

            $table->index('canteen_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['canteen_id']);
            $table->dropIndex(['canteen_id']);
            $table->dropColumn('canteen_id');
        });
    }
};
