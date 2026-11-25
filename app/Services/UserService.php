<?php

namespace App\Services;

use App\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Hash;

class UserService
{
    public function getAll(): Collection
    {
        return User::all();
    }

    /**
     * Register a new account. Every self-registered account is a customer; the
     * role never comes from user input, so nobody can register as an admin.
     */
    public function registerCustomer(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $user->role = User::ROLE_CUSTOMER;
        $user->save();

        return $user;
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update([
            'name' => $data['name'] ?? null,
            'about' => $data['about'] ?? null,
        ]);

        return $user;
    }

    public function makeAdmin(User $user): User
    {
        return $this->changeRole($user, User::ROLE_ADMIN);
    }

    public function makeCustomer(User $user): User
    {
        return $this->changeRole($user, User::ROLE_CUSTOMER);
    }

    /**
     * 'role' is intentionally not mass assignable, so it is set explicitly here.
     */
    protected function changeRole(User $user, string $role): User
    {
        $user->role = $role;
        $user->save();

        return $user;
    }
}
