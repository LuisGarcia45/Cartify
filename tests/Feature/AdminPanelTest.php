<?php

namespace Tests\Feature;

use App\Livewire\AdminRestaurantsPanel;
use App\Livewire\AdminUsersPanel;
use App\Models\Restaurant;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_redirected_from_dashboard_to_admin_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get('/dashboard')
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_restaurant_owner_cannot_access_admin_routes(): void
    {
        $user = User::factory()->create();
        Restaurant::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_admin_can_create_restaurant_and_owner(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.restaurants.store'), [
            'owner_name' => 'Laura Perez',
            'owner_email' => 'laura@example.com',
            'owner_password' => 'password',
            'owner_password_confirmation' => 'password',
            'owner_access_level' => User::ACCESS_LEVEL_COMPLETE,
            'restaurant_name' => 'Bistro Central',
            'restaurant_slug' => 'bistro-central',
            'whatsapp_number' => '+34 600 222 333',
        ]);

        $response->assertRedirect(route('admin.restaurants.index'));

        $this->assertDatabaseHas('users', [
            'email' => 'laura@example.com',
            'access_level' => User::ACCESS_LEVEL_COMPLETE,
            'is_admin' => false,
        ]);

        $this->assertDatabaseHas('restaurants', [
            'name' => 'Bistro Central',
            'slug' => 'bistro-central',
            'whatsapp_number' => '+34 600 222 333',
        ]);
    }

    public function test_admin_can_create_restaurant_and_owner_without_custom_slug(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('admin.restaurants.store'), [
            'owner_name' => 'Mario Lopez',
            'owner_email' => 'mario@example.com',
            'owner_password' => 'password',
            'owner_password_confirmation' => 'password',
            'owner_access_level' => User::ACCESS_LEVEL_PROFESSIONAL,
            'restaurant_name' => 'Casa Norte',
            'restaurant_slug' => '',
            'whatsapp_number' => '+34 600 444 555',
        ]);

        $response->assertRedirect(route('admin.restaurants.index'));

        $owner = User::query()->where('email', 'mario@example.com')->firstOrFail();

        $this->assertDatabaseHas('restaurants', [
            'user_id' => $owner->id,
            'name' => 'Casa Norte',
            'slug' => 'casa-norte-'.$owner->id,
            'whatsapp_number' => '+34 600 444 555',
        ]);
    }

    public function test_admin_can_delete_restaurant_and_its_owner(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.restaurants.destroy', $restaurant));

        $response->assertRedirect(route('admin.restaurants.index'));

        $this->assertDatabaseMissing('restaurants', ['id' => $restaurant->id]);
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
    }

    public function test_admin_deleting_one_restaurant_keeps_owner_when_owner_has_more_restaurants(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $owner->id]);
        $otherRestaurant = Restaurant::factory()->create(['user_id' => $owner->id]);

        $response = $this->actingAs($admin)
            ->delete(route('admin.restaurants.destroy', $restaurant));

        $response->assertRedirect(route('admin.restaurants.index'));

        $this->assertDatabaseMissing('restaurants', ['id' => $restaurant->id]);
        $this->assertDatabaseHas('restaurants', ['id' => $otherRestaurant->id]);
        $this->assertDatabaseHas('users', ['id' => $owner->id]);
    }

    public function test_registered_admin_does_not_receive_restaurant_automatically(): void
    {
        $admin = User::factory()->admin()->create();

        Event::dispatch(new Registered($admin));

        $this->assertDatabaseMissing('restaurants', ['user_id' => $admin->id]);
    }

    public function test_admin_can_change_user_access_level(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($admin)->patch(route('admin.users.access-level', $user), [
            'access_level' => User::ACCESS_LEVEL_BASIC,
        ]);

        $response->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'access_level' => User::ACCESS_LEVEL_BASIC,
            'is_admin' => false,
        ]);
    }

    public function test_admin_restaurants_page_renders_livewire_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.restaurants.index'))
            ->assertOk()
            ->assertSeeLivewire('admin-restaurants-panel');
    }

    public function test_admin_restaurants_panel_creates_restaurant_without_reload(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(AdminRestaurantsPanel::class)
            ->set('ownerName', 'Laura Perez')
            ->set('ownerEmail', 'laura@example.com')
            ->set('ownerPassword', 'password')
            ->set('ownerPasswordConfirmation', 'password')
            ->set('ownerAccessLevel', User::ACCESS_LEVEL_COMPLETE)
            ->set('restaurantName', 'Bistro Central')
            ->set('restaurantSlug', 'bistro-central')
            ->set('whatsappNumber', '+34 600 222 333')
            ->call('createRestaurant')
            ->assertSee('Bistro Central');

        $this->assertDatabaseHas('users', [
            'email' => 'laura@example.com',
            'access_level' => User::ACCESS_LEVEL_COMPLETE,
            'is_admin' => false,
        ]);

        $this->assertDatabaseHas('restaurants', [
            'name' => 'Bistro Central',
            'slug' => 'bistro-central',
            'whatsapp_number' => '+34 600 222 333',
        ]);
    }

    public function test_admin_restaurants_panel_creates_restaurant_without_custom_slug(): void
    {
        $admin = User::factory()->admin()->create();

        Livewire::actingAs($admin)
            ->test(AdminRestaurantsPanel::class)
            ->set('ownerName', 'Mario Lopez')
            ->set('ownerEmail', 'mario-panel@example.com')
            ->set('ownerPassword', 'password')
            ->set('ownerPasswordConfirmation', 'password')
            ->set('ownerAccessLevel', User::ACCESS_LEVEL_PROFESSIONAL)
            ->set('restaurantName', 'Casa Norte Panel')
            ->set('restaurantSlug', '')
            ->set('whatsappNumber', '+34 600 888 999')
            ->call('createRestaurant')
            ->assertHasNoErrors()
            ->assertSee('Casa Norte Panel');

        $owner = User::query()->where('email', 'mario-panel@example.com')->firstOrFail();

        $this->assertDatabaseHas('restaurants', [
            'user_id' => $owner->id,
            'name' => 'Casa Norte Panel',
            'slug' => 'casa-norte-panel-'.$owner->id,
            'whatsapp_number' => '+34 600 888 999',
        ]);
    }

    public function test_admin_restaurants_panel_deletes_restaurant_without_reload(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $restaurant = Restaurant::factory()->create([
            'user_id' => $owner->id,
            'name' => 'Panel Delete',
        ]);

        Livewire::actingAs($admin)
            ->test(AdminRestaurantsPanel::class)
            ->call('deleteRestaurant', $restaurant->id)
            ->assertDontSee('Panel Delete');

        $this->assertDatabaseMissing('restaurants', ['id' => $restaurant->id]);
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
    }

    public function test_admin_users_page_renders_livewire_panel(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSeeLivewire('admin-users-panel');
    }

    public function test_admin_users_panel_updates_access_level_without_reload(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(AdminUsersPanel::class)
            ->set('selectedAccessLevels.'.$user->id, User::ACCESS_LEVEL_BASIC)
            ->call('updateAccessLevel', $user->id)
            ->assertSee($user->name);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'access_level' => User::ACCESS_LEVEL_BASIC,
            'is_admin' => false,
        ]);
    }

    public function test_admin_users_panel_deletes_user_without_reload(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create();

        Livewire::actingAs($admin)
            ->test(AdminUsersPanel::class)
            ->call('deleteUser', $user->id)
            ->assertDontSee($user->name);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}