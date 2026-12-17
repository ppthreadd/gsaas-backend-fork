<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $table) {
            $table->string('code', 20)->primary();
            $table->string('label')->unique();
            $table->string('level');
            $table->boolean('has_thesis_requirement')->default(false);
            $table->foreignId('faculty_unit_id')->constrained('faculty_units');
            $table->dateTime('application_deadline');
            $table->dateTime('referral_deadline');
            $table->json('required_documents')->nullable();
            $table->timestamps();
        });
    }
    
    public function down(): void
    {
        Schema::dropIfExists('programs');
    }
};
