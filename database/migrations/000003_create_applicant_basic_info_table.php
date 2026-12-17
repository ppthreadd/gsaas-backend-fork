<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
      public function up()
      {
            Schema::create('applicant_basic_info', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('user_id')->constrained()->onDelete('cascade');
                  $table->string('first_name', 100);
                  $table->string('middle_name', 100)->nullable();
                  $table->string('last_name', 100);
                  $table->string('suffix', 100)->nullable();
                  $table->string('sex', 50);
                  $table->date('date_of_birth');
                  $table->string('citizenship', 100);
                  $table->string('civil_status', 50);
                  $table->string('religion', 100)->nullable();
                  $table->timestamps();
                  $table->index('user_id');
            });
      }

    public function down()
    {
        Schema::dropIfExists('applicant_basic_info');
    }
};