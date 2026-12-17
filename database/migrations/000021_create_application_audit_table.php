<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_info_id')->constrained('application_info')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null'); // user who performed the transaction
            $table->string('transaction'); // e.g., 'created', 'submitted', 'gs_screened', 'unit_reviewed', 'final_reviewed', 'admitted', 'declined', 'deferred', 'returned'
            $table->timestamp('transaction_at');
            $table->unsignedBigInteger('seconds_since_previous')->nullable(); // seconds since previous transaction
            $table->json('changed_fields')->nullable(); // track which fields were changed and their old/new values
            
            $table->timestamps();
            $table->softDeletes();
            
            $table->index('application_info_id');
            $table->index('user_id');
            $table->index('transaction_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_audits');
    }
};
