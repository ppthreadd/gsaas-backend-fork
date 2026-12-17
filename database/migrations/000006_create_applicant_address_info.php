<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applicant_address_info', function (Blueprint $table) {
            $table->foreignId('applicant_basic_info_id')->primary()
                  ->constrained('applicant_basic_info')->cascadeOnDelete();
            
            $table->string('street_address', 255);
            $table->foreignId('zip_code_id')->constrained('zip_codes');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applicant_address_info');
    }
};
