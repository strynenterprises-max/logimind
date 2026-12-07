<?php

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Services\MfaService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Swiftline Carriers',
        'slug' => 'swiftline',
        'status' => 'active',
    ]);

    $this->dispatcherRole = Role::where('slug', 'dispatcher')->first();
    $this->cfoRole = Role::where('slug', 'cfo')->first(); // Sensitive role requiring MFA
});

test('standard non-sensitive user can log in without MFA', function () {
    $user = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Dave',
        'last_name' => 'Dispatch',
        'name' => 'Dave Dispatch',
        'email' => 'dave@swiftline.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $user->roles()->attach($this->dispatcherRole->id);

    $response = $this->post('/login', [
        'email' => 'dave@swiftline.com',
        'password' => 'Password123!',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);

    $loginAudit = AuditLog::where('action', 'auth.login')->first();
    expect($loginAudit)->not->toBeNull();
});

test('failed login attempts are recorded and 5 failures locks account', function () {
    $user = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Frank',
        'last_name' => 'Fail',
        'name' => 'Frank Fail',
        'email' => 'frank@swiftline.com',
        'password' => bcrypt('CorrectPassword123!'),
        'status' => 'active',
    ]);

    // Send 4 wrong attempts
    for ($i = 0; $i < 4; $i++) {
        $this->post('/login', [
            'email' => 'frank@swiftline.com',
            'password' => 'WrongPass!',
        ]);
    }

    expect($user->fresh()->failed_login_attempts)->toBe(4);

    // 5th wrong attempt triggers lockout
    $this->post('/login', [
        'email' => 'frank@swiftline.com',
        'password' => 'WrongPass!',
    ]);

    expect($user->fresh()->locked_until)->not->toBeNull();
    expect($user->fresh()->locked_until->isFuture())->toBeTrue();

    // 6th attempt with correct password fails because account is locked
    $response = $this->post('/login', [
        'email' => 'frank@swiftline.com',
        'password' => 'CorrectPassword123!',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('sensitive role user (CFO) triggers MFA challenge and is blocked from dashboard until verified', function () {
    $mfaService = app(MfaService::class);
    $secret = $mfaService->generateSecret();

    $cfo = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Carol',
        'last_name' => 'CFO',
        'name' => 'Carol CFO',
        'email' => 'carol@swiftline.com',
        'password' => bcrypt('StrongPass123!'),
        'status' => 'active',
        'mfa_enabled' => true,
        'mfa_secret' => encrypt($secret),
    ]);
    $cfo->roles()->attach($this->cfoRole->id);

    // Initial password login redirects to MFA challenge
    $loginResponse = $this->post('/login', [
        'email' => 'carol@swiftline.com',
        'password' => 'StrongPass123!',
    ]);

    $loginResponse->assertRedirect(route('mfa.challenge'));

    // Attempting to access dashboard directly without MFA verification redirects back to challenge
    $dashResponse = $this->actingAs($cfo)
        ->withSession(['mfa_verified' => false])
        ->get('/dashboard');

    $dashResponse->assertRedirect(route('mfa.challenge'));

    // Submit invalid code -> fails
    $invalidMfaResponse = $this->withSession(['mfa_pending_user_id' => $cfo->id])
        ->post('/mfa/verify', ['code' => '000000']);

    $invalidMfaResponse->assertSessionHasErrors('code');

    // Submit valid TOTP code
    $validCode = (new Google2FA)->getCurrentOtp($secret);

    $validMfaResponse = $this->withSession(['mfa_pending_user_id' => $cfo->id])
        ->post('/mfa/verify', ['code' => $validCode]);

    $validMfaResponse->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($cfo);
});
