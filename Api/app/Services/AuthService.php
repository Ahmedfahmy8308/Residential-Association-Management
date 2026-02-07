<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * ==========================================================
 * AuthService
 * ==========================================================
 * Handles user authentication logic:
 * - Login (validate credentials, generate token)
 * - Logout (revoke tokens)
 * - Get authenticated user profile
 */
class AuthService
{
    /**
     * Attempt to log in a user and generate an API token.
     *
     * @param  array  $credentials  ['email' => ..., 'password' => ...]
     * @return array  ['user' => User, 'token' => string] or throws exception
     *
     * @throws \Exception
     */
    public function login(array $credentials): array
    {
        // Find the user by email
        $user = User::where('email', $credentials['email'])->first();

        // Validate credentials
        if (!$user || !Hash::check($credentials['password'], $user->password)) {
            throw new \Exception('Invalid email or password.', 401);
        }

        // Check if account is active
        if (!$user->is_active) {
            throw new \Exception('Your account has been deactivated. Contact admin.', 403);
        }

        // Revoke existing tokens and create a new one
        $user->tokens()->delete();
        $token = $user->createToken('auth-token', [$user->role])->plainTextToken;

        return [
            'user'  => $user->load('profile'),
            'token' => $token,
        ];
    }

    /**
     * Log out the current user (revoke all tokens).
     */
    public function logout(User $user): void
    {
        $user->tokens()->delete();
    }

    /**
     * Get the authenticated user with profile data.
     */
    public function getProfile(User $user): User
    {
        return $user->load('profile');
    }
}
