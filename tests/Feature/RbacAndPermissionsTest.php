<?php

use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->org = Organization::create([
        'name' => 'Titan Freight',
        'slug' => 'titan',
        'status' => 'active',
    ]);

    $this->user = User::create([
        'organization_id' => $this->org->id,
        'first_name' => 'Tom',
        'last_name' => 'Tester',
        'name' => 'Tom Tester',
        'email' => 'tom@titan.com',
        'password' => bcrypt('Pass123!'),
        'status' => 'active',
    ]);
});

test('deny by default: user without permission receives 403 forbidden', function () {
    $response = $this->actingAs($this->user)
        ->withSession(['mfa_verified' => true])
        ->get('/admin/users');

    $response->assertStatus(403);
});

test('role grant: user with role holding permission receives access', function () {
    $ownerRole = Role::where('slug', 'org_owner')->first();
    $this->user->roles()->attach($ownerRole->id);

    $response = $this->actingAs($this->user)
        ->withSession(['mfa_verified' => true])
        ->get('/admin/users');

    $response->assertStatus(200);
});

test('deny wins override: user with role permission who has direct deny override is denied 403', function () {
    $ownerRole = Role::where('slug', 'org_owner')->first();
    $this->user->roles()->attach($ownerRole->id);

    // Verify user normally has users.user.view
    expect($this->user->hasPermission('users.user.view'))->toBeTrue();

    // Now apply explicit direct DENY override for users.user.view
    $viewPermission = Permission::where('slug', 'users.user.view')->first();
    app(PermissionService::class)->setPermissionOverride($this->user, $viewPermission, false);

    $this->user = $this->user->fresh();
    expect($this->user->hasPermission('users.user.view'))->toBeFalse();

    $response = $this->actingAs($this->user)
        ->withSession(['mfa_verified' => true])
        ->get('/admin/users');

    $response->assertStatus(403);
});

test('super admin bypasses role restrictions', function () {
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

    expect($superAdmin->hasPermission('any.random.permission'))->toBeTrue();
});
