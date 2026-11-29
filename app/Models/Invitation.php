<?php

namespace App\Models;

use App\Enums\InvitationStatus;
use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Einladungscode – nur damit kann man sich registrieren (einmal einlösbar).
 *
 * @property int $id
 * @property string $code
 * @property UserRole $role
 * @property string|null $note
 * @property int|null $created_by
 * @property int|null $used_by
 * @property Carbon|null $used_at
 * @property Carbon $expires_at
 * @property Carbon|null $revoked_at
 * @property Carbon|null $created_at
 */
class Invitation extends Model
{
    /** Ohne 0/O, 1/I/L – gut abzulesen und abzutippen. */
    public const ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const PREFIX = 'KATA';

    /**
     * @var list<string>
     */
    protected $fillable = ['code', 'role', 'note', 'expires_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function redeemer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'used_by');
    }

    /**
     * @param  Builder<Invitation>  $query
     */
    public function scopeUsable(Builder $query): void
    {
        $query->whereNull('used_at')->whereNull('revoked_at')->where('expires_at', '>', now());
    }

    public function status(): InvitationStatus
    {
        return match (true) {
            $this->used_at !== null => InvitationStatus::Used,
            $this->revoked_at !== null => InvitationStatus::Revoked,
            $this->expires_at->isPast() => InvitationStatus::Expired,
            default => InvitationStatus::Open,
        };
    }

    public function isUsable(): bool
    {
        return $this->status() === InvitationStatus::Open;
    }

    public function registerUrl(): string
    {
        return route('register', ['code' => $this->code]);
    }

    /**
     * Neuer, zufälliger Code im Format KATA-XXXX-XXXX.
     */
    public static function generateCode(): string
    {
        $block = function (): string {
            $out = '';
            for ($i = 0; $i < 4; $i++) {
                $out .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }

            return $out;
        };

        return self::PREFIX.'-'.$block().'-'.$block();
    }

    /**
     * Eingabe vereinheitlichen: Großschreibung, Leer-/Sonderzeichen weg, Präfix optional.
     */
    public static function normalize(?string $input): string
    {
        $raw = preg_replace('/[^A-Z0-9]/', '', mb_strtoupper((string) $input)) ?? '';
        if (strlen($raw) === 12 && str_starts_with($raw, self::PREFIX)) {
            $raw = substr($raw, strlen(self::PREFIX));
        }

        if (strlen($raw) !== 8) {
            return $raw;
        }

        return self::PREFIX.'-'.substr($raw, 0, 4).'-'.substr($raw, 4, 4);
    }
}
