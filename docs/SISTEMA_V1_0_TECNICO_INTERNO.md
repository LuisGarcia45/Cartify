# Menu SaaS v1.0

## Guia Tecnica Interna

## 1. Objetivo del documento

Este documento describe la arquitectura funcional y tecnica que el equipo de desarrollo, soporte y mantenimiento debe entender para operar correctamente Menu SaaS v1.0.

Complementa el documento general del sistema y se enfoca en decisiones internas, componentes criticos y reglas que no deben romperse.

## 2. Arquitectura base

El sistema esta implementado como monolito Laravel con Blade y Livewire.

### Stack principal

- PHP 8.2
- Laravel 12
- Livewire 3
- Volt para auth
- Blade
- Vite
- Tailwind CSS
- Laravel Reverb + Echo para realtime
- PHPUnit para regression suite

## 3. Capas relevantes

### HTTP

- controladores en `app/Http/Controllers`
- middleware por autenticacion, plan y rol

### Dominio

- modelos Eloquent en `app/Models`
- servicios operativos en `app/Services`
- eventos y listeners en `app/Events` y `app/Listeners`

### UI

- vistas Blade en `resources/views`
- componentes Livewire en `app/Livewire`
- templates Livewire en `resources/views/livewire`

### Persistencia

- migraciones en `database/migrations`
- seeders en `database/seeders`
- factories en `database/factories`

## 4. Entidades de dominio clave

### User

Responsable de:

- identidad autenticada;
- plan del propietario;
- resolucion de restaurantes accesibles;
- resolucion de sucursal activa;
- resolucion del rol en la sucursal activa.

Puntos criticos:

- `currentRestaurant()`
- `accessibleRestaurantsQuery()`
- `restaurantRole()`
- `hasFeatureForRestaurant()`

### Restaurant

Entidad central del dominio.

Responsable de:

- propiedad;
- agrupacion de categorias, productos, mesas, pedidos y promociones;
- relacion con `managerAssignment()` y `staffAssignments()`.

### RestaurantStaffAssignment

Tabla pivote de seguridad operativa.

Responsable de:

- relacion usuario-sucursal;
- definicion de rol por sucursal;
- soporte del modelo multi-sede.

Roles soportados:

- `owner`
- `manager`
- `waiter`
- `cashier`
- `kitchen`

### Order

Agregado de negocio principal para operacion diaria.

Debe centralizar:

- estados;
- transiciones;
- marcacion de pago;
- coherencia de numero correlativo;
- consulta de ordenes activas y del dia;
- disparo de auditoria operativa.

### OrderActionLog

Bitacora de acciones operativas.

Acciones cubiertas en v1.0:

- cambio de estado;
- cobro;
- edicion de pedido;
- aplicacion de descuento;
- revocacion de descuento.

## 5. Regla estructural central

La capacidad funcional y la autorizacion se definen por dos ejes distintos:

- el plan del propietario decide que capacidades tiene la sucursal;
- el rol operativo decide que puede hacer el usuario en la sucursal activa.

Esto no debe mezclarse.

## 6. Sucursal activa

La aplicacion usa `active_restaurant_id` en sesion para resolver contexto operativo.

Flujo:

1. se determina restaurante accesible actual;
2. si hay `active_restaurant_id`, se intenta usar;
3. si no existe o ya no aplica, se usa la primera sucursal accesible;
4. las vistas, paneles y permisos se recalculan con esa sede.

Implicacion tecnica:

- paneles Livewire deben resincronizarse con `Auth::user()->restaurant`;
- no confiar en modelos hidratados si la sede puede cambiar en otra pestaña.

## 7. Autorizacion

### Middleware y puertas funcionales

La autorizacion se apoya en:

- `auth`
- `verified`
- `restaurant.user`
- `feature:*`
- `restaurant.role:*`
- `admin`

### Regla por rol

- `owner`: control total de la sucursal, incluyendo personal
- `manager`: control operativo total salvo personal
- `waiter`: mesas y panel de mesero
- `cashier`: cobros
- `kitchen`: cocina y estados operativos

## 8. Multi-sucursal

### Principio

El sistema soporta multiples sucursales para un mismo propietario, no un ecosistema compartido entre propietarios distintos.

### Regla de aislamiento

No se puede reutilizar como staff un correo existente que ya pertenezca operativamente a otro propietario.

La logica de bloqueo esta en el flujo de asignacion de personal y es parte de la seguridad de datos v1.0.

### Implicacion

