<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trade_entries', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_size_id')->nullable()->constrained('product_sizes')->nullOnDelete();
            $table->string('party_name', 150)->nullable();
            $table->decimal('quantity', 14, 3);
            $table->decimal('rate', 14, 3);
            $table->date('loading_date')->nullable();
            $table->string('station', 120)->nullable();
            $table->string('broker', 120)->nullable();
            $table->string('labour_name', 120)->nullable();
            $table->decimal('labour_rate', 14, 3)->nullable();
            $table->decimal('freight_rate', 14, 3)->nullable();
            $table->decimal('bhatti_rate', 14, 3)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['type', 'loading_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trade_entries');
    }
};
