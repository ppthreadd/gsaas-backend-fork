<?php

namespace App\Services;

use App\Models\Program;
use App\Models\User;
use App\Models\FacultyUnit;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ProgramService
{
    protected function getListCacheKey(): string
    {
        return 'programs:list';
    }

    protected function getItemCacheKey(string $code): string
    {
        return "programs:item:{$code}";
    }

    protected function clearCache(): void
    {
        Cache::tags(['programs'])->flush();
    }

    public function getAllPrograms()
    {
        return Cache::tags(['programs'])->remember($this->getListCacheKey(), 3600, function () {
            return Program::with('facultyUnit.college')->orderBy('label')->get();
        });
    }

    public function getAllProgramsForSelect(): array
    {
        return Cache::tags(['programs'])->remember('programs:select:all', 3600, function () {
            return Program::orderBy('label')->get()->map(fn($program) => [
                'label' => $program->label,
                'value' => $program->code,
            ])->toArray();
        });
    }

    public function getUserProgramsForSelect(User $user): array
    {
        $programs = $user->programs ?? [];
        if (is_string($programs)) {
            $programs = json_decode($programs, true) ?? [];
        }

        $programCodes = array_column($programs, 'id');

        if (empty($programCodes)) {
            return [];
        }

        return Cache::tags(['programs'])->remember("programs:select:user:{$user->id}", 3600, function () use ($programCodes) {
            return Program::whereIn('code', $programCodes)
                ->orderBy('label')
                ->get()
                ->map(fn($program) => [
                    'label' => $program->label,
                    'value' => $program->code,
                ])
                ->toArray();
        });
    }

    public function getProgramByCode(string $code): ?Program
    {
        $cacheKey = $this->getItemCacheKey($code);
        return Cache::tags(['programs'])->remember($cacheKey, 3600, function () use ($code) {
            return Program::with('facultyUnit')->find($code);
        });
    }

    public function createProgram(array $data): Program
    {
        $data['application_deadline'] = Carbon::parse($data['application_deadline'])
            ->timezone('Asia/Manila')->endOfDay()->utc();
        $data['referral_deadline'] = Carbon::parse($data['referral_deadline'])
            ->timezone('Asia/Manila')->endOfDay()->utc();

        $program = Program::create($data);
        $this->clearCache();

        Log::info('Program created', [
            'code' => $program->code,
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);

        return $program;
    }

    public function createProgramsBulk(array $data): array
    {
        $createdPrograms = [];

        $shortNames = collect($data['programs'])
            ->map(fn ($p) => $p['faculty_unit'] ?? $p['faculty_unit_short_name'] ?? $p['faculty_unit_id'] ?? null)
            ->filter()
            ->unique();

        $facultyUnits = FacultyUnit::whereIn('short_name', $shortNames)->pluck('id', 'short_name');

        foreach ($data['programs'] as $programData) {
            $shortName = $programData['faculty_unit'] 
                ?? $programData['faculty_unit_short_name'] 
                ?? $programData['faculty_unit_id'] 
                ?? null;

            $programData['faculty_unit_id'] = $facultyUnits[$shortName] ?? null;

            unset($programData['faculty_unit'], $programData['faculty_unit_short_name']);

            $programData['application_deadline'] = Carbon::createFromFormat('m-d-Y', $programData['application_deadline'], 'Asia/Manila')
                ->endOfDay()
                ->utc();

            $programData['referral_deadline'] = Carbon::createFromFormat('m-d-Y', $programData['referral_deadline'], 'Asia/Manila')
                ->endOfDay()
                ->utc();

            if (isset($programData['required_documents']) && is_array($programData['required_documents'])) {
                $programData['required_documents'] = json_encode($programData['required_documents']);
            } else {
                $programData['required_documents'] = null;
            }

            $createdPrograms[] = Program::create($programData);
        }

        $this->clearCache();

        Log::info('Bulk programs created', [
            'count' => count($createdPrograms),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);

        return $createdPrograms;
    }

    public function updateProgram(Program $program, array $data): Program
    {
        unset($data['code']);

        if (isset($data['application_deadline'])) {
            $data['application_deadline'] = Carbon::parse($data['application_deadline'])
                ->timezone('Asia/Manila')->endOfDay()->utc();
        }
        if (isset($data['referral_deadline'])) {
            $data['referral_deadline'] = Carbon::parse($data['referral_deadline'])
                ->timezone('Asia/Manila')->endOfDay()->utc();
        }

        $program->update($data);
        $this->clearCache();

        Log::info('Program updated', [
            'code' => $program->code,
            'updated_fields' => array_keys($data),
            'user_id' => auth()->id(),
            'ip' => request()->ip(),
        ]);

        return $program->fresh();
    }

    public function updateAllDeadlines(array $data): int
    {
        $updateData = [];

        if (!empty($data['application_deadline'])) {
            $updateData['application_deadline'] = $data['application_deadline'];
        }

        if (!empty($data['referral_deadline'])) {
            $updateData['referral_deadline'] = $data['referral_deadline'];
        }

        if (empty($updateData)) {
            return 0;
        }
        
        $this->clearCache();
        return Program::query()->update($updateData);
    }

    public function deleteProgram(Program $program): bool
    {
        $code = $program->code;
        $deleted = $program->delete();

        if ($deleted) {
            $this->clearCache();
            Log::info('Program deleted', [
                'code' => $code,
                'user_id' => auth()->id(),
                'ip' => request()->ip(),
            ]);
        }

        return $deleted;
    }
}