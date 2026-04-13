# Resumen Tecnico del Proyecto Menu SaaS

## 1. Vision general

Este proyecto es una aplicacion web construida con Laravel 12 orientada a la gestion de menus digitales para restaurantes. El sistema permite:

- registrar un usuario propietario;
- crear automaticamente un restaurante asociado a ese usuario;
- configurar datos del restaurante, logo, slug publico y WhatsApp;
- administrar categorias y productos del menu;
- crear y gestionar mesas con QR;
- mostrar una carta publica accesible por slug o por QR de mesa;
- recibir pedidos desde la mesa;
- administrar el ciclo de vida de las ordenes;
- consultar reportes de ventas.

En terminos de producto, la app tiene dos caras:

- una cara publica para clientes finales que ven la carta y envian pedidos;
- una cara privada para el propietario o staff autenticado que administra la operacion.

## 2. Stack tecnologico

### Backend

- PHP 8.2
- Laravel 12
- Eloquent ORM
- Migraciones para esquema de base de datos
- Eventos y listeners de Laravel

### Frontend

- Blade para vistas del servidor
- Livewire 3 para interactividad en paneles sin SPA completa
- Volt para pantallas de autenticacion
- Vite para build de assets
- Tailwind CSS para estilos

### Librerias relevantes

- `livewire/livewire`
- `livewire/volt`
- `chillerlan/php-qrcode` para generar codigos QR

## 3. Estructura de carpetas

### Nucleo backend

- `app/Http/Controllers`: controladores HTTP del sistema
- `app/Models`: entidades del dominio y relaciones Eloquent
- `app/Livewire`: componentes reactivos para paneles administrativos
- `app/Listeners`: listeners de eventos del framework
- `app/Providers`: registro de listeners y bootstrap de aplicacion

### Capa de presentacion

- `resources/views`: vistas Blade
- `resources/views/livewire`: vistas de componentes Livewire
- `resources/views/components`: componentes Blade reutilizables
- `resources/css` y `resources/js`: assets para Vite

### Persistencia

- `database/migrations`: definicion del esquema
- `database/seeders`: datos de prueba y seeding inicial
- `database/factories`: factories para tests o generacion de datos

### Entradas del sistema

- `routes/web.php`: rutas principales del negocio
- `routes/auth.php`: rutas de autenticacion y verificacion

### Configuracion y bootstrap

- `config/*`: configuracion general del framework
- `bootstrap/app.php`: arranque de Laravel
- `composer.json`: dependencias PHP y scripts
- `package.json`: dependencias frontend y scripts de Vite

### Documentacion agregada

- `docs/RESUMEN_TECNICO_PROYECTO.md`: este documento

## 4. Modelo de dominio

### 4.1 Usuario

Archivo principal: `app/Models/User.php`

Responsabilidad:

- representa al usuario autenticado del sistema;
- se relaciona uno a uno con un restaurante.

Relacion principal:

- `hasOne(Restaurant::class)`

### 4.2 Restaurante

Archivo principal: `app/Models/Restaurant.php`

Responsabilidad:

- es la entidad central del negocio;
- pertenece a un usuario;
- agrupa categorias, productos, mesas y ordenes;
- expone una URL de WhatsApp derivada del numero guardado.

Relaciones:

- `belongsTo(User::class)`
- `hasMany(Category::class)`
- `hasManyThrough(Product::class, Category::class)`
- `hasMany(Table::class)`
- `hasMany(Order::class)`

Logica relevante:

- genera slug por defecto al crear si no existe;
- calcula `whatsapp_url` limpiando caracteres no numericos.

### 4.3 Categoria

Archivo principal: `app/Models/Category.php`

Responsabilidad:

- agrupa productos dentro del menu de un restaurante.

Relaciones:

- `belongsTo(Restaurant::class)`
- `hasMany(Product::class)`

Logica relevante:

- asigna `sort_order` automaticamente al crear una categoria nueva si no se proporciona.

### 4.4 Producto

Archivo principal: `app/Models/Product.php`

Responsabilidad:

- representa un item vendible del menu.

Relaciones:

- `belongsTo(Category::class)`
- `hasOneThrough(Restaurant::class, Category::class)`

Logica relevante:

- casteo de `price` a decimal;
- casteo de `is_available` a boolean;
- scope `available()` para traer solo productos activos.

### 4.5 Mesa

Archivo principal: `app/Models/Table.php`

Responsabilidad:

- representa una mesa fisica del restaurante;
- permite asociar pedidos por QR;
- mantiene estado operativo de la mesa.

Relaciones:

- `belongsTo(Restaurant::class)`
- `hasMany(Order::class)`
- `hasOne(Order::class)->active()->latest()` como orden activa actual

