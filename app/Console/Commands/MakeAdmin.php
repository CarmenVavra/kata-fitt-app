<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\InvitationService;
use Illuminate\Console\Command;

/**
 * Erste Admin-Person einrichten:
 *  - mit E-Mail: bestehendes Konto zur Admin machen
 *  - ohne E-Mail: Admin-Einladungscode erzeugen und ausgeben
 */
class MakeAdmin extends Command
{
    protected $signature = 'katafit:admin {email? : E-Mail eines bestehenden Kontos} {--days=14 : Gültigkeit des Codes in Tagen}';

    protected $description = 'Macht ein Konto zur Admin oder erzeugt einen Admin-Einladungscode';

    public function handle(InvitationService $invitations): int
    {
        $email = $this->argument('email');

        if (is_string($email) && $email !== '') {
            $user = User::query()->where('email', mb_strtolower(trim($email)))->first();
            if ($user === null) {
                $this->error("Kein Konto mit der E-Mail {$email} gefunden.");

                return self::FAILURE;
            }

            $user->role = UserRole::Admin;
            $user->save();
            $this->info("{$user->full_name} ist jetzt Admin.");

            return self::SUCCESS;
        }

        $days = max(1, (int) $this->option('days'));
        $invitation = $invitations->create(null, UserRole::Admin, 'Über die Kommandozeile erstellt', $days);

        $this->info('Admin-Einladung erstellt (gültig '.$days.' Tage, einmal einlösbar):');
        $this->line('  Code: '.$invitation->code);
        $this->line('  Link: '.$invitation->registerUrl());

        return self::SUCCESS;
    }
}
