<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('academic_year'); // e.g., '2026-2027'
            $table->string('frequency'); // 'semestral', 'trimestral'
            $table->string('term_position'); // '1st', '2nd', '3rd', 'midyear'
            $table->dateTime('admission_response_deadline');
            $table->string('status')->default('future');
            $table->timestamps();
            
            $table->unique(['academic_year', 'frequency', 'term_position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_terms');
    }
};
