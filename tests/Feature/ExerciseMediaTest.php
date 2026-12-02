<?php

namespace Tests\Feature;

use App\Data\WorkoutOptions;
use App\Models\Exercise;
use App\Services\WorkoutGeneratorService;
use App\Support\ExerciseMedia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ExerciseMediaTest extends TestCase
{
    use RefreshDatabase;

    private const SLUG = 'zz-testclip-katafit';

    /** @var list<string> */
    private array $created = [];

    protected function tearDown(): void
    {
        foreach ($this->created as $file) {
            File::delete($file);
        }
        parent::tearDown();
    }

    private function fakeFile(string $slug, string $ext): void
    {
        $path = public_path(ExerciseMedia::DIRECTORY."/{$slug}.{$ext}");
        File::put($path, 'x');
        $this->created[] = $path;
    }

    public function test_media_folder_exists_with_instructions(): void
    {
        $this->assertFileExists(public_path('exercise-media/README.md'));
    }

    public function test_no_video_means_placeholder(): void
    {
        $this->assertNull(ExerciseMedia::for(self::SLUG));
    }

    public function test_detects_video_sources_and_poster(): void
    {
        $this->fakeFile(self::SLUG, 'mp4');
        $this->fakeFile(self::SLUG, 'webm');
        $this->fakeFile(self::SLUG, 'jpg');

        $media = ExerciseMedia::for(self::SLUG);

        $this->assertNotNull($media);
        $this->assertSame(['video/webm', 'video/mp4'], array_column($media['sources'], 'type'));
        $this->assertStringContainsString('/exercise-media/'.self::SLUG.'.webm?v=', $media['sources'][0]['src']);
        $this->assertStringContainsString('/exercise-media/'.self::SLUG.'.jpg?v=', (string) $media['poster']);
    }

    public function test_image_alone_is_shown_as_still_image(): void
    {
        $this->fakeFile(self::SLUG, 'webp');

        $media = ExerciseMedia::for(self::SLUG);

        $this->assertNotNull($media);
        $this->assertSame([], $media['sources']);
        $this->assertStringContainsString('/exercise-media/'.self::SLUG.'.webp?v=', (string) $media['image']);
    }

    public function test_band_exercises_from_poster_are_seeded_with_description(): void
    {
        /** @var list<array<string, mixed>> $items */
        $items = require database_path('data/band_exercises.php');

        $this->assertCount(45, $items);
        foreach ($items as $item) {
            $this->assertNotEmpty($item['steps']);
            $this->assertNotEmpty($item['tips']);
            $this->assertDatabaseHas('exercises', ['slug' => $item['slug'], 'reps' => $item['reps']]);
        }
    }

    public function test_band_exercises_have_poster_images_when_media_is_installed(): void
    {
        /** @var list<array<string, mixed>> $items */
        $items = require database_path('data/band_exercises.php');

        // Bilder liegen (wie Videos) nicht im Repo, sondern werden separat nach public/exercise-media/ kopiert.
        if (! is_file(public_path(ExerciseMedia::DIRECTORY.'/'.$items[0]['slug'].'.webp'))) {
            $this->markTestSkipped('Übungsbilder sind in dieser Umgebung nicht installiert.');
        }

        foreach ($items as $item) {
            $this->assertNotNull(ExerciseMedia::for((string) $item['slug'])['image'] ?? null, "Bild fehlt: {$item['slug']}");
        }
    }

    public function test_library_and_player_deliver_video_urls(): void
    {
        $exercise = Exercise::query()->where('slug', 'armkreisen')->firstOrFail();
        $exercise->update(['slug' => self::SLUG]);
        $this->fakeFile(self::SLUG, 'mp4');

        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/dojo')
            ->assertOk()
            ->assertSee(self::SLUG.'.mp4', false);

        // Player: Übung gezielt in eine Einheit legen
        $workout = app(WorkoutGeneratorService::class)->generate($user, new WorkoutOptions, seed: 1);
        $workout->items()->first()?->update(['exercise_id' => $exercise->id]);

        $this->actingAs($user)->get(route('workouts.show', $workout))
            ->assertOk()
            ->assertSee(self::SLUG.'.mp4', false);
    }
}
