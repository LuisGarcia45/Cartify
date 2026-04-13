<?php

namespace App\Livewire;

use App\Events\RestaurantTablesUpdated;
use App\Models\Table;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TablesPanel extends Component
{
    public ?int $activeRestaurantId = null;
    public $tables;

    public function mount(): void
    {
        $this->syncRestaurantContext(true);
    }

    public function refreshTables(): void
    {
        $this->syncRestaurantContext(true);
    }

    public function deleteTable(int $tableId): void
    {
        $this->syncRestaurantContext();

        $table = Table::query()
            ->whereKey($tableId)
            ->where('restaurant_id', Auth::user()?->restaurant?->id)
            ->with('currentOrder')
            ->first();

        if (! $table) {
            abort(404);
        }

        if ($table->currentOrder) {
            $this->dispatch('notify', type: 'error', message: 'No se puede eliminar una mesa con órdenes activas.');

            return;
        }

        $restaurantId = (int) $table->restaurant_id;
        $deletedTableId = (int) $table->id;
        $table->delete();

        event(new RestaurantTablesUpdated($restaurantId, $deletedTableId, 'deleted'));

        $this->loadTables();
        $this->dispatch('notify', type: 'success', message: 'Mesa eliminada exitosamente.');
    }

    protected function loadTables(): void
    {
        $restaurant = Auth::user()?->restaurant;

        $this->tables = $restaurant
            ? $restaurant->tables()
                ->with('currentOrder')
                ->orderBy('number')
                ->get()
            : collect();
    }

    private function syncRestaurantContext(bool $force = false): void
    {
        $restaurantId = Auth::user()?->restaurant?->id;

        if (! $force && $this->activeRestaurantId === $restaurantId) {
            return;
        }

        $this->activeRestaurantId = $restaurantId;
        $this->loadTables();
    }

    public function render()
    {
        $this->syncRestaurantContext();

        return view('livewire.tables-panel');
    }
}