<?php

namespace Tests\Feature;

use App\Models\Exercise;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnExercisesTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_shows_region_filter_and_creation_actions(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/dojo')
            ->assertOk()
            ->assertSee('Alle Bereiche')
            ->assertSee('Bauch &amp; Core', false)
            ->assertSee('Eigene Übung')
            ->assertSee('Übungen generieren');
    }

    public function test_own_exercise_can_be_created_edited_and_removed(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/dojo/uebungen', $this->payload())
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $exercise = $user->exercises()->with(['bodyRegions', 'equipment'])->firstOrFail();
        $this->assertSame('Fächerblock im Pferdestand', $exercise->name);
        $this->assertSame(['ganzkoerper', 'beine-huefte'], $exercise->regionSlugs());
        $this->assertSame('koerpergewicht', $exercise->gearSlug());
        $this->assertFalse($exercise->is_generated);
        $this->assertSame(['Rücken gerade', 'Knie nach außen', 'Ruhig atmen'], $exercise->tips);
        $this->assertCount(3, $exercise->steps);

        $this->actingAs($user)->get('/dojo')->assertSee('Fächerblock im Pferdestand');

        $this->actingAs($user)->put("/dojo/uebungen/{$exercise->id}", $this->payload(['name' => 'Fächerblock im Kiba-Dachi', 'difficulty_level' => 3]))
            ->assertSessionHasNoErrors();
        $this->assertSame('Fächerblock im Kiba-Dachi', $exercise->fresh()?->name);
        $this->assertSame(3, $exercise->fresh()?->difficulty_level);

        $this->actingAs($user)->delete("/dojo/uebungen/{$exercise->id}")->assertRedirect('/dojo');
        $this->assertNotNull($exercise->fresh()?->archived_at);
        $this->assertSame(0, Exercise::query()->visibleTo($user)->whereKey($exercise->id)->count());
    }

    public function test_own_exercise_requires_three_tips_and_steps(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/dojo/uebungen', $this->payload(['tips' => ['Nur einer'], 'steps_text' => 'Ein Schritt']))
            ->assertSessionHasErrorsIn('exercise', ['tips', 'steps']);
    }

    public function test_catalog_and_foreign_exercises_cannot_be_edited(): void
    {
        $owner = $this->userWithEquipment();
        $other = $this->userWithEquipment();
        $this->actingAs($owner)->post('/dojo/uebungen', $this->payload());
        $own = $owner->exercises()->firstOrFail();
        $catalog = Exercise::query()->whereNull('user_id')->firstOrFail();

        $this->actingAs($other)->put("/dojo/uebungen/{$own->id}", $this->payload(['name' => 'Übernommen']))->assertForbidden();
        $this->actingAs($other)->delete("/dojo/uebungen/{$own->id}")->assertForbidden();
        $this->actingAs($owner)->put("/dojo/uebungen/{$catalog->id}", $this->payload(['name' => 'Verändert']))->assertForbidden();
        $this->actingAs($owner)->delete("/dojo/uebungen/{$catalog->id}")->assertForbidden();
    }

    public function test_equipment_must_belong_to_user(): void
    {
        $user = $this->userWithEquipment();
        $other = $this->userWithEquipment();
        $other->devices()->create(['slug' => 'rudergeraet', 'name' => 'Rudergerät', 'short_name' => 'Rudergerät', 'glyph' => 'M0 0']);

        $this->actingAs($user)->post('/dojo/uebungen', $this->payload(['equipment_slug' => 'rudergeraet']))
            ->assertSessionHasErrorsIn('exercise', 'equipment_slug');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Fächerblock im Pferdestand',
            'category' => 'karate_tech',
            'equipment_slug' => 'koerpergewicht',
            'region' => 'ganzkoerper',
            'regions' => ['beine-huefte'],
            'difficulty_level' => 2,
            'load_level' => 'moderate',
            'duration_seconds' => 45,
            'reps' => '8 Wdh. je Seite',
            'focus' => 'Blocktechnik, Beinkraft',
            'steps_text' => "Kiba-Dachi einnehmen.\nArme im Fächer nach außen blocken.\nSeite wechseln.",
            'tips' => ['Rücken gerade', 'Knie nach außen', 'Ruhig atmen'],
            ...$overrides,
        ];
    }
}
