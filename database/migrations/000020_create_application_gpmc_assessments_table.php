<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_gpmc_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_info_id')
                  ->constrained('application_info')
                  ->onDelete('cascade');
                  
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            
            $table->string('suggested_recommendation'); 
            $table->text('remarks')->nullable();
            
            $table->timestamps();

            $table->unique(['application_info_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_gpmc_assessments');
    }
};
