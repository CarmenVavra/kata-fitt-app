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

    public function test_poster_alone_is_not_a_video(): void
    {
        $this->fakeFile(self::SLUG, 'jpg');

        $this->assertNull(ExerciseMedia::for(self::SLUG));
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
