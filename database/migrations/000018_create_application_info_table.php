<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use App\Enums\ApplicationStatus;
use App\Enums\AdmissionRecommendation;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('application_info', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_basic_info_id')->constrained('applicant_basic_info')->onDelete('cascade');
            $table->string('degree_program_id');
            $table->foreign('degree_program_id')->references('code')->on('programs')->onDelete('restrict');
            $table->foreignId('term_id')->constrained('academic_terms')->onDelete('restrict'); // refactor to AMIS term_id
            $table->text('future_plans');
            $table->json('preferred_professors')->nullable();
            $table->boolean('is_international')->default(false);
            $table->json('requirements');
            $table->boolean('is_psae_applicant')->default(false);
            
            $table->text('applicant_remarks')->nullable();
            $table->text('unit_remarks')->nullable();
            $table->text('final_remarks')->nullable();
            
            $table->string('admission_recommendation')->nullable();
            $table->string('recommended_adviser_name')->nullable()->after('admission_recommendation');
            $table->string('recommended_adviser_email')->nullable()->after('recommended_adviser_name');

            $table->string('admission_status')->nullable();
            $table->string('adviser_name')->nullable()->after('admission_status');
            $table->string('adviser_email')->nullable()->after('adviser_name');

            // Re-enrollment/deferral fields
            $table->foreignId('original_term_id')->nullable()->constrained('academic_terms')->onDelete('restrict');
            $table->foreignId('defer_to_term_id')->nullable()->constrained('academic_terms')->onDelete('restrict');
            // Note: re_enrollment_deadline is calculated dynamically from defer_to_term->admission_response_deadline
            
            $table->timestamps();
            $table->timestamp('submitted_at')->nullable();
            $table->softDeletes();
        
            $table->index('applicant_basic_info_id');
            $table->index('degree_program_id');
            $table->string('current_status')->default(ApplicationStatus::DRAFT->value);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('application_info');
    }
};
