<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('pay_cards', function (Blueprint $table) {
            $table->id();
            $table->string('round_number')->unique();
            $table->string('round_name');
            $table->decimal('postable', 4, 2);
            $table->decimal('small_packet', 4, 2);
            $table->decimal('packet', 4, 2);
            $table->decimal('standard', 4, 2);
            $table->decimal('heavy', 4, 2)->nullable();
            $table->decimal('collections', 4, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pay_cards');
    }
};