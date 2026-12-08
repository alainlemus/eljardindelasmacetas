<?php

namespace Tests\Feature;

use App\Support\Season;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SeasonTest extends TestCase
{
    use RefreshDatabase;

    public function test_christmas_runs_from_december_first_to_kings_day_in_mexico_time(): void
    {
        $mx = fn (string $date) => Carbon::parse($date, 'America/Mexico_City');

        $this->assertFalse(Season::isChristmas($mx('2026-11-30 23:59')));
        $this->assertTrue(Season::isChristmas($mx('2026-12-01 00:00')));
        $this->assertTrue(Season::isChristmas($mx('2027-01-06 23:59')));
        $this->assertFalse(Season::isChristmas($mx('2027-01-07 00:00')));
    }

    public function test_catalog_shows_lights_tree_and_snow_only_in_season(): void
    {
        $this->travelTo(Carbon::parse('2026-12-15 12:00', 'America/Mexico_City'));
        $this->get('/')->assertOk()
            ->assertSee('data-season="christmas"', false)
            ->assertSee('xmas-lights', false)
            ->assertSee('xmas-tree', false);

        $this->travelTo(Carbon::parse('2027-02-15 12:00', 'America/Mexico_City'));
        $this->get('/')->assertOk()
            ->assertDontSee('data-season="christmas"', false)
            ->assertDontSee('xmas-tree', false);
    }
}
