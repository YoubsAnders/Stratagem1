<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class GenerateApiToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'api:generate-token {--user-id= : The ID of the user to generate token for} {--email= : The email of the user to generate token for} {--name=API Token : The name of the token}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate an API token for a user';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $userId = $this->option('user-id');
        $email = $this->option('email');
        $tokenName = $this->option('name');

        if (!$userId && !$email) {
            $this->error('Please provide either --user-id or --email option.');
            return 1;
        }

        $user = null;
        if ($userId) {
            $user = User::find($userId);
        } elseif ($email) {
            $user = User::where('email', $email)->first();
        }

        if (!$user) {
            $this->error('User not found.');
            return 1;
        }

        $token = $user->createToken($tokenName);

        $this->info('API Token generated successfully!');
        $this->line('User: ' . $user->name . ' (' . $user->email . ')');
        $this->line('Token Name: ' . $tokenName);
        $this->line('Token: ' . $token->plainTextToken);
        $this->warn('Please save this token securely. It will not be shown again.');

        return 0;
    }
}
