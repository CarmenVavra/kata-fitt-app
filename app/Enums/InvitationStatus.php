<?php

namespace App\Enums;

enum InvitationStatus: string
{
    case Open = 'open';
    case Used = 'used';
    case Expired = 'expired';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Offen',
            self::Used => 'Eingelöst',
            self::Expired => 'Abgelaufen',
            self::Revoked => 'Widerrufen',
        };
    }

    public function toneClasses(): string
    {
        return match ($this) {
            self::Open => 'bg-jade-soft text-jade-ink',
            self::Used => 'bg-sky-soft text-sky-ink',
            self::Expired => 'bg-gold-soft text-gold-ink',
            self::Revoked => 'bg-raised text-muted',
        };
    }
}
