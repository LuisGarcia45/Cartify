# Sistema Restaurante SaaS

## Módulos

### 1. Core - Vender (Gratis)
**Bloque de valor:** publicar la carta digital del restaurante y captar pedidos o consultas sin fricción.

**Incluye:**
- Gestión de categorías y productos
- Vista pública del menú por slug
- Botón WhatsApp para pedidos
- Configuración básica del restaurante: nombre, logo, slug y WhatsApp
- 1 restaurante por cuenta

**Resultado esperado:** el negocio ya puede compartir su carta por enlace o QR simple y convertir visitas en conversaciones por WhatsApp.

### 2. Básico - Operar (S/39)
**Bloque de valor:** gestionar la operación diaria dentro del local con flujo manual asistido por el sistema.

**Incluye:**
- Panel de mesero desde móvil
- Registro de pedidos por mesa
- Búsqueda rápida de productos
- Gestión de órdenes con estados
- Pestaña de cobros por mesa
- Boleta simple imprimible
- Panel operativo de cocina/órdenes
- Notificaciones sonoras
- Hasta 10 mesas

**Resultado esperado:** el restaurante ya puede tomar, organizar y avanzar pedidos desde el sistema sin depender solo de WhatsApp.

### 3. Profesional - Automatizar y Analizar (S/79)
**Bloque de valor:** reducir trabajo manual y obtener mejor lectura del negocio.

**Incluye:**
- Pedidos autónomos por QR en mesa
- Carrito de compras para clientes
- QR por mesa
- Mesas ilimitadas
- Reportes avanzados por período
- Top productos y mesas
- Exportación Excel/PDF

**Resultado esperado:** el restaurante automatiza parte de la toma de pedidos y accede a información útil para decidir mejor.

### 4. Completo - Escalar (S/149)
**Bloque de valor:** gestionar más de una sede desde la misma cuenta.

**Incluye:**
- Múltiples restaurantes por usuario
- Cambio de restaurante activo
- Dashboard consolidado
- API para integraciones

**Resultado esperado:** el negocio puede operar varias sucursales bajo una sola cuenta y crecer sin separar la gestión.

### Criterio de Distribución
- Cada plan debe resolver un problema completo por sí mismo.
- No se reparten funciones que dependan demasiado unas de otras entre planes distintos.
- Core vende.
- Básico opera.
- Profesional automatiza y analiza.
- Completo escala.

---

## Entidades

### User
- Propietario del sistema
- Usuario admin del SaaS o propietario de restaurantes
- 1 usuario → 1 o N restaurantes según plan
- El contexto operativo usa un restaurante activo

### Restaurant
- Entidad central del negocio
- Tiene: nombre, slug único, WhatsApp, logo
- Agrupa: categorías, productos, mesas, órdenes

### Category
- Agrupa productos del menú
- Tiene: nombre, sort_order
- Pertenece a: restaurante

### Product
- Item vendible del menú
- Tiene: nombre, descripción, precio, imagen, is_available
- Pertenece a: categoría

### Table
- Mesa física del restaurante
- Tiene: número único, qr_code UUID, status, capacity
- Estados: available | occupied | reserved

