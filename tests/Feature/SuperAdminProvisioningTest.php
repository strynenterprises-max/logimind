<?php

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);
});

test('cli command tms:create-super-admin provisions super admin with mandatory MFA', function () {
    $this->artisan('tms:create-super-admin', [
        '--email' => 'admin@logimind.ai',
        '--first-name' => 'Root',
        '--last-name' => 'Admin',
        '--password' => 'PlatformSuperSecret123!',
    ])->assertSuccessful();

    $user = User::where('email', 'admin@logimind.ai')->first();

    expect($user)->not->toBeNull()
        ->and($user->is_super_admin)->toBeTrue()
        ->and($user->organization_id)->toBeNull()
        ->and($user->mfa_enabled)->toBeTrue()
        ->and($user->mfa_secret)->not->toBeNull();

    $auditLog = AuditLog::where('action', 'platform.super_admin_seeded')->first();
    expect($auditLog)->not->toBeNull();
});

test('super admin can provision a new organization and owner with org_owner role', function () {
    $superAdmin = User::create([
        'organization_id' => null,
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'email' => 'super@platform.com',
        'password' => bcrypt('Pass123!'),
        'is_super_admin' => true,
        'mfa_enabled' => true,
    ]);

    $response = $this->actingAs($superAdmin)
        ->withSession(['mfa_verified' => true])
        ->post('/admin/organizations', [
            'name' => 'Vanguard Hauling',
            'dot_number' => '8822113',
            'mc_number' => 'MC-773322',
            'owner_first_name' => 'Victor',
            'owner_last_name' => 'Vanguard',
            'owner_email' => 'victor@vanguardhauling.com',
            'owner_password' => 'SecurePass123!',
        ]);

    $response->assertRedirect(route('admin.organizations.index'));

    $org = Organization::where('name', 'Vanguard Hauling')->first();
    expect($org)->not->toBeNull()
        ->and($org->dot_number)->toBe('8822113')
        ->and($org->settings)->not->toBeNull();

    $owner = User::where('email', 'victor@vanguardhauling.com')->first();
    expect($owner)->not->toBeNull()
        ->and($owner->organization_id)->toBe($org->id)
        ->and($owner->hasRole('org_owner'))->toBeTrue();

    $audit = AuditLog::where('action', 'organization.provisioned')->first();
    expect($audit)->not->toBeNull();
});
