<?php

namespace Tests\Feature;

use App\Filament\Resources\PromotionResource\Pages\ManagePromotions;
use App\Models\Figure;
use App\Models\Promotion;
use App\Models\SocialLink;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PromotionTest extends TestCase
{
    use RefreshDatabase;

    private function figure(array $attributes = []): Figure
    {
        return Figure::factory()->create(array_merge([
            'name' => 'Tigger Navidad',
            'price' => 160,
            'stock' => 1,
            'image' => 'funkomacetas/tigger.webp',
        ], $attributes));
    }

    private function promo(array $attributes = []): Promotion
    {
        return Promotion::create(array_merge([
            'name' => 'Promo Navidad',
            'price' => 150,
            'only_in_stock' => true,
            'is_active' => true,
        ], $attributes));
    }

    public function test_without_promotion_prices_stay_the_same(): void
    {
        $figure = $this->figure();

        $this->assertNull($figure->promo_price);
        $this->assertSame('$160.00', $figure->formatted_final_price);
        $this->get(route('catalog.product', $figure->slug))
            ->assertOk()
            ->assertSee('$160.00')
            ->assertDontSee('<s ', false);
    }

    public function test_active_promotion_strikes_the_normal_price_and_shows_the_new_one(): void
    {
        $figure = $this->figure();
        $this->promo();

        $this->assertSame('150.00', $figure->promo_price);
        $this->get(route('catalog.product', $figure->slug))
            ->assertOk()
            ->assertSee('Promo Navidad')
            ->assertSeeInOrder(['$150.00', '<s ', '$160.00'], false)
            ->assertSee('content="150.00"', false); // SEO: precio que se paga hoy

        $this->get('/')
            ->assertOk()
            ->assertSee('Figuras en existencia a')
            ->assertSee('$150</span> c/u', false);

        $this->assertStringContainsString('Precio: $150.00 (Promo Navidad, antes $160.00)', $figure->shareText('Hola'));
    }

    public function test_promotion_never_raises_a_price_and_respects_stock(): void
    {
        $this->promo();

        $this->assertNull($this->figure(['price' => 120])->promo_price, 'una figura más barata no sube');
        $this->assertNull($this->figure(['stock' => 0])->promo_price, 'sobre pedido conserva su precio');

        Promotion::query()->update(['only_in_stock' => false]);
        Promotion::flushCache();
        $this->assertSame('150.00', $this->figure(['stock' => 0])->promo_price);
    }

    public function test_turning_it_off_from_the_panel_restores_the_prices(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);
        $figure = $this->figure();
        $promo = $this->promo();

        $this->get(route('catalog.product', $figure->slug))->assertSee('Promo Navidad');

        Livewire::actingAs($admin)->test(ManagePromotions::class)
            ->call('updateTableColumnState', 'is_active', (string) $promo->getKey(), false);

        $this->assertFalse($promo->fresh()->is_active);
        $this->assertSame(160.0, (float) $figure->fresh()->price, 'el precio guardado nunca cambia');
        $this->get(route('catalog.product', $figure->slug))
            ->assertOk()
            ->assertDontSee('Promo Navidad')
            ->assertSee('$160.00');
    }

    public function test_can_create_a_promotion_from_the_panel(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)->get('/admin/promotions')->assertOk();

        Livewire::actingAs($admin)->test(ManagePromotions::class)
            ->callAction('create', ['name' => 'Promo Navidad', 'price' => 150, 'only_in_stock' => true, 'is_active' => true])
            ->assertHasNoFormErrors();

        $this->assertSame('150.00', $this->figure()->promo_price);
    }

    public function test_dates_start_and_end_the_promotion_on_their_own(): void
    {
        $figure = $this->figure();
        $this->promo(['starts_at' => now()->addDay(), 'ends_at' => now()->addDays(3)]);

        $this->assertNull($figure->promo_price, 'todavía no empieza');

        $this->travel(2)->days();
        Promotion::flushCache();
        $this->assertSame('150.00', $figure->promo_price);

        $this->travel(2)->days();
        Promotion::flushCache();
        $this->assertNull($figure->promo_price, 'ya terminó');
    }

    public function test_api_keeps_the_normal_price_and_adds_the_promotion(): void
    {
        $figure = $this->figure();
        $this->promo();

        $this->getJson('/api/public/figures/'.$figure->id)
            ->assertOk()
            ->assertJsonPath('data.price', '160.00')
            ->assertJsonPath('data.promo_price', '150.00')
            ->assertJsonPath('data.promo_name', 'Promo Navidad');
    }

    public function test_whatsapp_number_without_country_code_gets_52(): void
    {
        SocialLink::create(['platform' => 'whatsapp', 'phone' => '775 110 2407']);

        $this->assertSame('527751102407', SocialLink::whatsappNumber());
        $this->get('/')->assertSee('href="https://wa.me/527751102407"', false);
    }
}
