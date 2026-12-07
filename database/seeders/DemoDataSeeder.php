<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\CustomerContact;
use App\Models\CustomerLocation;
use App\Models\Driver;
use App\Models\Load;
use App\Models\Organization;
use App\Models\OrganizationSetting;
use App\Models\PortalUser;
use App\Models\Role;
use App\Models\Trailer;
use App\Models\Truck;
use App\Models\User;
use App\Services\MfaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoDataSeeder extends Seeder
{
    /**
     * Seed comprehensive demo credentials and initial TMS data.
     */
    public function run(): void
    {
        $mfaService = app(MfaService::class);
        $mfaSecret = $mfaService->generateSecret();

        // 1. Create Demo Organization
        $org = Organization::firstOrCreate(
            ['slug' => 'logimind'],
            [
                'name' => 'LogiMind Freight Lines',
                'dot_number' => '1234567',
                'mc_number' => 'MC-987654',
                'email' => 'dispatch@logimind.test',
                'phone' => '+1 (800) 555-0199',
                'address_line1' => '100 Transport Plaza',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60601',
                'country' => 'USA',
                'status' => 'active',
            ]
        );

        OrganizationSetting::firstOrCreate(
            ['organization_id' => $org->id],
            [
                'cost_per_mile' => 2.10,
                'min_margin_percentage' => 15.00,
                'require_pod_for_invoice' => true,
                'auto_invoice_on_pod' => false,
                'default_payment_terms_days' => 30,
                'invoice_approval_threshold' => 5000.00,
                'timezone' => 'America/Chicago',
                'currency' => 'USD',
            ]
        );

        // Fetch standard roles
        $superAdminRole = Role::where('slug', 'platform_super_admin')->first();
        $ownerRole = Role::where('slug', 'org_owner')->first();
        $opsRole = Role::where('slug', 'operations_director')->first();
        $driverRole = Role::where('slug', 'driver')->first();

        // 2. Platform Super Admin (Platform scope)
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@logimind.test'],
            [
                'organization_id' => null,
                'first_name' => 'Platform',
                'last_name' => 'SuperAdmin',
                'name' => 'Platform SuperAdmin',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'is_super_admin' => true,
                'mfa_enabled' => true,
                'mfa_secret' => encrypt($mfaSecret),
                'mfa_verified_at' => now(),
            ]
        );
        if ($superAdminRole && ! $superAdmin->roles()->where('role_id', $superAdminRole->id)->exists()) {
            $superAdmin->roles()->attach($superAdminRole->id);
        }

        // 3. Organization Owner / Admin (Full TMS access, MFA enabled)
        $admin = User::firstOrCreate(
            ['email' => 'admin@logimind.test'],
            [
                'organization_id' => $org->id,
                'first_name' => 'Alex',
                'last_name' => 'Owner',
                'name' => 'Alex Owner',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'is_super_admin' => false,
                'mfa_enabled' => true,
                'mfa_secret' => encrypt($mfaSecret),
                'mfa_verified_at' => now(),
            ]
        );
        if ($ownerRole && ! $admin->roles()->where('role_id', $ownerRole->id)->exists()) {
            $admin->roles()->attach($ownerRole->id, ['organization_id' => $org->id]);
        }

        // 4. Operations Director / Lead Dispatcher (NO MFA REQUIRED - Instant 1-Click Login!)
        $dispatcher = User::firstOrCreate(
            ['email' => 'dispatcher@logimind.test'],
            [
                'organization_id' => $org->id,
                'first_name' => 'Dan',
                'last_name' => 'Dispatcher',
                'name' => 'Dan Dispatcher',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'is_super_admin' => false,
                'mfa_enabled' => false,
            ]
        );
        if ($opsRole && ! $dispatcher->roles()->where('role_id', $opsRole->id)->exists()) {
            $dispatcher->roles()->attach($opsRole->id, ['organization_id' => $org->id]);
        }

        // 5. Driver User & Driver Record
        $driverUser = User::firstOrCreate(
            ['email' => 'driver@logimind.test'],
            [
                'organization_id' => $org->id,
                'first_name' => 'Sam',
                'last_name' => 'Semi',
                'name' => 'Sam Semi',
                'password' => Hash::make('Password123!'),
                'status' => 'active',
                'is_super_admin' => false,
                'mfa_enabled' => false,
            ]
        );
        if ($driverRole && ! $driverUser->roles()->where('role_id', $driverRole->id)->exists()) {
            $driverUser->roles()->attach($driverRole->id, ['organization_id' => $org->id]);
        }

        $driver = Driver::firstOrCreate(
            ['email' => 'driver@logimind.test'],
            [
                'organization_id' => $org->id,
                'user_id' => $driverUser->id,
                'first_name' => 'Sam',
                'last_name' => 'Semi',
                'phone' => '+1 (312) 555-0144',
                'driver_type' => 'company_driver',
                'pay_type' => 'per_mile',
                'pay_rate' => 0.68,
                'status' => 'active',
                'cdl_number' => 'CDL-SAM-1002',
                'cdl_state' => 'IL',
                'cdl_expiration_date' => now()->addMonths(11),
                'medical_card_expiration_date' => now()->addMonths(9),
                'hire_date' => now()->subYears(2),
            ]
        );

        // 6. Fleet Assets (Trucks & Trailers)
        $truck1 = Truck::firstOrCreate(
            ['unit_number' => 'TRK-101'],
            [
                'organization_id' => $org->id,
                'vin' => '1FUJGLDR5EL111111',
                'make' => 'Freightliner',
                'model' => 'Cascadia',
                'year' => 2024,
                'truck_type' => 'semi_tractor',
                'license_plate' => 'P101IL',
                'license_plate_state' => 'IL',
                'current_odometer' => 142500,
                'fuel_type' => 'diesel',
                'status' => 'available',
                'assigned_driver_id' => $driver->id,
            ]
        );

        $truck2 = Truck::firstOrCreate(
            ['unit_number' => 'TRK-102'],
            [
                'organization_id' => $org->id,
                'vin' => '1FUJGLDR5EL222222',
                'make' => 'Kenworth',
                'model' => 'T680',
                'year' => 2023,
                'truck_type' => 'semi_tractor',
                'current_odometer' => 210000,
                'fuel_type' => 'diesel',
                'status' => 'available',
            ]
        );

        $trailer1 = Trailer::firstOrCreate(
            ['unit_number' => 'TLR-5301'],
            [
                'organization_id' => $org->id,
                'vin' => '1WAC5311223344',
                'make' => 'Wabash',
                'model' => 'DuraPlate',
                'year' => 2023,
                'trailer_type' => 'dry_van',
                'length_feet' => 53,
                'has_liftgate' => false,
                'status' => 'available',
            ]
        );

        // 7. Customers (Shippers)
        $customer = Customer::firstOrCreate(
            ['code' => 'CUS-ACME'],
            [
                'organization_id' => $org->id,
                'name' => 'Acme National Supply',
                'status' => 'active',
                'billing_email' => 'ap@acmenationalsupply.test',
                'phone' => '+1 (312) 555-0188',
                'payment_terms_days' => 30,
                'credit_limit' => 100000.00,
                'exempt_pod_requirement' => false,
                'address_line1' => '500 Commerce Way',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60611',
            ]
        );

        CustomerContact::firstOrCreate(
            ['email' => 'shipper@partner.test'],
            [
                'organization_id' => $org->id,
                'customer_id' => $customer->id,
                'first_name' => 'Sara',
                'last_name' => 'Shipper',
                'title' => 'Logistics Director',
                'phone' => '+1 (312) 555-0189',
                'is_primary' => true,
                'is_billing' => true,
            ]
        );

        CustomerLocation::firstOrCreate(
            ['customer_id' => $customer->id, 'location_name' => 'Acme Distribution Hub'],
            [
                'organization_id' => $org->id,
                'address_line1' => '100 Distribution Blvd',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60601',
            ]
        );

        // 8. Partner Portal User (External Shipper)
        PortalUser::firstOrCreate(
            ['email' => 'shipper@partner.test'],
            [
                'organization_id' => $org->id,
                'customer_id' => $customer->id,
                'first_name' => 'Sara',
                'last_name' => 'Shipper',
                'phone' => '+1 (312) 555-0189',
                'password' => Hash::make('Password123!'),
                'portal_type' => PortalUser::TYPE_SHIPPER,
                'status' => PortalUser::STATUS_ACTIVE,
            ]
        );

        // 9. Sample Freight Loads
        $load1 = Load::firstOrCreate(
            ['load_number' => 'LD-202611-0001'],
            [
                'organization_id' => $org->id,
                'customer_id' => $customer->id,
                'reference_number' => 'PO-ACME-9911',
                'status' => Load::STATUS_DISPATCHED,
                'equipment_type' => 'dry_van',
                'total_miles' => 745.00,
                'empty_miles' => 20.00,
                'base_rate' => 2450.00,
                'fuel_surcharge' => 320.00,
                'accessorial_rate' => 0.00,
                'total_rate' => 2770.00,
                'driver_id' => $driver->id,
                'truck_id' => $truck1->id,
                'trailer_id' => $trailer1->id,
                'dispatcher_id' => $dispatcher->id,
                'special_instructions' => 'Check in at Gate 4 with PO #. High-visibility vest required.',
            ]
        );

        if (! $load1->stops()->exists()) {
            $load1->stops()->create([
                'organization_id' => $org->id,
                'stop_sequence' => 1,
                'stop_type' => 'pickup',
                'facility_name' => 'Acme Chicago Terminal',
                'address_line1' => '100 Distribution Blvd',
                'city' => 'Chicago',
                'state' => 'IL',
                'postal_code' => '60601',
                'status' => 'completed',
                'actual_arrival_at' => now()->subHours(4),
                'actual_departure_at' => now()->subHours(3),
            ]);

            $load1->stops()->create([
                'organization_id' => $org->id,
                'stop_sequence' => 2,
                'stop_type' => 'delivery',
                'facility_name' => 'Kroger Regional DC',
                'address_line1' => '500 Logistics Parkway',
                'city' => 'Atlanta',
                'state' => 'GA',
                'postal_code' => '30301',
                'status' => 'en_route',
            ]);

            $load1->commodities()->create([
                'organization_id' => $org->id,
                'description' => 'Retail Consumer Goods',
                'weight_lbs' => 41800,
                'piece_count' => 24,
                'packaging_type' => 'pallets',
            ]);
        }

        $load2 = Load::firstOrCreate(
            ['load_number' => 'LD-202611-0002'],
            [
                'organization_id' => $org->id,
                'customer_id' => $customer->id,
                'reference_number' => 'PO-ACME-9922',
                'status' => Load::STATUS_BOOKED,
                'equipment_type' => 'dry_van',
                'total_miles' => 520.00,
                'empty_miles' => 15.00,
                'base_rate' => 1850.00,
                'fuel_surcharge' => 240.00,
                'accessorial_rate' => 0.00,
                'total_rate' => 2090.00,
                'dispatcher_id' => $dispatcher->id,
            ]
        );

        if (! $load2->stops()->exists()) {
            $load2->stops()->create([
                'organization_id' => $org->id,
                'stop_sequence' => 1,
                'stop_type' => 'pickup',
                'facility_name' => 'Kraft Foods Distribution',
                'address_line1' => '200 Industrial Dr',
                'city' => 'Indianapolis',
                'state' => 'IN',
                'postal_code' => '46201',
                'status' => 'pending',
            ]);

            $load2->stops()->create([
                'organization_id' => $org->id,
                'stop_sequence' => 2,
                'stop_type' => 'delivery',
                'facility_name' => 'Target Distribution Center',
                'address_line1' => '800 Target Way',
                'city' => 'Nashville',
                'state' => 'TN',
                'postal_code' => '37201',
                'status' => 'pending',
            ]);
        }
    }
}
