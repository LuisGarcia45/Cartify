<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\Table;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LocalSeeder extends Seeder
{
    /**
     * Datos locales / staging con admin real, propietario multi-sucursal
     * y catálogo completo compartido entre sucursales.
     *
     * Password común para todas las cuentas: password
     */
    public function run(): void
    {
        // ─── 1. Administrador del sistema ────────────────────────────────────
        $this->seedUser(
            name: 'Luis Garcia',
            email: 'luis@cartify.app',
            accessLevel: User::ACCESS_LEVEL_SYSTEM_ADMIN,
            isAdmin: true,
        );

        // ─── 2. Propietario multi-sucursal (plan Completo) ───────────────────
        $owner = $this->seedUser(
            name: 'Carlos Mendoza Rios',
            email: 'carlos@lacasadelchef.pe',
            accessLevel: User::ACCESS_LEVEL_COMPLETE,
        );

        // ─── 3. Dos sucursales de la misma cadena ────────────────────────────
        $branch1 = $this->upsertRestaurant(
            user: $owner,
            slug: 'la-casa-del-chef-san-borja',
            name: 'La Casa del Chef - San Borja',
            phone: '+51 987 001 001',
        );

        $branch2 = $this->upsertRestaurant(
            user: $owner,
            slug: 'la-casa-del-chef-surco',
            name: 'La Casa del Chef - Surco',
            phone: '+51 987 001 002',
        );

        // ─── 4. Catálogo (mismo menú, mesas distintas por sucursal) ──────────
        $this->seedBranchCatalog(branch: $branch1, tableCount: 10);
        $this->seedBranchCatalog(branch: $branch2, tableCount: 8);

        // ─── 5. Personal operativo por sucursal ──────────────────────────────
        $this->seedBranchStaff(restaurant: $branch1, branchKey: 'san-borja');
        $this->seedBranchStaff(restaurant: $branch2, branchKey: 'surco');

        $this->command?->info('LocalSeeder: admin luis@cartify.app creado.');
        $this->command?->info('LocalSeeder: propietario carlos@lacasadelchef.pe con 2 sucursales.');
        $this->command?->info('LocalSeeder: personal operativo creado para San Borja y Surco.');
        $this->command?->info('LocalSeeder: Password común para todas las cuentas: password');
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Catálogo
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBranchCatalog(Restaurant $branch, int $tableCount): void
    {
        // Limpiar datos existentes para idempotencia
        $branch->orders()->delete();
        $branch->tables()->delete();
        Category::where('restaurant_id', $branch->id)->delete();

        foreach ($this->menuDefinition() as $block) {
            $products = $block['products'];
            unset($block['products']);

            $category = Category::create([
                'restaurant_id' => $branch->id,
                'name'          => $block['name'],
                'sort_order'    => $block['sort_order'],
            ]);

            foreach ($products as $productData) {
                Product::create([
                    'category_id'    => $category->id,
                    'name'           => $productData['name'],
                    'description'    => $productData['description'],
                    'price'          => $productData['price'],
                    'image_path'     => null,
                    'is_available'   => $productData['is_available'] ?? true,
                    'tracks_stock'   => $productData['tracks_stock'],
                    'stock_quantity' => $productData['stock_quantity'] ?? null,
                ]);
            }
        }

        $this->seedTables(branch: $branch, count: $tableCount);
    }

    private function seedTables(Restaurant $branch, int $count): void
    {
        // Distribución de estados realista: más disponibles, algunas ocupadas
        $statuses = [
            'available', 'available', 'available',
            'occupied', 'occupied',
            'reserved',
        ];

        // Capacidades rotativas: 2 / 4 / 4 / 6
        $capacities = [2, 4, 4, 6];

        for ($i = 1; $i <= $count; $i++) {
            Table::create([
                'restaurant_id' => $branch->id,
                'number'        => (string) $i,
                'qr_code'       => (string) Str::uuid(),
                'status'        => $statuses[($i - 1) % count($statuses)],
                'capacity'      => $capacities[($i - 1) % count($capacities)],
            ]);
        }
    }

    /**
     * Menú compartido entre ambas sucursales.
     * El mismo catálogo se replica en cada branch para reflejar la realidad
     * de una cadena donde el menú es uniforme en todas sus sedes.
     */
    private function menuDefinition(): array
    {
        return [
            [
                'name'      => 'Entradas',
                'sort_order' => 1,
                'products'  => [
                    [
                        'name'           => 'Anticuchos de res',
                        'description'    => 'Brochetas de corazón de res marinadas con ají panca, acompañadas de papa sancochada y choclo.',
                        'price'          => 18.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                    [
                        'name'           => 'Causa limeña',
                        'description'    => 'Papa amarilla rellena de atún o pollo con mayonesa, palta y ají amarillo.',
                        'price'          => 14.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 15,
                    ],
                    [
                        'name'           => 'Tequeños con guacamole',
                        'description'    => 'Palitos de queso crujientes con guacamole casero (6 uds).',
                        'price'          => 12.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 20,
                    ],
                    [
                        'name'           => 'Ceviche de corvina',
                        'description'    => 'Corvina fresca en leche de tigre, cebolla morada, ají limo y cancha serrana.',
                        'price'          => 24.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 10,
                    ],
                ],
            ],
            [
                'name'      => 'Fondos',
                'sort_order' => 2,
                'products'  => [
                    [
                        'name'           => 'Lomo saltado clásico',
                        'description'    => 'Tira de lomo fino salteado con cebolla, tomate, sillao y papas fritas.',
                        'price'          => 28.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                    [
                        'name'           => 'Pollo a la brasa (1/4)',
                        'description'    => 'Pollo marinado a la brasa con papas fritas, ensalada y crema de ají.',
                        'price'          => 22.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 30,
                    ],
                    [
                        'name'           => 'Arroz con mariscos',
                        'description'    => 'Arroz meloso con mixtura de mariscos, pimiento y aliño de ají panca.',
                        'price'          => 26.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 8,
                    ],
                    [
                        'name'           => 'Pasta al pesto criollo',
                        'description'    => 'Fettuccine con pesto de albahaca y huacatay, queso parmesano rallado.',
                        'price'          => 20.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                    [
                        'name'           => 'Parrilla mixta (personal)',
                        'description'    => 'Lomo, costilla de cerdo y chorizo criollo a la parrilla con guarnición.',
                        'price'          => 35.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 6,
                    ],
                ],
            ],
            [
                'name'      => 'Postres',
                'sort_order' => 3,
                'products'  => [
                    [
                        'name'           => 'Suspiro a la limeña',
                        'description'    => 'Manjar blanco con merengue italiano, canela y oporto.',
                        'price'          => 9.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 12,
                    ],
                    [
                        'name'           => 'Picarones con miel',
                        'description'    => 'Rosquillas de camote y zapallo fritas con miel de chancaca y naranja.',
                        'price'          => 10.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 10,
                    ],
                    [
                        'name'           => 'Tres leches',
                        'description'    => 'Bizcocho húmedo bañado en tres leches con crema chantilly y canela.',
                        'price'          => 11.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 8,
                    ],
                ],
            ],
            [
                'name'      => 'Bebidas',
                'sort_order' => 4,
                'products'  => [
                    [
                        'name'           => 'Chicha morada',
                        'description'    => 'Bebida tradicional de maíz morado con frutas de estación. 33 cl.',
                        'price'          => 5.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                    [
                        'name'           => 'Inca Kola',
                        'description'    => 'Botella 500 ml.',
                        'price'          => 4.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 24,
                    ],
                    [
                        'name'           => 'Agua mineral',
                        'description'    => '625 ml.',
                        'price'          => 3.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 30,
                    ],
                    [
                        'name'           => 'Cerveza artesanal',
                        'description'    => 'Rubia o negra de producción local. 330 ml.',
                        'price'          => 9.00,
                        'tracks_stock'   => true,
                        'stock_quantity' => 18,
                    ],
                    [
                        'name'           => 'Pisco sour',
                        'description'    => 'Pisco quebranta, limón, jarabe de goma, clara de huevo y angostura.',
                        'price'          => 15.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                    [
                        'name'           => 'Café de olla',
                        'description'    => 'Café pasado con canela. Expresso o cortado.',
                        'price'          => 5.00,
                        'tracks_stock'   => false,
                        'stock_quantity' => null,
                    ],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Personal operativo
    // ─────────────────────────────────────────────────────────────────────────

    private function seedBranchStaff(Restaurant $restaurant, string $branchKey): void
    {
        $staff = [
            [
                'name'  => 'Gerente ' . ucwords(str_replace('-', ' ', $branchKey)),
                'email' => "gerente.{$branchKey}@lacasadelchef.pe",
                'role'  => RestaurantStaffAssignment::ROLE_MANAGER,
            ],
            [
                'name'  => 'Mesero A ' . ucwords(str_replace('-', ' ', $branchKey)),
                'email' => "mesero.a.{$branchKey}@lacasadelchef.pe",
                'role'  => RestaurantStaffAssignment::ROLE_WAITER,
            ],
            [
                'name'  => 'Mesero B ' . ucwords(str_replace('-', ' ', $branchKey)),
                'email' => "mesero.b.{$branchKey}@lacasadelchef.pe",
                'role'  => RestaurantStaffAssignment::ROLE_WAITER,
            ],
            [
                'name'  => 'Cajero ' . ucwords(str_replace('-', ' ', $branchKey)),
                'email' => "cajero.{$branchKey}@lacasadelchef.pe",
                'role'  => RestaurantStaffAssignment::ROLE_CASHIER,
            ],
            [
                'name'  => 'Cocina ' . ucwords(str_replace('-', ' ', $branchKey)),
                'email' => "cocina.{$branchKey}@lacasadelchef.pe",
                'role'  => RestaurantStaffAssignment::ROLE_KITCHEN,
            ],
        ];

        foreach ($staff as $staffData) {
            $user = $this->seedUser(
                name: $staffData['name'],
                email: $staffData['email'],
                accessLevel: User::ACCESS_LEVEL_BASIC,
            );

            $this->assignStaffRole($restaurant, $user, $staffData['role']);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // Helpers
    // ─────────────────────────────────────────────────────────────────────────

    private function seedUser(string $name, string $email, string $accessLevel, bool $isAdmin = false): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name'              => $name,
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
                'access_level'      => $accessLevel,
                'is_admin'          => $isAdmin,
            ],
        );
    }

    private function upsertRestaurant(User $user, string $slug, string $name, ?string $phone = null): Restaurant
    {
        return Restaurant::updateOrCreate(
            ['slug' => $slug],
            [
                'user_id'          => $user->id,
                'name'             => $name,
                'whatsapp_number'  => $phone,
                'logo'             => null,
            ],
        );
    }

    private function assignStaffRole(Restaurant $restaurant, User $user, string $role): void
    {
        if ((int) $restaurant->user_id === (int) $user->id) {
            return;
        }

        RestaurantStaffAssignment::updateOrCreate(
            [
                'restaurant_id' => $restaurant->id,
                'user_id'       => $user->id,
            ],
            ['role' => $role],
        );
    }
}
