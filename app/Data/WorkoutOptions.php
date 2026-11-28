<?php

namespace App\Data;

/**
 * Tagesoptionen vom Dashboard („Heute nur 10 Minuten“, „Geräte & Fokus anpassen“).
 */
final readonly class WorkoutOptions
{
    /**
     * @param  string|null  $dayType  A|B|C oder null = automatische Rotation
     * @param  list<string>|null  $equipment  Geräte-Slugs oder null = Plan-Standard
     */
    public function __construct(
        public ?string $dayType = null,
        public bool $short = false,
        public ?array $equipment = null,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $day = $data['day_type'] ?? null;
        $equipment = $data['equipment'] ?? null;

        return new self(
            dayType: in_array($day, ['A', 'B', 'C'], true) ? $day : null,
            short: (bool) ($data['short'] ?? false),
            equipment: is_array($equipment) ? array_values(array_map('strval', $equipment)) : null,
        );
    }

    /**
     * @return array{day_type: string|null, short: bool, equipment: list<string>|null}
     */
    public function toArray(): array
    {
        return ['day_type' => $this->dayType, 'short' => $this->short, 'equipment' => $this->equipment];
    }
}
