<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brigades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('section_id')->constrained()->restrictOnDelete();
            $table->string('number', 20);
            $table->timestamps();

            $table->unique(['section_id', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brigades');
    }
};