### Order
- Pedido completo de una mesa
- Tiene: order_number (#001 correlativo diario), total, notes
- Pertenece a: restaurante, mesa
- Contiene: order_items

### OrderItem
- Producto individual dentro de una orden
- Snapshot económico: guarda unit_price y subtotal históricos
- Protege historial si el producto cambia de precio

---

## Reglas de Negocio

### Restaurante
- Slug generado automáticamente si no existe
- Slug debe ser único y formato SEO
- WhatsApp formateado automáticamente (solo números)
- Se crea automáticamente al registrar usuario

### Categorías
- sort_order asignado automáticamente si no se proporciona
- Solo se muestran públicamente si tienen productos disponibles

### Productos
- Precio guardado como decimal(8,2)
- is_available controla visibilidad pública
- La imagen se almacena en storage/public

### Mesas
- Número único por restaurante
- qr_code UUID generado al crear
- Solo puede tener 1 orden activa a la vez

### Órdenes
- Número correlativo por restaurante y por día (#001, #002...)
- Total calculado sumando subtotales de items
- OrderItems guardan precio histórico (snapshot)
- Mesa se marca ocupada al crear orden
- Mesa se libera al pagar o cancelar (si no hay otras activas)

### Estados de Orden
**Flujo normal:**
pending → confirmed → preparing → ready → delivered → paid

**Cancelación:**
Desde cualquier estado → cancelled

**Efectos:**
- Al pagar: mesa → available
- Al cancelar: mesa → available (si no hay otras órdenes activas)

---

## Estados y Transiciones

### Order Status

| Estado | Descripción | Acción siguiente |
|--------|-------------|------------------|
| pending | Recibida, esperando confirmación | → confirmed o cancelled |
| confirmed | Aceptada por el restaurante | → preparing |
| preparing | En cocina | → ready |
| ready | Lista para servir | → delivered |
| delivered | Servida en mesa | → paid |
| paid | Pagada y cerrada | [fin] |
| cancelled | Cancelada | [fin] |

### Table Status

| Estado | Descripción |
|--------|-------------|
| available | Libre para ocupar |
| occupied | Tiene orden activa |
| reserved | Reservada (futuro) |

---

## Flujos Principales

### 1. Onboarding Restaurante
1. Usuario se registra
2. Sistema crea restaurante por defecto
3. Dashboard muestra checklist:
   - Subir logo
   - Configurar WhatsApp
   - Crear categorías
   - Agregar productos
   - Crear mesas
4. Al completar 100%: ocultar checklist, mostrar métricas

### 2. Pedido con Mesero (BÁSICO)
1. Mesero abre panel móvil
2. Selecciona mesa
3. Busca/selecciona productos
4. Agrega al pedido de la mesa
5. Envía a cocina
6. Orden → pending
7. Panel de cocina recibe notificación sonora

### 3. Pedido Autónomo (PROFESIONAL)
1. Cliente escanea QR de mesa
2. Abre menú público con carrito habilitado
3. Agrega productos
4. Envía pedido
5. Backend valida productos pertenecen al restaurante
6. Crea orden + items en transacción
7. Mesa → occupied
8. Panel detecta nueva orden (polling 5s)
9. Notificación sonora

### 4. Ciclo Operativo de Orden
1. Mesero/Cliente crea orden → pending
2. Staff confirma → confirmed
3. Cocina inicia → preparing
4. Cocina completa → ready
5. Mesero entrega → delivered
6. Caja/Cobros revisa total por mesa
7. Staff marca como pagado → paid
8. Sistema libera mesa

### 5. Cobro y Boleta
1. Staff abre la pestaña Cobros
2. Revisa órdenes entregadas pendientes de cierre
3. Marca la cuenta como pagada
4. Sistema libera la mesa
5. Puede abrir e imprimir una boleta simple

### 6. Cancelación
1. Staff cancela orden → cancelled
2. Si no hay otras órdenes activas: mesa → available

### 7. Reportes
1. Usuario selecciona rango fechas
2. Sistema consulta órdenes pagadas
3. Calcula:
   - Ventas totales
   - Ticket promedio
   - Comparación vs período anterior
   - Top 10 productos
   - Top 5 mesas
   - Ventas por hora/día

---

## Prioridades de Desarrollo

### ✅ Completado
1. Menú digital público
2. CRUD categorías/productos
3. Gestión de mesas + QR
4. Sistema de pedidos autónomos
5. Panel de órdenes con Livewire
6. Dashboard de reportes
7. Notificaciones sonoras
8. Pestaña de cobros + boleta simple

### 🔨 En Desarrollo
1. **Panel de Mesero** (prioridad alta)
   - Optimizado para móvil
   - Búsqueda rápida de productos
   - Agregar a pedido sin scanner

2. **Dashboard Mejorado**
   - Ocultar checklist al completar
   - Mostrar métricas del día
   - Accesos rápidos

3. **Impresión de Tickets**
   - PDF para cocina
   - Formato térmico 58mm/80mm
   - Auto-impresión al confirmar

### 📋 Pendiente
4. Sistema de planes (límites por features)
5. Multi-usuario (roles: admin, mesero, cocina)
6. Multi-sucursal
7. Módulo contable
8. API para integraciones

---

## Constraints Técnicos

### Performance
- Eager loading en consultas de menú público
- Índices en: (restaurant_id, created_at), (restaurant_id, status, created_at)
- Polling óptimo: 5 segundos para panel órdenes

### Seguridad
- Validar productos pertenecen al restaurante en cada pedido
- Validar mesa pertenece al restaurante
- QR codes son UUID únicos

### UX
- Menú público optimizado para móvil
- Panel mesero: tocar producto = agregar
- Panel cocina: notificación sonora al llegar orden
- Máximo 2 segundos entre notificaciones (anti-spam)