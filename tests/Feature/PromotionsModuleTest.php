<?php

namespace Tests\Feature;

use App\Livewire\PromotionsPanel;
use App\Models\Category;
use App\Models\OrderPromotion;
use App\Models\Product;
use App\Models\PublicMenuPromotion;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class PromotionsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_apply_a_promotion_appearance_preset(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'presets-demo',
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->set('publicMenuPromoVariant', 'banner')
            ->set('publicMenuPromoCtaStyle', 'outline')
            ->set('publicMenuPromoContentAlignment', 'apart')
            ->set('publicMenuPromoImageFit', 'contain')
            ->set('publicMenuPromoDecorationStyle', 'pattern')
            ->call('applyPromotionAppearancePreset', 'bar-nocturno')
            ->assertSet('selectedAppearancePreset', 'bar-nocturno')
            ->assertSet('publicMenuPromoTheme', 'midnight')
            ->assertSet('publicMenuPromoVariant', 'banner')
            ->assertSet('publicMenuPromoBackgroundColorStart', '#111827')
            ->assertSet('publicMenuPromoBackgroundColorEnd', '#155e75')
            ->assertSet('publicMenuPromoCtaStyle', 'outline')
            ->assertSet('publicMenuPromoContentAlignment', 'apart')
            ->assertSet('publicMenuPromoImageFit', 'contain')
            ->assertSet('publicMenuPromoDecorationStyle', 'pattern')
            ->call('applyPromotionAppearancePreset', 'impacto-comercial')
            ->assertSet('selectedAppearancePreset', 'impacto-comercial')
            ->assertSet('publicMenuPromoTheme', 'sunset')
            ->assertSet('publicMenuPromoVariant', 'banner')
            ->assertSet('publicMenuPromoBackgroundColorStart', '#fff4e8')
            ->assertSet('publicMenuPromoBackgroundColorEnd', '#fdba74')
            ->assertSet('publicMenuPromoCtaStyle', 'outline')
            ->assertSet('publicMenuPromoContentAlignment', 'apart')
            ->assertSet('publicMenuPromoImageFit', 'contain')
            ->assertSet('publicMenuPromoDecorationStyle', 'pattern')
            ->assertHasNoErrors();
    }

    public function test_promotions_panel_rejects_stale_restaurant_after_switching_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-sucursal-a',
        ]);
        $restaurantB = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-sucursal-b',
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(PromotionsPanel::class, ['restaurant' => $restaurantA]);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        try {
            $instance->publicMenuPromoTitle = 'Promo obsoleta';
            $instance->save();

            $this->fail('Expected stale promotions component to abort.');
        } catch (NotFoundHttpException) {
            $this->assertTrue(true);
        }

        $this->assertDatabaseMissing('public_menu_promotions', [
            'restaurant_id' => $restaurantA->id,
            'title' => 'Promo obsoleta',
        ]);
    }
    public function test_promotions_page_renders_livewire_module(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'resto-demo',
        ]);

        $this->actingAs($user)
            ->get(route('promotions.index'))
            ->assertOk()
            ->assertSeeLivewire('promotions-panel')
                ->assertSee('Simulación de carta pública', false)
            ->assertSee(route('public.menu', ['restaurant' => $restaurant->slug]), false);
    }

    public function test_public_menu_renders_custom_opportunity_content_and_legacy_restaurant_columns_are_removed(): void
    {
        Storage::fake('public');

        $restaurant = Restaurant::factory()->create([
            'slug' => 'promo-publica',
        ]);

        Storage::disk('public')->put('restaurants/promotions/opportunity-icons/custom-primary.png', 'primary-icon');
        Storage::disk('public')->put('restaurants/promotions/opportunity-icons/custom-secondary.png', 'secondary-icon');

        PublicMenuPromotion::create([
            'restaurant_id' => $restaurant->id,
            'badge' => 'Promo limitada',
            'title' => 'Happy hour visual',
            'body' => 'Cocteles seleccionados con precio especial.',
            'theme' => 'sunset',
            'layout_variant' => 'spotlight',
            'display_mode' => 'inline',
            'background_color_start' => '#fff7ed',
            'background_color_end' => '#fdba74',
            'cta_label' => 'Ver promo',
            'cta_url' => 'https://example.com/promo',
            'cta_style' => 'outline',
            'content_alignment' => 'center',
            'composition_style' => 'commercial',
            'opportunity_primary_icon' => 'gift',
            'opportunity_primary_label' => 'Oferta flash premium',
            'opportunity_primary_value' => 'Solo esta semana',
            'opportunity_primary_custom_icon_path' => 'restaurants/promotions/opportunity-icons/custom-primary.png',
            'opportunity_primary_custom_icon_shape' => 'circle',
            'opportunity_secondary_icon' => 'clock',
            'opportunity_secondary_label' => 'Cierre',
            'opportunity_secondary_value' => 'Hasta las 8 pm',
            'opportunity_secondary_custom_icon_path' => 'restaurants/promotions/opportunity-icons/custom-secondary.png',
            'opportunity_secondary_custom_icon_shape' => 'square',
            'image_fit' => 'contain',
            'decoration_style' => 'pattern',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $response = $this->get(route('public.menu', ['restaurant' => $restaurant->slug]));

        $response->assertOk()
            ->assertSee('Oferta flash premium')
            ->assertSee('Solo esta semana')
            ->assertSee('Cierre')
            ->assertSee('Hasta las 8 pm')
            ->assertSee('custom-primary.png', false)
            ->assertSee('custom-secondary.png', false)
            ->assertSee('rounded-none', false);

        $this->assertFalse(Schema::hasColumn('restaurants', 'public_menu_promo_badge'));
        $this->assertFalse(Schema::hasColumn('restaurants', 'public_menu_promo_title'));
        $this->assertFalse(Schema::hasColumn('restaurants', 'public_menu_promo_cta_url'));
    }

    public function test_editing_promotion_restores_saved_composition_style(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'composition-demo',
        ]);

        $promotion = PublicMenuPromotion::create([
            'restaurant_id' => $restaurant->id,
            'title' => 'Promo modular',
            'theme' => 'emerald',
            'layout_variant' => 'spotlight',
            'display_mode' => 'inline',
            'composition_style' => 'modular',
            'cta_style' => 'solid',
            'content_alignment' => 'left',
            'image_fit' => 'cover',
            'decoration_style' => 'none',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->call('editPromotion', $promotion->id)
            ->assertSet('publicMenuPromoCompositionStyle', 'modular');
    }

    public function test_owner_can_link_operational_rule_to_public_promotion(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-operativa',
        ]);

        $drinks = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Bebidas',
            'sort_order' => 1,
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->set('publicMenuPromoTitle', 'Happy hour visual')
            ->set('publicMenuPromoBody', 'Cocteles con precio especial.')
            ->set('operationalPromoEnabled', true)
            ->set('operationalPromoName', 'Happy hour caja')
            ->set('operationalPromoIsActive', true)
            ->set('operationalPromoScopeType', OrderPromotion::SCOPE_CATEGORY)
            ->set('operationalPromoCategoryId', (string) $drinks->id)
            ->set('operationalPromoDiscountType', 'percentage')
            ->set('operationalPromoDiscountValue', '20')
            ->set('operationalPromoMinimumSubtotal', '40')
            ->set('operationalPromoStartTime', '18:00')
            ->set('operationalPromoEndTime', '21:00')
            ->set('operationalPromoStartsAt', '2026-04-01')
            ->set('operationalPromoEndsAt', '2026-04-30')
            ->call('save')
            ->assertHasNoErrors();

        $promotion = PublicMenuPromotion::query()->where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($promotion);
        $this->assertDatabaseHas('order_promotions', [
            'restaurant_id' => $restaurant->id,
            'public_menu_promotion_id' => $promotion->id,
            'name' => 'Happy hour caja',
            'scope_type' => OrderPromotion::SCOPE_CATEGORY,
            'category_id' => $drinks->id,
            'discount_type' => 'percentage',
            'discount_value' => 20.00,
            'minimum_order_subtotal' => 40.00,
            'start_time' => '18:00:00',
            'end_time' => '21:00:00',
        ]);

        $this->assertSame('2026-04-01 00:00:00', $promotion->fresh()->operationalPromotion?->starts_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-04-30 23:59:59', $promotion->fresh()->operationalPromotion?->ends_at?->format('Y-m-d H:i:s'));
    }

    public function test_owner_can_link_operational_rule_to_specific_product(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-producto',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->set('publicMenuPromoTitle', 'Postre destacado')
            ->set('operationalPromoEnabled', true)
            ->set('operationalPromoName', 'Cheesecake con descuento')
            ->set('operationalPromoScopeType', OrderPromotion::SCOPE_PRODUCT)
            ->set('operationalPromoProductId', (string) $product->id)
            ->set('operationalPromoDiscountType', 'fixed')
            ->set('operationalPromoDiscountValue', '5')
            ->call('save')
            ->assertHasNoErrors();

        $promotion = PublicMenuPromotion::query()->where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($promotion);
        $this->assertDatabaseHas('order_promotions', [
            'restaurant_id' => $restaurant->id,
            'public_menu_promotion_id' => $promotion->id,
            'name' => 'Cheesecake con descuento',
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $product->id,
            'category_id' => null,
            'discount_type' => 'fixed',
            'discount_value' => 5.00,
        ]);
    }

    public function test_creating_a_promotion_dispatches_created_message(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-mensaje-creacion',
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->set('publicMenuPromoTitle', 'Promo nueva')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('notify', type: 'success', message: 'Promoción creada.');
    }

    public function test_creating_a_promotion_assigns_next_sort_order_after_existing_promotions(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-sort-order',
        ]);

        PublicMenuPromotion::create([
            'restaurant_id' => $restaurant->id,
            'title' => 'Promo previa',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->call('startCreatingPromotion')
            ->set('publicMenuPromoTitle', 'Promo nueva')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('public_menu_promotions', [
            'restaurant_id' => $restaurant->id,
            'title' => 'Promo nueva',
            'sort_order' => 4,
        ]);
    }

    public function test_owner_can_link_buy_x_pay_y_operational_rule_to_specific_product(): void
    {
        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'promo-3x2-producto',
        ]);

        $category = Category::create([
            'restaurant_id' => $restaurant->id,
            'name' => 'Postres',
            'sort_order' => 1,
        ]);

        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Cheesecake',
            'description' => null,
            'price' => 18.00,
            'is_available' => true,
            'tracks_stock' => false,
            'stock_quantity' => null,
        ]);

        Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
            ->set('publicMenuPromoTitle', '3x2 cheesecake')
            ->set('operationalPromoEnabled', true)
            ->set('operationalPromoName', 'Cheesecake 3x2')
            ->set('operationalPromoMechanic', OrderPromotion::MECHANIC_BUY_X_PAY_Y)
            ->set('operationalPromoScopeType', OrderPromotion::SCOPE_PRODUCT)
            ->set('operationalPromoProductId', (string) $product->id)
            ->set('operationalPromoTriggerQuantity', '3')
            ->set('operationalPromoChargedQuantity', '2')
            ->call('save')
            ->assertHasNoErrors();

        $promotion = PublicMenuPromotion::query()->where('restaurant_id', $restaurant->id)->first();

        $this->assertNotNull($promotion);
        $this->assertDatabaseHas('order_promotions', [
            'restaurant_id' => $restaurant->id,
            'public_menu_promotion_id' => $promotion->id,
            'name' => 'Cheesecake 3x2',
            'promotion_mechanic' => OrderPromotion::MECHANIC_BUY_X_PAY_Y,
            'scope_type' => OrderPromotion::SCOPE_PRODUCT,
            'product_id' => $product->id,
            'trigger_quantity' => 3,
            'charged_quantity' => 2,
            'discount_value' => 0.00,
        ]);
    }

            public function test_owner_can_create_multiple_promotions_from_dedicated_module(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'mi-local',
        ]);
                $drinks = \App\Models\Category::create([
                    'restaurant_id' => $restaurant->id,
                    'name' => 'Bebidas',
                    'sort_order' => 1,
                ]);

        $component = Livewire::actingAs($user)
            ->test(PromotionsPanel::class, ['restaurant' => $restaurant]);

        $component
            ->assertDontSee('Guía de dimensiones')
            ->assertDontSee('Recomendado: 1.200 x 900 px (imagen de apoyo horizontal).');

        $component
            ->set('publicMenuPromoBadge', 'Combo del día')
            ->set('publicMenuPromoTitle', 'Martes de 2x1')
            ->set('publicMenuPromoBody', 'Disponible en bebidas seleccionadas hasta las 8 pm.')
            ->set('publicMenuPromoStartsAt', '2026-04-01')
            ->set('publicMenuPromoEndsAt', '2026-04-30')
            ->set('publicMenuPromoTheme', 'sunset')
            ->set('publicMenuPromoVariant', 'split')
            ->set('publicMenuPromoDisplayMode', 'strip')
            ->set('publicMenuPromoImageFrame', 'square')
            ->set('publicMenuPromoCtaLabel', 'Reservar ahora')
            ->set('publicMenuPromoCtaUrl', 'https://example.com/reservas')
            ->set('publicMenuPromoOpportunityPrimaryIcon', 'gift')
            ->set('publicMenuPromoOpportunityPrimaryLabel', 'Oferta flash')
            ->set('publicMenuPromoOpportunityPrimaryValue', 'Combo del día')
            ->set('publicMenuPromoOpportunitySecondaryIcon', 'clock')
            ->set('publicMenuPromoOpportunitySecondaryLabel', 'Vigencia')
            ->set('publicMenuPromoOpportunitySecondaryValue', 'Valida del 01/04/2026 al 15/04/2026')
            ->set('publicMenuPromoCtaStyle', 'outline')
            ->set('publicMenuPromoContentAlignment', 'center')
            ->set('publicMenuPromoImageFit', 'contain')
            ->set('publicMenuPromoDecorationStyle', 'pattern')
                ->set('publicMenuPromoBackgroundColorStart', '#fff7ed')
                ->set('publicMenuPromoBackgroundColorEnd', '#fdba74')
            ->set('promoImage', UploadedFile::fake()->createWithContent(
                'promo.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9s0N2V0AAAAASUVORK5CYII=')
            ))
            ->call('save')
            ->assertSet('publicMenuPromoBadge', 'Combo del día')
            ->assertSet('publicMenuPromoTitle', 'Martes de 2x1')
            ->assertSet('publicMenuPromoBody', 'Disponible en bebidas seleccionadas hasta las 8 pm.')
            ->assertSet('publicMenuPromoStartsAt', '2026-04-01')
            ->assertSet('publicMenuPromoEndsAt', '2026-04-30')
            ->assertSet('publicMenuPromoTheme', 'sunset')
            ->assertSet('publicMenuPromoVariant', 'split')
            ->assertSet('publicMenuPromoDisplayMode', 'strip')
            ->assertSet('publicMenuPromoImageFrame', 'square')
            ->assertSet('publicMenuPromoCtaLabel', 'Reservar ahora')
            ->assertSet('publicMenuPromoCtaUrl', 'https://example.com/reservas')
            ->assertHasNoErrors();

        $component
            ->call('startCreatingPromotion')
            ->set('publicMenuPromoTitle', 'Happy hour nocturno')
            ->set('publicMenuPromoBody', 'De 7 pm a 9 pm con precios especiales en cocteles.')
            ->set('publicMenuPromoTheme', 'midnight')
            ->set('publicMenuPromoVariant', 'banner')
            ->set('publicMenuPromoDisplayMode', 'popup')
            ->set('publicMenuPromoImageAsBackground', true)
            ->set('publicMenuPromoIsActive', false)
            ->call('save')
            ->assertSet('publicMenuPromoTitle', 'Happy hour nocturno')
            ->assertSet('publicMenuPromoTheme', 'midnight')
            ->assertSet('publicMenuPromoVariant', 'banner')
            ->assertSet('publicMenuPromoDisplayMode', 'popup')
            ->assertSet('publicMenuPromoImageAsBackground', true)
            ->assertHasNoErrors();

        $component
            ->call('startCreatingPromotion')
            ->set('publicMenuPromoTitle', 'Promo por categoría')
            ->set('publicMenuPromoBody', 'Solo para bebidas seleccionadas.')
            ->set('publicMenuPromoTheme', 'emerald')
            ->set('publicMenuPromoVariant', 'spotlight')
            ->set('publicMenuPromoDisplayMode', 'category')
            ->set('publicMenuPromoCategoryId', (string) $drinks->id)
            ->call('save')
            ->assertSet('publicMenuPromoDisplayMode', 'category')
            ->assertSet('publicMenuPromoCategoryId', (string) $drinks->id)
            ->assertHasNoErrors();

        $component
            ->call('startCreatingPromotion')
            ->set('publicMenuPromoTitle', 'Se debe limpiar')
            ->set('publicMenuPromoBody', 'Este texto no debe persistir')
            ->set('publicMenuPromoVariant', 'spotlight')
            ->set('publicMenuPromoDisplayMode', 'inline')
            ->set('publicMenuPromoImageFrame', 'landscape')
            ->set('publicMenuPromoImageOnly', true)
            ->assertSee('Horizontal')
            ->assertSee('Cuadrado')
            ->assertSee('Guía de dimensiones')
            ->assertSee('Recomendado: 1.600 x 900 px (formato horizontal).')
            ->set('promoImage', UploadedFile::fake()->createWithContent(
                'promo-solo.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9s0N2V0AAAAASUVORK5CYII=')
            ))
            ->assertSee('Imagen actual: 1 x 1 px.')
            ->assertSee('se aleja del formato sugerido', false)
            ->call('save')
            ->assertSet('publicMenuPromoImageOnly', true)
            ->assertSet('publicMenuPromoImageFrame', 'landscape')
            ->assertHasNoErrors();

        $component
            ->call('startCreatingPromotion')
            ->assertSee('solo imagen horizontal')
            ->set('publicMenuPromoDisplayMode', 'inline')
            ->set('publicMenuPromoImageOnly', true)
            ->set('publicMenuPromoImageFrame', 'square')
            ->set('promoImage', UploadedFile::fake()->createWithContent(
                'promo-cuadrada.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAusB9s0N2V0AAAAASUVORK5CYII=')
            ))
            ->call('save')
            ->assertHasErrors(['publicMenuPromoImageFrame']);

        $firstPromotionId = $restaurant->promotions()->ordered()->first()->id;

        $component
            ->call('movePromotionDown', $firstPromotionId);

        $restaurant->refresh();
        $this->assertSame(4, $restaurant->promotions()->count());

        $firstPromotion = $restaurant->promotions()->ordered()->first();
        $secondPromotion = $restaurant->promotions()->ordered()->skip(1)->first();
        $thirdPromotion = $restaurant->promotions()->ordered()->skip(2)->first();
        $fourthPromotion = $restaurant->promotions()->ordered()->skip(3)->first();

        $this->assertSame('Happy hour nocturno', $firstPromotion->title);
        $this->assertSame('popup', $firstPromotion->display_mode);
        $this->assertTrue($firstPromotion->image_as_background);
        $this->assertSame('Combo del día', $secondPromotion->badge);
        $this->assertSame('Martes de 2x1', $secondPromotion->title);
        $this->assertSame('Disponible en bebidas seleccionadas hasta las 8 pm.', $secondPromotion->body);
        $this->assertSame('2026-04-01', $secondPromotion->starts_at?->format('Y-m-d'));
        $this->assertSame('2026-04-30', $secondPromotion->ends_at?->format('Y-m-d'));
        $this->assertSame('sunset', $secondPromotion->theme);
        $this->assertSame('split', $secondPromotion->layout_variant);
        $this->assertSame('strip', $secondPromotion->display_mode);
        $this->assertSame('#fff7ed', $secondPromotion->background_color_start);
        $this->assertSame('#fdba74', $secondPromotion->background_color_end);
        $this->assertSame('outline', $secondPromotion->cta_style);
        $this->assertSame('center', $secondPromotion->content_alignment);
        $this->assertSame('contain', $secondPromotion->image_fit);
        $this->assertSame('pattern', $secondPromotion->decoration_style);
        $this->assertSame('gift', $secondPromotion->opportunity_primary_icon);
        $this->assertSame('Oferta flash', $secondPromotion->opportunity_primary_label);
        $this->assertSame('Combo del día', $secondPromotion->opportunity_primary_value);
        $this->assertSame('clock', $secondPromotion->opportunity_secondary_icon);
        $this->assertSame('Vigencia', $secondPromotion->opportunity_secondary_label);
        $this->assertSame('Valida del 01/04/2026 al 15/04/2026', $secondPromotion->opportunity_secondary_value);
        $this->assertSame('square', $secondPromotion->image_frame);
        $this->assertSame('Reservar ahora', $secondPromotion->cta_label);
        $this->assertSame('https://example.com/reservas', $secondPromotion->cta_url);
        $this->assertNotNull($secondPromotion->image_path);
        $this->assertTrue(Storage::disk('public')->exists($secondPromotion->image_path));

        $this->assertSame('Promo por categoría', $thirdPromotion->title);
        $this->assertSame('category', $thirdPromotion->display_mode);
        $this->assertSame($drinks->id, $thirdPromotion->category_id);

        $this->assertTrue($fourthPromotion->image_only);
        $this->assertSame('landscape', $fourthPromotion->image_frame);
        $this->assertNull($fourthPromotion->title);
        $this->assertNull($fourthPromotion->body);
        $this->assertNotNull($fourthPromotion->image_path);

        $component
            ->call('editPromotion', $secondPromotion->id)
            ->set('publicMenuPromoOpportunityPrimaryCustomIconShape', 'circle')
            ->set('publicMenuPromoOpportunityPrimaryUpload', UploadedFile::fake()->createWithContent(
                'opportunity-primary.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAACXBIWXMAAA7EAAAOxAGVKw4bAAAADElEQVQI12P4z8AAAAMBAQAY3Y2wAAAAAElFTkSuQmCC')
            ))
            ->call('save')
            ->assertHasNoErrors();

        $secondPromotion->refresh();

        $this->assertNotNull($secondPromotion->opportunity_primary_custom_icon_path);
    $this->assertSame('circle', $secondPromotion->opportunity_primary_custom_icon_shape);
        $this->assertTrue(str_ends_with($secondPromotion->opportunity_primary_custom_icon_path, '.png'));
        $this->assertTrue(Storage::disk('public')->exists($secondPromotion->opportunity_primary_custom_icon_path));

        $normalizedIconSize = getimagesizefromstring(Storage::disk('public')->get($secondPromotion->opportunity_primary_custom_icon_path));

        $this->assertNotFalse($normalizedIconSize);

        if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $this->assertSame(96, $normalizedIconSize[0]);
            $this->assertSame(96, $normalizedIconSize[1]);
        }

        $component
            ->call('editPromotion', $firstPromotion->id)
            ->set('publicMenuPromoOpportunityPrimaryGalleryPath', $secondPromotion->opportunity_primary_custom_icon_path)
            ->set('publicMenuPromoOpportunityPrimaryCustomIconShape', 'rounded')
            ->call('save')
            ->assertHasNoErrors();

        $firstPromotion->refresh();

        $this->assertSame($secondPromotion->opportunity_primary_custom_icon_path, $firstPromotion->opportunity_primary_custom_icon_path);
        $this->assertSame('rounded', $firstPromotion->opportunity_primary_custom_icon_shape);

        if (! function_exists('imagecreatefromstring')) {
            Livewire::actingAs($user)
                ->test(PromotionsPanel::class, ['restaurant' => $restaurant])
                ->assertSee('Este servidor no tiene la extension GD activa.');
        }
    }
}