Logica relevante:

- genera `qr_code` unico al crear;
- puede marcarse como `available` u `occupied`.

### 4.6 Orden

Archivo principal: `app/Models/Order.php`

Responsabilidad:

- representa el pedido completo enviado por una mesa;
- modela el ciclo de vida operativo del pedido.

Relaciones:

- `belongsTo(Restaurant::class)`
- `belongsTo(Table::class)`
- `hasMany(OrderItem::class)`

Estados definidos:

- `pending`
- `confirmed`
- `preparing`
- `ready`
- `delivered`
- `paid`
- `cancelled`

Logica relevante:

- genera numero correlativo de orden por restaurante y por dia;
- define `ACTIVE_STATUSES` como fuente unica para estados activos;
- expone accessors para presentacion de estado: etiqueta, icono, clases CSS y texto mostrado;
- incluye scopes `pending()`, `active()` y `today()`;
- encapsula transiciones con metodos como `confirm()`, `markAsPreparing()`, `markAsReady()`, `markAsDelivered()`, `markAsPaid()` y `cancel()`.

### 4.7 Item de orden

Archivo principal: `app/Models/OrderItem.php`

Responsabilidad:

- representa cada producto individual incluido en una orden;
- conserva cantidad, precio unitario y subtotal historico.

Relaciones:

- `belongsTo(Order::class)`
- `belongsTo(Product::class)`

## 5. Esquema de base de datos

### Tablas principales

- `users`
- `restaurants`
- `categories`
- `products`
- `tables`
- `orders`
- `order_items`

### Relacion general

```mermaid
erDiagram
    USERS ||--|| RESTAURANTS : owns
    RESTAURANTS ||--o{ CATEGORIES : has
    CATEGORIES ||--o{ PRODUCTS : has
    RESTAURANTS ||--o{ TABLES : has
    RESTAURANTS ||--o{ ORDERS : has
    TABLES ||--o{ ORDERS : receives
    ORDERS ||--o{ ORDER_ITEMS : contains
    PRODUCTS ||--o{ ORDER_ITEMS : sold_as
```

### Indices relevantes

Ademas de claves primarias y foraneas, el proyecto ahora incluye indices de rendimiento orientados a consultas reales:

- `categories(restaurant_id, sort_order)`
- `products(category_id, is_available, name)`
- `orders(restaurant_id, created_at)`
- `orders(restaurant_id, status, created_at)`

Estos indices favorecen:

- listado ordenado de categorias por restaurante;
- carga de productos disponibles por categoria y ordenados por nombre;
- consultas de ordenes por restaurante, fecha y estado;
- reportes y paneles operativos.

## 6. Inicializacion del dominio

### Registro de usuario

El flujo de registro esta manejado por rutas de autenticacion con Volt.

Cuando un usuario se registra:

1. Laravel dispara el evento `Registered`.
2. `AppServiceProvider` escucha ese evento.
3. El listener `CreateRestaurantForNewUser` crea automaticamente un restaurante por defecto para el usuario.

Esto evita que el panel administrativo quede sin contexto de restaurante.

## 7. Rutas y modulos

### 7.1 Rutas publicas

Definidas en `routes/web.php`.

- `/` muestra la vista de bienvenida.
- `/m/{restaurant:slug}` muestra la carta publica del restaurante.
- `/m/{restaurant:slug}/{qr?}` muestra la carta publica identificando opcionalmente una mesa.
- `POST /m/{restaurant:slug}/order` recibe el pedido enviado desde la mesa.

### 7.2 Rutas autenticadas

Protegidas por middleware `auth` y `verified`.

- `/dashboard`: resumen del negocio.
- `/restaurant`: configuracion del restaurante.
- `/menu`: administracion de categorias y productos.
- `/tables`: CRUD de mesas.
- `/orders`: panel y detalle de ordenes.
- `/reports`: reportes del negocio.

### 7.3 Rutas de autenticacion

Definidas en `routes/auth.php` mediante Volt:

- login
- registro
- recuperacion de password
- reset de password
- confirmacion de password
- verificacion de email

## 8. Controladores y su funcion

### 8.1 DashboardController

Archivo: `app/Http/Controllers/DashboardController.php`

Responsabilidad:

- cargar un resumen rapido del restaurante del usuario;
- construir checklist de onboarding operativo.

Datos que calcula:

- numero de categorias;
- numero de productos;
- categorias sin productos;
- URL publica del menu;
- checklist de configuracion recomendada.

### 8.2 RestaurantController

Archivo: `app/Http/Controllers/RestaurantController.php`

Responsabilidad:

- editar datos del restaurante;
- actualizar nombre, slug, WhatsApp y logo.

