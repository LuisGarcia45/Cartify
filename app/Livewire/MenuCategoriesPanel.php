<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class MenuCategoriesPanel extends Component
{
    public Restaurant $restaurant;
    public $categories;
    public string $newCategoryName = '';
    public string $newCategoryIcon = '';
    public string $newCategoryAccentColor = '#0f766e';
    public ?int $editingCategoryId = null;
    public string $editingCategoryName = '';
    public string $editingCategoryIcon = '';
    public string $editingCategoryAccentColor = '#0f766e';

    public function mount(int $restaurantId): void
    {
        $this->restaurant = Restaurant::query()
            ->whereKey($restaurantId)
            ->where('id', Auth::user()->restaurant?->id)
            ->firstOrFail();

        $this->loadCategories();
    }

    public function startCreatingCategory(): void
    {
        $this->resetErrorBag();
        $this->newCategoryName = '';
        $this->newCategoryIcon = '';
        $this->newCategoryAccentColor = '#0f766e';
        $this->dispatch('menu-open-new-category-modal');
    }

    public function storeCategory(): void
    {
        $this->ensureActiveRestaurantContext();

        $validated = $this->validate([
            'newCategoryName' => ['required', 'string', 'max:255'],
            'newCategoryIcon' => ['nullable', 'string', 'max:80'],
            'newCategoryAccentColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        DB::transaction(function () use ($validated): void {
            $restaurant = Restaurant::query()
                ->whereKey($this->restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            Category::create([
                'restaurant_id' => $restaurant->id,
                'name' => $validated['newCategoryName'],
                'icon' => $validated['newCategoryIcon'] !== '' ? Category::normalizeIcon($validated['newCategoryIcon']) : null,
                'accent_color' => $validated['newCategoryAccentColor'] !== '' ? strtolower($validated['newCategoryAccentColor']) : null,
            ]);
        });

        $this->newCategoryName = '';
        $this->newCategoryIcon = '';
        $this->newCategoryAccentColor = '#0f766e';
        $this->loadCategories();
        $this->dispatch('menu-close-new-category-modal');
        $this->dispatch('notify', type: 'success', message: 'Categoría creada exitosamente.');
    }

    public function startEditingCategory(int $categoryId): void
    {
        $this->ensureActiveRestaurantContext();

        $category = Category::query()
            ->whereKey($categoryId)
            ->where('restaurant_id', $this->restaurant->id)
            ->firstOrFail();

        $this->resetErrorBag();
        $this->editingCategoryId = $category->id;
        $this->editingCategoryName = $category->name;
        $this->editingCategoryIcon = $category->resolved_icon ?? '';
        $this->editingCategoryAccentColor = $category->accent_color ?? '#0f766e';
        $this->dispatch('menu-open-edit-category-modal');
    }

    public function updateCategory(): void
    {
        if (! $this->editingCategoryId) {
            return;
        }

        $this->ensureActiveRestaurantContext();

        $validated = $this->validate([
            'editingCategoryName' => ['required', 'string', 'max:255'],
            'editingCategoryIcon' => ['nullable', 'string', 'max:80'],
            'editingCategoryAccentColor' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $category = Category::query()
            ->whereKey($this->editingCategoryId)
            ->where('restaurant_id', $this->restaurant->id)
            ->firstOrFail();

        $category->update([
            'name' => $validated['editingCategoryName'],
            'icon' => $validated['editingCategoryIcon'] !== '' ? Category::normalizeIcon($validated['editingCategoryIcon']) : null,
            'accent_color' => $validated['editingCategoryAccentColor'] !== '' ? strtolower($validated['editingCategoryAccentColor']) : null,
        ]);

        $this->editingCategoryId = null;
        $this->editingCategoryName = '';
        $this->editingCategoryIcon = '';
        $this->editingCategoryAccentColor = '#0f766e';
        $this->loadCategories();
        $this->dispatch('menu-close-edit-category-modal');
        $this->dispatch('notify', type: 'success', message: 'Categoría actualizada.');
    }

    public function deleteCategory(int $categoryId): void
    {
        $this->ensureActiveRestaurantContext();

        $category = Category::query()
            ->whereKey($categoryId)
            ->where('restaurant_id', $this->restaurant->id)
            ->withCount('products')
            ->first();

        if (! $category) {
            abort(404);
        }

        if ($category->products_count > 0) {
            $this->dispatch('notify', type: 'error', message: 'No puedes eliminar una categoría con productos.');

            return;
        }

        $category->delete();
        $this->loadCategories();
        $this->dispatch('notify', type: 'success', message: 'Categoría eliminada.');
    }

    protected function loadCategories(): void
    {
        $this->ensureActiveRestaurantContext();

        $this->categories = $this->restaurant->categories()
            ->withCount('products')
            ->get();
    }

    private function ensureActiveRestaurantContext(): Restaurant
    {
        $activeRestaurantId = Auth::user()?->restaurant?->id;

        abort_if(! $activeRestaurantId || (int) $activeRestaurantId !== (int) $this->restaurant->id, 404);

        $restaurant = Restaurant::query()->whereKey($this->restaurant->id)->first();

        abort_if(! $restaurant, 404);

        $this->restaurant = $restaurant;

        return $this->restaurant;
    }

    public function render()
    {
        return view('livewire.menu-categories-panel', [
            'iconOptions' => Category::ICON_OPTIONS,
        ]);
    }
}