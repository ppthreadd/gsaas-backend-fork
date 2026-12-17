<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('applicant_contact_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_basic_info_id')->constrained('applicant_basic_info')->onDelete('cascade');
            
            $table->string('contact_type', 50); // dropdown (email, phone)
            $table->string('contact_details', 255);
            
            $table->timestamps();

            $table->index('applicant_basic_info_id');
            $table->index('contact_type');
        });
    }

    public function down()
    {
        Schema::dropIfExists('applicant_contact_infos');
    }
};