Detalles funcionales:

- valida slug con formato SEO;
- asegura unicidad del slug;
- gestiona subida, reemplazo y eliminacion de logo en almacenamiento publico.

### 8.3 MenuController

Archivo: `app/Http/Controllers/MenuController.php`

Responsabilidad:

- gestionar categorias y productos del restaurante autenticado.

Funciones principales:

- listar categorias con conteo de productos;
- crear, editar y eliminar categorias;
- mostrar productos de una categoria;
- crear, editar y eliminar productos;
- alternar disponibilidad de un producto;
- almacenar imagenes en disco `public`.

Control de acceso:

- todas las operaciones validan que la categoria o producto pertenezcan al restaurante del usuario.

### 8.4 PublicMenuController

Archivo: `app/Http/Controllers/PublicMenuController.php`

Responsabilidad:

- servir la carta publica para clientes.

Funcionamiento:

- recibe un restaurante por slug;
- si llega QR, busca la mesa correspondiente;
- consulta categorias que realmente tienen productos disponibles;
- carga productos disponibles con eager loading;
- renderiza la vista publica del menu.

### 8.5 OrderController

Archivo: `app/Http/Controllers/OrderController.php`

Responsabilidad:

- recibir pedidos publicos;
- mostrar detalle de ordenes;
- actualizar su estado.

#### Flujo `store()`

1. valida `table_qr`, items y notas;
2. busca la mesa por `qr_code` dentro del restaurante;
3. carga en una sola consulta todos los productos solicitados;
4. valida que esos productos pertenezcan al restaurante;
5. crea la orden en transaccion;
6. crea los `order_items`;
7. calcula y guarda total;
8. marca la mesa como ocupada;
9. responde JSON con numero de orden y total.

#### Operaciones privadas

- `index()`: hoy solo retorna la vista, porque la carga real vive en Livewire;
- `show()`: muestra detalle de una orden;
- `updateStatus()`: cambia el estado de una orden;
- `markAsPaid()`: cierra la cuenta y libera mesa;
- `cancel()`: cancela y libera mesa si corresponde.

### 8.6 TableController

Archivo: `app/Http/Controllers/TableController.php`

Responsabilidad:

- administrar mesas y QR del restaurante.

Funciones:

- listar mesas con orden activa actual;
- crear mesa validando numero unico por restaurante;
- editar y eliminar mesas;
- generar QR individual;
- mostrar QR para impresion;
- empaquetar todos los QRs del restaurante en ZIP.

### 8.7 ReportsController

Archivo: `app/Http/Controllers/ReportsController.php`

Responsabilidad:

- construir reportes de ventas para un rango de fechas.

Metricas calculadas:

- ventas totales del periodo;
- numero de ordenes pagadas;
- ticket promedio;
- ordenes pendientes del dia;
- comparacion contra periodo anterior;
- ventas por dia;
- productos mas vendidos;
- ventas por hora;
- mesas mas productivas;
- ventas y ordenes pagadas de hoy.

Observacion:

- `exportExcel()` y `exportPdf()` aparecen como placeholders y aun no implementan generacion real de archivos.

## 9. Livewire y comportamiento interactivo

### OrdersPanel

Archivo: `app/Livewire/OrdersPanel.php`

Responsabilidad:

- operar como panel vivo de ordenes dentro de `/orders`.

Caracteristicas:

- actualizacion automatica con `wire:poll.5s`;
- filtros por estado;
- carga eager de mesa, items y productos;
- estadisticas operativas agregadas;
- deteccion de nuevas ordenes pendientes con evento `new-order-received`.

Optimizaciones aplicadas:

- se redujeron columnas consultadas;
- se consolidaron estadisticas en una sola consulta agregada;
- se elimino trabajo duplicado del controlador de ordenes.

## 10. Vistas y experiencia de usuario

### Vista publica del menu

Archivo principal: `resources/views/public/menu.blade.php`

Comportamiento:

- muestra branding del restaurante;
- lista categorias y productos disponibles;
- si la URL viene con QR, habilita carrito y envio de pedido;
- si no viene con QR, puede mostrar enlace a WhatsApp;
- usa una experiencia pensada para movil y mesa fisica.

### Panel de ordenes

Archivo principal: `resources/views/livewire/orders-panel.blade.php`

Comportamiento:

- presenta estadisticas del dia;
- permite filtrar por estado;
- muestra tarjetas de orden con hora, items, total y acciones de avance.

### Detalle de orden

Archivo principal: `resources/views/orders/show.blade.php`

Comportamiento:

- muestra informacion completa de una orden;
- detalla productos, cantidades, subtotales y notas;
- habilita acciones segun el estado actual.

### Componente reutilizable de estado

