<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class MenuCategoryProductsPanel extends Component
{
    use WithFileUploads;

    public Category $category;
    public $products;
    public string $newProductName = '';
    public string $newProductDescription = '';
    public string $newProductPrice = '';
    public bool $newProductIsAvailable = true;
    public bool $newProductTracksStock = false;
    public ?int $newProductStockQuantity = null;
    public $newProductImage;
    public ?int $editingProductId = null;
    public string $editingProductName = '';
    public string $editingProductDescription = '';
    public string $editingProductPrice = '';
    public bool $editingProductIsAvailable = true;
    public bool $editingProductTracksStock = false;
    public ?int $editingProductStockQuantity = null;
    public $editingProductImage;

    public function mount(int $categoryId): void
    {
        $this->category = Category::query()
            ->whereKey($categoryId)
            ->where('restaurant_id', Auth::user()->restaurant?->id)
            ->firstOrFail();

        $this->loadProducts();
    }

    public function startCreatingProduct(): void
    {
        $this->resetErrorBag();
        $this->newProductName = '';
        $this->newProductDescription = '';
        $this->newProductPrice = '';
        $this->newProductIsAvailable = true;
        $this->newProductTracksStock = false;
        $this->newProductStockQuantity = null;
        $this->newProductImage = null;
        $this->dispatch('menu-open-new-product-modal');
    }

    public function storeProduct(): void
    {
        $this->ensureActiveCategoryContext();

        $validated = $this->validateProductPayload('new');

        $data = $this->extractProductData($validated, 'new');
        $data['category_id'] = $this->category->id;

        if ($this->newProductImage) {
            $data['image_path'] = $this->newProductImage->store('products', 'public');
        }

        Product::create($data);

        $this->startCreatingProduct();
        $this->loadProducts();
        $this->dispatch('menu-close-new-product-modal');
        $this->dispatch('notify', type: 'success', message: 'Producto agregado exitosamente.');
    }

    public function startEditingProduct(int $productId): void
    {
        $product = $this->categoryProduct($productId);

        if (! $product) {
            abort(404);
        }

        $this->resetErrorBag();
        $this->editingProductId = $product->id;
        $this->editingProductName = $product->name;
        $this->editingProductDescription = $product->description ?? '';
        $this->editingProductPrice = (string) $product->price;
        $this->editingProductIsAvailable = (bool) $product->is_available;
        $this->editingProductTracksStock = (bool) $product->tracks_stock;
        $this->editingProductStockQuantity = $product->tracks_stock ? (int) $product->stock_quantity : null;
        $this->editingProductImage = null;
        $this->dispatch('menu-open-edit-product-modal');
    }

    public function updateProduct(): void
    {
        if (! $this->editingProductId) {
            return;
        }

        $validated = $this->validateProductPayload('editing');
        $product = $this->categoryProduct($this->editingProductId);

        if (! $product) {
            abort(404);
        }

        $data = $this->extractProductData($validated, 'editing');

        if ($this->editingProductImage) {
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }

            $data['image_path'] = $this->editingProductImage->store('products', 'public');
        }

        $product->update($data);

        $this->editingProductId = null;
        $this->editingProductName = '';
        $this->editingProductDescription = '';
        $this->editingProductPrice = '';
        $this->editingProductIsAvailable = true;
        $this->editingProductTracksStock = false;
        $this->editingProductStockQuantity = null;
        $this->editingProductImage = null;
        $this->loadProducts();
        $this->dispatch('menu-close-edit-product-modal');
        $this->dispatch('notify', type: 'success', message: 'Producto actualizado.');
    }

    public function toggleAvailability(int $productId): void
    {
        $product = $this->categoryProduct($productId);

        if (! $product) {
            abort(404);
        }

        $product->update([
            'is_available' => ! $product->is_available,
        ]);

        $this->loadProducts();
        $this->dispatch('notify', type: 'success', message: 'Disponibilidad actualizada.');
    }

    public function deleteProduct(int $productId): void
    {
        $product = $this->categoryProduct($productId);

        if (! $product) {
            abort(404);
        }

        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $product->delete();

        $this->loadProducts();
        $this->dispatch('notify', type: 'success', message: 'Producto eliminado.');
    }

    protected function loadProducts(): void
    {
        $this->ensureActiveCategoryContext();

        $this->products = $this->category->products()->get();
    }

    protected function categoryProduct(int $productId): ?Product
    {
        $this->ensureActiveCategoryContext();

        return Product::query()
            ->whereKey($productId)
            ->where('category_id', $this->category->id)
            ->first();
    }

    private function ensureActiveCategoryContext(): Category
    {
        $activeRestaurantId = Auth::user()?->restaurant?->id;

        abort_if(! $activeRestaurantId, 404);

        $category = Category::query()
            ->whereKey($this->category->id)
            ->where('restaurant_id', $activeRestaurantId)
            ->first();

        abort_if(! $category, 404);

        $this->category = $category;

        return $this->category;
    }

    protected function validateProductPayload(string $prefix): array
    {
        return $this->validate([
            $prefix.'ProductName' => ['required', 'string', 'max:255'],
            $prefix.'ProductDescription' => ['nullable', 'string'],
            $prefix.'ProductPrice' => ['required', 'numeric', 'min:0'],
            $prefix.'ProductIsAvailable' => ['boolean'],
            $prefix.'ProductTracksStock' => ['boolean'],
            $prefix.'ProductStockQuantity' => [
                'nullable',
                'integer',
                'min:0',
                Rule::requiredIf((bool) $this->{$prefix.'ProductTracksStock'}),
            ],
            $prefix.'ProductImage' => ['nullable', 'image', 'max:2048'],
        ]);
    }

    protected function extractProductData(array $validated, string $prefix): array
    {
        $tracksStock = (bool) ($validated[$prefix.'ProductTracksStock'] ?? false);

        return [
            'name' => $validated[$prefix.'ProductName'],
            'description' => $validated[$prefix.'ProductDescription'] ?: null,
            'price' => $validated[$prefix.'ProductPrice'],
            'is_available' => (bool) ($validated[$prefix.'ProductIsAvailable'] ?? false),
            'tracks_stock' => $tracksStock,
            'stock_quantity' => $tracksStock ? (int) $validated[$prefix.'ProductStockQuantity'] : null,
        ];
    }

    public function render()
    {
        return view('livewire.menu-category-products-panel');
    }
}