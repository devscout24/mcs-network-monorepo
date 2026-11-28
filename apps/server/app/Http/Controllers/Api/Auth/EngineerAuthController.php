<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\EngineerLoginRequest;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SetPasswordRequest;
use App\Mail\EngineerPasswordResetMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EngineerAuthController extends Controller
{
    /**
     * Authenticate an engineer and return a Sanctum personal access token.
     */
    public function login(EngineerLoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Invalid email or password credentials.', 422);
        }

        if (!$user->isEngineer()) {
            return $this->errorResponse('Unauthorized. This portal is for certified engineers only.', 403);
        }

        if (!$user->is_active) {
            return $this->errorResponse('Your engineer account is currently inactive. Please contact support.', 403);
        }

        // Load engineer profile relationship
        $user->load(['engineer.schedules']);

        // Revoke old tokens if desired or issue new token
        $token = $user->createToken('engineer-auth-token', ['role:engineer'])->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'avatar' => $user->avatar,
                'engineer' => $user->engineer,
            ],
        ], 'Login successful.');
    }

    /**
     * First-time password set for newly approved engineers via onboarding token.
     */
    public function setPassword(SetPasswordRequest $request): JsonResponse
    {
        $user = User::where('onboarding_token', $request->token)->first();

        if (!$user) {
            return $this->errorResponse('Invalid or expired onboarding invitation link.', 404);
        }

        if ($user->onboarding_token_expires_at && $user->onboarding_token_expires_at->isPast()) {
            return $this->errorResponse('This onboarding link has expired. Please request a new invite.', 410);
        }

        $user->update([
            'password' => Hash::make($request->password),
            'onboarding_token' => null,
            'onboarding_token_expires_at' => null,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $token = $user->createToken('engineer-auth-token', ['role:engineer'])->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
            ],
        ], 'Password created successfully. Welcome to MCS Network!');
    }

    /**
     * Verify an onboarding token and retrieve the associated candidate email.
     */
    public function verifyOnboardingToken(Request $request): JsonResponse
    {
        $token = $request->query('token', $request->input('token'));

        if (!$token) {
            return $this->errorResponse('Token is required.', 422);
        }

        $user = User::where('onboarding_token', $token)->first();

        if (!$user) {
            return $this->errorResponse('Invalid or expired onboarding invitation link.', 404);
        }

        if ($user->onboarding_token_expires_at && $user->onboarding_token_expires_at->isPast()) {
            return $this->errorResponse('This onboarding link has expired. Please request a new invite.', 410);
        }

        return $this->successResponse([
            'email' => $user->email,
            'name' => $user->name,
            'valid' => true,
        ], 'Invitation token verified.');
    }

    /**
     * Request a password reset link.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->where('role', 'engineer')->first();

        if (!$user) {
            // Avoid account enumeration in production
            return $this->successResponse(null, 'If an account exists with that email, a password reset link has been dispatched.');
        }

        $token = Str::random(60);
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $user->email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $frontendUrl = rtrim(config('services.frontend_url', config('app.frontend_url', 'http://localhost:3000')), '/');
        $resetUrl = $frontendUrl . '/reset-password?token=' . urlencode($token) . '&email=' . urlencode($user->email);

        Mail::to($user->email)->queue(new EngineerPasswordResetMail($user, $resetUrl));

        return $this->successResponse([
            'debug_reset_token' => config('app.env') === 'local' ? $token : null,
        ], 'Password reset instructions dispatched.');
    }

    /**
     * Reset engineer password using token.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return $this->errorResponse('Invalid or expired password reset token.', 422);
        }

        if ($record->created_at && Carbon::parse($record->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return $this->errorResponse('This password reset link has expired. Please request a new one.', 422);
        }

        $user = User::where('email', $request->email)->where('role', 'engineer')->first();

        if (!$user) {
            return $this->errorResponse('User not found.', 404);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Clear tokens
        DB::table('password_reset_tokens')->where('email', $request->email)->delete();
        $user->tokens()->delete();

        return $this->successResponse(null, 'Password reset successful. You may now log in with your new password.');
    }

    /**
     * Get authenticated engineer details and current stats.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->load(['engineer.schedules']);

        return $this->successResponse([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'avatar' => $user->avatar,
            'engineer' => $user->engineer,
        ]);
    }

    /**
     * Revoke active token on logout.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Logged out successfully.');
    }
}
