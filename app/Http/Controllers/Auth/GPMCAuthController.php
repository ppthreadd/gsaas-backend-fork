<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

use App\Services\PasswordResetService;
use App\Services\TokenService;
use App\Enums\UserRole;
use App\Enums\ProgramRole;

class GPMCAuthController extends Controller
{
    public function __construct(
        private PasswordResetService $passwordService,
        private TokenService $tokenService
    ) {}

    public function index()
    {
        $gpmcUsers = User::where('user_type', UserRole::GPMC->value)->get();
        return response()->json($gpmcUsers);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc,dns',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'
            ],
            'programs' => [
                Rule::requiredIf($request->user_type === UserRole::GPMC->value),
                'array',
                'min:1'
            ],
            'programs.*.id' => 'required|string|distinct|exists:programs,code',
            'programs.*.role' => [
                'required_with:programs',
                'string',
                Rule::in(ProgramRole::values())
            ]
        ]);

        try {
            $user = User::firstOrNew(['email' => strtolower($validated['email'])]);

            if ($user->exists && $user->user_type === UserRole::GS->value) {
                return response()->json([
                    'message' => 'Conflict: This email belongs to a Graduate School administrator.'
                ], 422);
            }

            $user->user_type = UserRole::GPMC;
            
            if (!$user->exists) {
                $user->password = Hash::make(Str::random(32));
            }

            $user->last_login_at = now();
            $user->last_login_ip = $request->ip();
            $user->save();

            $syncData = collect($validated['programs'])->mapWithKeys(function ($item) {
                return [$item['id'] => ['role' => $item['role']]];
            })->toArray();

            $user->programs = $validated['programs'];
            if ($user->wasRecentlyCreated) {
                $this->passwordService->sendSetLink($user->email);
            }
            $user->save();
            return response()->json([
                'message' => $user->wasRecentlyCreated ? 'GPMC user created.' : 'User updated to GPMC status.',
                'user' => $user,
            ], 201);

        } catch (\Exception $e) {
            report($e);
            
            return response()->json([
                'message' => 'Registration failed',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    public function update(Request $request, User $user)
    {
        if ($user->user_type !== UserRole::GPMC) {
            abort(403, "User Role is actually: {$user->user_type}. Expected: " . UserRole::GPMC);
        }

        $validated = $request->validate([
            'programs' => [
                Rule::requiredIf($request->user_type === UserRole::GPMC),
                'array',
                'min:1'
            ],
            'programs.*.id' => [
                'required_with:programs',
                'string',
                'distinct'
            ],
            'programs.*.role' => [
                'required_with:programs',
                'string',
                Rule::in(ProgramRole::values())
            ]
        ]);

        $user->update($validated);

        return response()->json([
            'message' => 'GPMC user updated successfully.',
            'user'    => $user
        ]);
    }

    public function destroy(User $user)
    {
        if ($user->user_type !== UserRole::GPMC) {
            abort(403, 'Unauthorized: This user is not a GPMC member.');
        }

        $user->update([
            'user_type' => UserRole::APPLICANT,
            'programs'  => null
        ]);

        return response()->json([
            'message' => 'GPMC member and associated program roles deleted successfully.'
        ], 200);
    }
}
