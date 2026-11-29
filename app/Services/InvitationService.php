<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Validation\ValidationException;

/**
 * Einladungscodes erstellen, einlösen und widerrufen.
 */
class InvitationService
{
    public const DEFAULT_DAYS = 14;

    /** @var list<int> */
    public const DAY_OPTIONS = [7, 14, 30];

    public function create(?User $creator, UserRole $role, ?string $note = null, int $days = self::DEFAULT_DAYS): Invitation
    {
        do {
            $code = Invitation::generateCode();
        } while (Invitation::query()->where('code', $code)->exists());

        $invitation = new Invitation([
            'code' => $code,
            'role' => $role,
            'note' => filled($note) ? trim((string) $note) : null,
            'expires_at' => now()->addDays($days),
        ]);
        $invitation->created_by = $creator?->id;
        $invitation->save();

        return $invitation;
    }

    /**
     * Findet einen einlösbaren Code (Eingabe wird vereinheitlicht).
     */
    public function findUsable(?string $input): ?Invitation
    {
        $code = Invitation::normalize($input);

        return $code === '' ? null : Invitation::query()->usable()->where('code', $code)->first();
    }

    /**
     * Löst den Code für die neue Person ein – muss innerhalb einer Transaktion laufen.
     * Sperrt die Zeile, damit derselbe Code nicht parallel zweimal benutzt wird.
     *
     * @throws ValidationException
     */
    public function redeem(string $input, User $user): Invitation
    {
        $invitation = Invitation::query()->usable()
            ->where('code', Invitation::normalize($input))
            ->lockForUpdate()
            ->first();

        if ($invitation === null) {
            throw ValidationException::withMessages(['code' => self::invalidMessage()]);
        }

        $invitation->used_by = $user->id;
        $invitation->used_at = now();
        $invitation->save();

        return $invitation;
    }

    public function revoke(Invitation $invitation): void
    {
        $invitation->revoked_at = now();
        $invitation->save();
    }

    public static function invalidMessage(): string
    {
        return 'Dieser Einladungscode ist ungültig, abgelaufen oder wurde schon benutzt.';
    }
}
