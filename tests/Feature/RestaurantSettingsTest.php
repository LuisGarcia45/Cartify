<?php

namespace Tests\Feature;

use App\Livewire\RestaurantSettingsForm;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class RestaurantSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_restaurant_edit_page_renders_livewire_form(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'resto-demo',
        ]);

        $this->actingAs($user)
            ->get(route('restaurant.edit'))
            ->assertOk()
            ->assertSeeLivewire('restaurant-settings-form')
            ->assertSee(route('public.menu', ['restaurant' => $restaurant->slug]), false)
            ->assertSee('Configuración general', false)
            ->assertSee('Apariencia del menú público', false)
            ->assertSee('La pestaña Apariencia solo modifica la carta pública.', false);
    }

    public function test_owner_can_update_restaurant_slug_and_whatsapp(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'antes-slug',
        ]);

        $this->actingAs($user);

        $response = $this->put('/restaurant', [
            'name' => 'Nuevo nombre',
            'slug' => 'nuevo-slug',
            'whatsapp_number' => '+34 600 111 222',
            'public_menu_header_background' => '#112233',
            'public_menu_main_background' => '#f5e6c8',
            'public_menu_hero_kicker' => 'Favoritos del día',
            'public_menu_hero_title' => 'Pide algo que valga la pena recordar.',
            'public_menu_hero_body' => 'Combina platos, bebidas y extras desde una carta pensada para convertir mejor.',
            'public_menu_hero_gradient_from' => '#111827',
            'public_menu_hero_gradient_via' => '#0f766e',
            'public_menu_hero_gradient_to' => '#2563eb',
        ]);

        $response->assertRedirect(route('restaurant.edit'));

        $restaurant->refresh();
        $this->assertSame('Nuevo nombre', $restaurant->name);
        $this->assertSame('nuevo-slug', $restaurant->slug);
        $this->assertSame('+34 600 111 222', $restaurant->whatsapp_number);
        $this->assertSame('#112233', $restaurant->public_menu_header_background);
        $this->assertSame('#f5e6c8', $restaurant->public_menu_main_background);
        $this->assertSame('Favoritos del día', $restaurant->public_menu_hero_kicker);
        $this->assertSame('Pide algo que valga la pena recordar.', $restaurant->public_menu_hero_title);
        $this->assertSame('Combina platos, bebidas y extras desde una carta pensada para convertir mejor.', $restaurant->public_menu_hero_body);
        $this->assertSame('#111827', $restaurant->public_menu_hero_gradient_from);
        $this->assertSame('#0f766e', $restaurant->public_menu_hero_gradient_via);
        $this->assertSame('#2563eb', $restaurant->public_menu_hero_gradient_to);
    }

    public function test_owner_can_update_restaurant_settings_without_classic_form_submission(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Mi Local',
            'slug' => 'mi-local',
        ]);

        Livewire::actingAs($user)
            ->test(RestaurantSettingsForm::class, ['restaurant' => $restaurant])
            ->set('name', 'Nuevo nombre')
            ->set('slug', 'nuevo-slug')
            ->set('whatsappNumber', '+34 600 111 222')
            ->set('publicMenuHeaderBackground', '#223344')
            ->set('publicMenuMainBackground', '#f3e9d2')
            ->set('publicMenuHeroKicker', 'Selección del chef')
            ->set('publicMenuHeroTitle', 'Arma tu pedido con lo mejor de la carta.')
            ->set('publicMenuHeroBody', 'Destaca combos, bebidas y antojos rápidos desde el primer bloque del menú.')
            ->set('publicMenuHeroGradientFrom', '#1e293b')
            ->set('publicMenuHeroGradientVia', '#7c3aed')
            ->set('publicMenuHeroGradientTo', '#ec4899')
            ->call('save')
            ->assertSet('name', 'Nuevo nombre')
            ->assertSet('slug', 'nuevo-slug')
            ->assertSet('whatsappNumber', '+34 600 111 222')
            ->assertSet('publicMenuHeaderBackground', '#223344')
            ->assertSet('publicMenuMainBackground', '#f3e9d2')
            ->assertSet('publicMenuHeroKicker', 'Selección del chef')
            ->assertSet('publicMenuHeroTitle', 'Arma tu pedido con lo mejor de la carta.')
            ->assertSet('publicMenuHeroBody', 'Destaca combos, bebidas y antojos rápidos desde el primer bloque del menú.')
            ->assertSet('publicMenuHeroGradientFrom', '#1e293b')
            ->assertSet('publicMenuHeroGradientVia', '#7c3aed')
            ->assertSet('publicMenuHeroGradientTo', '#ec4899')
            ->assertHasNoErrors();

        $restaurant->refresh();
        $this->assertSame('Nuevo nombre', $restaurant->name);
        $this->assertSame('nuevo-slug', $restaurant->slug);
        $this->assertSame('+34 600 111 222', $restaurant->whatsapp_number);
        $this->assertSame('#223344', $restaurant->public_menu_header_background);
        $this->assertSame('#f3e9d2', $restaurant->public_menu_main_background);
        $this->assertSame('Selección del chef', $restaurant->public_menu_hero_kicker);
        $this->assertSame('Arma tu pedido con lo mejor de la carta.', $restaurant->public_menu_hero_title);
        $this->assertSame('Destaca combos, bebidas y antojos rápidos desde el primer bloque del menú.', $restaurant->public_menu_hero_body);
        $this->assertSame('#1e293b', $restaurant->public_menu_hero_gradient_from);
        $this->assertSame('#7c3aed', $restaurant->public_menu_hero_gradient_via);
        $this->assertSame('#ec4899', $restaurant->public_menu_hero_gradient_to);
    }

    public function test_owner_can_clear_livewire_public_menu_copy_and_colors_back_to_defaults(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'public_menu_header_background' => '#223344',
            'public_menu_main_background' => '#f3e9d2',
            'public_menu_hero_kicker' => 'Texto temporal',
            'public_menu_hero_title' => 'Titulo temporal',
            'public_menu_hero_body' => 'Descripcion temporal',
            'public_menu_hero_gradient_from' => '#111827',
            'public_menu_hero_gradient_via' => '#7c3aed',
            'public_menu_hero_gradient_to' => '#ec4899',
        ]);

        Livewire::actingAs($user)
            ->test(RestaurantSettingsForm::class, ['restaurant' => $restaurant])
            ->set('publicMenuHeaderBackground', '')
            ->set('publicMenuMainBackground', '')
            ->set('publicMenuHeroKicker', '   ')
            ->set('publicMenuHeroTitle', '')
            ->set('publicMenuHeroBody', '   ')
            ->set('publicMenuHeroGradientFrom', '')
            ->set('publicMenuHeroGradientVia', '')
            ->set('publicMenuHeroGradientTo', '')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('publicMenuHeaderBackground', Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND)
            ->assertSet('publicMenuMainBackground', Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND)
            ->assertSet('publicMenuHeroKicker', Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER)
            ->assertSet('publicMenuHeroTitle', Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE)
            ->assertSet('publicMenuHeroBody', Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY)
            ->assertSet('publicMenuHeroGradientFrom', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM)
            ->assertSet('publicMenuHeroGradientVia', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA)
            ->assertSet('publicMenuHeroGradientTo', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO);

        $restaurant->refresh();
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND, $restaurant->public_menu_header_background);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND, $restaurant->public_menu_main_background);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER, $restaurant->public_menu_hero_kicker);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE, $restaurant->public_menu_hero_title);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY, $restaurant->public_menu_hero_body);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM, $restaurant->public_menu_hero_gradient_from);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA, $restaurant->public_menu_hero_gradient_via);
        $this->assertSame(Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO, $restaurant->public_menu_hero_gradient_to);
    }

    public function test_restaurant_settings_form_rejects_stale_restaurant_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal A',
            'slug' => 'sucursal-a',
        ]);
        $restaurantB = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal B',
            'slug' => 'sucursal-b',
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(RestaurantSettingsForm::class, ['restaurant' => $restaurantA]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->name = 'Intento desde pestaña obsoleta';
            $instance->save();

            $this->fail('Expected stale restaurant settings component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $restaurantA->refresh();
        $this->assertSame('Sucursal A', $restaurantA->name);
    }

    public function test_owner_can_reset_public_menu_appearance_colors_to_defaults(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'public_menu_header_background' => '#223344',
            'public_menu_main_background' => '#f3e9d2',
            'public_menu_hero_kicker' => 'Antes del reset',
            'public_menu_hero_title' => 'Texto temporal',
            'public_menu_hero_body' => 'Descripción temporal',
            'public_menu_hero_gradient_from' => '#111827',
            'public_menu_hero_gradient_via' => '#334155',
            'public_menu_hero_gradient_to' => '#64748b',
        ]);

        Livewire::actingAs($user)
            ->test(RestaurantSettingsForm::class, ['restaurant' => $restaurant])
            ->call('resetPublicMenuAppearance')
            ->assertSet('publicMenuHeaderBackground', Restaurant::DEFAULT_PUBLIC_MENU_HEADER_BACKGROUND)
            ->assertSet('publicMenuMainBackground', Restaurant::DEFAULT_PUBLIC_MENU_MAIN_BACKGROUND)
                ->assertSet('publicMenuHeroKicker', Restaurant::DEFAULT_PUBLIC_MENU_HERO_KICKER)
                ->assertSet('publicMenuHeroTitle', Restaurant::DEFAULT_PUBLIC_MENU_HERO_TITLE)
                ->assertSet('publicMenuHeroBody', Restaurant::DEFAULT_PUBLIC_MENU_HERO_BODY)
                ->assertSet('publicMenuHeroGradientFrom', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_FROM)
                ->assertSet('publicMenuHeroGradientVia', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_VIA)
                ->assertSet('publicMenuHeroGradientTo', Restaurant::DEFAULT_PUBLIC_MENU_HERO_GRADIENT_TO)
            ->assertHasNoErrors();
    }

    public function test_owner_can_apply_public_menu_appearance_preset(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(RestaurantSettingsForm::class, ['restaurant' => $restaurant])
            ->call('applyPublicMenuAppearancePreset', 'cafe')
            ->assertSet('selectedAppearancePreset', 'cafe')
            ->assertSet('publicMenuHeaderBackground', '#4b2e2b')
            ->assertSet('publicMenuMainBackground', '#f4e7da')
            ->assertSet('publicMenuHeroKicker', 'Aroma de casa')
            ->assertSet('publicMenuHeroGradientFrom', '#3f2a1d')
            ->assertSet('publicMenuHeroGradientVia', '#7c4a2d')
            ->assertSet('publicMenuHeroGradientTo', '#c08457')
            ->assertHasNoErrors();
    }

    public function test_owner_can_apply_business_specific_public_menu_preset(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
        ]);

        Livewire::actingAs($user)
            ->test(RestaurantSettingsForm::class, ['restaurant' => $restaurant])
            ->call('applyPublicMenuAppearancePreset', 'hamburgueseria')
            ->assertSet('selectedAppearancePreset', 'hamburgueseria')
            ->assertSet('publicMenuHeaderBackground', '#7c2d12')
            ->assertSet('publicMenuMainBackground', '#fff1e6')
            ->assertSet('publicMenuHeroKicker', 'Directo al antojo')
            ->assertSet('publicMenuHeroGradientFrom', '#431407')
            ->assertSet('publicMenuHeroGradientVia', '#b45309')
            ->assertSet('publicMenuHeroGradientTo', '#dc2626')
            ->assertHasNoErrors();
    }
}
