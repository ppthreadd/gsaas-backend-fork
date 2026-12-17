<?php

namespace App\Http\Controllers\Referee;

use App\Http\Controllers\Controller;
use App\Http\Requests\Referee\RecommendationRequest;
use App\Services\RefereeInfoService;
use Illuminate\Http\JsonResponse;

class RecommendationController extends Controller
{
    public function __construct(
        private RefereeInfoService $refereeService
    ) {}

    public function checkValidToken(string $token): JsonResponse
    {
        $referee = $this->refereeService->getRefereeByToken($token);
        if (!$referee) {
            return response()->json(['valid' => false, 'message' => 'Invalid token.'], 404);
        }

        $canSubmit = $this->refereeService->canSubmit($referee);
        if (!$canSubmit) {
            return response()->json(['valid' => false, 'message' => 'This recommendation link is no longer valid.'], 403);
        }

        return response()->json([
            'valid' => true,
            'applicant_name' => $referee->application->basicInfo->full_name,
            'program' => $referee->application->program->label,
        ]);
    }

    public function submit(RecommendationRequest $request, string $token): JsonResponse
    {
        $referee = $this->refereeService->getRefereeByToken($token);
        if (!$referee) {
            return response()->json(['error' => 'Invalid token.'], 404);
        }

        if (!$this->refereeService->canSubmit($referee)) {
            return response()->json(['error' => 'This recommendation link is no longer valid.'], 403);
        }

        if ($request->input('action') === 'decline') {
            $this->refereeService->declineRecommendation($referee);
            return response()->json(['message' => 'You have declined to provide a recommendation.']);
        }

        $data = $request->validated();
        unset($data['action']);
        $this->refereeService->submitRecommendation($referee, $data);

        return response()->json(['message' => 'Recommendation submitted successfully.']);
    }
}
