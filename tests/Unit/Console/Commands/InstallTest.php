<?php

use App\Models\App;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config as FacadesConfig;
use Laravel\Passport\Client;
use Tests\TestCase;

pest()->extend(TestCase::class);

it('can install ressonance', function () {

    Carbon::setTestNow(now());

    FacadesConfig::set('reverb.servers.reverb.port', 8081);

    $this->artisan('ressonance:install')
        ->expectsOutput('User: admin@ressonance.com')
        ->expectsOutput('Access ressonance at port 80.')
        ->expectsOutput('Access ressonance api port 8000.')
        ->expectsOutput('Ressonance websockets API is running at port 8081.')
        ->expectsOutputToContain('Nothing to migrate')
        ->assertExitCode(0);

    $this->assertDatabaseHas(Client::class, [
        'name' => 'First Party SPA',
        'secret' => 'Dq9p296oaZtbaH7HX8v9gD1nuHaWmLSlox8a9Bfk',
    ]);

    $this->assertDatabaseHas(Client::class, [
        'name' => 'Ressonance Personal Access Client',
        'secret' => 'qhTkBLYHfqtWRptHfHadOBs3cKM1jmZIkchqSKI2',
    ]);

    $this->assertDatabaseHas(User::class, [
        'name' => 'Admin User',
        'email' => 'admin@ressonance.com',
        'email_verified_at' => now(),
    ]);

    $this->assertDatabaseCount(App::class, 0);

    $this->artisan('ressonance:install')
        ->doesntExpectOutput('User: admin@ressonance.com')
        ->expectsOutput('Access ressonance at port 80.')
        ->expectsOutput('Access ressonance api port 8000.')
        ->expectsOutput('Ressonance websockets API is running at port 8081.')
        ->assertExitCode(0);

});

it('can install ressonance apps if config is present', function () {

    $untouchedApp = App::factory()->create();
    $updatedApp = App::factory()->create([
        'app_name' => 'Chat',
        'app_id' => '1000000002',
        'app_key' => 'chat-key',
        'app_secret' => 'chat-secret',
    ]);

    FacadesConfig::set('ressonance_default_apps', [
        [
            'app_name' => 'Billing',
            'app_language_choice' => 'Laravel',
            'app_id' => '1000000001',
            'app_key' => 'billing-key',
            'app_secret' => 'billing-secret',
        ],
        [
            'app_name' => 'Chat Updated',
            'app_id' => '1000000002',
            'app_key' => 'chat-key-updated',
            'app_secret' => 'chat-secret-updated',
        ],
    ]);

    $this->artisan('ressonance:install')
        ->expectsOutput('Default apps installed: 2.')
        ->assertExitCode(0);

    $organization = User::whereEmail('admin@ressonance.com')->firstOrFail()
        ->organizations()
        ->wherePivot('role', Organization::ROLE_OWNER)
        ->firstOrFail();

    $this->assertDatabaseCount(App::class, 3);

    $this->assertDatabaseHas(App::class, [
        'organization_id' => $organization->id,
        'app_name' => 'Billing',
        'app_language_choice' => 'Laravel',
        'app_id' => '1000000001',
        'app_key' => 'billing-key',
        'app_secret' => 'billing-secret',
    ]);

    $this->assertDatabaseHas(App::class, [
        'organization_id' => $organization->id,
        'app_name' => 'Chat Updated',
        'app_language_choice' => null,
        'app_id' => '1000000002',
        'app_key' => 'chat-key-updated',
        'app_secret' => 'chat-secret-updated',
    ]);

    $this->assertDatabaseMissing(App::class, [
        'organization_id' => $organization->id,
        'app_id' => $untouchedApp->app_id,
    ]);

})->only();
