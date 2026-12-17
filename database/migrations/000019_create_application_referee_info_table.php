<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_referee_info', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_info_id')
                ->constrained('application_info')
                ->onDelete('cascade');
            
            $table->string('name');
            $table->string('email');
            $table->string('position');
            $table->string('institution');
            $table->json('recommendation')->nullable();
            $table->enum('token_status', ['pending', 'referred', 'expired', 'paused'])->default('paused');
            $table->string('token')->nullable()->unique();
            $table->string('token_email')->nullable();
            
            $table->timestamps();
            $table->softDeletes();

            $table->index('application_info_id');
            $table->index('email');
            $table->index('token');
            $table->index('token_status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_referee_info');
    }
};