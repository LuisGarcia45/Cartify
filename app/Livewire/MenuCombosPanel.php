<?php

namespace App\Livewire;

use App\Models\Combo;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class MenuCombosPanel extends Component
{
    use WithFileUploads;

    public Restaurant $restaurant;
    public $combos;
    public $products;
    public string $newComboName = '';
    public string $newComboDescription = '';
    public string $newComboPrice = '';
    public bool $newComboIsAvailable = true;
    public array $newComboItems = [];
    public $newComboImage;
    public ?int $editingComboId = null;
    public string $editingComboName = '';
    public string $editingComboDescription = '';
    public string $editingComboPrice = '';
    public bool $editingComboIsAvailable = true;
    public array $editingComboItems = [];
    public $editingComboImage;

    public function mount(int $restaurantId): void
    {
        $this->restaurant = Restaurant::query()
            ->whereKey($restaurantId)
            ->where('id', Auth::user()->restaurant?->id)
            ->firstOrFail();

        $this->products = $this->restaurant->products()
            ->select(['products.id', 'products.name'])
            ->orderBy('products.name')
            ->get();

        $this->loadCombos();
        $this->resetNewComboForm();
    }

    public function startCreatingCombo(): void
    {
        $this->resetErrorBag();
        $this->resetNewComboForm();
        $this->dispatch('menu-open-new-combo-modal');
    }

    public function addNewComboItem(): void
    {
        $this->newComboItems[] = ['product_id' => '', 'quantity' => 1];
    }

    public function removeNewComboItem(int $index): void
    {
        unset($this->newComboItems[$index]);
        $this->newComboItems = array_values($this->newComboItems);
    }

    public function storeCombo(): void
    {
        $this->ensureActiveRestaurantContext();

        $validated = $this->validateComboPayload('new');

        $imagePath = $this->newComboImage ? $this->newComboImage->store('combos', 'public') : null;

        DB::transaction(function () use ($validated, $imagePath): void {
            $restaurant = Restaurant::query()
                ->whereKey($this->restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            $combo = Combo::create([
                'restaurant_id' => $restaurant->id,
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price' => $validated['price'],
                'image_path' => $imagePath,
                'is_available' => $validated['is_available'],
            ]);

            foreach ($validated['items'] as $index => $item) {
                $combo->comboItems()->create([
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'sort_order' => $index + 1,
                ]);
            }
        });

        $this->loadCombos();
        $this->resetNewComboForm();
        $this->dispatch('menu-close-new-combo-modal');
        $this->dispatch('notify', type: 'success', message: 'Combo creado correctamente.');
    }

    public function startEditingCombo(int $comboId): void
    {
        $this->ensureActiveRestaurantContext();

        $combo = $this->restaurant->combos()
            ->with('comboItems')
            ->whereKey($comboId)
            ->firstOrFail();

        $this->resetErrorBag();
        $this->editingComboId = $combo->id;
        $this->editingComboName = $combo->name;
        $this->editingComboDescription = $combo->description ?? '';
        $this->editingComboPrice = number_format((float) $combo->price, 2, '.', '');
        $this->editingComboIsAvailable = (bool) $combo->is_available;
        $this->editingComboImage = null;
        $this->editingComboItems = $combo->comboItems
            ->map(fn ($item) => [
                'product_id' => (string) $item->product_id,
                'quantity' => (int) $item->quantity,
            ])
            ->values()
            ->all();

        if ($this->editingComboItems === []) {
            $this->editingComboItems[] = ['product_id' => '', 'quantity' => 1];
        }

        $this->dispatch('menu-open-edit-combo-modal');
    }

    public function addEditingComboItem(): void
    {
        $this->editingComboItems[] = ['product_id' => '', 'quantity' => 1];
    }

    public function removeEditingComboItem(int $index): void
    {
        unset($this->editingComboItems[$index]);
        $this->editingComboItems = array_values($this->editingComboItems);
    }

    public function updateCombo(): void
    {
        if (! $this->editingComboId) {
            return;
        }

        $this->ensureActiveRestaurantContext();

        $validated = $this->validateComboPayload('editing');
        $combo = $this->restaurant->combos()->whereKey($this->editingComboId)->firstOrFail();

        $payload = [
            'name' => $validated['name'],
            'description' => $validated['description'],
            'price' => $validated['price'],
            'is_available' => $validated['is_available'],
        ];

        if ($this->editingComboImage) {
            if ($combo->image_path) {
                Storage::disk('public')->delete($combo->image_path);
            }

            $payload['image_path'] = $this->editingComboImage->store('combos', 'public');
        }

        $combo->update($payload);

        $combo->comboItems()->delete();

        foreach ($validated['items'] as $index => $item) {
            $combo->comboItems()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'sort_order' => $index + 1,
            ]);
        }

        $this->loadCombos();
        $this->resetEditingComboForm();
        $this->dispatch('menu-close-edit-combo-modal');
        $this->dispatch('notify', type: 'success', message: 'Combo actualizado.');
    }

    public function deleteCombo(int $comboId): void
    {
        $this->ensureActiveRestaurantContext();

        $combo = $this->restaurant->combos()->whereKey($comboId)->firstOrFail();

        if ($combo->image_path) {
            Storage::disk('public')->delete($combo->image_path);
        }

        $combo->delete();

        $this->loadCombos();
        $this->dispatch('notify', type: 'success', message: 'Combo eliminado.');
    }

    public function toggleAvailability(int $comboId): void
    {
        $this->ensureActiveRestaurantContext();

        $combo = $this->restaurant->combos()->whereKey($comboId)->firstOrFail();
        $combo->update(['is_available' => ! $combo->is_available]);

        $this->loadCombos();
        $this->dispatch('notify', type: 'success', message: 'Disponibilidad del combo actualizada.');
    }

    public function render()
    {
        return view('livewire.menu-combos-panel');
    }

    private function loadCombos(): void
    {
        $this->ensureActiveRestaurantContext();

        $this->combos = $this->restaurant->combos()
            ->with(['comboItems.product.category'])
            ->get();
    }

    private function ensureActiveRestaurantContext(): Restaurant
    {
        $activeRestaurantId = Auth::user()?->restaurant?->id;

        abort_if(! $activeRestaurantId || (int) $activeRestaurantId !== (int) $this->restaurant->id, 404);

        $restaurant = Restaurant::query()->whereKey($this->restaurant->id)->first();

        abort_if(! $restaurant, 404);

        $this->restaurant = $restaurant;

        $this->products = $this->restaurant->products()
            ->select(['products.id', 'products.name'])
            ->orderBy('products.name')
            ->get();

        return $this->restaurant;
    }

    private function resetNewComboForm(): void
    {
        $this->newComboName = '';
        $this->newComboDescription = '';
        $this->newComboPrice = '';
        $this->newComboIsAvailable = true;
        $this->newComboItems = [['product_id' => '', 'quantity' => 1]];
        $this->newComboImage = null;
    }

    private function resetEditingComboForm(): void
    {
        $this->editingComboId = null;
        $this->editingComboName = '';
        $this->editingComboDescription = '';
        $this->editingComboPrice = '';
        $this->editingComboIsAvailable = true;
        $this->editingComboItems = [];
        $this->editingComboImage = null;
    }

    private function validateComboPayload(string $prefix): array
    {
        $validated = $this->validate([
            $prefix.'ComboName' => ['required', 'string', 'max:255'],
            $prefix.'ComboDescription' => ['nullable', 'string', 'max:1000'],
            $prefix.'ComboPrice' => ['required', 'numeric', 'min:0.01'],
            $prefix.'ComboIsAvailable' => ['boolean'],
            $prefix.'ComboItems' => ['required', 'array', 'min:1'],
            $prefix.'ComboItems.*.product_id' => [
                'required',
                'distinct',
                Rule::exists('products', 'id')->where(function ($query) {
                    $query->whereIn('category_id', $this->restaurant->categories()->select('id'));
                }),
            ],
            $prefix.'ComboItems.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
            $prefix.'ComboImage' => ['nullable', 'image', 'max:2048'],
        ]);
                    $this->restaurant = Restaurant::query()->whereKey($this->restaurant->id)->first();

                    abort_if(! $this->restaurant, 404);
        $items = collect($validated[$prefix.'ComboItems'])
            ->map(fn (array $item) => [
                'product_id' => (int) $item['product_id'],
                'quantity' => (int) $item['quantity'],
            ])
            ->values()
            ->all();

        return [
            'name' => $validated[$prefix.'ComboName'],
            'description' => filled($validated[$prefix.'ComboDescription'] ?? null) ? $validated[$prefix.'ComboDescription'] : null,
            'price' => (float) $validated[$prefix.'ComboPrice'],
            'is_available' => (bool) $validated[$prefix.'ComboIsAvailable'],
            'items' => $items,
        ];
    }
}