Archivo principal: `resources/views/components/order-status-badge.blade.php`

Responsabilidad:

- unificar representacion visual del estado de una orden;
- evitar logica repetida de color, icono y etiqueta en varias vistas.

## 11. Flujos funcionales detallados

### 11.1 Flujo de onboarding del restaurante

1. un usuario se registra;
2. se crea automaticamente `Mi Restaurante`;
3. el usuario entra al dashboard;
4. el dashboard muestra checklist de configuracion;
5. el usuario configura logo, slug y WhatsApp;
6. crea categorias y productos;
7. crea mesas y descarga sus QRs.

### 11.2 Flujo de pedido desde una mesa

1. el cliente escanea el QR de una mesa;
2. abre `/m/{slug}/{qr}`;
3. el menu publico identifica el restaurante y la mesa;
4. el cliente agrega productos al carrito;
5. el frontend envia `POST /m/{slug}/order`;
6. el backend valida productos y mesa;
7. se crea la orden y sus items;
8. la mesa pasa a estado ocupada;
9. el panel de ordenes detecta la nueva orden.

### 11.3 Flujo operativo interno de una orden

Estados normales:

`pending -> confirmed -> preparing -> ready -> delivered -> paid`

Camino alternativo:

`pending/confirmed/preparing/ready/delivered -> cancelled`

Efectos secundarios:

- al pagar, la mesa se libera;
- al cancelar, la mesa se libera si no tiene otras ordenes activas.

### 11.4 Flujo de reportes

1. el usuario entra a reportes;
2. selecciona rango de fechas;
3. el controlador agrupa ordenes pagadas del periodo;
4. la vista muestra metricas globales, productos, horarios y mesas top.

## 12. Datos demo y entorno local

### Seeder principal

`DatabaseSeeder` llama a `DemoSeeder`.

### DemoSeeder crea:

- usuario demo verificado;
- restaurante demo;
- categorias de ejemplo;
- productos de ejemplo.

Credenciales demo:

- email: `demo@menu-saas.test`
- password: `password`

Menu publico demo:

- `/m/la-terraza-demo`

## 13. Comandos utiles

### Instalacion inicial

```powershell
composer install
php artisan key:generate
php artisan migrate
npm install
npm run build
```

### Poblar datos demo

```powershell
php artisan db:seed
```

### Desarrollo local

```powershell
php artisan serve
npm run dev
```

### Ejecutar pruebas

```powershell
php artisan test
```

Nota operativa:

- si falta `public/build/manifest.json`, primero ejecutar `npm run build`.

## 14. Decisiones tecnicas relevantes

### 14.1 Laravel + Blade + Livewire

Esta combinacion permite mantener un enfoque server-driven con muy poca complejidad de frontend comparado con una SPA completa.

### 14.2 Un restaurante por usuario

La arquitectura actual asume un modelo simple de tenancy donde cada usuario propietario administra un unico restaurante.

### 14.3 QR por mesa

Cada mesa tiene un `qr_code` unico que permite conectar un pedido con una mesa fisica sin exigir autenticacion al cliente final.

### 14.4 Ordenes con snapshot economico

`order_items` guarda `unit_price` y `subtotal`, lo que protege el historial aunque el producto cambie de precio luego.

## 15. Optimizaciones ya aplicadas

Durante esta sesion se dejaron aplicadas varias mejoras:

- carga de productos de pedidos en lote dentro de `OrderController::store()` para evitar N+1;
- consolidacion de estadisticas del panel en una consulta agregada;
- eliminacion de trabajo muerto en `OrderController@index()`;
- centralizacion de estados activos en `Order::ACTIVE_STATUSES`;
- centralizacion de la presentacion de estado en `Order` y en un componente Blade reutilizable;
- indices adicionales para mejorar consultas frecuentes.

## 16. Limitaciones o puntos pendientes

- exportacion Excel y PDF en reportes aun no implementada realmente;
- algunas vistas todavia contienen logica de acciones por estado que podria centralizarse mas;
- no hay evidencia en este resumen de autorizaciones avanzadas por roles, solo validacion por pertenencia al restaurante;
- el proyecto esta fuertemente orientado a un unico restaurante por usuario.

## 17. Resumen ejecutivo

En su estado actual, el proyecto es una plataforma funcional para operar un menu digital con flujo de pedidos por mesa. El dominio esta bien definido alrededor de restaurante, mesas, productos y ordenes. La cara publica esta enfocada al cliente final y la cara privada al propietario. Livewire aporta reactividad al panel de ordenes sin introducir la complejidad de una SPA completa. La base tecnica es consistente para seguir creciendo hacia reportes mas completos, exportaciones reales y una gestion operativa mas avanzada.
