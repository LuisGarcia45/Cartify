<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_from_dashboard(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_sees_dashboard_with_restaurant_summary(): void
    {
        $user = User::factory()->create();
        Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'cafe-demo',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Enlace publico', false);
        $response->assertSee('/m/cafe-demo', false);
    }

    public function test_dashboard_guides_complete_user_without_restaurant_to_management(): void
    {
        $user = User::factory()->complete()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('No hay un restaurante vinculado a tu cuenta', false);
        $response->assertSee('Gestionar restaurantes', false);
        $response->assertSee(route('restaurants.manage'), false);
        $response->assertDontSee(route('restaurant.edit'), false);
        $response->assertDontSee(route('menu.index'), false);
        $response->assertDontSee(route('promotions.index'), false);
        $response->assertDontSee(route('tables.index'), false);
        $response->assertDontSee(route('orders.index'), false);
    }

    public function test_dashboard_shows_support_guidance_for_basic_user_without_restaurant(): void
    {
        $user = User::factory()->basic()->create();

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('No hay un restaurante vinculado a tu cuenta', false);
        $response->assertSee('Revisar mi cuenta', false);
        $response->assertDontSee(route('restaurant.edit'), false);
        $response->assertDontSee(route('menu.index'), false);
        $response->assertDontSee(route('promotions.index'), false);
        $response->assertDontSee(route('tables.index'), false);
        $response->assertDontSee(route('orders.index'), false);
        $response->assertDontSee(route('restaurants.manage'), false);
    }

    public function test_dashboard_shows_checklist_for_restaurant_owner(): void
    {
        $user = User::factory()->basic()->create();
        Restaurant::factory()->create([
            'user_id' => $user->id,
            'slug' => 'owner-checklist-demo',
        ]);

        $response = $this->actingAs($user)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Checklist', false);
        $response->assertSee('Siguientes pasos', false);
    }

    public function test_dashboard_hides_checklist_for_operational_staff_roles(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'slug' => 'staff-dashboard-demo',
        ]);
        $waiter = User::factory()->basic()->create();

        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $waiter->id,
            'role' => RestaurantStaffAssignment::ROLE_WAITER,
        ]);

        $response = $this->actingAs($waiter)->get('/dashboard');

        $response->assertOk();
        $response->assertDontSee('Checklist', false);
        $response->assertDontSee('Siguientes pasos', false);
    }
}
