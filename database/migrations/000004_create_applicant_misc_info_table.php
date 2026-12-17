<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('applicant_misc_info', function (Blueprint $table) {
            $table->foreignId('applicant_basic_info_id')->primary()->constrained('applicant_basic_info')->onDelete('cascade');
            $table->boolean('is_applying_for_scholarship')->default(false);
            $table->json('scholarships')->nullable();
            $table->enum('planned_enrollment_status', ['Full Time', 'Part Time']);
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('applicant_misc_info');
    }
};
