<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\WorkoutStatus;
use App\Notifications\ResetPasswordNotification;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $email
 * @property UserRole $role
 * @property int $fitness_level
 * @property bool $gentle_mode
 * @property list<string>|null $joint_limits
 * @property Carbon|null $health_acknowledged_at
 * @property Carbon|null $fitness_confirmed_at
 * @property Carbon|null $fitness_level_changed_at
 * @property Carbon|null $suggestion_snoozed_until
 * @property string $theme
 * @property bool $sound_gong
 * @property bool $sound_countdown
 * @property bool $reminder_enabled
 * @property int $volume
 * @property int $xp
 * @property int $current_streak
 * @property int $longest_streak
 * @property Carbon|null $last_workout_on
 * @property-read string $full_name
 * @property-read string $initials
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'first_name',
        'last_name',
        'email',
        'password',
        'theme',
        'sound_gong',
        'sound_countdown',
        'reminder_enabled',
        'volume',
        'fitness_level',
        'gentle_mode',
        'joint_limits',
    ];

    /**
     * Standardwerte (entsprechen den DB-Defaults, damit frische Models vollständig sind).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'user',
        'theme' => 'dark',
        'sound_gong' => true,
        'sound_countdown' => true,
        'reminder_enabled' => false,
        'volume' => 2,
        'fitness_level' => 5,
        'gentle_mode' => false,
        'xp' => 0,
        'current_streak' => 0,
        'longest_streak' => 0,
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'sound_gong' => 'boolean',
            'sound_countdown' => 'boolean',
            'reminder_enabled' => 'boolean',
            'volume' => 'integer',
            'xp' => 'integer',
            'current_streak' => 'integer',
            'longest_streak' => 'integer',
            'last_workout_on' => 'date',
            'fitness_level' => 'integer',
            'gentle_mode' => 'boolean',
            'joint_limits' => 'array',
            'health_acknowledged_at' => 'datetime',
            'fitness_confirmed_at' => 'datetime',
            'fitness_level_changed_at' => 'datetime',
            'suggestion_snoozed_until' => 'datetime',
        ];
    }

    /**
     * Zu schonende Gelenke (JointArea-Werte).
     *
     * @return list<string>
     */
    public function jointLimits(): array
    {
        return $this->joint_limits ?? [];
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Einzige Admin-Person? Dann darf sie weder herabgestuft noch gelöscht werden.
     */
    public function isLastAdmin(): bool
    {
        return $this->isAdmin() && self::query()->where('role', UserRole::Admin->value)->count() <= 1;
    }

    /**
     * Einladung, mit der sich die Person registriert hat.
     *
     * @return HasOne<Invitation, $this>
     */
    public function invitation(): HasOne
    {
        return $this->hasOne(Invitation::class, 'used_by');
    }

    /**
     * Alle eigenen Geräte (inkl. inaktiver und „Ohne Gerät“).
     *
     * @return HasMany<Equipment, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(Equipment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Aktive Geräte – nur diese kommen in die Pläne.
     *
     * @return HasMany<Equipment, $this>
     */
    public function equipment(): HasMany
    {
        return $this->devices()->where('is_active', true);
    }

    /**
     * Eigene bzw. generierte Übungen der Nutzerin.
     *
     * @return HasMany<Exercise, $this>
     */
    public function exercises(): HasMany
    {
        return $this->hasMany(Exercise::class);
    }

    /**
     * @return HasMany<Workout, $this>
     */
    public function workouts(): HasMany
    {
        return $this->hasMany(Workout::class);
    }

    /**
     * @return HasMany<Workout, $this>
     */
    public function completedWorkouts(): HasMany
    {
        return $this->workouts()->where('status', WorkoutStatus::Completed->value);
    }

    /**
     * @return Attribute<string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(fn (): string => trim($this->first_name.' '.$this->last_name));
    }

    /**
     * @return Attribute<uppercase-string, never>
     */
    protected function initials(): Attribute
    {
        return Attribute::get(fn (): string => mb_strtoupper(
            mb_substr($this->first_name, 0, 1).mb_substr($this->last_name, 0, 1)
        ));
    }

    /**
     * Aktuelle Serie – verfällt, wenn die letzte Einheit zu lange her ist.
     */
    public function activeStreak(): int
    {
        if ($this->last_workout_on === null) {
            return 0;
        }

        $gap = (int) $this->last_workout_on->startOfDay()->diffInDays(today());

        return $gap > (int) config('katafit.streak_max_gap_days') ? 0 : $this->current_streak;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
