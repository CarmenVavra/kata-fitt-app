<?php

namespace App\Actions;

use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterUser
{
    public function __construct(
        private readonly ProvisionEquipment $equipment,
        private readonly InvitationService $invitations,
    ) {}

    /**
     * Legt Konto + Equipment an und löst den Einladungscode ein – alles in einer Transaktion.
     * Die Rolle kommt ausschließlich aus der Einladung.
     *
     * @param  array{first_name: string, last_name: string, email: string, password: string, code: string}  $data
     * @param  list<string>  $equipmentSlugs
     *
     * @throws ValidationException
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

            $invitation = $this->invitations->redeem($data['code'], $user);
            $user->role = $invitation->role;
            $user->save();

            $this->equipment->handle($user, $equipmentSlugs);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
