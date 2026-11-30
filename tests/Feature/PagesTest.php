<?php

namespace Tests\Feature;

use App\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_library_lists_all_exercises_with_filters(): void
    {
        $user = $this->userWithEquipment();

        $this->actingAs($user)->get('/dojo')
            ->assertOk()
            ->assertSee('Übung suchen, z. B. Mae-Geri')
            ->assertSee('Karate-Technik')
            ->assertSee('Alle Geräte')
            ->assertSee('Mae-Geri', false)
            ->assertSee('Kiba-Dachi', false);
    }

    public function test_app_pages_use_fixed_shell_so_only_content_scrolls(): void
    {
        $user = $this->userWithEquipment();

        foreach (['/heute', '/dojo', '/fortschritt', '/profil'] as $page) {
            $this->actingAs($user)->get($page)
                ->assertOk()
                ->assertSee('<body class="app-shell">', false)
                ->assertSee('class="fixed inset-0 flex overflow-hidden"', false)
                ->assertSee('id="inhalt" tabindex="-1" class="no-scrollbar relative', false);
        }

        // Gast-Seiten scrollen weiterhin normal
        $this->get('/impressum')->assertOk()->assertDontSee('app-shell');
    }

    public function test_progress_page_shows_belt_path_and_history(): void
    {
        $user = $this->userWithEquipment();
        Workout::factory()->for($user)->completed(joint: 4, energy: 4)->create(['day_type' => 'B']);

        $this->actingAs($user)->get('/fortschritt')
            ->assertOk()
            ->assertSee('Dein Gürtel-Pfad')
            ->assertSee('Schwarz')
            ->assertSee('Trainings pro Woche')
            ->assertSee('Kraft &amp; Core', false)
            ->assertSee('Gelenke 4/5');
    }

    public function test_legal_pages_are_public_and_use_legal_config(): void
    {
        config(['legal.name' => 'Erika Musterfrau', 'legal.zip_city' => '12345 Musterstadt', 'legal.address' => null, 'legal.email' => 'kontakt@example.org']);

        $this->get('/impressum')->assertOk()
            ->assertSee('Erika Musterfrau')
            ->assertSee('12345 Musterstadt')
            ->assertDontSee('Telefon')
            ->assertDontSee('Umsatzsteuer')
            ->assertDontSee('[LEGAL:', false);

        config(['legal.address' => 'c/o Impressum-Service, Postfach 1']);
        $this->get('/impressum')->assertOk()->assertSee('c/o Impressum-Service, Postfach 1');

        $this->get('/datenschutz')->assertOk()->assertSee('Datenschutzerklärung')->assertSee('Erika Musterfrau')->assertSee('Google Fonts');
    }

    public function test_offline_page_and_pwa_assets_exist(): void
    {
        $this->get('/offline')->assertOk()->assertSee('Du bist offline');

        $this->assertFileExists(public_path('manifest.webmanifest'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('app-icons/katafit-192.png'));
        $this->assertDirectoryDoesNotExist(public_path('icons'));
        $this->assertDirectoryDoesNotExist(public_path('icon'));
    }

    public function test_manifest_icons_exist_with_declared_sizes(): void
    {
        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);

        foreach ($manifest['icons'] as $icon) {
            $path = public_path(ltrim((string) strtok($icon['src'], '?'), '/'));
            $this->assertFileExists($path);

            if ($icon['type'] === 'image/png') {
                [$width, $height] = getimagesize($path) ?: [0, 0];
                $this->assertSame($icon['sizes'], "{$width}x{$height}", $icon['src']);
            }
        }

        [$width] = getimagesize(public_path('app-icons/katafit-180.png')) ?: [0];
        $this->assertSame(180, $width);
    }

    public function test_no_external_font_requests(): void
    {
        $this->get('/anmelden')->assertOk()->assertDontSee('fonts.googleapis.com')->assertDontSee('fonts.gstatic.com');
    }
}
