<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoUsersSeeder extends Seeder
{
    public const string SUPER_ADMIN_EMAIL = 'superadmin@celiacity.example';

    public const string PURULLENA_ADMIN_EMAIL = 'admin@purullena.example';

    public const string MACAEL_ADMIN_EMAIL = 'admin@macael.example';

    public const string MACAEL_EDITOR_EMAIL = 'editor@macael.example';

    public const string VISITOR_EMAIL = 'visitor@celiacity.example';

    public function run(): void
    {
        $rawPassword = env('DEMO_USER_PASSWORD', 'ChangeMe123!');
        $password = is_string($rawPassword) && $rawPassword !== ''
            ? $rawPassword
            : 'ChangeMe123!';

        /** @var list<array{email: string, name: string, is_super_admin: bool}> $accounts */
        $accounts = [
            [
                'email' => self::SUPER_ADMIN_EMAIL,
                'name' => 'Super Admin',
                'is_super_admin' => true,
            ],
            [
                'email' => self::PURULLENA_ADMIN_EMAIL,
                'name' => 'Administrador de Purullena',
                'is_super_admin' => false,
            ],
            [
                'email' => self::MACAEL_ADMIN_EMAIL,
                'name' => 'Administrador de Macael',
                'is_super_admin' => false,
            ],
            [
                'email' => self::MACAEL_EDITOR_EMAIL,
                'name' => 'Editor de Macael',
                'is_super_admin' => false,
            ],
            [
                'email' => self::VISITOR_EMAIL,
                'name' => 'Visitante Demo',
                'is_super_admin' => false,
            ],
        ];

        $verifiedAt = Carbon::now();

        foreach ($accounts as $account) {
            /** @var User $user */
            $user = User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => $password,
                ],
            );

            $user->forceFill([
                'is_super_admin' => $account['is_super_admin'],
                'email_verified_at' => $user->email_verified_at ?? $verifiedAt,
            ])->save();
        }
    }
}
