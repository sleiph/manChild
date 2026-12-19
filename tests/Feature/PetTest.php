<?php

namespace Tests\Feature;

use App\Models\Pet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PetTest extends TestCase
{
    use RefreshDatabase;

    private function pet(array $attrs = []): Pet
    {
        return Pet::create($attrs + ['last_tick_at' => now()]);
    }

    public function test_home_page_loads(): void
    {
        $this->get('/')->assertOk()->assertSee('screen', false);
    }

    public function test_first_visit_creates_a_pet_tied_to_the_session(): void
    {
        $this->getJson('/pet')->assertOk()->assertJsonStructure([
            'name', 'level', 'xp', 'xp_next', 'stats' => ['hunger', 'bathroom', 'happiness', 'tiredness'], 'mood',
        ]);

        $this->getJson('/pet')->assertOk();
        $this->assertSame(1, Pet::count());
    }

    public function test_new_pet_starts_with_default_bars(): void
    {
        $stats = $this->getJson('/pet')->json('stats');

        $this->assertSame(
            ['hunger' => 70, 'bathroom' => 20, 'happiness' => 70, 'tiredness' => 20],
            $stats
        );
    }

    public function test_time_passing_changes_the_bars(): void
    {
        $pet = $this->pet(['hunger' => 50, 'bathroom' => 10, 'happiness' => 50, 'tiredness' => 50]);

        $pet->tick(now()->addMinutes(10));

        $this->assertEqualsWithDelta(42, $pet->hunger, 0.01);
        $this->assertEqualsWithDelta(16, $pet->bathroom, 0.01);
        $this->assertEqualsWithDelta(45, $pet->happiness, 0.01);
        $this->assertEqualsWithDelta(47, $pet->tiredness, 0.01);
    }

    public function test_offline_time_is_capped_and_bars_stay_in_range(): void
    {
        $pet = $this->pet();

        $pet->tick(now()->addDays(30));

        foreach (Pet::STATS as $stat) {
            $this->assertGreaterThanOrEqual(0, $pet->{$stat});
            $this->assertLessThanOrEqual(100, $pet->{$stat});
        }
    }

    public function test_feed_fills_hunger_and_bathroom(): void
    {
        $pet = $this->pet(['hunger' => 40, 'bathroom' => 10]);

        $result = $pet->perform('feed');

        $this->assertTrue($result['ok']);
        $this->assertEquals(70, $pet->hunger);
        $this->assertEquals(30, $pet->bathroom);
    }

    public function test_play_makes_happier_and_more_tired(): void
    {
        $pet = $this->pet(['happiness' => 40, 'tiredness' => 10]);

        $pet->perform('play');

        $this->assertEquals(65, $pet->happiness);
        $this->assertEquals(25, $pet->tiredness);
    }

    public function test_clean_empties_bathroom_and_hunger_and_tires(): void
    {
        $pet = $this->pet(['bathroom' => 80, 'hunger' => 60, 'tiredness' => 10]);

        $pet->perform('clean');

        $this->assertEquals(0, $pet->bathroom);
        $this->assertEquals(45, $pet->hunger);
        $this->assertEquals(20, $pet->tiredness);
    }

    public function test_actions_are_refused_at_the_limits(): void
    {
        $this->assertFalse($this->pet(['hunger' => 100])->perform('feed')['ok']);
        $this->assertFalse($this->pet(['tiredness' => 100])->perform('play')['ok']);
        $this->assertFalse($this->pet(['bathroom' => 0])->perform('clean')['ok']);
    }

    public function test_level_goes_up_with_xp(): void
    {
        $pet = $this->pet(['xp' => 45, 'hunger' => 10]);

        $result = $pet->perform('feed');

        $this->assertSame(2, $pet->level);
        $this->assertStringContainsString('nivel 2', $result['message']);
    }

    public function test_yes_and_no_without_pending_action_do_nothing(): void
    {
        $this->postJson('/pet/yes')->assertOk()->assertJson(['ok' => false]);
        $this->postJson('/pet/no')->assertOk()->assertJson(['ok' => false]);
    }

    public function test_yes_clears_a_pending_action(): void
    {
        $pet = $this->pet(['pending_action' => 'algo']);

        $this->assertTrue($pet->answer(true)['ok']);
        $this->assertNull($pet->fresh()->pending_action);
    }

    public function test_unknown_action_is_a_404(): void
    {
        $this->postJson('/pet/explode')->assertNotFound();
    }

    public function test_api_action_returns_new_state(): void
    {
        $this->postJson('/pet/feed')->assertOk()->assertJson(['effect' => 'food']);
    }
}
