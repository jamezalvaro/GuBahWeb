<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_calculations', function (Blueprint $table) {$table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();$table->unsignedBigInteger('innovation_id')->nullable()->index();
            $table->string('nama_resep');$table->unsignedInteger('yield_porsi')->default(1);
            $table->unsignedInteger('target_porsi')->default(1);$table->decimal('target_margin_persen', 6, 2)->default(40);
            $table->decimal('total_hpp_resep', 14, 2);$table->decimal('hpp_per_porsi', 14, 2);
            $table->decimal('total_hpp_scale_up', 14, 2);$table->decimal('harga_jual_ideal', 14, 2);
            $table->jsonb('detail_bahan_json');$table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_calculations');
    }
};