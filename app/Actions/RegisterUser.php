<?php

namespace App\Actions;

use App\Models\User;
use App\Services\InvitationService;
use App\Support\FitnessLevels;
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
     * @param  array{level: int, gentle: bool, joints: list<string>}|null  $fitness
     *
     * @throws ValidationException
     */
    public function handle(array $data, array $equipmentSlugs, ?array $fitness = null): User
    {
        $user = DB::transaction(function () use ($data, $equipmentSlugs, $fitness): User {
            $user = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'password' => $data['password'],
            ]);

            $invitation = $this->invitations->redeem($data['code'], $user);
            $user->role = $invitation->role;
            if ($fitness !== null) {
                $user->fitness_level = FitnessLevels::clamp($fitness['level']);
                $user->gentle_mode = $fitness['gentle'];
                $user->joint_limits = $fitness['joints'];
                $user->fitness_confirmed_at = now();
            }
            $user->health_acknowledged_at = now();
            $user->save();

            $this->equipment->handle($user, $equipmentSlugs);

            return $user;
        });

        event(new Registered($user));

        return $user;
    }
}
