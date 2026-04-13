# Documentacion del Sistema v1.0

## Indice

- [1. Identidad del producto](#1-identidad-del-producto)
- [2. Objetivo funcional](#2-objetivo-funcional)
- [3. Stack tecnologico](#3-stack-tecnologico)
- [4. Estructura general del proyecto](#4-estructura-general-del-proyecto)
- [5. Modulos funcionales v1.0](#5-modulos-funcionales-v10)
- [6. Modelo operativo del sistema](#6-modelo-operativo-del-sistema)
- [7. Roles y permisos](#7-roles-y-permisos)
- [8. Planes y capacidades](#8-planes-y-capacidades)
- [9. Reglas de negocio v1.0](#9-reglas-de-negocio-v10)
- [10. Flujo general del sistema](#10-flujo-general-del-sistema)
- [11. Rutas principales](#11-rutas-principales)
- [12. Realtime y sincronizacion](#12-realtime-y-sincronizacion)
- [13. Reportes, exportaciones y documentos](#13-reportes-exportaciones-y-documentos)
- [14. Datos demo y soporte de pruebas](#14-datos-demo-y-soporte-de-pruebas)
- [15. Consideraciones arquitectonicas de v1.0](#15-consideraciones-arquitectonicas-de-v10)
- [16. Limites y definicion de version 1.0](#16-limites-y-definicion-de-version-10)
- [17. Resumen ejecutivo](#17-resumen-ejecutivo)

## 1. Identidad del producto

Menu SaaS v1.0 es una plataforma web para restaurantes orientada a operar carta digital, mesas, pedidos, cobros, reportes y administracion interna por sucursal.

El sistema tiene tres superficies principales:

- superficie publica para clientes que consultan la carta y crean pedidos;
- superficie privada para propietarios y personal operativo del restaurante;
- superficie administrativa del sistema para usuarios internos con privilegios globales.

En esta version 1.0 el sistema ya contempla escenarios de una sola sucursal y multi-sucursal, con permisos operativos diferenciados por sede activa.

## 2. Objetivo funcional

El producto busca resolver el ciclo operativo completo de un restaurante desde una sola aplicacion:

- publicacion de carta digital por slug publico;
- acceso por QR de mesa;
- recepcion de pedidos desde cliente o personal;
- seguimiento del estado de preparacion;
- cobro y emision de comprobante;
- analitica y reportes;
- administracion de personal por sucursal;
- operacion multi-sucursal bajo el mismo propietario.

## 3. Stack tecnologico

### Backend

- PHP 8.2
- Laravel 12
- Eloquent ORM
- Laravel Events / Listeners
- Laravel Reverb para realtime
- Laravel Tinker para tareas de inspeccion y soporte

### Frontend

- Blade para render del lado servidor
- Livewire 3 para paneles interactivos
- Volt para pantallas de autenticacion
- Vite para build de assets
- Tailwind CSS para estilos

### Librerias y dependencias relevantes

- `livewire/livewire`
- `livewire/volt`
- `laravel/reverb`
- `pusher/pusher-php-server`
- `chillerlan/php-qrcode`
- `barryvdh/laravel-dompdf`
- `yajra/laravel-datatables-oracle`
- `chart.js`
- `laravel-echo`
- `pusher-js`
- `iconify-icon`

### Herramientas de desarrollo

- PHPUnit 11
- Laravel Pint
- Faker
- Collision
- Pail
- Concurrently

## 4. Estructura general del proyecto

### Backend de negocio

- `app/Http/Controllers`: controladores HTTP
- `app/Models`: entidades y reglas de dominio
- `app/Services`: logica operativa encapsulada
- `app/Livewire`: paneles reactivos de gestion
- `app/Events` y `app/Listeners`: eventos de negocio y realtime

### Presentacion

- `resources/views`: vistas Blade generales
- `resources/views/livewire`: templates de componentes Livewire
- `resources/views/components`: componentes reutilizables
- `resources/css` y `resources/js`: assets compilados por Vite

### Persistencia

- `database/migrations`: esquema
- `database/seeders`: datos demo y soporte de prueba
- `database/factories`: factories para tests

### Entradas del sistema

- `routes/web.php`: rutas publicas, privadas y admin
- `routes/auth.php`: autenticacion
- `routes/channels.php`: canales de broadcasting

## 5. Modulos funcionales v1.0

### 5.1 Gestion de cuenta y perfil

Permite autenticacion, verificacion, perfil y visualizacion del contexto operativo actual.

Incluye:

- usuario autenticado;
- nivel de plan;
- sucursal activa;
- rol operativo en la sucursal activa;
- listado de sucursales accesibles;
- gerente visible por sucursal cuando exista.

### 5.2 Gestion de restaurantes

Permite:

- crear restaurante base al registrar usuario;
- administrar datos del restaurante;
- cambiar entre sucursales accesibles;
- crear nuevas sucursales si el plan lo soporta;
- ver gerente actual de cada sucursal;
- abrir flujo directo de reemplazo de gerente.

### 5.3 Carta digital

Permite:

- gestionar categorias;
- gestionar productos;
- controlar disponibilidad;
- soportar stocks cuando aplica;
- publicar carta por slug publico.

### 5.4 Promociones

Permite crear y mostrar promociones en carta publica, con configuracion visual y condiciones de publicacion.

### 5.5 Mesas y QR

Permite:

- alta y gestion de mesas;
- descarga de QR individual o masiva;
- asociacion de pedidos a una mesa;
- control de estado operativo de la mesa.

### 5.6 Pedidos

Permite:

- crear pedidos publicos y operativos;
- gestionar items y totales;
- controlar ciclo de vida del pedido;
- editar pedidos cuando aun son editables;
- registrar auditoria operativa;
- sincronizar cambios en tiempo real.

### 5.7 Cocina

Existe una superficie dedicada de cocina que reutiliza el panel de pedidos en modo especializado.

Su objetivo es permitir que usuarios de cocina trabajen sobre estados operativos sin exponer modulos que no les corresponden.

### 5.8 Cobros

Permite:

- listar pedidos cobrables;
- marcar cobro;
- registrar metodo de pago;
- emitir comprobante;
- visualizar ultimo registro de auditoria relacionado al cobro.

### 5.9 Reportes

Permite:

- revisar ventas;
- filtrar por metodo de pago y cobrador;
- exportar PDF y Excel;
- analizar comportamiento de pedidos pagados.

### 5.10 Personal de sucursal

Permite:

- asignar personal operativo por sucursal;
- reutilizar cuentas existentes dentro del mismo grupo de propietario;
- definir rol operativo por sede;
- designar un unico gerente por restaurante;
- reemplazar gerente desde atajos de gestion.

### 5.11 Administracion global

El sistema incluye panel admin para usuarios internos con capacidad de:

- administrar restaurantes del sistema;
- administrar usuarios del sistema;
- modificar nivel de acceso;
- eliminar usuarios o restaurantes bajo control global.

## 6. Modelo operativo del sistema

### 6.1 Conceptos clave

- `User`: identidad autenticada del sistema
- `Restaurant`: sucursal o restaurante operativo
- `RestaurantStaffAssignment`: relacion usuario-sucursal-rol
- `Order`: pedido de una mesa o cliente
- `OrderItem`: linea de pedido
- `Table`: mesa fisica
- `OrderActionLog`: bitacora operativa de acciones sobre pedidos

### 6.2 Sede activa

El sistema siempre opera con una sucursal activa para usuarios de restaurante.

La sucursal activa se resuelve desde sesion usando `active_restaurant_id`. Si no existe preferencia, se usa la primera sucursal accesible.

Consecuencia practica:

- la navegacion;
- el dashboard;
- los permisos;
- la data cargada por paneles

se calculan en funcion de esa sede activa.

### 6.3 Rol por sucursal

El rol no es global al usuario. El rol se calcula por sucursal activa.

Formula conceptual:

`permisos visibles = usuario actual + sede activa + rol en esa sede`

Esto permite que la misma cuenta tenga distintos permisos segun la sucursal en la que este trabajando.

## 7. Roles y permisos

### 7.1 Roles disponibles

- `owner`
- `manager`
- `waiter`
- `cashier`
- `kitchen`

### 7.2 Propietario

Es el titular del restaurante.

Puede:

- operar toda la sucursal;
- administrar configuracion, menu, promociones, mesas, pedidos, cobros y reportes;
- gestionar personal;
- asignar y reemplazar gerente;
- crear nuevas sucursales si su plan lo permite.

### 7.3 Gerente

Es administrador operativo de la sucursal, subordinado al propietario.

Puede:

- operar configuracion local;
- gestionar menu y promociones;
- operar mesas;
- revisar pedidos y cocina;
- gestionar cobros;
- ver reportes.

No puede:

- administrar personal;
- tomar control de la propiedad de la sucursal.

### 7.4 Mesero

Puede usar:

- mesas;
- panel de mesero.

No puede:

- administrar menu;
- acceder a cobros;
- administrar cocina;
- gestionar personal.

### 7.5 Cajero

Puede usar:

- cobros;
- recibos;
- flujo de pago.

No puede:

- administrar menu;
- operar cocina como tal;
- gestionar personal.

### 7.6 Cocina

Puede usar:

- panel de cocina;
- detalle de pedidos;
- avance de estados operativos de preparacion.

No puede:

- cobrar;
- editar configuracion de sucursal;
- gestionar personal.

## 8. Planes y capacidades

El sistema usa niveles de acceso del propietario para determinar capacidades funcionales del restaurante.

Niveles principales:

- `core`
- `basic`
- `professional`
- `complete`
- `system_admin`

Capacidades principales derivadas:

- carta digital;
- gestion de mesas;
- panel de mesero;
- gestion de pedidos;
- QR por mesa;
- reportes avanzados;
- multi-sucursal.

Regla central:

- el plan pertenece al propietario del restaurante;
- el acceso operativo del personal se resuelve por rol sobre la sucursal activa.

## 9. Reglas de negocio v1.0

### 9.1 Reglas de restaurante y sucursal

- cada restaurante pertenece a un propietario;
- un usuario no admin opera sobre una sucursal activa;
- el cambio de sucursal es manual desde Mis restaurantes;
- al cambiar la sucursal, el rol se recalcula automaticamente;
- solo usuarios con acceso a una sucursal pueden activarla.

### 9.2 Reglas de personal

- las asignaciones son por sucursal, no globales al usuario;
- una misma cuenta puede tener roles distintos en distintas sucursales del mismo propietario;
- una sucursal puede tener como maximo un gerente;
- el gerente solo administra esa sucursal;
- la gestion de personal es exclusiva del propietario;
- una cuenta admin no puede ser asignada como personal operativo;
- el propietario no puede asignarse a si mismo como personal operativo.

### 9.3 Regla de aislamiento entre propietarios

En v1.0 queda prohibido reutilizar como personal un correo existente que ya este vinculado a restaurantes de otro propietario.

Esto significa:

- si un correo existe y ya pertenece al ecosistema operativo de otro dueño, la asignacion se rechaza;
- si el correo existe y solo esta vinculado al mismo propietario, se puede reutilizar;
- si el correo no existe, puede crearse una cuenta nueva.

Objetivo:

- evitar conexiones operativas no deseadas entre negocios independientes.

### 9.4 Reglas de pedidos

- el numero de pedido se genera por restaurante y por dia;
- las transiciones de estado deben pasar por metodos del modelo `Order`;
- no debe modificarse `status` de forma directa desde controladores o paneles;
- un pedido pagado o cancelado deja de ser activo;
- la edicion debe revalidar editabilidad dentro de transaccion.

### 9.5 Reglas de mesas

- una mesa con orden activa no debe aceptar otra orden activa;
- cambios manuales de estado deben respetar las ordenes activas existentes;
- el QR identifica operativamente la mesa dentro del restaurante.

### 9.6 Reglas de cobro

- el cobro debe pasar por el flujo de `markAsPaid()`;
- liberar una mesa por cobro depende de que no queden otras ordenes activas relacionadas;
- el metodo de pago queda registrado para reportes.

### 9.7 Reglas de auditoria

Las siguientes acciones deben generar bitacora operativa en `order_action_logs`:

- cambio de estado;
- cobro;
- edicion de pedido;
- aplicacion de descuento manual;
- revocacion de descuento.

### 9.8 Reglas de visualizacion operativa

- el checklist del dashboard solo se muestra a propietario y gerente;
- el conteo de asignaciones en otras sucursales solo se muestra cuando el propietario tiene capacidad multi-sucursal;
- la navegacion y los accesos se recalculan segun rol y sucursal activa.

## 10. Flujo general del sistema

### 10.1 Registro e inicializacion

1. un usuario se registra;
2. el sistema crea automaticamente un restaurante base;
3. el usuario queda con contexto inicial operativo.

### 10.2 Configuracion inicial

1. el propietario completa datos del restaurante;
2. sube logo;
3. define WhatsApp y slug;
4. crea categorias y productos;
5. crea mesas y QR si el plan lo permite.

### 10.3 Operacion diaria

1. clientes o personal generan pedidos;
2. cocina avanza estados;
3. mesero opera mesas y atencion;
4. caja cobra;
5. reportes consolidan ventas pagadas.

### 10.4 Multi-sucursal

1. el usuario cambia a otra sucursal desde Mis restaurantes;
2. se actualiza la sede activa en sesion;
3. el sistema recalcula el rol en esa sede;
4. se actualizan dashboard, navegacion, datos y permisos.

## 11. Rutas principales

### Publicas

- `/`
- `/m/{restaurant:slug}`
- `/m/{restaurant:slug}/{qr?}`
- `POST /m/{restaurant:slug}/order`

### Autenticadas de restaurante

- `/dashboard`
- `/profile`
- `/my-restaurants`
- `/restaurant`
- `/restaurant/staff`
- `/menu`
- `/promotions`
- `/tables`
- `/waiter`
- `/orders`
- `/kitchen`
- `/payments`
- `/reports`

### Admin

- `/admin`
- `/admin/restaurants`
- `/admin/users`

## 12. Realtime y sincronizacion

La operacion de pedidos soporta tiempo real mediante Reverb y Echo.

El panel se apoya en canales privados por restaurante para refrescar cambios operativos sin necesidad de recarga completa.

En desarrollo, la operacion completa espera normalmente estos procesos:

- servidor Laravel;
- Reverb;
- cola;
- logs con Pail;
- Vite.

## 13. Reportes, exportaciones y documentos

El sistema soporta:

- reportes filtrables;
- exportacion Excel;
- exportacion PDF;
- comprobantes de pago.

Estos flujos usan integraciones de backend especializadas como DomPDF y DataTables/consultas estructuradas para explotacion de datos.

## 14. Datos demo y soporte de pruebas

La base puede poblarse con datos demo para validar:

- usuarios por plan;
- restaurantes demo;
- mesas y pedidos de muestra;
- personal demo por rol;
- gerentes por sucursal.

La suite automatizada cubre reglas funcionales clave como:

- permisos por rol;
- reemplazo de gerente;
- aislamiento entre propietarios;
- visualizacion condicional del dashboard;
- comportamiento multi-sucursal;
- auditoria operativa.

## 15. Consideraciones arquitectonicas de v1.0

- el sistema no es una SPA completa; usa Blade + Livewire como enfoque principal;
- la seguridad funcional depende de middleware, sede activa y rol por sucursal;
- la separacion entre propietario y operacion local es una decision central del dominio;
- la auditoria ya forma parte del dominio de pedidos, no de parches en controladores;
- la multi-sucursal existe, pero conservando aislamiento entre propietarios diferentes.

## 16. Limites y definicion de version 1.0

La version 1.0 se considera funcionalmente cerrada con estas capacidades:

- carta digital publica;
- gestion completa de restaurante;
- personal por sucursal;
- rol gerente;
- cocina dedicada;
- cobros;
- reportes;
- auditoria operativa;
- multi-sucursal con aislamiento por propietario.

No implica aun una arquitectura de microservicios, marketplace, franquicias compartidas ni permisos personalizados por accion.

## 17. Resumen ejecutivo

Menu SaaS v1.0 es un sistema monolitico Laravel enfocado en operacion real de restaurantes con estas bases:

- producto multi-rol y multi-sucursal;
- control por propietario y contexto de sede activa;
- permisos por rol operativo;
- carta publica y pedidos por mesa;
- auditoria de pedidos;
- aislamiento entre propietarios distintos;
- soporte de administracion global del sistema.

Su regla estructural mas importante es esta:

el plan define lo que una sucursal puede tener, y el rol en la sede activa define lo que cada usuario puede hacer dentro de ella.