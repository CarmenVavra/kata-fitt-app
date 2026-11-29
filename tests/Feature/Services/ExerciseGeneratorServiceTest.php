<?php

namespace Tests\Feature\Services;

use App\Models\Equipment;
use App\Models\Exercise;
use App\Services\ExerciseGeneration\ExerciseIdeaProvider;
use App\Services\ExerciseGeneration\GenerationRequest;
use App\Services\ExerciseGeneratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class ExerciseGeneratorServiceTest extends TestCase
{
    use RefreshDatabase;

    private function generator(): ExerciseGeneratorService
    {
        return app(ExerciseGeneratorService::class);
    }

    public function test_generates_exercises_for_a_standard_device(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->where('slug', 'bauchrad')->firstOrFail();

        $result = $this->generator()->generateForEquipment($user, $device, 4);

        $this->assertSame(4, $result->createdCount());
        $this->assertSame('local', $result->provider);
        foreach ($result->created as $exercise) {
            $exercise->load(['equipment', 'bodyRegions']);
            $this->assertSame($user->id, $exercise->user_id);
            $this->assertSame($device->id, $exercise->equipment_id);
            $this->assertSame(['bauchrad'], $exercise->equipment->pluck('slug')->all());
            $this->assertTrue($exercise->is_generated);
            $this->assertCount(3, $exercise->tips);
            $this->assertGreaterThanOrEqual(4, count($exercise->steps));
            $this->assertNotNull($exercise->primaryRegion());
            $this->assertNotSame('', $exercise->canonical_key);
            $this->assertContains($exercise->difficulty_level, [1, 2, 3, 4, 5]);
        }
    }

    public function test_generates_generic_exercises_for_a_custom_device(): void
    {
        $user = $this->userWithEquipment();
        $device = $user->devices()->create(['slug' => 'kettlebell', 'name' => 'Kettlebell 8 kg', 'short_name' => 'Kettlebell', 'glyph' => Equipment::CUSTOM_GLYPH]);

        $result = $this->generator()->generateForEquipment($user, $device, 3);

        $this->assertSame(3, $result->createdCount());
        foreach ($result->created as $exercise) {
            $this->assertStringContainsString('Kettlebell', $exercise->name);
            $this->assertStringContainsString('Kettlebell', $exercise->steps[0]);
        }
    }

    public function test_recognises_a_foam_roller_and_uses_its_own_templates(): void
    {
        $user = $this->userWithEquipment();
        $roller = $user->devices()->create(['slug' => 'meine-blackroll', 'name' => 'Blackroll Faszienrolle', 'short_name' => 'Blackroll', 'glyph' => Equipment::CUSTOM_GLYPH]);

        $result = $this->generator()->generateForEquipment($user, $roller, 5);

        $this->assertSame(5, $result->createdCount());
        foreach ($result->created as $exercise) {
            $this->assertStringContainsString('Faszienrolle', $exercise->name);
            $this->assertStringNotContainsString('Kniebeuge', $exercise->name);
            $this->assertStringNotContainsString('sicher positionieren', $exercise->steps[0]);
            $this->assertStringContainsString('Matte', $exercise->steps[0]);
            $this->assertSame($roller->id, $exercise->equipment_id);
        }
        $this->assertContains('Waden ausrollen mit der Faszienrolle', collect($result->created)->pluck('name')->all());
    }

    public function test_region_generation_includes_an_active_foam_roller(): void
    {
        $user = $this->userWithEquipment([]);
        $user->devices()->create(['slug' => 'faszienrolle', 'name' => 'Faszienrolle', 'short_name' => 'Faszienrolle', 'glyph' => Equipment::CUSTOM_GLYPH]);

        $result = $this->generator()->generateForRegions($user, ['ruecken-schultern'], 12);
        $gear = collect($result->created)->map(fn (Exercise $e) => $e->load('equipment')->gearSlug());

        $this->assertContains('faszienrolle', $gear->all());
    }

    public function test_generates_core_exercises_for_the_abs_region(): void
    {
        $user = $this->userWithEquipment();

        $result = $this->generator()->generateForRegions($user, ['bauch-core'], 6);

        $this->assertSame(6, $result->createdCount());
        foreach ($result->created as $exercise) {
            $exercise->load('bodyRegions');
            $this->assertSame('bauch-core', $exercise->primaryRegion()?->slug, $exercise->name);
            $this->assertSame('core', $exercise->muscle_group);
        }
    }

    public function test_region_generation_respects_active_equipment(): void
    {
        $user = $this->userWithEquipment([]); // nur Körpergewicht

        $result = $this->generator()->generateForRegions($user, ['bauch-core', 'beine-huefte'], 8);

        $this->assertGreaterThan(0, $result->createdCount());
        foreach ($result->created as $exercise) {
            $exercise->load('equipment');
            $this->assertSame(Equipment::BODYWEIGHT, $exercise->gearSlug(), $exercise->name);
        }

        // Ohne Einschränkung dürfen auch andere Geräte vorkommen
        $all = $this->generator()->generateForRegions($user, ['bauch-core'], 8, onlyActiveEquipment: false);
        $gear = collect($all->created)->map(fn (Exercise $e) => $e->load('equipment')->gearSlug())->unique();
        $this->assertTrue($gear->contains(fn (string $slug) => $slug !== Equipment::BODYWEIGHT));
    }

    public function test_generated_exercises_are_only_visible_to_their_owner(): void
    {
        $owner = $this->userWithEquipment();
        $other = $this->userWithEquipment();

        $result = $this->generator()->generateForRegions($owner, ['brust-arme'], 3);
        $ids = collect($result->created)->pluck('id');

        $this->assertSame(3, Exercise::query()->visibleTo($owner)->whereIn('id', $ids)->count());
        $this->assertSame(0, Exercise::query()->visibleTo($other)->whereIn('id', $ids)->count());

        $this->actingAs($other)->get('/dojo')->assertOk()->assertDontSee($result->created[0]->name);
    }

    public function test_falls_back_to_local_templates_when_provider_fails(): void
    {
        $this->app->bind(ExerciseIdeaProvider::class, fn () => new class implements ExerciseIdeaProvider
        {
            public function ideas(GenerationRequest $request): array
            {
                throw new RuntimeException('KI-Dienst nicht erreichbar');
            }
        });

        $user = $this->userWithEquipment();
        $result = $this->generator()->generateForRegions($user, ['ruecken-schultern'], 2);

        $this->assertSame('local', $result->provider);
        $this->assertSame(2, $result->createdCount());
    }

    public function test_count_is_clamped(): void
    {
        $user = $this->userWithEquipment();

        $result = $this->generator()->generateForRegions($user, ['ganzkoerper'], 99, onlyActiveEquipment: false);

        $this->assertLessThanOrEqual(ExerciseGeneratorService::MAX_COUNT, $result->createdCount());
    }

    public function test_library_generation_endpoint_reports_created_and_skipped(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->post('/dojo/generieren', ['regions' => ['bauch-core'], 'count' => 3, 'only_active' => '1'])
            ->assertRedirect('/dojo')
            ->assertSessionHas('status', fn (string $m) => str_contains($m, '3 neue Übungen angelegt'));

        $this->actingAs($user)->post('/dojo/generieren', ['regions' => [], 'count' => 3])
            ->assertSessionHasErrorsIn('generate', 'regions');
    }
}
