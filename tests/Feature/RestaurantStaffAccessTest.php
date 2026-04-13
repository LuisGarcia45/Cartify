<?php

namespace Tests\Feature;

use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestaurantStaffAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_assign_new_staff_user_to_current_restaurant(): void
    {
        $owner = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id, 'name' => 'Sede Centro']);

        $response = $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurant->id])
            ->post(route('restaurant.staff.store'), [
                'name' => 'Carlos Mozo',
                'email' => 'carlos.mesero@example.com',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => RestaurantStaffAssignment::ROLE_WAITER,
            ]);

        $response->assertRedirect(route('restaurant.staff.index'));

        $staffUser = User::query()->where('email', 'carlos.mesero@example.com')->firstOrFail();

        $this->assertDatabaseHas('restaurant_staff_assignments', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $staffUser->id,
            'role' => RestaurantStaffAssignment::ROLE_WAITER,
        ]);
    }

    public function test_existing_user_can_have_independent_roles_per_branch(): void
    {
        $owner = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $owner->id, 'name' => 'Centro']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $owner->id, 'name' => 'Costa']);
        $staffUser = User::factory()->basic()->create([
            'email' => 'staff.roles@example.com',
        ]);

        $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurantA->id])
            ->post(route('restaurant.staff.store'), [
                'name' => $staffUser->name,
                'email' => $staffUser->email,
                'role' => RestaurantStaffAssignment::ROLE_WAITER,
            ])
            ->assertRedirect(route('restaurant.staff.index'));

        $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurantB->id])
            ->post(route('restaurant.staff.store'), [
                'name' => $staffUser->name,
                'email' => $staffUser->email,
                'role' => RestaurantStaffAssignment::ROLE_CASHIER,
            ])
            ->assertRedirect(route('restaurant.staff.index'));

        $this->assertDatabaseHas('restaurant_staff_assignments', [
            'restaurant_id' => $restaurantA->id,
            'user_id' => $staffUser->id,
            'role' => RestaurantStaffAssignment::ROLE_WAITER,
        ]);

        $this->assertDatabaseHas('restaurant_staff_assignments', [
            'restaurant_id' => $restaurantB->id,
            'user_id' => $staffUser->id,
            'role' => RestaurantStaffAssignment::ROLE_CASHIER,
        ]);
    }

    public function test_existing_user_from_different_owner_group_cannot_be_reused_as_staff(): void
    {
        $ownerA = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $ownerA->id, 'name' => 'Centro A']);
        $ownerB = User::factory()->complete()->create();
        $restaurantB = Restaurant::factory()->create(['user_id' => $ownerB->id, 'name' => 'Centro B']);
        $sharedEmailUser = User::factory()->basic()->create([
            'email' => 'shared.staff@example.com',
        ]);

        $this->assignStaff($restaurantA, $sharedEmailUser, RestaurantStaffAssignment::ROLE_WAITER);

        $response = $this->actingAs($ownerB)
            ->withSession(['active_restaurant_id' => $restaurantB->id])
            ->from(route('restaurant.staff.index'))
            ->post(route('restaurant.staff.store'), [
                'name' => $sharedEmailUser->name,
                'email' => $sharedEmailUser->email,
                'role' => RestaurantStaffAssignment::ROLE_CASHIER,
            ]);

        $response
            ->assertRedirect(route('restaurant.staff.index'))
            ->assertSessionHasErrors('email');

        $this->assertDatabaseMissing('restaurant_staff_assignments', [
            'restaurant_id' => $restaurantB->id,
            'user_id' => $sharedEmailUser->id,
            'role' => RestaurantStaffAssignment::ROLE_CASHIER,
        ]);
    }

    public function test_staff_page_hides_cross_branch_assignment_count_without_multi_branch_feature(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurant, $staffUser, RestaurantStaffAssignment::ROLE_WAITER);

        $response = $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurant->id])
            ->get(route('restaurant.staff.index'));

        $response->assertOk();
        $response->assertDontSee('Asignaciones totales en otras sucursales', false);
    }

    public function test_staff_page_shows_cross_branch_assignment_count_with_multi_branch_feature(): void
    {
        $owner = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $owner->id, 'name' => 'Centro']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $owner->id, 'name' => 'Costa']);
        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurantA, $staffUser, RestaurantStaffAssignment::ROLE_WAITER);
        $this->assignStaff($restaurantB, $staffUser, RestaurantStaffAssignment::ROLE_CASHIER);

        $response = $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurantA->id])
            ->get(route('restaurant.staff.index'));

        $response->assertOk();
        $response->assertSee('Asignaciones totales en otras sucursales: 1', false);
    }

    public function test_waiter_role_can_access_waiter_tools_but_not_owner_or_kitchen_or_cashier_sections(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurant, $staffUser, RestaurantStaffAssignment::ROLE_WAITER);

        $dashboard = $this->actingAs($staffUser)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('tables.index'), false);
        $dashboard->assertSee(route('waiter.panel'), false);
        $dashboard->assertDontSee(route('menu.index'), false);
        $dashboard->assertDontSee(route('restaurant.edit'), false);
        $dashboard->assertDontSee(route('orders.index'), false);
        $dashboard->assertDontSee(route('payments.index'), false);

        $this->actingAs($staffUser)->get(route('tables.index'))->assertOk();
        $this->actingAs($staffUser)->get(route('waiter.panel'))->assertOk();
        $this->actingAs($staffUser)->get(route('menu.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($staffUser)->get(route('orders.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($staffUser)->get(route('payments.index'))->assertRedirect(route('dashboard'));
    }

    public function test_cashier_role_can_access_payments_but_not_owner_or_waiter_or_kitchen_sections(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurant, $staffUser, RestaurantStaffAssignment::ROLE_CASHIER);

        $dashboard = $this->actingAs($staffUser)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('payments.index'), false);
        $dashboard->assertDontSee(route('restaurant.edit'), false);
        $dashboard->assertDontSee(route('menu.index'), false);
        $dashboard->assertDontSee(route('waiter.panel'), false);
        $dashboard->assertDontSee(route('orders.index'), false);

        $this->actingAs($staffUser)->get(route('payments.index'))->assertOk();
        $this->actingAs($staffUser)->get(route('orders.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($staffUser)->get(route('waiter.panel'))->assertRedirect(route('dashboard'));
    }

    public function test_kitchen_role_can_access_orders_but_not_owner_or_waiter_or_cashier_sections(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurant, $staffUser, RestaurantStaffAssignment::ROLE_KITCHEN);

        $dashboard = $this->actingAs($staffUser)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('kitchen.index'), false);
        $dashboard->assertDontSee(route('restaurant.edit'), false);
        $dashboard->assertDontSee(route('menu.index'), false);
        $dashboard->assertDontSee(route('waiter.panel'), false);
        $dashboard->assertDontSee(route('payments.index'), false);

        $this->actingAs($staffUser)->get(route('kitchen.index'))->assertOk();
        $this->actingAs($staffUser)->get(route('orders.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($staffUser)->get(route('payments.index'))->assertRedirect(route('dashboard'));
        $this->actingAs($staffUser)->get(route('waiter.panel'))->assertRedirect(route('dashboard'));
    }

    public function test_manager_role_can_access_branch_admin_sections_but_not_owner_only_staff_management(): void
    {
        $owner = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id, 'slug' => 'manager-role-demo']);
        $managerUser = User::factory()->basic()->create();
        $this->assignStaff($restaurant, $managerUser, RestaurantStaffAssignment::ROLE_MANAGER);

        $dashboard = $this->actingAs($managerUser)->get(route('dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee(route('restaurant.edit'), false);
        $dashboard->assertSee(route('menu.index'), false);
        $dashboard->assertSee(route('orders.index'), false);
        $dashboard->assertSee(route('payments.index'), false);
        $dashboard->assertSee(route('reports.index'), false);
        $dashboard->assertDontSee(route('restaurant.staff.index'), false);

        $this->actingAs($managerUser)->get(route('restaurant.edit'))->assertOk();
        $this->actingAs($managerUser)->get(route('menu.index'))->assertOk();
        $this->actingAs($managerUser)->get(route('orders.index'))->assertOk();
        $this->actingAs($managerUser)->get(route('payments.index'))->assertOk();
        $this->actingAs($managerUser)->get(route('reports.index'))->assertOk();
        $this->actingAs($managerUser)->get(route('restaurant.staff.index'))->assertRedirect(route('dashboard'));
    }

    public function test_staff_can_switch_only_between_assigned_branches(): void
    {
        $owner = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $owner->id, 'slug' => 'sede-a']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $owner->id, 'slug' => 'sede-b']);
        $outsiderOwner = User::factory()->complete()->create();
        $outsiderRestaurant = Restaurant::factory()->create(['user_id' => $outsiderOwner->id, 'slug' => 'sede-ajena']);

        $staffUser = User::factory()->basic()->create();
        $this->assignStaff($restaurantA, $staffUser, RestaurantStaffAssignment::ROLE_WAITER);
        $this->assignStaff($restaurantB, $staffUser, RestaurantStaffAssignment::ROLE_CASHIER);

        $response = $this->actingAs($staffUser)->post(route('restaurants.switch', $restaurantB));

        $response
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('active_restaurant_id', $restaurantB->id);

        $this->actingAs($staffUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('/m/sede-b', false)
            ->assertDontSee('/m/sede-a', false);

        $this->actingAs($staffUser)
            ->post(route('restaurants.switch', $outsiderRestaurant))
            ->assertForbidden();
    }

    public function test_staff_role_breakdown_query_does_not_keep_id_ordering_when_grouped(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();

        $sql = $restaurant->staffAssignments()
            ->reorder('role')
            ->selectRaw('role, COUNT(*) as total')
            ->groupBy('role')
            ->toSql();

        $this->assertStringNotContainsString('"id" asc', $sql);
    }

    public function test_restaurant_cannot_have_more_than_one_manager_assigned(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $firstManager = User::factory()->basic()->create(['email' => 'manager.one@example.com']);
        $secondManager = User::factory()->basic()->create(['email' => 'manager.two@example.com']);

        $this->assignStaff($restaurant, $firstManager, RestaurantStaffAssignment::ROLE_MANAGER);

        $response = $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurant->id])
            ->from(route('restaurant.staff.index'))
            ->post(route('restaurant.staff.store'), [
                'name' => $secondManager->name,
                'email' => $secondManager->email,
                'role' => RestaurantStaffAssignment::ROLE_MANAGER,
            ]);

        $response
            ->assertRedirect(route('restaurant.staff.index'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('restaurant_staff_assignments', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $firstManager->id,
            'role' => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);

        $this->assertDatabaseMissing('restaurant_staff_assignments', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $secondManager->id,
            'role' => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
    }

    public function test_owner_can_replace_current_manager_from_direct_replace_flow(): void
    {
        [$owner, $restaurant] = $this->basicRestaurantContext();
        $firstManager = User::factory()->basic()->create(['email' => 'manager.old@example.com']);
        $secondManager = User::factory()->basic()->create(['email' => 'manager.new@example.com']);

        $this->assignStaff($restaurant, $firstManager, RestaurantStaffAssignment::ROLE_MANAGER);

        $response = $this->actingAs($owner)
            ->withSession(['active_restaurant_id' => $restaurant->id])
            ->post(route('restaurant.staff.store'), [
                'name' => $secondManager->name,
                'email' => $secondManager->email,
                'role' => RestaurantStaffAssignment::ROLE_MANAGER,
                'replace_current_manager' => '1',
            ]);

        $response
            ->assertRedirect(route('restaurant.staff.index'))
            ->assertSessionHas('success', 'Gerente de la sucursal reemplazado correctamente.');

        $this->assertDatabaseMissing('restaurant_staff_assignments', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $firstManager->id,
            'role' => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);

        $this->assertDatabaseHas('restaurant_staff_assignments', [
            'restaurant_id' => $restaurant->id,
            'user_id' => $secondManager->id,
            'role' => RestaurantStaffAssignment::ROLE_MANAGER,
        ]);
    }

    private function basicRestaurantContext(): array
    {
        $owner = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id, 'slug' => 'staff-role-demo']);

        return [$owner, $restaurant];
    }

    private function assignStaff(Restaurant $restaurant, User $staffUser, string $role): void
    {
        RestaurantStaffAssignment::create([
            'restaurant_id' => $restaurant->id,
            'user_id' => $staffUser->id,
            'role' => $role,
        ]);
    }
}