<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\UserRole;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'qualimoji:super-admin {email} {--name=JOBS Conseil}';

    protected $description = 'Crée un compte superadmin de la solution (hors de toute entreprise)';

    public function handle(): int
    {
        $data = [
            'email' => $this->argument('email'),
            'password' => $this->secret('Mot de passe (12 caractères minimum)'),
        ];
        $validator = Validator::make($data, ['email' => 'required|email|unique:users,email', 'password' => 'required|string|min:12']);
        if ($validator->fails()) {
            collect($validator->errors()->all())->each(fn ($message) => $this->error($message));

            return self::FAILURE;
        }

        DB::transaction(function () use ($data) {
            $user = User::create([...$data, 'name' => $this->option('name'), 'full_name' => $this->option('name'), 'is_active' => true]);
            UserRole::create(['user_id' => $user->id, 'role' => 'super_admin']);
        });
        $this->info("Superadmin {$data['email']} créé.");

        return self::SUCCESS;
    }
}
