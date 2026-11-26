<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('shop:login')]
#[Description('Create or reset the shared shop login')]
class ShopLogin extends Command
{
    public function handle(): int
    {
        $email = text('Login email', default: User::value('email') ?? '', required: true, validate: ['email' => 'email']);
        $password = password('New password (min 10 characters)', required: true, validate: ['password' => 'min:10']);

        $user = User::updateOrCreate(['email' => $email], ['name' => 'Shop', 'password' => Hash::make($password)]);

        $this->info("Login saved for {$user->email}.");

        return self::SUCCESS;
    }
}
