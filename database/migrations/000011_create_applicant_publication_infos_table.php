<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('applicant_publication_infos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_basic_info_id')->constrained('applicant_basic_info')->onDelete('cascade');
            
            $table->string('title', 200);
            $table->boolean('is_published')->default(false);
            $table->text('info')->nullable();
            
            $table->timestamps();
            
            $table->index('applicant_basic_info_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('applicant_publication_infos');
    }
};