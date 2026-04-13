# Base de Datos - Sistema Restaurante SaaS

## Tablas del Sistema

### users
**Propietarios del sistema**

- id (PK)
- name
- email (unique)
- email_verified_at
- password
- remember_token
- created_at
- updated_at

**Índices:**
- email (unique)

---

### restaurants
**Restaurantes del sistema**

- id (PK)
- user_id (FK → users.id)
- name
- slug (unique)
- whatsapp_number (nullable)
- logo (nullable)
- created_at
- updated_at

**Índices:**
- slug (unique)
- user_id

**Relaciones:**
- Pertenece a: User (1:1)
- Tiene muchas: Categories, Tables, Orders

---

### categories
**Categorías del menú**

- id (PK)
- restaurant_id (FK → restaurants.id)
- name
- sort_order (default: 0)
- created_at
- updated_at

**Índices:**
- restaurant_id
- (restaurant_id, sort_order) - compuesto

**Relaciones:**
- Pertenece a: Restaurant
- Tiene muchos: Products

---

### products
**Productos del menú**

- id (PK)
- category_id (FK → categories.id)
- name
- description (nullable, text)
- price (decimal 8,2)
- image_path (nullable)
- is_available (boolean, default: true)
- created_at
- updated_at

**Índices:**
- category_id
- (category_id, is_available, name) - compuesto

**Relaciones:**
- Pertenece a: Category
- Pertenece a través de: Restaurant (via Category)
- Tiene muchos: OrderItems

---

### tables
**Mesas del restaurante**

- id (PK)
- restaurant_id (FK → restaurants.id)
- number (varchar)
- qr_code (uuid, unique)
- status (enum: 'available', 'occupied', 'reserved')
- capacity (integer, nullable)
- created_at
- updated_at

**Índices:**
- qr_code (unique)
- restaurant_id
- (restaurant_id, number) - compuesto único

**Relaciones:**
- Pertenece a: Restaurant
- Tiene muchas: Orders
- Tiene una: Order activa (última orden con status activo)

---

### orders
**Órdenes/Pedidos**

- id (PK)
- restaurant_id (FK → restaurants.id)
- table_id (FK → tables.id, nullable)
- order_number (varchar) - formato: #001, #002...
- status (enum: 'pending', 'confirmed', 'preparing', 'ready', 'delivered', 'paid', 'cancelled')
- total (decimal 10,2)
- notes (text, nullable)
- confirmed_at (timestamp, nullable)
- paid_at (timestamp, nullable)
- created_at
- updated_at

**Índices:**
- restaurant_id
- table_id
- (restaurant_id, created_at) - compuesto
- (restaurant_id, status, created_at) - compuesto

**Relaciones:**
- Pertenece a: Restaurant
- Pertenece a: Table
- Tiene muchos: OrderItems

---

### order_items
**Items/productos de cada orden**

- id (PK)
- order_id (FK → orders.id, on delete cascade)
- product_id (FK → products.id)
- quantity (integer)
- unit_price (decimal 8,2) - snapshot del precio al momento
- subtotal (decimal 10,2) - calculado: quantity × unit_price
- notes (text, nullable)
- created_at
- updated_at

**Índices:**
- order_id
- product_id

**Relaciones:**
- Pertenece a: Order
- Pertenece a: Product

---

## Diagrama de Relaciones
```
users (1) ──────── (1) restaurants
                        │
                        ├── (1:N) categories
                        │           │
                        │           └── (1:N) products
                        │                       │
                        │                       └── (1:N) order_items
                        │                                   │
                        ├── (1:N) tables ───────────────────┤
                        │           │                       │
                        │           └── (1:N) orders ───────┘
                        │
                        └── (1:N) orders
```

---

## Constraints y Reglas

### Unicidad
- `users.email` - único global
- `restaurants.slug` - único global
- `tables.qr_code` - único global
- `(restaurants.id, categories.sort_order)` - único por restaurante
- `(restaurant_id, tables.number)` - único por restaurante

### Cascadas
- `order_items.order_id` → ON DELETE CASCADE
- `orders.table_id` → ON DELETE SET NULL
- `orders.restaurant_id` → ON DELETE CASCADE
- `tables.restaurant_id` → ON DELETE CASCADE
- `categories.restaurant_id` → ON DELETE CASCADE
- `products.category_id` → ON DELETE CASCADE

### Defaults
- `categories.sort_order` = 0
- `products.is_available` = true
- `tables.status` = 'available'
- `orders.status` = 'pending'

---

## Estados Enumerados

### orders.status
- `pending` - Recién creada, esperando confirmación
- `confirmed` - Aceptada por el restaurante
- `preparing` - En cocina
- `ready` - Lista para servir
- `delivered` - Servida en mesa
- `paid` - Pagada y cerrada
- `cancelled` - Cancelada

### tables.status
- `available` - Libre
- `occupied` - Con orden activa
- `reserved` - Reservada (futuro)

---

## Consultas Frecuentes Optimizadas

### Por índices compuestos:

1. **(restaurant_id, sort_order)** en categories
   - Listar categorías ordenadas de un restaurante

2. **(category_id, is_available, name)** en products
   - Menú público: productos disponibles por categoría ordenados por nombre

3. **(restaurant_id, created_at)** en orders
   - Órdenes de un restaurante por fecha
   - Dashboard y reportes

4. **(restaurant_id, status, created_at)** en orders
   - Panel de cocina: órdenes pendientes/activas
   - Filtros del panel de órdenes

---

## Datos Calculados

### No persistidos (calculados en queries)
- Restaurant → total de categorías
- Restaurant → total de productos
- Restaurant → categorías sin productos
- Category → conteo de productos
- Table → orden activa actual
- Restaurant → órdenes del día
- Restaurant → órdenes activas
- Restaurant → ventas del día

### Persistidos (snapshot económico)
- order_items.unit_price - precio al momento del pedido
- order_items.subtotal - subtotal al momento del pedido
- orders.total - total de la orden
- orders.confirmed_at - timestamp de confirmación
- orders.paid_at - timestamp de pago

---

## Reglas de Integridad del Negocio

### Al crear orden:
1. Validar que todos los productos pertenecen al restaurante
2. Validar que la mesa pertenece al restaurante
3. Generar order_number correlativo del día
4. Calcular y guardar total
5. Marcar table.status = 'occupied'

### Al pagar orden:
1. Actualizar orders.paid_at
2. Cambiar orders.status = 'paid'
3. Cambiar table.status = 'available'

### Al cancelar orden:
1. Cambiar orders.status = 'cancelled'
2. Si no hay otras órdenes activas en la mesa: table.status = 'available'

### Órdenes activas:
- status IN ('pending', 'confirmed', 'preparing', 'ready', 'delivered')

---

## Migraciones Pendientes (Futuro)

### Para multi-sucursal:
- `branches` - Sucursales de un restaurante
- `restaurant_user` - Usuarios con acceso a restaurantes (pivot)

### Para roles:
- `roles` - Roles del sistema (admin, mesero, cocina)
- `role_user` - Asignación de roles (pivot)

### Para inventario:
- `ingredients` - Ingredientes
- `product_ingredient` - Recetas (pivot)
- `stock_movements` - Movimientos de inventario

### Para reservas:
- `reservations` - Reservas de mesas
- Usar tables.status = 'reserved'