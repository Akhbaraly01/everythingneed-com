<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\OtpRequestRequest;
use App\Http\Requests\OtpVerifyRequest;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class OtpController extends Controller
{
    public function __construct(private OtpService $otp) {}

    /**
     * Request an OTP for email or phone.
     */
    public function request(OtpRequestRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->otp->request($validated['contact'], $validated['purpose']);

        return response()->json([
            'ok' => true,
            'sent' => $result['sent'],
            'provider' => $result['provider'],
            'contact' => $validated['contact'],
            'purpose' => $validated['purpose'],
            // dev only: never leak real codes outside dev
            'code' => config('otp.dev') ? $result['code'] : null,
        ]);
    }

    /**
     * Verify an OTP code and, on success, log the user in (web session).
     *
     * The pending_token binds the OTP to the specific login/register attempt
     * started in WebAuthController, so a code cannot be reused across accounts.
     */
    public function verify(OtpVerifyRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $purpose = $validated['purpose'] ?? 'login';
        $result = $this->otp->verify($validated['contact'], $validated['code'], $purpose);

        if (!$result['valid']) {
            return response()->json(['ok' => false, 'message' => 'Invalid or expired code.'], 422);
        }

        $user = $result['user'];
        if (!$user instanceof User) {
            return response()->json(['ok' => false, 'message' => 'No account found for this contact.'], 422);
        }

        if ($user->suspended_at) {
            return response()->json(['ok' => false, 'message' => 'Account is suspended.'], 403);
        }

        // Bind the verified OTP to the original login/register attempt.
        $pendingToken = $validated['pending_token'] ?? null;
        if ($pendingToken) {
            $storeKey = "otp_{$purpose}:{$pendingToken}";
            $pending = Cache::get($storeKey);
            if (!$pending || !is_array($pending) || (string) ($pending['user_id'] ?? '') !== (string) $user->id) {
                return response()->json(['ok' => false, 'message' => 'OTP session expired. Sign in again.'], 422);
            }
            Cache::forget($storeKey);
        }

        Auth::guard('web')->login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        Log::info('auth.login via OTP', ['user_id' => $user->id, 'email' => $user->email, 'purpose' => $purpose]);

        $landing = app(\Core\Services\Contracts\WorkspaceResolverInterface::class)->landingPath($user);

        return response()->json([
            'ok' => true,
            'user' => ['id' => $user->id, 'name' => $user->name, 'email' => $user->email],
            'redirect' => $landing,
        ]);
    }

    /**
     * Resend an OTP (alias of request).
     */
    public function resend(OtpRequestRequest $request): JsonResponse
    {
        return $this->request($request);
    }
}
