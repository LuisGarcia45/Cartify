<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\RestaurantStaffAssignment;
use App\Models\Table;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoSeeder extends Seeder
{
    /**
     * Datos demo con un usuario por nivel de acceso.
     * Password comun para todas las cuentas: password
     */
    public function run(): void
    {
        $this->seedUser('Administrador', 'admin@menu-saas.test', User::ACCESS_LEVEL_SYSTEM_ADMIN, true);
        $coreUser = $this->seedUser('Usuario Core', 'core@menu-saas.test', User::ACCESS_LEVEL_CORE);
        $basicUser = $this->seedUser('Usuario Basic', 'basic@menu-saas.test', User::ACCESS_LEVEL_BASIC);
        $professionalUser = $this->seedUser('Usuario Professional', 'professional@menu-saas.test', User::ACCESS_LEVEL_PROFESSIONAL);
        $completeUser = $this->seedUser('Usuario Demo', 'demo@menu-saas.test', User::ACCESS_LEVEL_COMPLETE);
        $cashierDayUser = $this->seedUser('Caja Dia', 'caja.dia@menu-saas.test', User::ACCESS_LEVEL_BASIC);
        $cashierNightUser = $this->seedUser('Caja Noche', 'caja.noche@menu-saas.test', User::ACCESS_LEVEL_BASIC);

        $this->seedRestaurantCatalog(
            $this->upsertRestaurant($coreUser, 'bistro-core-demo', 'Bistro Core Demo', '+34 600 101 001'),
            'menu_only',
        );

        $this->seedRestaurantCatalog(
            $this->upsertRestaurant($basicUser, 'barra-basic-demo', 'Barra Basic Demo', '+34 600 202 002'),
            'basic_ops',
            [
                ['number' => '1', 'capacity' => 2, 'status' => 'occupied'],
                ['number' => '2', 'capacity' => 4, 'status' => 'occupied'],
                ['number' => '3', 'capacity' => 4, 'status' => 'available'],
                ['number' => '4', 'capacity' => 6, 'status' => 'available'],
                ['number' => '5', 'capacity' => 2, 'status' => 'reserved'],
            ],
            [
                [
                    'table' => '1',
                    'order_number' => '#001',
                    'status' => 'pending',
                    'notes' => 'Pedido de prueba para flujo operativo basic.',
                    'created_offset' => 10,
                    'items' => [
                        ['product' => 'Croquetas caseras', 'quantity' => 1],
                        ['product' => 'Refresco', 'quantity' => 2],
                    ],
                ],
                [
                    'table' => '2',
                    'order_number' => '#002',
                    'status' => 'confirmed',
                    'notes' => 'Mesa en espera de cocina.',
                    'created_offset' => 20,
                    'confirmed_offset' => 26,
                    'items' => [
                        ['product' => 'Tabla de ibéricos', 'quantity' => 1],
                        ['product' => 'Cerveza artesanal', 'quantity' => 2],
                    ],
                ],
            ],
        );

        $this->seedRestaurantCatalog(
            $this->upsertRestaurant($professionalUser, 'atelier-pro-demo', 'Atelier Professional Demo', '+34 600 303 003'),
            'professional',
            [
                ['number' => '1', 'capacity' => 2, 'status' => 'occupied'],
                ['number' => '2', 'capacity' => 4, 'status' => 'occupied'],
                ['number' => '3', 'capacity' => 4, 'status' => 'occupied'],
                ['number' => '4', 'capacity' => 6, 'status' => 'available'],
                ['number' => '5', 'capacity' => 6, 'status' => 'available'],
                ['number' => '6', 'capacity' => 4, 'status' => 'reserved'],
            ],
            $this->professionalOrders($cashierDayUser, $cashierNightUser),
        );

        $this->seedRestaurantCatalog(
            $this->upsertRestaurant($completeUser, 'la-terraza-demo', 'La Terraza Demo', '+34 600 123 456'),
            'complete_primary',
            [
                ['number' => '1', 'capacity' => 2, 'status' => 'occupied'],
                ['number' => '2', 'capacity' => 4, 'status' => 'occupied'],
                ['number' => '3', 'capacity' => 4, 'status' => 'occupied'],
                ['number' => '4', 'capacity' => 6, 'status' => 'occupied'],
                ['number' => '5', 'capacity' => 2, 'status' => 'occupied'],
                ['number' => '6', 'capacity' => 4, 'status' => 'available'],
                ['number' => '7', 'capacity' => 8, 'status' => 'available'],
                ['number' => '8', 'capacity' => 4, 'status' => 'reserved'],
            ],
            $this->completePrimaryOrders($cashierDayUser, $cashierNightUser),
        );

        $this->seedRestaurantCatalog(
            $this->upsertRestaurant($completeUser, 'la-terraza-centro-demo', 'La Terraza Centro Demo', '+34 600 123 999'),
            'complete_secondary',
            [
                ['number' => '1', 'capacity' => 2, 'status' => 'occupied'],
                ['number' => '2', 'capacity' => 4, 'status' => 'available'],
                ['number' => '3', 'capacity' => 4, 'status' => 'available'],
                ['number' => '4', 'capacity' => 6, 'status' => 'reserved'],
            ],
            [
                [
                    'table' => '1',
                    'order_number' => '#001',
                    'status' => 'delivered',
                    'notes' => 'Sucursal secundaria activa para probar multi-restaurante.',
                    'created_offset' => 15,
                    'confirmed_offset' => 22,
                    'items' => [
                        ['product' => 'Ensalada templada', 'quantity' => 1],
                        ['product' => 'Cerveza artesanal', 'quantity' => 2],
                    ],
                ],
            ],
        );

        $this->seedOperationalRolesForAllRestaurants();

        $this->command?->info('Demo creada con usuarios por nivel: admin@menu-saas.test, core@menu-saas.test, basic@menu-saas.test, professional@menu-saas.test y demo@menu-saas.test. Password comun: password.');
        $this->command?->info('Cajeros demo para reportes: caja.dia@menu-saas.test y caja.noche@menu-saas.test. Password comun: password.');
        $this->command?->info('Personal demo por sucursal: gerente/mesero/cajero/cocina creados o completados para todos los restaurantes existentes. Password comun: password.');
    }

    private function seedUser(string $name, string $email, string $accessLevel, bool $isAdmin = false): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'access_level' => $accessLevel,
                'is_admin' => $isAdmin,
            ],
        );
    }

    private function seedOperationalRolesForAllRestaurants(): void
    {
        $restaurants = Restaurant::query()
            ->with(['user', 'managerAssignment'])
            ->orderBy('id')
            ->get();

        foreach ($restaurants as $restaurant) {
            if (! $restaurant->user) {
                continue;
            }

            $identifier = $this->staffSeedIdentifier($restaurant);

            if (! $restaurant->managerAssignment) {
                $manager = $this->seedOperationalUser(
                    'Gerente '.$restaurant->name,
                    'manager.'.$identifier.'@menu-saas.test',
                );

                $this->assignStaffRole($restaurant, $manager, RestaurantStaffAssignment::ROLE_MANAGER);
            }

            $waiter = $this->seedOperationalUser(
                'Mesero '.$restaurant->name,
                'waiter.'.$identifier.'@menu-saas.test',
            );
            $cashier = $this->seedOperationalUser(
                'Caja '.$restaurant->name,
                'cashier.'.$identifier.'@menu-saas.test',
            );
            $kitchen = $this->seedOperationalUser(
                'Cocina '.$restaurant->name,
                'kitchen.'.$identifier.'@menu-saas.test',
            );

            $this->assignStaffRole($restaurant, $waiter, RestaurantStaffAssignment::ROLE_WAITER);
            $this->assignStaffRole($restaurant, $cashier, RestaurantStaffAssignment::ROLE_CASHIER);
            $this->assignStaffRole($restaurant, $kitchen, RestaurantStaffAssignment::ROLE_KITCHEN);
        }
    }

    private function seedOperationalUser(string $name, string $email): User
    {
        return User::updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'access_level' => User::ACCESS_LEVEL_BASIC,
                'is_admin' => false,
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
                'user_id' => $user->id,
            ],
            ['role' => $role],
        );
    }

    private function staffSeedIdentifier(Restaurant $restaurant): string
    {
        $slug = Str::slug($restaurant->slug ?: $restaurant->name, '.');

        if ($slug === '') {
            $slug = 'restaurant';
        }

        return $slug.'.'.$restaurant->id;
    }

    private function upsertRestaurant(User $user, string $slug, string $name, ?string $whatsappNumber = null): Restaurant
    {
        return Restaurant::updateOrCreate(
            ['slug' => $slug],
            [
                'user_id' => $user->id,
                'name' => $name,
                'whatsapp_number' => $whatsappNumber,
                'logo' => null,
            ],
        );
    }

    private function seedRestaurantCatalog(
        Restaurant $restaurant,
        string $stockProfile,
        array $tableBlueprints = [],
        array $orderBlueprints = [],
    ): void {
        $this->resetRestaurantData($restaurant);

        $productsByName = [];

        foreach ($this->menuDefinition($stockProfile) as $block) {
            $products = $block['products'];
            unset($block['products']);

            $category = Category::create([
                'restaurant_id' => $restaurant->id,
                'name' => $block['name'],
                'sort_order' => $block['sort_order'],
            ]);

            foreach ($products as $productData) {
                $product = Product::create([
                    'category_id' => $category->id,
                    'name' => $productData['name'],
                    'description' => $productData['description'],
                    'price' => $productData['price'],
                    'image_path' => null,
                    'is_available' => $productData['is_available'] ?? true,
                    'tracks_stock' => $productData['tracks_stock'],
                    'stock_quantity' => $productData['stock_quantity'],
                ]);

                $productsByName[$product->name] = $product;
            }
        }

        if ($tableBlueprints === []) {
            return;
        }

        $tablesByNumber = $this->seedTables($restaurant, $tableBlueprints);

        if ($orderBlueprints !== []) {
            $this->seedOrders($restaurant, $tablesByNumber, $productsByName, $orderBlueprints);
        }
    }

    private function menuDefinition(string $stockProfile): array
    {
        return [
            [
                'name' => 'Entrantes',
                'sort_order' => 1,
                'products' => [
                    ['name' => 'Tabla de ibéricos', 'description' => 'Jamón, chorizo, salchichón y queso manchego.', 'price' => 14.50, 'tracks_stock' => false, 'stock_quantity' => null],
                    ['name' => 'Croquetas caseras', 'description' => 'De jamón o bacalao (6 uds).', 'price' => 8.00, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'croquetas')],
                    ['name' => 'Ensalada templada', 'description' => 'Espárragos, huevo y vinagreta de mostaza.', 'price' => 9.50, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'ensalada')],
                ],
            ],
            [
                'name' => 'Principales',
                'sort_order' => 2,
                'products' => [
                    ['name' => 'Solomillo a la pimienta', 'description' => 'Con patatas panadera y verduras.', 'price' => 18.90, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'solomillo')],
                    ['name' => 'Lubina al horno', 'description' => 'Con guarnición de temporada.', 'price' => 16.50, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'lubina'), 'is_available' => $this->stockValue($stockProfile, 'lubina') > 0],
                    ['name' => 'Risotto de setas', 'description' => 'Arroz cremoso con parmesano.', 'price' => 13.00, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'risotto')],
                ],
            ],
            [
                'name' => 'Postres',
                'sort_order' => 3,
                'products' => [
                    ['name' => 'Tarta de queso', 'description' => 'Estilo NY con mermelada de frutos rojos.', 'price' => 6.50, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'tarta')],
                    ['name' => 'Brownie con helado', 'description' => 'Chocolate belga y helado de vainilla.', 'price' => 6.00, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'brownie')],
                ],
            ],
            [
                'name' => 'Bebidas',
                'sort_order' => 4,
                'products' => [
                    ['name' => 'Agua mineral', 'description' => '50 cl', 'price' => 2.00, 'tracks_stock' => false, 'stock_quantity' => null],
                    ['name' => 'Refresco', 'description' => '33 cl', 'price' => 2.50, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'refresco')],
                    ['name' => 'Cerveza artesanal', 'description' => '33 cl', 'price' => 3.50, 'tracks_stock' => true, 'stock_quantity' => $this->stockValue($stockProfile, 'cerveza')],
                    ['name' => 'Café', 'description' => 'Expresso o cortado.', 'price' => 1.80, 'tracks_stock' => false, 'stock_quantity' => null],
                ],
            ],
        ];
    }

    private function stockValue(string $stockProfile, string $productKey): ?int
    {
        return match ($stockProfile) {
            'menu_only' => match ($productKey) {
                'croquetas' => 8,
                'ensalada' => 6,
                'solomillo' => 4,
                'lubina' => 2,
                'risotto' => 5,
                'tarta' => 4,
                'brownie' => 3,
                'refresco' => 12,
                'cerveza' => 10,
                default => null,
            },
            'basic_ops' => match ($productKey) {
                'croquetas' => 12,
                'ensalada' => 8,
                'solomillo' => 6,
                'lubina' => 3,
                'risotto' => 6,
                'tarta' => 5,
                'brownie' => 2,
                'refresco' => 18,
                'cerveza' => 14,
                default => null,
            },
            'professional' => match ($productKey) {
                'croquetas' => 20,
                'ensalada' => 12,
                'solomillo' => 10,
                'lubina' => 4,
                'risotto' => 9,
                'tarta' => 7,
                'brownie' => 2,
                'refresco' => 24,
                'cerveza' => 20,
                default => null,
            },
            'complete_secondary' => match ($productKey) {
                'croquetas' => 10,
                'ensalada' => 6,
                'solomillo' => 5,
                'lubina' => 1,
                'risotto' => 4,
                'tarta' => 3,
                'brownie' => 1,
                'refresco' => 14,
                'cerveza' => 10,
                default => null,
            },
            default => match ($productKey) {
                'croquetas' => 24,
                'ensalada' => 10,
                'solomillo' => 12,
                'lubina' => 0,
                'risotto' => 8,
                'tarta' => 6,
                'brownie' => 0,
                'refresco' => 30,
                'cerveza' => 18,
                default => null,
            },
        };
    }

    private function professionalOrders(User $cashierDayUser, User $cashierNightUser): array
    {
        return array_merge([
            [
                'table' => '1',
                'order_number' => '#001',
                'status' => 'preparing',
                'notes' => 'Prueba de cocina activa para nivel professional.',
                'created_offset' => 8,
                'confirmed_offset' => 14,
                'items' => [
                    ['product' => 'Solomillo a la pimienta', 'quantity' => 1],
                    ['product' => 'Agua mineral', 'quantity' => 2],
                ],
            ],
            [
                'table' => '2',
                'order_number' => '#002',
                'status' => 'ready',
                'notes' => 'Pedido listo para servir.',
                'created_offset' => 18,
                'confirmed_offset' => 24,
                'items' => [
                    ['product' => 'Risotto de setas', 'quantity' => 2],
                    ['product' => 'Tarta de queso', 'quantity' => 1],
                ],
            ],
            [
                'table' => '3',
                'order_number' => '#003',
                'status' => 'paid',
                'notes' => 'Pedido finalizado para reportes y caja.',
                'created_offset' => 30,
                'confirmed_offset' => 36,
                'paid_offset' => 60,
                'payment_method' => 'cash',
                'collected_by_user_id' => $cashierDayUser->id,
                'items' => [
                    ['product' => 'Tabla de ibéricos', 'quantity' => 1],
                    ['product' => 'Café', 'quantity' => 2],
                ],
            ],
            [
                'table' => '4',
                'order_number' => '#004',
                'status' => 'paid',
                'notes' => 'Cobro con Yape para revisar filtros de reportes.',
                'day_offset' => -1,
                'created_offset' => 62,
                'confirmed_offset' => 70,
                'paid_offset' => 92,
                'payment_method' => 'yape',
                'collected_by_user_id' => $cashierNightUser->id,
                'items' => [
                    ['product' => 'Ensalada templada', 'quantity' => 1],
                    ['product' => 'Cerveza artesanal', 'quantity' => 2],
                ],
            ],
            [
                'table' => '5',
                'order_number' => '#005',
                'status' => 'paid',
                'notes' => 'Cuenta cerrada con tarjeta en turno tarde.',
                'day_offset' => -3,
                'created_offset' => 40,
                'confirmed_offset' => 52,
                'paid_offset' => 88,
                'payment_method' => 'card',
                'collected_by_user_id' => $cashierDayUser->id,
                'items' => [
                    ['product' => 'Solomillo a la pimienta', 'quantity' => 1],
                    ['product' => 'Brownie con helado', 'quantity' => 1],
                    ['product' => 'Café', 'quantity' => 2],
                ],
            ],
            [
                'table' => '6',
                'order_number' => '#006',
                'status' => 'paid',
                'notes' => 'Mesa completa para revisar ticket promedio.',
                'day_offset' => -6,
                'created_offset' => 16,
                'confirmed_offset' => 28,
                'paid_offset' => 74,
                'payment_method' => 'transfer',
                'collected_by_user_id' => $cashierNightUser->id,
                'items' => [
                    ['product' => 'Tabla de ibéricos', 'quantity' => 2],
                    ['product' => 'Risotto de setas', 'quantity' => 2],
                    ['product' => 'Refresco', 'quantity' => 3],
                ],
            ],
        ], $this->generateHistoricalPaidOrders(
            prefix: 'PRO',
            tableNumbers: ['1', '2', '3', '4', '5', '6'],
            cashierDayUser: $cashierDayUser,
            cashierNightUser: $cashierNightUser,
            startDaysBack: 210,
            endDaysBack: 12,
            stepDays: 4,
            recipes: [
                [
                    'note' => 'Servicio de mediodia con ticket equilibrado para historico professional.',
                    'payment_methods' => ['cash', 'card'],
                    'items' => [
                        ['product' => 'Ensalada templada', 'quantity' => 1],
                        ['product' => 'Risotto de setas', 'quantity' => 1],
                        ['product' => 'Refresco', 'quantity' => 2],
                    ],
                ],
                [
                    'note' => 'Cuenta de tarde con bebidas y postre para seguimiento de ticket medio.',
                    'payment_methods' => ['yape', 'plin'],
                    'items' => [
                        ['product' => 'Croquetas caseras', 'quantity' => 2],
                        ['product' => 'Cerveza artesanal', 'quantity' => 2],
                        ['product' => 'Brownie con helado', 'quantity' => 1],
                    ],
                ],
                [
                    'note' => 'Mesa de noche con plato principal y cafe para cierre de caja.',
                    'payment_methods' => ['card', 'transfer'],
                    'items' => [
                        ['product' => 'Solomillo a la pimienta', 'quantity' => 1],
                        ['product' => 'Tarta de queso', 'quantity' => 1],
                        ['product' => 'Café', 'quantity' => 2],
                    ],
                ],
                [
                    'note' => 'Servicio grupal para reforzar dias fuertes del historico.',
                    'payment_methods' => ['cash', 'transfer'],
                    'items' => [
                        ['product' => 'Tabla de ibéricos', 'quantity' => 2],
                        ['product' => 'Solomillo a la pimienta', 'quantity' => 2],
                        ['product' => 'Agua mineral', 'quantity' => 3],
                    ],
                ],
            ],
        ));
    }

    private function completePrimaryOrders(User $cashierDayUser, User $cashierNightUser): array
    {
        return array_merge([
            [
                'table' => '1',
                'order_number' => '#001',
                'status' => 'pending',
                'notes' => 'Cliente pide sacar primero las bebidas.',
                'created_offset' => 5,
                'items' => [
                    ['product' => 'Croquetas caseras', 'quantity' => 1],
                    ['product' => 'Refresco', 'quantity' => 2],
                ],
            ],
            [
                'table' => '2',
                'order_number' => '#002',
                'status' => 'confirmed',
                'notes' => 'Mesa con alergia a frutos secos.',
                'created_offset' => 12,
                'confirmed_offset' => 18,
                'items' => [
                    ['product' => 'Tabla de ibéricos', 'quantity' => 1],
                    ['product' => 'Cerveza artesanal', 'quantity' => 3],
                ],
            ],
            [
                'table' => '3',
                'order_number' => '#003',
                'status' => 'preparing',
                'notes' => 'Un solomillo al punto y otro muy hecho.',
                'created_offset' => 24,
                'confirmed_offset' => 32,
                'items' => [
                    ['product' => 'Solomillo a la pimienta', 'quantity' => 2],
                    ['product' => 'Agua mineral', 'quantity' => 2],
                ],
            ],
            [
                'table' => '4',
                'order_number' => '#004',
                'status' => 'ready',
                'notes' => 'Avisar al camarero cuando salga el postre.',
                'created_offset' => 38,
                'confirmed_offset' => 48,
                'items' => [
                    ['product' => 'Risotto de setas', 'quantity' => 2],
                    ['product' => 'Tarta de queso', 'quantity' => 1],
                ],
            ],
            [
                'table' => '5',
                'order_number' => '#005',
                'status' => 'delivered',
                'notes' => 'Mesa atendida en terraza exterior.',
                'created_offset' => 54,
                'confirmed_offset' => 65,
                'items' => [
                    ['product' => 'Ensalada templada', 'quantity' => 1],
                    ['product' => 'Solomillo a la pimienta', 'quantity' => 1],
                    ['product' => 'Café', 'quantity' => 2],
                ],
            ],
            [
                'table' => '6',
                'order_number' => '#006',
                'status' => 'paid',
                'notes' => 'Cuenta cerrada sin incidencias.',
                'created_offset' => 72,
                'confirmed_offset' => 82,
                'paid_offset' => 110,
                'payment_method' => 'cash',
                'collected_by_user_id' => $cashierDayUser->id,
                'items' => [
                    ['product' => 'Tabla de ibéricos', 'quantity' => 1],
                    ['product' => 'Tarta de queso', 'quantity' => 2],
                    ['product' => 'Café', 'quantity' => 2],
                ],
            ],
            [
                'table' => '7',
                'order_number' => '#008',
                'status' => 'paid',
                'notes' => 'Reserva VIP cerrada con tarjeta en turno noche.',
                'day_offset' => -2,
                'created_offset' => 42,
                'confirmed_offset' => 52,
                'paid_offset' => 95,
                'payment_method' => 'card',
                'collected_by_user_id' => $cashierNightUser->id,
                'items' => [
                    ['product' => 'Solomillo a la pimienta', 'quantity' => 2],
                    ['product' => 'Cerveza artesanal', 'quantity' => 4],
                    ['product' => 'Tarta de queso', 'quantity' => 2],
                ],
            ],
            [
                'table' => '8',
                'order_number' => '#009',
                'status' => 'paid',
                'notes' => 'Cobro con Plin para validar exportes por método.',
                'day_offset' => -5,
                'created_offset' => 58,
                'confirmed_offset' => 66,
                'paid_offset' => 102,
                'payment_method' => 'plin',
                'collected_by_user_id' => $cashierDayUser->id,
                'items' => [
                    ['product' => 'Ensalada templada', 'quantity' => 2],
                    ['product' => 'Lubina al horno', 'quantity' => 1],
                    ['product' => 'Agua mineral', 'quantity' => 3],
                ],
            ],
            [
                'table' => '2',
                'order_number' => '#010',
                'status' => 'paid',
                'notes' => 'Pedido con horario de almuerzo para el gráfico por horas.',
                'day_offset' => -9,
                'created_offset' => 5,
                'confirmed_offset' => 14,
                'paid_offset' => 48,
                'payment_method' => 'yape',
                'collected_by_user_id' => $cashierNightUser->id,
                'items' => [
                    ['product' => 'Croquetas caseras', 'quantity' => 2],
                    ['product' => 'Refresco', 'quantity' => 2],
                    ['product' => 'Brownie con helado', 'quantity' => 1],
                ],
            ],
            [
                'table' => '7',
                'order_number' => '#007',
                'status' => 'cancelled',
                'notes' => 'Pedido cancelado por cambio de mesa.',
                'created_offset' => 96,
                'items' => [
                    ['product' => 'Refresco', 'quantity' => 2],
                    ['product' => 'Croquetas caseras', 'quantity' => 1],
                ],
            ],
        ], $this->generateHistoricalPaidOrders(
            prefix: 'COM',
            tableNumbers: ['1', '2', '3', '4', '5', '6', '7', '8'],
            cashierDayUser: $cashierDayUser,
            cashierNightUser: $cashierNightUser,
            startDaysBack: 420,
            endDaysBack: 14,
            stepDays: 2,
            recipes: [
                [
                    'note' => 'Almuerzo ejecutivo con rotacion alta de terraza.',
                    'payment_methods' => ['cash', 'card'],
                    'items' => [
                        ['product' => 'Ensalada templada', 'quantity' => 1],
                        ['product' => 'Solomillo a la pimienta', 'quantity' => 1],
                        ['product' => 'Refresco', 'quantity' => 2],
                    ],
                ],
                [
                    'note' => 'Turno de tarde con sobremesa y cafe para analizar demoras de cobro.',
                    'payment_methods' => ['yape', 'plin'],
                    'items' => [
                        ['product' => 'Croquetas caseras', 'quantity' => 2],
                        ['product' => 'Tarta de queso', 'quantity' => 2],
                        ['product' => 'Café', 'quantity' => 3],
                    ],
                ],
                [
                    'note' => 'Mesa de cena premium con mayor ticket y bebidas.',
                    'payment_methods' => ['card', 'transfer'],
                    'items' => [
                        ['product' => 'Tabla de ibéricos', 'quantity' => 1],
                        ['product' => 'Solomillo a la pimienta', 'quantity' => 2],
                        ['product' => 'Cerveza artesanal', 'quantity' => 4],
                    ],
                ],
                [
                    'note' => 'Servicio familiar para reforzar fines de semana historicos.',
                    'payment_methods' => ['cash', 'yape'],
                    'items' => [
                        ['product' => 'Tabla de ibéricos', 'quantity' => 2],
                        ['product' => 'Risotto de setas', 'quantity' => 2],
                        ['product' => 'Brownie con helado', 'quantity' => 2],
                        ['product' => 'Agua mineral', 'quantity' => 4],
                    ],
                ],
                [
                    'note' => 'Comanda de noche con pescado y postre para variar productos top.',
                    'payment_methods' => ['plin', 'transfer'],
                    'items' => [
                        ['product' => 'Lubina al horno', 'quantity' => 2],
                        ['product' => 'Ensalada templada', 'quantity' => 1],
                        ['product' => 'Tarta de queso', 'quantity' => 1],
                    ],
                ],
            ],
        ));
    }

    private function generateHistoricalPaidOrders(
        string $prefix,
        array $tableNumbers,
        User $cashierDayUser,
        User $cashierNightUser,
        int $startDaysBack,
        int $endDaysBack,
        int $stepDays,
        array $recipes,
    ): array {
        $serviceWindows = [
            ['created_offset' => 35, 'confirmed_offset' => 46, 'paid_offset' => 88, 'cashier' => 'day'],
            ['created_offset' => 112, 'confirmed_offset' => 128, 'paid_offset' => 178, 'cashier' => 'day'],
            ['created_offset' => 360, 'confirmed_offset' => 374, 'paid_offset' => 432, 'cashier' => 'night'],
        ];

        $orders = [];
        $sequence = 1;

        for ($daysBack = $startDaysBack; $daysBack >= $endDaysBack; $daysBack -= $stepDays) {
            $serviceDate = now()->startOfDay()->subDays($daysBack);
            $isWeekend = $serviceDate->isWeekend();
            $serviceCount = $isWeekend ? 3 : 2;

            if ($daysBack % 15 === 0) {
                $serviceCount = min(3, $serviceCount + 1);
            }

            for ($serviceIndex = 0; $serviceIndex < $serviceCount; $serviceIndex++) {
                $window = $serviceWindows[$serviceIndex];
                $recipe = $recipes[($sequence + $serviceIndex + $daysBack) % count($recipes)];
                $quantityBoost = $isWeekend && $serviceIndex > 0 ? 1 : 0;
                $paymentMethods = $recipe['payment_methods'];

                $orders[] = [
                    'table' => $tableNumbers[($sequence + $serviceIndex + $daysBack) % count($tableNumbers)],
                    'order_number' => sprintf('#%s%03d', $prefix, $sequence),
                    'status' => 'paid',
                    'notes' => $recipe['note'],
                    'day_offset' => -$daysBack,
                    'created_offset' => $window['created_offset'] + (($daysBack + $serviceIndex) % 18),
                    'confirmed_offset' => $window['confirmed_offset'] + (($daysBack + $serviceIndex) % 20),
                    'paid_offset' => $window['paid_offset'] + (($daysBack + $serviceIndex) % 24),
                    'payment_method' => $paymentMethods[($sequence + $daysBack) % count($paymentMethods)],
                    'collected_by_user_id' => $window['cashier'] === 'night' ? $cashierNightUser->id : $cashierDayUser->id,
                    'items' => $this->buildHistoricalItems($recipe['items'], $quantityBoost, $daysBack, $serviceIndex),
                ];

                $sequence++;
            }
        }

        return $orders;
    }

    private function buildHistoricalItems(array $items, int $quantityBoost, int $daysBack, int $serviceIndex): array
    {
        $builtItems = [];

        foreach ($items as $index => $item) {
            $extraUnit = (($daysBack + $serviceIndex + $index) % 5 === 0) ? 1 : 0;

            $builtItems[] = [
                'product' => $item['product'],
                'quantity' => $item['quantity'] + $quantityBoost + $extraUnit,
            ];
        }

        return $builtItems;
    }

    private function resetRestaurantData(Restaurant $restaurant): void
    {
        $restaurant->orders()->delete();
        $restaurant->tables()->delete();
        Category::where('restaurant_id', $restaurant->id)->delete();
    }

    /**
     * @return array<string, Table>
     */
    private function seedTables(Restaurant $restaurant, array $tables): array
    {
        $tablesByNumber = [];

        foreach ($tables as $tableData) {
            $table = Table::create([
                'restaurant_id' => $restaurant->id,
                'number' => $tableData['number'],
                'qr_code' => (string) Str::uuid(),
                'status' => $tableData['status'],
                'capacity' => $tableData['capacity'],
            ]);

            $tablesByNumber[$table->number] = $table;
        }

        return $tablesByNumber;
    }

    /**
     * @param array<string, Table> $tablesByNumber
     * @param array<string, Product> $productsByName
     */
    private function seedOrders(Restaurant $restaurant, array $tablesByNumber, array $productsByName, array $orders): void
    {
        $baseTime = now()->startOfDay()->addHours(13);

        foreach ($orders as $orderData) {
            $dayOffset = (int) Arr::get($orderData, 'day_offset', 0);
            $createdAt = $baseTime->copy()->addDays($dayOffset)->addMinutes((int) $orderData['created_offset']);
            $confirmedAt = array_key_exists('confirmed_offset', $orderData)
                ? $baseTime->copy()->addDays($dayOffset)->addMinutes((int) $orderData['confirmed_offset'])
                : null;
            $paidAt = array_key_exists('paid_offset', $orderData)
                ? $baseTime->copy()->addDays($dayOffset)->addMinutes((int) $orderData['paid_offset'])
                : null;

            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'table_id' => $tablesByNumber[$orderData['table']]->id,
                'order_number' => $orderData['order_number'],
                'status' => $orderData['status'],
                'total' => 0,
                'notes' => $orderData['notes'],
                'confirmed_at' => $confirmedAt,
                'paid_at' => $paidAt,
                'payment_method' => Arr::get($orderData, 'payment_method'),
                'collected_by_user_id' => Arr::get($orderData, 'collected_by_user_id'),
                'created_at' => $createdAt,
                'updated_at' => $paidAt ?? $confirmedAt ?? $createdAt,
            ]);

            $total = 0;

            foreach ($orderData['items'] as $itemData) {
                $product = $productsByName[$itemData['product']];
                $quantity = (int) $itemData['quantity'];
                $unitPrice = (float) $product->price;
                $subtotal = round($quantity * $unitPrice, 2);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                    'notes' => Arr::get($itemData, 'notes'),
                    'created_at' => $createdAt,
                    'updated_at' => $createdAt,
                ]);

                $total += $subtotal;
            }

            $order->update([
                'total' => round($total, 2),
                'updated_at' => $order->updated_at,
            ]);
        }
    }
}
