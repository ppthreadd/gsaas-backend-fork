<?php
namespace App\Services;

use App\Models\AcademicTerm;
use Illuminate\Support\Collection;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AcademicTermService
{
    protected function getListCacheKey(): string
    {
        return 'academic-terms:list';
    }

    protected function getItemCacheKey(string $code): string
    {
        return "academic-terms:item:{$code}";
    }

    protected function clearCache(): void
    {
        Cache::tags(['academic-terms'])->flush();
    }

    public function getAllTerms()
    {
        return Cache::tags(['academic-terms'])->remember($this->getListCacheKey(), 3600, function () {
            return AcademicTerm::orderBy('id')->get();
        });
    }

    public function getNonClosedTerms(): Collection
    {
        return Cache::tags(['academic-terms'])->remember('academic-terms:non-closed', 3600, function () {
            return AcademicTerm::where('status', '!=', 'closed')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function getActiveTerms(): Collection
    {
        return Cache::tags(['academic-terms'])->remember('academic-terms:active', 3600, function () {
            return AcademicTerm::where('status', 'active')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function getFutureTerms(): Collection
    {
        return Cache::tags(['academic-terms'])->remember('academic-terms:future', 3600, function () {
            return AcademicTerm::where('status', 'future')
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    public function getTermById(int $id): AcademicTerm
    {
        return AcademicTerm::findOrFail($id);
    }
    
    public function createTerm(array $data): AcademicTerm
    {
        $data['admission_response_deadline'] = Carbon::parse($data['admission_response_deadline'])
            ->timezone('Asia/Manila')->endOfDay()->utc();

        $academicTerm = AcademicTerm::create($data);
        $this->clearCache();

        Log::info('Academic Term created', [
            'term' => $academicTerm->getLabel(),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);

        return $academicTerm;
    }

    public function updateTerm(AcademicTerm $term, array $data): AcademicTerm
    {
        if (isset($data['admission_response_deadline'])) {
            $data['admission_response_deadline'] = Carbon::parse($data['admission_response_deadline'])
                ->timezone('Asia/Manila')->endOfDay()->utc();
        }

        $term->update($data);

        $applications = $term->applications()->with('basicInfo')->get();
        foreach ($applications as $application) {
            if ($application->basicInfo) {
                Cache::tags(['applicant', "applicant.{$application->basicInfo->id}"])->flush();
            }
        }
        
        $this->clearCache();

        Log::info('Academic Term updated', [
            'term' => $term->getLabel(),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);

        return $term->fresh();
    }

    public function deleteTerm(AcademicTerm $term): bool
    {
        if ($term->applications()->count() > 0) {
            throw new \Exception("Cannot delete term that already has applications.");
        }

        $label = $term->getLabel();
        $deleted = $term->delete();

        if ($deleted) {
            $this->clearCache();
            Log::info('Academic Term deleted', [
                'term' => $label,
                'user_id' => auth()->id(),
                'ip' => request()->ip(),
            ]);
        }

        return $deleted;
    }
}