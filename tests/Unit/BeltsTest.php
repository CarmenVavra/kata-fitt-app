<?php

namespace Tests\Unit;

use App\Support\Belts;
use Tests\TestCase;

class BeltsTest extends TestCase
{
    public function test_belt_level_is_derived_from_xp(): void
    {
        $this->assertSame(0, Belts::levelForXp(0));
        $this->assertSame(0, Belts::levelForXp(499));
        $this->assertSame(1, Belts::levelForXp(500));
        $this->assertSame(6, Belts::levelForXp(100000));
    }

    public function test_progress_to_next_belt(): void
    {
        $p = Belts::progress(340);

        $this->assertSame('Weiß', $p['current']['name']);
        $this->assertSame('Gelb', $p['next']['name']);
        $this->assertSame(160, $p['xp_to_next']);
        $this->assertSame(68, $p['percent']);
    }

    public function test_black_belt_has_no_next(): void
    {
        $p = Belts::progress(9000);

        $this->assertNull($p['next']);
        $this->assertSame(100, $p['percent']);
    }

    public function test_exercise_labels(): void
    {
        $this->assertSame('Alle Stufen', Belts::exerciseLabel(null));
        $this->assertSame('Weiß · 9. Kyu', Belts::exerciseLabel(0));
        $this->assertSame('Gelb · 8. Kyu', Belts::exerciseLabel(1));
    }
}
