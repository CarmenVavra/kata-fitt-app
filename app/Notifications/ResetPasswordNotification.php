<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Deutsche Passwort-Reset-Mail, über die Queue versendet.
 */
class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable;

    public function toMail($notifiable): MailMessage
    {
        $url = $this->resetUrl($notifiable);
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire');

        return (new MailMessage)
            ->subject('KataFit: Passwort zurücksetzen')
            ->greeting('Hallo!')
            ->line('Du erhältst diese E-Mail, weil für dein KataFit-Konto ein neues Passwort angefordert wurde.')
            ->action('Neues Passwort setzen', $url)
            ->line("Der Link ist {$minutes} Minuten gültig.")
            ->line('Falls du das nicht warst, kannst du diese E-Mail einfach ignorieren.')
            ->salutation('Dein KataFit-Team');
    }
}
