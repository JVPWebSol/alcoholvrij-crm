<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class IssueApiToken extends Command
{
    /**
     * The name and signature of the console command.
     */
    protected $signature = 'api:token
        {email : The email address of the user to issue a token for}
        {profile : The Hermes profile (sales-davy, sales-cedric, marketing, telemarketing, admin, hermes-sync, webshop)}
        {--name= : Optional custom token name}
        {--revoke-existing : Revoke all existing tokens for this user before issuing}';

    /**
     * The console command description.
     */
    protected $description = 'Issue a scoped Sanctum API token for a Hermes profile';

    /**
     * Profile to Sanctum token ability mappings.
     */
    protected array $profileScopes = [
        'sales-davy' => [
            'sales:read', 'sales:write', 'briefing:read', 'clients:read',
            'stock:read', 'appointments:read', 'tasks:write',
        ],
        'sales-cedric' => [
            'sales:read', 'sales:write', 'briefing:read', 'clients:read',
            'stock:read', 'tasks:write',
        ],
        'marketing' => [
            'marketing:read', 'marketing:write', 'clients:read',
            'campaigns:write', 'signals:read', 'prospects:write',
        ],
        'telemarketing' => [
            'telemarketing:read', 'telemarketing:write', 'prospects:read', 'appointments:write',
        ],
        'admin' => ['*'],
        'hermes-sync' => ['*'],
        'webshop' => ['stock:write'],
    ];

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');
        $profile = $this->argument('profile');

        if (! array_key_exists($profile, $this->profileScopes)) {
            $this->components->error("Unknown profile '{$profile}'.");
            $this->components->info('Available profiles: ' . implode(', ', array_keys($this->profileScopes)));

            return self::FAILURE;
        }

        $user = User::where('email', $email)->first();

        if (!$user) {
            $this->components->error("No user found with email '{$email}'.");

            return self::FAILURE;
        }

        if ($this->option('revoke-existing')) {
            $user->tokens()->delete();
        }

        $tokenName = $this->option('name') ?? "{$profile}-token";
        $scopes = $this->profileScopes[$profile];

        $token = $user->createToken($tokenName, $scopes);

        $this->components->info("API token issued for {$email} (profile: {$profile})");
        $this->components->info("Token: {$token->plainTextToken}");
        $this->components->info("Scopes: " . implode(', ', $scopes));
        $this->components->warn('Save this token now — it will not be shown again.');

        return self::SUCCESS;
    }
}
