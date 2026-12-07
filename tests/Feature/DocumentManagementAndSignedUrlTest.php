<?php

use App\Models\Customer;
use App\Models\Document;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');

    $this->seed(PermissionSeeder::class);
    $this->seed(RoleSeeder::class);

    $this->orgA = Organization::create([
        'name' => 'Org A Freight',
        'slug' => 'org-a-docs',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgA->id]);

    $this->orgB = Organization::create([
        'name' => 'Org B Logistics',
        'slug' => 'org-b-docs',
        'status' => 'active',
    ]);
    OrganizationSetting::create(['organization_id' => $this->orgB->id]);

    $ownerRole = Role::where('slug', 'org_owner')->first();

    $this->userA = User::create([
        'organization_id' => $this->orgA->id,
        'first_name' => 'Alice',
        'last_name' => 'Alpha',
        'name' => 'Alice Alpha',
        'email' => 'alice@orga-docs.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userA->roles()->attach($ownerRole->id);

    $this->userB = User::create([
        'organization_id' => $this->orgB->id,
        'first_name' => 'Bob',
        'last_name' => 'Bravo',
        'name' => 'Bob Bravo',
        'email' => 'bob@orgb-docs.com',
        'password' => bcrypt('Password123!'),
        'status' => 'active',
        'mfa_enabled' => false,
    ]);
    $this->userB->roles()->attach($ownerRole->id);

    $this->customer = Customer::create([
        'organization_id' => $this->orgA->id,
        'name' => 'Test Customer',
        'status' => 'active',
        'payment_terms_days' => 30,
        'credit_limit' => 10000.00,
    ]);

    $this->load = Load::create([
        'organization_id' => $this->orgA->id,
        'load_number' => 'LD-202611-0099',
        'customer_id' => $this->customer->id,
        'status' => 'delivered',
        'equipment_type' => 'dry_van',
        'base_rate' => 1800.00,
        'total_rate' => 1800.00,
    ]);

    $this->withSession(['mfa_verified' => true]);
});

test('DOC-01: can upload document to load and generate signed download URL', function () {
    $file = UploadedFile::fake()->create('proof_of_delivery.pdf', 500, 'application/pdf');

    $response = $this->actingAs($this->userA)->postJson('/api/v1/documents/upload', [
        'documentable_type' => 'load',
        'documentable_id' => $this->load->id,
        'category' => 'proof_of_delivery',
        'file' => $file,
    ]);

    $response->assertStatus(201);
    $data = $response->json();

    expect($data['document']['category'])->toEqual('proof_of_delivery');
    expect($data['download_url'])->toContain('/documents/');

    $docId = $data['document']['id'];

    $this->assertDatabaseHas('documents', [
        'id' => $docId,
        'organization_id' => $this->orgA->id,
        'documentable_id' => $this->load->id,
        'category' => 'proof_of_delivery',
    ]);

    // Download via valid signed URL
    $downloadRes = $this->actingAs($this->userA)->get($data['download_url']);
    $downloadRes->assertStatus(200);

    // Verify access was logged in document_access_logs
    $this->assertDatabaseHas('document_access_logs', [
        'document_id' => $docId,
        'action' => 'download',
    ]);
});

test('DOC-01 & BR-011: download with tampered or expired signature returns 403', function () {
    $file = UploadedFile::fake()->create('rate_con.pdf', 300, 'application/pdf');

    $uploadRes = $this->actingAs($this->userA)->postJson('/api/v1/documents/upload', [
        'documentable_type' => 'load',
        'documentable_id' => $this->load->id,
        'category' => 'rate_confirmation',
        'file' => $file,
    ]);

    $downloadUrl = $uploadRes->json('download_url');

    // Tamper with signature
    $tamperedUrl = $downloadUrl.'tampered';

    $res = $this->actingAs($this->userA)->get($tamperedUrl);
    $res->assertStatus(403);
});

test('DOC-01: cross-tenant access to document is blocked', function () {
    $file = UploadedFile::fake()->create('bol.pdf', 200, 'application/pdf');

    $uploadRes = $this->actingAs($this->userA)->postJson('/api/v1/documents/upload', [
        'documentable_type' => 'load',
        'documentable_id' => $this->load->id,
        'category' => 'bill_of_lading',
        'file' => $file,
    ]);

    $docId = $uploadRes->json('document.id');

    // User B requesting signed URL for User A's document gets 404
    $resB = $this->actingAs($this->userB)->getJson("/api/v1/documents/{$docId}/signed-url");
    $resB->assertStatus(404);
});

test('DOC-01 & BR-006: verifying POD marks document verified and updates load is_pod_verified', function () {
    $file = UploadedFile::fake()->create('signed_pod.pdf', 400, 'application/pdf');

    $uploadRes = $this->actingAs($this->userA)->postJson('/api/v1/documents/upload', [
        'documentable_type' => 'load',
        'documentable_id' => $this->load->id,
        'category' => 'proof_of_delivery',
        'file' => $file,
    ]);

    $docId = $uploadRes->json('document.id');

    expect($this->load->fresh()->is_pod_verified)->toBeFalse();

    // Verify POD
    $verifyRes = $this->actingAs($this->userA)->postJson("/api/v1/documents/{$docId}/verify-pod");
    $verifyRes->assertStatus(200);

    $doc = Document::find($docId);
    expect($doc->status)->toEqual(Document::STATUS_VERIFIED);
    expect($doc->verified_by)->toEqual($this->userA->id);
    expect($this->load->fresh()->is_pod_verified)->toBeTrue();
});
