<?php

namespace App\Support;

use App\Data\WorkoutOptions;
use Illuminate\Contracts\Session\Session;

/**
 * Tagesauswahl (Fokus, Geräte, 10-Minuten-Modus) in der Session – gilt nur für heute.
 */
final class TodayOptions
{
    private const KEY = 'katafit.today';

    public function __construct(private readonly Session $session) {}

    public function get(): WorkoutOptions
    {
        /** @var array<string, mixed>|null $stored */
        $stored = $this->session->get(self::KEY);

        if (! is_array($stored) || ($stored['date'] ?? null) !== today()->toDateString()) {
            return new WorkoutOptions;
        }

        return WorkoutOptions::fromArray($stored);
    }

    public function put(WorkoutOptions $options): void
    {
        $this->session->put(self::KEY, [...$options->toArray(), 'date' => today()->toDateString()]);
    }

    public function clear(): void
    {
        $this->session->forget(self::KEY);
    }
}
