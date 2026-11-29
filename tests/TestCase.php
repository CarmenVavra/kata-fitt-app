<?php

namespace Tests;

use App\Actions\ProvisionEquipment;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Stammdaten (Geräte & Übungen) für alle Datenbank-Tests einspielen.
     */
    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * Nutzerin mit Equipment anlegen (Standard: alle sechs Geräte).
     *
     * @param  list<string>|null  $slugs
     * @param  array<string, mixed>  $attributes
     */
    protected function userWithEquipment(?array $slugs = null, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);

        app(ProvisionEquipment::class)->handle($user, $slugs);

        return $user;
    }
}
