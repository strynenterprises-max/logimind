<?php

use App\Models\AuditLog;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->orgA = Organization::create([
        'name' => 'Org A Logistics',
        'slug' => 'org-a',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgA->id]);

    $this->orgB = Organization::create([
        'name' => 'Org B Freight',
        'slug' => 'org-b',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgB->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->userA = User::create([
        'organization_id' => $this->orgA->id,
        'first_name' => 'Alice',
        'last_name' => 'Alpha',
        'name' => 'Alice Alpha',
        'email' => 'alice@orga.com',
        'password' => bcrypt('Secret1234!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userA->roles()->attach($ownerRole->id);

    $this->userB = User::create([
        'organization_id' => $this->orgB->id,
        'first_name' => 'Bob',
        'last_name' => 'Bravo',
        'name' => 'Bob Bravo',
        'email' => 'bob@orgb.com',
        'password' => bcrypt('Secret1234!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userB->roles()->attach($ownerRole->id);
});

test('user in Org A requesting Org B user receives 404 not found (cross-tenant isolation test)', function () {
    $response = $this->actingAs($this->userA)
        ->withSession(['mfa_verified' => true])
        ->put("/admin/users/{$this->userB->id}", [
            'first_name' => 'Hacked',
        ]);

    $response->assertStatus(404);
});

test('client tenant injection attempt is stripped and logged as security event', function () {
    $response = $this->actingAs($this->userA)
        ->withSession(['mfa_verified' => true])
        ->post('/admin/users', [
            'organization_id' => $this->orgB->id, // Malicious injection attempt
            'first_name' => 'Injected',
            'last_name' => 'User',
            'email' => 'injected@test.com',
            'role_ids' => [Role::where('slug', 'dispatcher')->first()->id],
        ]);

    $createdUser = User::where('email', 'injected@test.com')->first();
    expect($createdUser)->not->toBeNull()
        ->and($createdUser->organization_id)->toBe($this->orgA->id) // Forced to Org A, Org B ignored
        ->and($createdUser->organization_id)->not->toBe($this->orgB->id);

    $securityLog = AuditLog::where('action', 'security.client_tenant_injection_attempt')->first();
    expect($securityLog)->not->toBeNull();
});

test('super admin cannot inspect tenant settings without active break-glass session', function () {
    $superAdmin = User::create([
        'organization_id' => null,
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'email' => 'super@platform.com',
        'password' => bcrypt('SuperSecret123!'),
        'is_super_admin' => true,
        'mfa_enabled' => true,
    ]);

    // Attempting to access tenant settings without active break-glass session
    $response = $this->actingAs($superAdmin)
        ->withSession(['mfa_verified' => true])
        ->get('/settings');

    // Should fail with 404 because no tenant context exists for platform admin
    $response->assertStatus(404);
});

test('super admin with active reasoned break-glass session accesses tenant and actions are flagged', function () {
    $superAdmin = User::create([
        'organization_id' => null,
        'first_name' => 'Super',
        'last_name' => 'Admin',
        'name' => 'Super Admin',
        'email' => 'super@platform.com',
        'password' => bcrypt('SuperSecret123!'),
        'is_super_admin' => true,
        'mfa_enabled' => true,
    ]);

    // Start break-glass session
    $startResponse = $this->actingAs($superAdmin)
        ->withSession(['mfa_verified' => true])
        ->post('/admin/break-glass/start', [
            'organization_id' => $this->orgA->id,
            'reason' => 'Emergency ticket #INC-901: Customer billing failure investigation',
            'duration_minutes' => 60,
        ]);

    $startResponse->assertRedirect(route('dashboard'));

    // Verify break glass session audit log
    $breakGlassLog = AuditLog::where('action', 'break_glass.session_started')->first();
    expect($breakGlassLog)->not->toBeNull()
        ->and($breakGlassLog->flags['is_break_glass'])->toBeTrue();

    // Now Super Admin can access Org A settings
    $settingsResponse = $this->actingAs($superAdmin)
        ->withSession([
            'mfa_verified' => true,
            'break_glass_organization_id' => $this->orgA->id,
        ])
        ->get('/settings');

    $settingsResponse->assertStatus(200);
});
