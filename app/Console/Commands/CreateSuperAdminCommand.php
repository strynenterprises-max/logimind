<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MfaService;
use Illuminate\Console\Command;

class CreateSuperAdminCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tms:create-super-admin 
                            {--email= : The email address for the Super Admin}
                            {--first-name= : First name}
                            {--last-name= : Last name}
                            {--password= : Password}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the first Platform Super Administrator with mandatory MFA';

    /**
     * Execute the console command.
     */
    public function handle(MfaService $mfaService, AuditService $auditService): int
    {
        $this->info('Logimind-AI TMS: Provisioning Platform Super Administrator');

        $email = $this->option('email') ?: $this->ask('Enter Super Admin Email');
        $firstName = $this->option('first-name') ?: $this->ask('Enter First Name', 'Platform');
        $lastName = $this->option('last-name') ?: $this->ask('Enter Last Name', 'SuperAdmin');
        $password = $this->option('password') ?: $this->secret('Enter Password (min 10 characters)');

        if (User::where('email', $email)->exists()) {
            $this->error("User with email [{$email}] already exists.");

            return Command::FAILURE;
        }

        $secret = $mfaService->generateSecret();

        $user = User::create([
            'organization_id' => null, // Platform level
            'first_name' => $firstName,
            'last_name' => $lastName,
            'name' => "{$firstName} {$lastName}",
            'email' => $email,
            'password' => $password,
            'status' => 'active',
            'is_super_admin' => true,
            'mfa_enabled' => true,
            'mfa_secret' => encrypt($secret),
            'mfa_verified_at' => null, // Must verify on first login
        ]);

        $superAdminRole = Role::where('slug', 'platform_super_admin')->first();
        if ($superAdminRole) {
            $user->roles()->attach($superAdminRole->id);
        }

        $auditService->log(
            action: 'platform.super_admin_seeded',
            entity: $user,
            oldValues: null,
            newValues: [
                'user_id' => $user->id,
                'email' => $user->email,
                'mfa_mandated' => true,
            ],
            flags: ['is_security_alert' => true]
        );

        $otpUrl = $mfaService->getQrCodeUrl('Logimind-AI TMS', $email, $secret);

        $this->newLine();
        $this->info('================================================================');
        $this->info('✓ Platform Super Administrator created successfully!');
        $this->info("Email: {$user->email}");
        $this->info("User ID: {$user->id}");
        $this->warn("TOTP Secret (Base32): {$secret}");
        $this->line("OTPAuth URL: {$otpUrl}");
        $this->info('Enter this secret into an authenticator app (e.g. Google Authenticator)');
        $this->info('MFA is mandatory from the first login.');
        $this->info('================================================================');

        return Command::SUCCESS;
    }
}
