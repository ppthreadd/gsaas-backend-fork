<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('countries', function (Blueprint $table) {
            $table->id();
            $table->string('label')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('divisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('country_id')->constrained('countries')->onDelete('cascade');
            $table->string('label');
            $table->timestamps();
            $table->index('country_id');
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions')->onDelete('cascade');
            $table->string('label');
            $table->timestamps();
            $table->index('division_id');
        });

        Schema::create('zip_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('city_id')->constrained('cities')->onDelete('cascade');
            $table->string('label', 20);
            $table->timestamps();
            $table->index('city_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zip_codes');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('divisions');
        Schema::dropIfExists('countries');
    }
};