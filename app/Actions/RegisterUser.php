<?php

namespace App\Actions;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;

class RegisterUser
{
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

            $ids = Equipment::query()
                ->where('is_bodyweight', false)
                ->whereIn('slug', $equipmentSlugs)
                ->pluck('id');

            $user->equipment()->sync($ids);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
