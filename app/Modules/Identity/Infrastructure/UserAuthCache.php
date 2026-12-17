<?php

namespace App\Modules\Identity\Infrastructure;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Cachea roles y permisos por usuario con invalidación por versión global. */
final class UserAuthCache
{
    private const VERSION_KEY = 'identity:auth_version';

    /** @return array{roles: list<string>, permissions: list<string>} */
    public function forUser(User $user): array
    {
        return Cache::remember(
            $this->userKey($user->id),
            now()->addHours(24),
            fn (): array => [
                'roles' => $user->getRoleNames()->values()->all(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values()->all(),
            ],
        );
    }

    public function forgetUser(int $userId): void
    {
        Cache::forget($this->userKey($userId));
    }

    public function invalidateAll(): void
    {
        Cache::forever(self::VERSION_KEY, (string) Str::uuid());
    }

    private function userKey(int $userId): string
    {
        $version = Cache::rememberForever(self::VERSION_KEY, fn (): string => '1');

        return "identity:user_auth:{$version}:{$userId}";
    }
}
