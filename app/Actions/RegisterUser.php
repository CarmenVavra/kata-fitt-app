<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
    public function __construct(private readonly ProvisionEquipment $equipment) {}

    /**
     * Legt Konto + Equipment in einer Transaktion an.
     *
     * @param  array{first_name: string, last_name: string, email: string, password: string}  $data
     * @param  list<string>  $equipmentSlugs
     */
    public function handle(array $data, array $equipmentSlugs): User
    {
        $user = DB::transaction(function () use ($data, $equipmentSlugs): User {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $this->equipment->handle($user, $equipmentSlugs);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
