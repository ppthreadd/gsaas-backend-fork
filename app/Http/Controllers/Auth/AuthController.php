<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

use Illuminate\Support\Facades\Password;
use App\Services\TokenService;
use App\Enums\UserRole;
use App\Enums\ProgramRole;
use App\Services\PasswordResetService;

class AuthController extends Controller {
    public function __construct(
        private PasswordResetService $passwordService,
        private TokenService $tokenService
    ) {}

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => [
                'required',
                'string',
                'email:rfc,dns',
                'max:255',
                'unique:users',
                'regex:/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/'
            ],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(3)
            ],
            'user_type' => [
                'required',
                'string',
                Rule::in(UserRole::values())
            ],
            'programs' => [
                Rule::requiredIf($request->user_type === UserRole::GPMC->value),
                'array',
                'min:1'
            ],
            'programs.*.id' => [
                'required_with:programs',
                'string',
                'max:255',
                'distinct'
            ],
            'programs.*.role' => [
                'required_with:programs',
                'string',
                Rule::in(ProgramRole::values())
            ]
        ]);

        try {
            $user = User::create([
                'email' => strtolower($validated['email']),
                'password' => Hash::make($validated['password']),
                'user_type' => $validated['user_type'],
                'programs' => $validated['programs'] ?? null,

                'last_login_at' => now(),
                'last_login_ip' => $request->ip(),
            ]);

            $token = $this->tokenService->createToken($user);

            return response()->json([
                'message' => 'User registered successfully',
                'token' => $token->plainTextToken,
                'user' => $user->only(['id', 'name', 'email', 'user_type', 'programs']),
                'meta' => $token->accessToken
            ], 201);

        } catch (\Exception $e) {
            report($e);
            
            return response()->json([
                'message' => 'Registration failed',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
        
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => 'required|email:rfc,dns',
            'password' => 'required|string',
            'device_name' => 'required|string|max:255'
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => [__('auth.failed')],
            ]);
        }

        $user->update([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip()
        ]);

        $token = $this->tokenService->createToken($user);

        return response()->json([
            'token' => $token->plainTextToken,
            'user' => $user->only(['id', 'name', 'email', 'user_type', 'programs']),
            'meta' => $token->accessToken
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        
        $user->update([
            'last_logout_at' => now()
        ]);
        
        $user->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Logged out successfully'
        ]);
    }

    public function forgotPassword(Request $request)
    {
        $request->validate(['email' => 'required|email']);

        $this->passwordService->sendResetLink($request->email);

        return response()->json(['message' => 'If the email exists, a reset link has been sent.']);
    }

    public function checkEmailExists(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        return response()->json(User::where('email', strtolower($request->email))->exists());
    }

    // This is used for password reset for all users
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'token'    => 'required',
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(12)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols()
                    ->uncompromised(3)
            ],
        ]);

        $status = $this->passwordService->resetOrSetPassword(
            $request->email,
            $request->token,
            $request->password
        );

        return $status
            ? response()->json(['message' => 'Password has been reset successfully.'])
            : response()->json(['message' => 'Invalid or expired token.'], 422);
    }
}