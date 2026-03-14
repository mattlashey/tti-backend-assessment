<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GoogleProvider;

class AuthController extends Controller
{
    /**
     * @OA\Get(
     *     path="/auth/me",
     *     summary="Get current authenticated user",
     *     tags={"Auth"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Current user"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function me(): JsonResponse
    {
        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        return response()->json($this->userPayload($user));
    }

    /**
     * @OA\Get(
     *     path="/auth/google/redirect",
     *     summary="Get Google OAuth redirect URL",
     *     tags={"Auth"},
     *     @OA\Response(response=200, description="Redirect URL generated")
     * )
     */
    public function googleRedirect(): JsonResponse
    {
        $url = $this->googleProvider()
            ->stateless()
            ->scopes(['openid', 'profile', 'email'])
            ->redirect()
            ->getTargetUrl();

        return response()->json(['redirect_url' => $url]);
    }

    /**
     * @OA\Get(
     *     path="/auth/google/callback",
     *     summary="Handle Google OAuth callback",
     *     tags={"Auth"},
     *     @OA\Parameter(name="code", in="query", required=true, @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OAuth login successful"),
     *     @OA\Response(response=422, description="Invalid callback payload")
     * )
     */
    public function googleCallback(Request $request): JsonResponse
    {
        if (! $request->has('code')) {
            return response()->json(['message' => 'Missing authorization code.'], 422);
        }

        $googleUser = $this->googleProvider()->stateless()->user();

        if (! $googleUser->getEmail()) {
            return response()->json(['message' => 'Google account email is required.'], 422);
        }

        $user = User::firstOrNew(['email' => $googleUser->getEmail()]);

        if (! $user->exists) {
            $user->name = $googleUser->getName() ?: 'Google User';
            $user->password = bcrypt(str()->random(32));
            $user->role = $this->resolveRoleFromEmail($googleUser->getEmail());

            if ($user->role === 'patient') {
                $patient = Patient::create([
                    'email' => $googleUser->getEmail(),
                    'mrn' => 'MRN-' . Str::uuid(),
                ]);
                $user->patient_id = $patient->id;
            }
        }

        $user->provider = 'google';
        $user->provider_id = $googleUser->getId();
        $user->email_verified_at = now();
        $user->save();

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->userPayload($user),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/auth/logout",
     *     summary="Logout current user",
     *     tags={"Auth"},
     *     security={{"sanctum":{}}},
     *     @OA\Response(response=200, description="Logged out"),
     *     @OA\Response(response=401, description="Unauthenticated")
     * )
     */
    public function logout(): JsonResponse
    {
        /** @var User|null $user */
        $user = Auth::user();
        if (! $user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $currentToken = $user->currentAccessToken();
        if ($currentToken) {
            $user->tokens()->whereKey($currentToken->id)->delete();
        }

        return response()->json(['message' => 'Successfully logged out.']);
    }

    private function userPayload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'patient_id' => $user->patient_id,
        ];
    }

    private function resolveRoleFromEmail(string $email): string
    {
        $adminEmails = array_values(array_filter(array_map(
            static fn (string $value) => trim($value),
            explode(',', (string) env('GOOGLE_ADMIN_EMAILS', ''))
        )));

        return in_array(strtolower($email), array_map('strtolower', $adminEmails), true)
            ? 'admin'
            : 'patient';
    }

    private function googleProvider(): GoogleProvider
    {
        /** @var GoogleProvider $provider */
        $provider = Socialite::driver('google');

        return $provider;
    }
}
