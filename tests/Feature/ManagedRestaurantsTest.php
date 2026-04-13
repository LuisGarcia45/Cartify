<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagedRestaurantsTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_view_managed_restaurants_page(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id, 'name' => 'Centro']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id, 'name' => 'Costa']);

        $response = $this->actingAs($user)->get(route('restaurants.manage'));

        $response->assertOk();
        $response->assertSee('Mis restaurantes', false);
        $response->assertSee($restaurantA->name, false);
        $response->assertSee($restaurantB->name, false);
    }

    public function test_owner_can_switch_active_restaurant(): void
    {
        $user = User::factory()->complete()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'centro-demo']);
        $targetRestaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'costa-demo']);

        $response = $this->actingAs($user)->post(route('restaurants.switch', $targetRestaurant));

        $response
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_restaurant_id', $targetRestaurant->id);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('/m/costa-demo', false);
    }

    public function test_owner_can_create_an_additional_restaurant_and_it_becomes_active(): void
    {
        $user = User::factory()->complete()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'principal-demo']);

        $response = $this->actingAs($user)->post(route('restaurants.store'), [
            'name' => 'Sucursal Norte',
            'slug' => 'sucursal-norte',
            'whatsapp_number' => '+34 600 777 888',
        ]);

        $response
            ->assertRedirect(route('restaurants.manage'))
            ->assertSessionHas('active_restaurant_id');

        $this->assertDatabaseHas('restaurants', [
            'user_id' => $user->id,
            'name' => 'Sucursal Norte',
            'slug' => 'sucursal-norte',
            'whatsapp_number' => '+34 600 777 888',
        ]);

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('/m/sucursal-norte', false);
    }

    public function test_individual_restaurant_user_cannot_create_additional_restaurants(): void
    {
        $user = User::factory()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'principal-demo']);

        $response = $this->actingAs($user)->post(route('restaurants.store'), [
            'name' => 'Sucursal Norte',
            'slug' => 'sucursal-norte',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('error');

        $this->assertDatabaseMissing('restaurants', [
            'user_id' => $user->id,
            'slug' => 'sucursal-norte',
        ]);
    }

    public function test_owner_can_jump_from_managed_restaurants_to_manager_replacement_for_an_owned_branch(): void
    {
        $user = User::factory()->complete()->create();
        Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'centro-demo']);
        $targetRestaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'costa-demo']);

        $response = $this->actingAs($user)->post(route('restaurants.manager-replace', $targetRestaurant));

        $response
            ->assertRedirect(route('restaurant.staff.index', ['manager_action' => 'replace']))
            ->assertSessionHas('active_restaurant_id', $targetRestaurant->id)
            ->assertSessionHas('success');

        $this->actingAs($user)
            ->get(route('restaurant.staff.index', ['manager_action' => 'replace']))
            ->assertOk()
            ->assertSee('Reemplazar gerente', false)
            ->assertSee($targetRestaurant->name, false);
    }

    public function test_managed_restaurants_page_highlights_missing_manager_assignment(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantWithoutManager = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal Norte',
        ]);
        $restaurantWithManager = Restaurant::factory()->create([
            'user_id' => $user->id,
            'name' => 'Sucursal Centro',
        ]);
        $manager = User::factory()->basic()->create(['name' => 'Gerente Centro']);

        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurantWithManager->id,
            'user_id' => $manager->id,
            'role' => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);

        $response = $this->actingAs($user)->get(route('restaurants.manage'));

        $response->assertOk();
        $response->assertSee('Sin gerente asignado', false);
        $response->assertSee('Asigna uno para completar la operacion de la sucursal.', false);
        $response->assertSee('Gerente asignado', false);
        $response->assertSee('Gerente Centro', false);
    }
}