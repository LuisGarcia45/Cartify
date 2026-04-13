<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage; 
use Illuminate\Validation\Rule;

class MenuController extends Controller
{
    /**
     * Mostrar el dashboard del menú
     */
    public function index()
    {
        $restaurant = Auth::user()->restaurant;
        
        if (!$restaurant) {
            return redirect()->route('dashboard')
                ->with('error', 'Primero debes configurar tu restaurante');
        }

        $menuMetrics = [
            'category_count' => $restaurant->categories()->count(),
            'product_count' => $restaurant->products()->count(),
            'available_product_count' => $restaurant->products()->where('is_available', true)->count(),
            'combo_count' => $restaurant->combos()->count(),
            'available_combo_count' => $restaurant->combos()->where('is_available', true)->count(),
            'promotion_count' => $restaurant->promotions()->count(),
        ];

        return view('menu.index', compact('restaurant', 'menuMetrics'));
    }

    /**
     * Guardar nueva categoría
     */
    public function storeCategory(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:80'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $restaurant = Auth::user()->restaurant;

        if (! $restaurant) {
            return redirect()->route('dashboard')
                ->with('error', 'Primero debes configurar tu restaurante');
        }

        DB::transaction(function () use ($restaurant, $validated): void {
            $lockedRestaurant = $restaurant->newQuery()
                ->whereKey($restaurant->id)
                ->lockForUpdate()
                ->firstOrFail();

            Category::create([
                'restaurant_id' => $lockedRestaurant->id,
                'name' => $validated['name'],
                'icon' => ($validated['icon'] ?? '') !== '' ? Category::normalizeIcon($validated['icon']) : null,
                'accent_color' => ($validated['accent_color'] ?? '') !== '' ? strtolower($validated['accent_color']) : null,
            ]);
        });

        return redirect()->route('menu.index')
            ->with('success', 'Categoría creada exitosamente');
    }

    /**
     * Actualizar categoría
     */
    public function updateCategory(Request $request, Category $category)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:80'],
            'accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $category->update([
            'name' => $validated['name'],
            'icon' => ($validated['icon'] ?? '') !== '' ? Category::normalizeIcon($validated['icon']) : null,
            'accent_color' => ($validated['accent_color'] ?? '') !== '' ? strtolower($validated['accent_color']) : null,
        ]);

        return redirect()->route('menu.index')
            ->with('success', 'Categoría actualizada');
    }

    /**
     * Eliminar categoría
     */
    public function destroyCategory(Category $category)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        // Verificar que no tenga productos
        if ($category->products()->count() > 0) {
            return redirect()->route('menu.index')
                ->with('error', 'No puedes eliminar una categoría con productos');
        }

        $category->delete();

        return redirect()->route('menu.index')
            ->with('success', 'Categoría eliminada');
    }

    /**
     * Mostrar productos de una categoría
     */
    public function showCategory(Category $category)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        return view('menu.category', compact('category'));
    }

    /**
     * Guardar nuevo producto
     */
    public function storeProduct(Request $request, Category $category)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        $validated = $this->validateProductPayload($request);

        $data = $this->extractProductData($validated);
        $data['category_id'] = $category->id;

        // Manejo de imagen
        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('products', 'public');
            $data['image_path'] = $path;
        }

        Product::create($data);

        return redirect()->route('menu.category', $category)
            ->with('success', 'Producto agregado exitosamente');
    }

    /**
     * Actualizar producto
     */
    public function updateProduct(Request $request, Product $product)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $product->category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        $validated = $this->validateProductPayload($request);

        $data = $this->extractProductData($validated, $product);

        // Manejo de nueva imagen
        if ($request->hasFile('image')) {
            // Eliminar imagen anterior si existe
            if ($product->image_path) {
                Storage::disk('public')->delete($product->image_path);
            }
            
            $path = $request->file('image')->store('products', 'public');
            $data['image_path'] = $path;
        }

        $product->update($data);

        return redirect()->route('menu.category', $product->category)
            ->with('success', 'Producto actualizado');
    }

    /**
     * Eliminar producto
     */
    public function destroyProduct(Product $product)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $product->category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        // Eliminar imagen si existe
        if ($product->image_path) {
            Storage::disk('public')->delete($product->image_path);
        }

        $categoryId = $product->category_id;
        $product->delete();

        return redirect()->route('menu.category', $categoryId)
            ->with('success', 'Producto eliminado');
    }

    /**
     * Alternar disponibilidad de producto
     */
    public function toggleAvailability(Product $product)
    {
        $restaurant = Auth::user()->restaurant;
        if (! $restaurant || $product->category->restaurant_id !== $restaurant->id) {
            abort(403);
        }

        $product->update([
            'is_available' => !$product->is_available,
        ]);

        return back()->with('success', 'Disponibilidad actualizada');
    }

    private function validateProductPayload(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|image|max:2048',
            'is_available' => 'nullable|boolean',
            'tracks_stock' => 'nullable|boolean',
            'stock_quantity' => [
                'nullable',
                'integer',
                'min:0',
                Rule::requiredIf($request->boolean('tracks_stock')),
            ],
        ]);
    }

    private function extractProductData(array $validated, ?Product $product = null): array
    {
        $isAvailable = array_key_exists('is_available', $validated)
            ? filter_var($validated['is_available'], FILTER_VALIDATE_BOOLEAN)
            : ($product?->is_available ?? true);

        $tracksStock = array_key_exists('tracks_stock', $validated)
            ? filter_var($validated['tracks_stock'], FILTER_VALIDATE_BOOLEAN)
            : ($product?->tracks_stock ?? false);

        $stockQuantity = null;

        if ($tracksStock) {
            $stockQuantity = array_key_exists('stock_quantity', $validated)
                ? (int) $validated['stock_quantity']
                : ($product?->stock_quantity ?? null);
        }

        return [
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'is_available' => $isAvailable,
            'tracks_stock' => $tracksStock,
            'stock_quantity' => $stockQuantity,
        ];
    }
}