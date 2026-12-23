<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_closings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->date('closing_date');
            $table->unsignedInteger('completed_orders')->default(0);
            $table->unsignedInteger('pending_orders')->default(0);
            $table->decimal('total_sales', 14, 2)->default(0);
            $table->foreignUuid('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['outlet_id', 'closing_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_closings');
    }
};
