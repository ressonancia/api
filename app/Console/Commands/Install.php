<?php

namespace App\Console\Commands;

use App\Models\App;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class Install extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'ressonance:install';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command creates users and all necesary structure to run ressonance im production for selfhosted instances.';

    private const DEFAULT_NAME = 'Admin User';

    private const DEFAULT_EMAIL = 'admin@ressonance.com';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // necessary to run the migrations when the database is mounted as a volume
        $this->call('migrate', ['--force' => true]);

        if ($this->shouldInstallRessonance()) {
            if (! $this->provisionUserIsValid()) {
                return self::FAILURE;
            }

            self::installOauthClients();

            $password = $this->provisionPassword() ?? uniqid();
            $user = User::create([
                'name' => $this->provisionName(),
                'email' => $this->provisionEmail(),
                'email_verified_at' => now(),
                'password' => $password,
            ]);

            $this->info('User: '.$user->email);
            $this->info('Password: '.(
                $this->provisionPassword()
                    ? 'provided by RESSONANCE_PROVISION_USER_PASSWORD'
                    : $password
            ));
        }

        if (is_array(config('ressonance_default_apps', false))) {
            $this->installDefaultApps(
                config('ressonance_default_apps', [])
            );
        }

        $this->info('Access ressonance at port 80.');
        $this->info('Access ressonance api port 8000.');
        $this->info('Ressonance websockets API is running at port '
            .data_get(config('reverb'), 'servers.reverb.port').'.');
    }

    /**
     * Upsert the apps declared at config/ressonance_default_apps.php
     * into the admin organization. Self-hosted instances mount this file.
     */
    private function installDefaultApps(array $apps = []): bool
    {
        $validator = Validator::make(['apps' => $apps], [
            'apps' => 'array',
            'apps.*.app_name' => 'required|string',
            'apps.*.app_language_choice' => 'nullable|string',
            'apps.*.app_id' => 'required|string|distinct',
            'apps.*.app_key' => 'required|string|distinct',
            'apps.*.app_secret' => 'required|string',
        ]);

        if ($validator->fails()) {
            $this->error('Invalid default apps configuration:');

            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return false;
        }

        $organization = User::whereEmail($this->provisionEmail())->firstOrFail()
            ->organizations()
            ->wherePivot('role', Organization::ROLE_OWNER)
            ->firstOrFail();

        foreach ($apps as $defaultApp) {
            App::withTrashed()->updateOrCreate(
                ['app_id' => $defaultApp['app_id']],
                [
                    'organization_id' => $organization->id,
                    'app_name' => $defaultApp['app_name'],
                    'app_language_choice' => $defaultApp['app_language_choice'] ?? null,
                    'app_key' => $defaultApp['app_key'],
                    'app_secret' => $defaultApp['app_secret'],
                ]
            )->restore();
        }

        $this->info('Default apps installed: '.count($apps).'.');

        return true;
    }

    private function shouldInstallRessonance(): bool
    {
        return is_null(User::whereEmail($this->provisionEmail())->first());
    }

    private function provisionUserIsValid(): bool
    {
        $validator = Validator::make([
            'name' => $this->provisionName(),
            'email' => $this->provisionEmail(),
            'password' => $this->provisionPassword(),
        ], [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'password' => ['nullable', 'string', Password::min(8)->mixedCase()->numbers()],
        ]);

        if ($validator->fails()) {
            $this->error('Invalid provision user configuration:');

            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return false;
        }

        return true;
    }

    private function provisionName(): string
    {
        return config('ressonance.provision.user.name') ?: self::DEFAULT_NAME;
    }

    private function provisionEmail(): string
    {
        return config('ressonance.provision.user.email') ?: self::DEFAULT_EMAIL;
    }

    private function provisionPassword(): ?string
    {
        return config('ressonance.provision.user.password') ?: null;
    }

    public static function installOauthClients(): void
    {
        DB::table('oauth_clients')->insert([
            'name' => 'First Party SPA',
            'secret' => 'Dq9p296oaZtbaH7HX8v9gD1nuHaWmLSlox8a9Bfk',
            'provider' => 'users',
            'redirect' => 'http://localhost',
            'password_client' => 1,
            'personal_access_client' => 0,
            'revoked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('oauth_clients')->insert([
            'name' => 'Ressonance Personal Access Client',
            'secret' => 'qhTkBLYHfqtWRptHfHadOBs3cKM1jmZIkchqSKI2',
            'provider' => null,
            'redirect' => 'http://localhost',
            'password_client' => 0,
            'personal_access_client' => 1,
            'revoked' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
