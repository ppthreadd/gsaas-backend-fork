<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('applicant_academic_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_basic_info_id')->constrained('applicant_basic_info')->onDelete('cascade');
            
            $table->string('institution_name', 150);
            $table->string('degree_level', 50);
            $table->string('degree_received', 100);
            $table->year('year_received');
            $table->string('specialization_major', 100)->nullable();

            $table->json('documents')->nullable();
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('applicant_academic_infos');
    }
};