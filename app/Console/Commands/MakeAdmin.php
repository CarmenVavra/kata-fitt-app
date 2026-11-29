<?php

namespace App\Console\Commands;

use App\Actions\ProvisionEquipment;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/**
 * Erste Admin-Person einrichten:
 *  - mit E-Mail eines bestehenden Kontos: zur Admin machen
 *  - mit E-Mail + --password (+ --name): neues Admin-Konto anlegen
 *  - ohne E-Mail: Admin-Einladungscode erzeugen und ausgeben
 */
class MakeAdmin extends Command
{
    protected $signature = 'katafit:admin
        {email? : E-Mail des Kontos}
        {--name= : Vor- und Nachname für ein neues Konto}
        {--password= : Passwort für ein neues Konto (danach im Profil ändern)}
        {--days=14 : Gültigkeit des Einladungscodes in Tagen}';

    protected $description = 'Macht ein Konto zur Admin, legt ein Admin-Konto an oder erzeugt einen Admin-Einladungscode';

    public function handle(InvitationService $invitations, ProvisionEquipment $equipment): int
    {
        $email = $this->argument('email');

        if (! is_string($email) || $email === '') {
            return $this->createInvitation($invitations);
        }

        $email = mb_strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $user->role = UserRole::Admin;
            $user->save();
            $this->info("{$user->full_name} ist jetzt Admin.");

            return self::SUCCESS;
        }

        $password = $this->option('password');
        if (! is_string($password) || $password === '') {
            $this->error("Kein Konto mit der E-Mail {$email} gefunden. Zum Anlegen --password (und --name) angeben.");

            return self::FAILURE;
        }

        return $this->createAdmin($equipment, $email, $password);
    }

    private function createAdmin(ProvisionEquipment $equipment, string $email, string $password): int
    {
        $name = trim((string) $this->option('name')) ?: 'Admin';
        [$first, $last] = array_pad(explode(' ', $name, 2), 2, '');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password],
            ['email' => ['required', 'email', 'max:255'], 'password' => [Password::defaults()]],
        );
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $user = DB::transaction(function () use ($equipment, $email, $password, $first, $last): User {
            $user = User::create([
                'first_name' => $first,
                'last_name' => $last,
                'email' => $email,
                'password' => $password,
            ]);
            $user->role = UserRole::Admin;
            $user->email_verified_at = now();
            $user->save();

            $equipment->handle($user);

            return $user;
        });

        $this->info("Admin-Konto für {$user->email} angelegt. Bitte nach dem ersten Login das Passwort im Profil ändern.");

        return self::SUCCESS;
    }

    private function createInvitation(InvitationService $invitations): int
    {
        $days = max(1, (int) $this->option('days'));
        $invitation = $invitations->create(null, UserRole::Admin, 'Über die Kommandozeile erstellt', $days);

        $this->info('Admin-Einladung erstellt (gültig '.$days.' Tage, einmal einlösbar):');
        $this->line('  Code: '.$invitation->code);
        $this->line('  Link: '.$invitation->registerUrl());

        return self::SUCCESS;
    }
}
