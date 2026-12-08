<?php

namespace App\Features\Auth\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Features\Auth\Http\Requests\LoginRequest;
use App\Features\Auth\Http\Requests\RegisterRequest;
use App\Features\Auth\Http\Resources\UserResource;
use App\Features\Auth\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AuthController extends BaseApiController
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * Register a new user account
     *
     * @param RegisterRequest $request Validated registration data
     * @return JsonResponse JSON response with user data
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $result = $this->authService->register($request->validated());

        if ($request->hasSession()) {
            $request->session()->save();
        }

        return $this->createdResponse(
            [
                'user' => new UserResource($result['user']),
                'token' => $result['token'],
            ],
            'Registration successful. Please verify your email.'
        );
    }

    /**
     * Authenticate a user
     *
     * @param LoginRequest $request Validated login credentials
     * @return JsonResponse JSON response with user data
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->only('email', 'password', 'otp'), $request);
        return $this->successResponse([
            'user' => new UserResource($result['user']),
            'token' => $result['token'],
        ], 'Login successful');
    }

    /**
     * Logout the current user by revoking their access token
     *
     * @param Request $request Current HTTP request
     * @return JsonResponse JSON response confirming logout
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request);
        return $this->successResponse(null, 'Logged out successfully');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        $this->authService->sendPasswordResetLink(strtolower($request->string('email')->toString()));

        return $this->successResponse(null, 'If the account exists, a password reset link has been sent.');
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        try {
            $this->authService->resetPassword($validated);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['email' => [$e->getMessage()]]);
        }

        return $this->successResponse(null, 'Password reset successfully.');
    }

    public function changePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        try {
            $this->authService->changePassword(
                $request->user(),
                $validated['current_password'],
                $validated['password']
            );
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['current_password' => [$e->getMessage()]]);
        }

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return $this->successResponse(null, 'Password changed successfully.');
    }

    public function twoFactorSetup(Request $request): JsonResponse
    {
        try {
            $setup = $this->authService->twoFactorService()->beginSetup($request->user());
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['two_factor' => [$e->getMessage()]]);
        }

        return $this->successResponse($setup, 'Two-factor authentication setup started.');
    }

    public function twoFactorConfirm(Request $request): JsonResponse
    {
        $validated = $request->validate(['code' => ['required', 'digits:6']]);

        try {
            $result = $this->authService->twoFactorService()->confirmSetup($request->user(), $validated['code']);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['code' => [$e->getMessage()]]);
        }

        return $this->successResponse($result, 'Two-factor authentication enabled. Store your recovery codes securely.');
    }

    public function twoFactorDisable(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string'],
            'code' => ['required', 'string', 'max:32'],
        ]);

        try {
            $this->authService->twoFactorService()->disable(
                $request->user(),
                $validated['password'],
                $validated['code']
            );
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['code' => [$e->getMessage()]]);
        }

        return $this->successResponse(null, 'Two-factor authentication disabled.');
    }

    /**
     * Get the currently authenticated user's profile
     *
     * @param Request $request Current HTTP request
     * @return JsonResponse JSON response with user data
     */
    public function user(Request $request): JsonResponse
    {
        $user = $this->authService->getCurrentUser($request);
        return $this->successResponse(new UserResource($user), 'User profile retrieved successfully');
    }
}
