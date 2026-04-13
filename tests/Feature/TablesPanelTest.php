<?php

namespace Tests\Feature;

use ZipArchive;
use App\Livewire\TableForm;
use App\Livewire\TablesPanel;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\Table;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class TablesPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_index_renders_livewire_panel(): void
    {
        $user = User::factory()->basic()->create();
        Restaurant::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('tables.index'))
            ->assertOk()
            ->assertSeeLivewire('tables-panel');
    }

    public function test_tables_panel_refreshes_table_status_when_reloaded(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '3',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Livewire::actingAs($user)
            ->test(TablesPanel::class)
            ->tap(function () use ($table) {
                $table->update(['status' => 'reserved']);
            })
            ->call('refreshTables')
            ->assertSee('Reservada');
    }

    public function test_tables_panel_can_delete_table_without_full_page_reload(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '8',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Livewire::actingAs($user)
            ->test(TablesPanel::class)
            ->call('deleteTable', $table->id)
            ->assertSee('No hay mesas');

        $this->assertDatabaseMissing('tables', ['id' => $table->id]);
    }

    public function test_tables_panel_reloads_active_restaurant_tables_after_switching_branch(): void
    {
        $user = User::factory()->complete()->create();
        $restaurantA = Restaurant::factory()->create(['user_id' => $user->id, 'name' => 'Sucursal A']);
        $restaurantB = Restaurant::factory()->create(['user_id' => $user->id, 'name' => 'Sucursal B']);

        Table::create([
            'restaurant_id' => $restaurantA->id,
            'number' => 'A-1',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Table::create([
            'restaurant_id' => $restaurantB->id,
            'number' => 'B-1',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $this->actingAs($user)->withSession(['active_restaurant_id' => $restaurantA->id]);

        $component = Livewire::test(TablesPanel::class);
        $instance = $component->instance();

        session(['active_restaurant_id' => $restaurantB->id]);

        $instance->refreshTables();

        $this->assertSame(['B-1'], $instance->tables->pluck('number')->all());
    }

    public function test_tables_create_page_renders_livewire_form(): void
    {
        $user = User::factory()->basic()->create();
        Restaurant::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('tables.create'))
            ->assertOk()
            ->assertSeeLivewire('table-form');
    }

    public function test_tables_edit_page_renders_livewire_form(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '10',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $this->actingAs($user)
            ->get(route('tables.edit', $table))
            ->assertOk()
            ->assertSeeLivewire('table-form');
    }

    public function test_table_public_menu_url_uses_the_restaurant_slug_route_binding(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'mesa-publica-demo']);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '7',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $this->assertSame(
            route('menu.table', ['restaurant' => $restaurant->slug, 'qr' => $table->qr_code]),
            $table->fresh('restaurant')->publicMenuUrl()
        );
    }

    public function test_bulk_qr_download_generates_a_zip_for_all_tables(): void
    {
        $user = User::factory()->professional()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id, 'slug' => 'mesas-qr-demo']);

        Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '2',
            'status' => 'available',
            'capacity' => 4,
        ]);

        $response = $this->actingAs($user)->get(route('tables.qr.download-all'));

        if (! class_exists(ZipArchive::class)) {
            $response->assertRedirect();
            $response->assertSessionHasErrors('error');

            return;
        }

        $response->assertStatus(200);
        $response->assertHeader('content-disposition', 'attachment; filename=qr-mesas-'.$restaurant->slug.'.zip');

        /** @var BinaryFileResponse $baseResponse */
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

        $zipFile = $baseResponse->getFile()->getPathname();
        $zip = new ZipArchive();

        $this->assertFileExists($zipFile);
        $this->assertTrue($zip->open($zipFile) === true);
        $this->assertNotFalse($zip->locateName('mesa-1.png'));
        $this->assertNotFalse($zip->locateName('mesa-2.png'));

        $zip->close();

        @unlink($zipFile);
    }

    public function test_table_form_creates_table_without_classic_form_submission(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);

        Livewire::actingAs($user)
            ->test(TableForm::class)
            ->set('number', 'A-12')
            ->set('capacity', 6)
            ->call('save')
            ->assertRedirect(route('tables.index'));

        $this->assertDatabaseHas('tables', [
            'restaurant_id' => $restaurant->id,
            'number' => 'A-12',
            'capacity' => 6,
            'status' => 'available',
        ]);
    }

    public function test_table_form_updates_table_without_classic_form_submission(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '11',
            'status' => 'available',
            'capacity' => 4,
        ]);

        Livewire::actingAs($user)
            ->test(TableForm::class, ['table' => $table])
            ->set('number', '11 VIP')
            ->set('capacity', 8)
            ->set('status', 'reserved')
            ->call('save')
            ->assertRedirect(route('tables.index'));

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'number' => '11 VIP',
            'capacity' => 8,
            'status' => 'reserved',
        ]);
    }

    public function test_table_form_cannot_mark_table_with_active_orders_as_available(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '15',
            'status' => Table::STATUS_OCCUPIED,
            'capacity' => 4,
        ]);

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'pending',
            'total' => 0,
            'subtotal_before_discounts' => 0,
            'discount_total' => 0,
        ]);

        Livewire::actingAs($user)
            ->test(TableForm::class, ['table' => $table])
            ->set('status', Table::STATUS_AVAILABLE)
            ->call('save')
            ->assertHasErrors(['status']);

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'status' => Table::STATUS_OCCUPIED,
        ]);
    }

    public function test_classic_table_update_rejects_duplicate_number_within_restaurant(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $tableA = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '1',
            'status' => Table::STATUS_AVAILABLE,
            'capacity' => 4,
        ]);
        $tableB = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '2',
            'status' => Table::STATUS_AVAILABLE,
            'capacity' => 6,
        ]);

        $this->from(route('tables.edit', $tableB))
            ->actingAs($user)
            ->put(route('tables.update', $tableB), [
                'number' => $tableA->number,
                'capacity' => 6,
                'status' => Table::STATUS_AVAILABLE,
            ])
            ->assertSessionHasErrors('number');

        $this->assertDatabaseHas('tables', [
            'id' => $tableB->id,
            'number' => '2',
        ]);
    }

    public function test_classic_table_update_rejects_available_status_when_table_has_active_orders(): void
    {
        $user = User::factory()->basic()->create();
        $restaurant = Restaurant::factory()->create(['user_id' => $user->id]);
        $table = Table::create([
            'restaurant_id' => $restaurant->id,
            'number' => '20',
            'status' => Table::STATUS_OCCUPIED,
            'capacity' => 4,
        ]);

        Order::create([
            'restaurant_id' => $restaurant->id,
            'table_id' => $table->id,
            'status' => 'confirmed',
            'total' => 0,
            'subtotal_before_discounts' => 0,
            'discount_total' => 0,
        ]);

        $this->from(route('tables.edit', $table))
            ->actingAs($user)
            ->put(route('tables.update', $table), [
                'number' => '20',
                'capacity' => 4,
                'status' => Table::STATUS_AVAILABLE,
            ])
            ->assertRedirect(route('tables.edit', $table))
            ->assertSessionHasErrors('status');

        $this->assertDatabaseHas('tables', [
            'id' => $table->id,
            'status' => Table::STATUS_OCCUPIED,
        ]);
    }
}