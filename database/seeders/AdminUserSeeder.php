<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    /**
     * Primer admin, único punto de entrada ya que no hay registro público.
     * Sin contraseña por defecto: usa FLUENTTALK_ADMIN_PASSWORD o genera una aleatoria.
     */
    public function run(): void
    {
        $email = config('app.fluenttalk_admin_email');
        $password = env('FLUENTTALK_ADMIN_PASSWORD');
        $generated = blank($password);

        if ($generated) {
            $password = Str::password(16);
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            [
                'name' => config('app.fluenttalk_admin_name'),
                'password' => Hash::make($password),
                'role' => 'admin',
                'profile' => 'expert',
                'response_style' => 'tutor',
            ],
        );

        if ($generated && $user->wasRecentlyCreated) {
            $this->command?->warn("Admin {$email} creado con contraseña generada: {$password}");
        }
    }
}