- mismo usuario puede trabajar en varias sucursales del mismo dueño;
- mismo usuario no debe cruzar a restaurantes de otro dueño.

## 9. Gerente

### Objetivo

Introducir un administrador operativo local por debajo del propietario.

### Reglas

- maximo un gerente por sucursal;
- puede ver y operar configuracion local, menu, promociones, mesas, pedidos, cobros y reportes;
- no puede administrar personal;
- se muestra como responsable visible en perfil, staff y gestion de restaurantes.

### Flujos implementados

- alta y reemplazo desde personal;
- atajo directo desde Mis restaurantes;
- visualizacion dedicada del gerente actual.

## 10. Pedidos y auditoria

### Estados

- `pending`
- `confirmed`
- `preparing`
- `ready`
- `delivered`
- `paid`
- `cancelled`

### Invariantes

- no actualizar `status` directamente fuera del dominio;
- usar transiciones del modelo `Order`;
- `markAsPaid()` centraliza reglas de cobro;
- las acciones relevantes deben registrar auditoria;
- la liberacion de mesa depende de que no queden otras ordenes activas.

### Servicios relacionados

- `OrderEditingService`
- `OrderPricingService`
- `ProductInventoryService`

## 11. Cocina

La superficie `/kitchen` reutiliza el panel de pedidos en modo especializado.

Regla importante:

- usuarios solo cocina deben ir a la superficie de cocina y no al panel general de pedidos.

## 12. Cobros y reportes

### Cobros

- usuarios `owner`, `manager` y `cashier` pueden operar pagos;
- los pagos registran metodo y usuario cobrador cuando aplica;
- el recibo se emite desde flujo controlado.

### Reportes

- disponibles para `owner` y `manager` cuando la sucursal soporta reportes avanzados;
- deben normalizar filtros invalidos en backend;
- usan solo pedidos pagados como base del analisis.

## 13. Realtime

El panel de pedidos usa broadcasting por restaurante.

Dependencias de desarrollo:

- `php artisan reverb:start`
- Echo y Pusher en frontend

Regla de mantenimiento:

- si realtime no esta disponible, el frontend debe degradar con polling ligero y observabilidad basica.

## 14. Seeders y datos demo

El seeder demo actual soporta:

- usuarios por plan;
- restaurantes demo;
- categorias, productos, mesas y pedidos;
- personal demo por rol;
- gerentes por restaurante.

Uso recomendado:

- soporte funcional;
- pruebas manuales de roles;
- demostraciones internas.

## 15. Suite de pruebas

La regression suite cubre de forma relevante:

- permisos por rol;
- restricciones del gerente;
- reemplazo de gerente;
- aislamiento entre propietarios;
- multi-sucursal;
- dashboard;
- auditoria de pedidos.

Antes de cambios delicados, priorizar estas suites:

- `RestaurantStaffAccessTest`
- `ManagedRestaurantsTest`
- `DashboardTest`
- pruebas de pedidos, pagos y perfil segun el area afectada

## 16. Riesgos tecnicos y decisiones a preservar

### Agrupaciones SQL con PostgreSQL

Las relaciones con orden por defecto no deben contaminar queries agrupadas. Ya hubo una regresion por `orderBy('id')` heredado en desglose de roles y se corrigio usando `reorder(...)` antes del `groupBy(...)`.

### N+1 en contexto multi-sucursal

La carga de restaurantes accesibles debe mantener eager loading de `managerAssignment.user` para no introducir consultas por tarjeta en perfil y gestion de restaurantes.

### No romper el dominio de pedidos

Cambios de estado, cobros y descuentos deben seguir pasando por dominio o servicios centrales. Evitar reintroducir escrituras ad hoc desde controladores o componentes.

## 17. Checklist de mantenimiento para cambios futuros

- verificar si el cambio depende del plan del propietario o del rol operativo;
- comprobar que el contexto usa la sucursal activa correcta;
- revisar que no se rompa el aislamiento entre propietarios;
- mantener la unicidad del gerente por sucursal;
- validar auditoria cuando el cambio afecte pedidos o cobros;
- ejecutar pruebas focalizadas del area y luego suite transversal minima.

## 18. Resumen tecnico

Menu SaaS v1.0 es un monolito Laravel con Livewire que basa su seguridad y operacion en tres piezas:

- propietario del restaurante;
- sede activa;
- rol operativo por sucursal.

Si alguna de esas tres capas se rompe o se mezcla, se rompe la coherencia funcional del producto. Ese es el eje que debe preservarse en toda evolucion posterior.