<?php

namespace Tests\Feature;

use App\Models\Feedback;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\ClientSpacesSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClientSpacesSeederTest extends TestCase
{
    private function seedSpaces(): string
    {
        $this->app['env'] = 'production';
        Artisan::call('db:seed', ['--class' => ClientSpacesSeeder::class, '--force' => true]);

        return Artisan::output();
    }

    public function test_it_creates_both_spaces_in_production_with_unique_passwords(): void
    {
        $output = $this->seedSpaces();
        $this->assertEqualsCanonicalizing(['bgfi', 'gsez'], Organization::pluck('slug')->all());

        $passwords = [];
        foreach (['admin@bgfi.test', 'admin@gsez.test'] as $email) {
            $this->assertSame(1, preg_match('/'.preg_quote($email).'\s*\|\s*(\S+)/', $output, $match));
            $user = User::firstWhere('email', $email);
            $this->assertTrue(Hash::check($match[1], $user->password));
            $this->assertFalse(Hash::check('password', $user->password));
            $this->assertSame('admin', $user->userRole->role);
            $passwords[] = $match[1];
        }
        $this->assertNotSame($passwords[0], $passwords[1]);
        $this->assertSame(0, User::whereNull('organization_id')->count());
        $this->assertSame(0, Feedback::withoutGlobalScopes()->where('is_demo', false)->count());
    }

    public function test_a_second_run_changes_nothing(): void
    {
        $this->seedSpaces();
        $before = [User::pluck('password', 'email')->all(), Feedback::withoutGlobalScopes()->count()];
        $output = $this->seedSpaces();
        $this->assertStringContainsString('existe déjà', $output);
        $this->assertSame($before, [User::pluck('password', 'email')->all(), Feedback::withoutGlobalScopes()->count()]);
    }
}
