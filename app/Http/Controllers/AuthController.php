<?php

namespace App\Http\Controllers;

use App\Models\LoginAttempt;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MfaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        protected MfaService $mfaService,
        protected AuditService $auditService
    ) {}

    /**
     * Show login screen (SCR-001).
     */
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * AUTH-01: Handle Web Login.
     */
    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = $credentials['email'];
        $user = User::where('email', $email)->first();

        // Account lockout check
        if ($user && $user->locked_until && $user->locked_until->isFuture()) {
            LoginAttempt::create([
                'email' => $email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'successful' => false,
                'failure_reason' => 'ACCOUNT_LOCKED',
                'organization_id' => $user->organization_id,
            ]);

            throw ValidationException::withMessages([
                'email' => ['Your account is temporarily locked due to multiple failed login attempts. Try again later.'],
            ]);
        }

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            if ($user) {
                $user->increment('failed_login_attempts');
                if ($user->failed_login_attempts >= 5) {
                    $user->update(['locked_until' => now()->addMinutes(15)]);
                }
            }

            LoginAttempt::create([
                'email' => $email,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'successful' => false,
                'failure_reason' => 'INVALID_CREDENTIALS',
                'organization_id' => $user?->organization_id,
            ]);

            throw ValidationException::withMessages([
                'email' => ['The provided credentials do not match our records.'],
            ]);
        }

        // Reset failed login counter on success
        $user->update([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ]);

        LoginAttempt::create([
            'email' => $email,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'successful' => true,
            'organization_id' => $user->organization_id,
        ]);

        // Check if MFA is required
        if ($user->requiresMfa()) {
            session([
                'mfa_pending_user_id' => $user->id,
                'mfa_verified' => false,
            ]);

            return redirect()->route('mfa.challenge');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        session(['mfa_verified' => true]);
        $request->session()->save();

        $this->auditService->log('auth.login', $user, null, ['ip' => $request->ip()]);

        if ($user->is_super_admin) {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    /**
     * Show MFA Challenge view (SCR-001).
     */
    public function showMfaChallenge(): View|RedirectResponse
    {
        $userId = session('mfa_pending_user_id') ?? Auth::id();

        if (! $userId) {
            return redirect()->route('login');
        }

        return view('auth.mfa-challenge');
    }

    /**
     * AUTH-02: Verify MFA code.
     */
    public function verifyMfa(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $userId = session('mfa_pending_user_id') ?? Auth::id();

        if (! $userId) {
            return redirect()->route('login');
        }

        $user = User::findOrFail($userId);

        if (! $user->mfa_secret) {
            throw ValidationException::withMessages([
                'code' => ['MFA is not enrolled for this account.'],
            ]);
        }

        $secret = decrypt($user->mfa_secret);

        if (! $this->mfaService->verifyCode($secret, $request->input('code'))) {
            throw ValidationException::withMessages([
                'code' => ['Invalid 6-digit verification code. Please check your authenticator app.'],
            ]);
        }

        if (! Auth::check()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $request->session()->forget('url.intended');
        session([
            'mfa_verified' => true,
        ]);
        session()->forget('mfa_pending_user_id');

        $user->update(['mfa_verified_at' => now()]);
        $request->session()->save();

        $this->auditService->log('auth.mfa_verified', $user, null, ['ip' => $request->ip()]);

        if ($user->is_super_admin) {
            return redirect()->route('superadmin.dashboard');
        }

        return redirect()->route('dashboard');
    }

    /**
     * AUTH-03: Logout.
     */
    public function logout(Request $request): RedirectResponse
    {
        $user = Auth::user();

        if ($user) {
            $this->auditService->log('auth.logout', $user);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    /**
     * API: AUTH-01 Login
     */
    public function apiLogin(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            LoginAttempt::create([
                'email' => $credentials['email'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'successful' => false,
                'failure_reason' => 'INVALID_CREDENTIALS',
                'organization_id' => $user?->organization_id,
            ]);

            return response()->json(['error' => 'UNAUTHORIZED', 'message' => 'Invalid credentials.'], 401);
        }

        if ($user->requiresMfa()) {
            $challengeToken = Str::random(40);
            cache()->put("mfa_challenge:{$challengeToken}", $user->id, now()->addMinutes(5));

            return response()->json([
                'mfa_required' => true,
                'challenge_token' => $challengeToken,
                'message' => 'MFA verification required.',
            ], 200);
        }

        $token = $user->createToken('api_token', ['mfa:verified', '*'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'organization_id' => $user->organization_id,
                'is_super_admin' => $user->is_super_admin,
            ],
        ]);
    }

    /**
     * API: AUTH-02 MFA Verify
     */
    public function apiVerifyMfa(Request $request): JsonResponse
    {
        $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string', 'size:6'],
        ]);

        $userId = cache()->get("mfa_challenge:{$request->challenge_token}");

        if (! $userId) {
            return response()->json(['error' => 'INVALID_TOKEN', 'message' => 'Challenge token expired or invalid.'], 422);
        }

        $user = User::findOrFail($userId);
        $secret = decrypt($user->mfa_secret);

        if (! $this->mfaService->verifyCode($secret, $request->code)) {
            return response()->json(['error' => 'INVALID_CODE', 'message' => 'Invalid verification code.'], 422);
        }

        cache()->forget("mfa_challenge:{$request->challenge_token}");
        $token = $user->createToken('api_token', ['mfa:verified', '*'])->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'organization_id' => $user->organization_id,
                'is_super_admin' => $user->is_super_admin,
            ],
        ]);
    }

    /**
     * API: AUTH-03 Logout
     */
    public function apiLogout(Request $request): JsonResponse
    {
        $user = $request->user();
        $user?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out successfully.']);
    }
}
