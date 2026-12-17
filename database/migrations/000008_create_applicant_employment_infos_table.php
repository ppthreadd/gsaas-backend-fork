<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('applicant_employment_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_basic_info_id')->constrained('applicant_basic_info')->onDelete('cascade');

            $table->string('position', 100);
            $table->string('institution', 100);
            
            $table->string('street_address', 255);
            $table->foreignId('zip_code_id')->constrained('zip_codes');
            
            $table->string('employer_contact_number', 50);
            $table->string('employer_email', 100);
            
            $table->boolean('is_active')->default(false);
                  
            $table->year('year_start')->nullable();
            $table->year('year_end')->nullable();
            
            $table->timestamps();
            
            $table->index('applicant_basic_info_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('applicant_employment_infos');
    }
};