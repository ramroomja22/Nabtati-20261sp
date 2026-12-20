<?php

namespace App\Services\Auth;

use App\Enums\RoleName;
use App\Enums\StoreStatus;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

class AuthService
{
    private const DEFAULT_DEVICE_NAME = 'mobile-app';

    public function register(array $data): array
    {
        $isManager = $data['account_type'] === RoleName::NurseryManager->value;

        $user = DB::transaction(function () use ($data, $isManager) {
            $role = Role::where('name', $data['account_type'])->firstOrFail();

            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password_hash' => $data['password'],
                'phone' => $data['phone'] ?? null,
                'role_id' => $role->id,
                'is_active' => ! $isManager,
            ]);

            if ($isManager) {
                $user->nursery()->create([
                    'name' => $data['nursery']['name'],
                    'address' => $data['nursery']['address'],
                    'latitude' => $data['nursery']['latitude'],
                    'longitude' => $data['nursery']['longitude'],
                    'phone' => $data['nursery']['phone'],
                    'store_status' => StoreStatus::Open,
                    'wallet_name' => $data['nursery']['wallet_name'],
                    'wallet_account' => $data['nursery']['wallet_account'],
                ]);
            }

            return $user;
        });

        Log::channel('security')->info('User registered', [
            'user_id' => $user->id,
            'role' => $data['account_type'],
        ]);

        $token = $isManager ? null : $user->createToken(self::DEFAULT_DEVICE_NAME)->plainTextToken;

        return ['user' => $user->load(['role', 'nursery']), 'token' => $token];
    }

    public function login(string $email, string $password, ?string $deviceName = null): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password_hash)) {
            Log::channel('security')->warning('Failed login attempt', [
                'email' => $email,
                'ip' => request()->ip(),
            ]);

            throw new HttpException(401, 'Invalid email or password.');
        }

        if (! $user->is_active) {
            Log::channel('security')->notice('Login attempt on inactive account', ['user_id' => $user->id]);

            throw new AccessDeniedHttpException(
                $user->isNurseryManager()
                    ? 'Your account is pending administrator approval.'
                    : 'This account is inactive. Please contact the administrator.'
            );
        }

        $token = $user->createToken($deviceName ?: self::DEFAULT_DEVICE_NAME)->plainTextToken;

        return ['user' => $user->load(['role', 'nursery']), 'token' => $token];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update($data);

        return $user->fresh(['role', 'nursery']);
    }

    public function changePassword(User $user, string $currentPassword, string $newPassword): void
    {
        if (! Hash::check($currentPassword, $user->password_hash)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->update(['password_hash' => $newPassword]);

        $currentToken = $user->currentAccessToken();
        $user->tokens()
            ->when($currentToken instanceof PersonalAccessToken, fn ($q) => $q->where('id', '!=', $currentToken->id))
            ->delete();

        Log::channel('security')->info('Password changed', ['user_id' => $user->id]);
    }
}
