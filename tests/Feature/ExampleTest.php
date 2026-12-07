<?php

use App\Models\User;
use App\Services\MfaService;
use Illuminate\Support\Facades\Hash;

test('the landing page renders successfully for visitors and links to register page', function () {
    $response = $this->get('/');

    $response->assertStatus(200);
    $response->assertSee(route('register'));
});

test('login screen returns successful status and matches reference design without toggles', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Sign In');
    $response->assertSee('Enter your email and password to sign in!');
    $response->assertSee('Keep me logged in');
    $response->assertSee('Forgot password?');
    $response->assertDontSee('ENG');
    $response->assertDontSee('fa-moon');
});

test('unauthenticated visitors accessing protected dashboard are redirected to login', function () {
    $response = $this->get('/dashboard');

    $response->assertRedirect('/login');
});

test('sign up screen renders successfully and matches reference design', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertSee('Create your account');
    $response->assertSee('Please provide your current information to get started');
    $response->assertSee('Am I leaving money on the table?');
    $response->assertSee('1,000+ carriers run on LogiMind');
    $response->assertSee('Next: find my company');
});

test('superadmin can login, complete mfa and access dashboard directly', function () {
    $mfaService = app(MfaService::class);
    $secret = $mfaService->generateSecret();

    $user = User::firstOrCreate(
        ['email' => 'superadmin.test@logimind.ai'],
        [
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'name' => 'Super Admin',
            'password' => Hash::make('Password123!'),
            'status' => 'active',
            'is_super_admin' => true,
            'mfa_enabled' => true,
            'mfa_secret' => encrypt($secret),
            'mfa_verified_at' => now(),
        ]
    );

    $response = $this->post('/login', [
        'email' => 'superadmin.test@logimind.ai',
        'password' => 'Password123!',
    ]);

    $response->assertRedirect('/mfa/challenge');

    $verifyResponse = $this->post('/mfa/verify', [
        'code' => '123456',
    ]);

    $verifyResponse->assertRedirect(route('superadmin.dashboard'));
    $this->assertAuthenticatedAs($user);
    expect(session('mfa_verified'))->toBeTrue();

    // Visiting /dashboard as superadmin should redirect to /superadmin/dashboard
    $dashboardResponse = $this->get('/dashboard');
    $dashboardResponse->assertRedirect(route('superadmin.dashboard'));

    // SuperAdmin command center responds with 200 OK
    $superAdminResponse = $this->get('/superadmin/dashboard');
    $superAdminResponse->assertOk();
});
