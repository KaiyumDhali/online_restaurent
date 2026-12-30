<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
class CreateRestaurantUser extends Command {
    protected $signature='restaurant:user';
    protected $description='Create a restaurant workspace user';
    public function handle(): int {
        $name=$this->ask('Name'); $email=$this->ask('Email'); $password=$this->secret('Password');
        if(!$name || !filter_var($email,FILTER_VALIDATE_EMAIL) || !$password || strlen($password)<8 || User::where('email',$email)->exists()) {
            $this->error('Provide a name, unused email and password of at least 8 characters.'); return 1;
        }
        User::create(['name'=>$name,'email'=>$email,'password'=>Hash::make($password)]);
        $this->info('User created.'); return 0;
    }
}