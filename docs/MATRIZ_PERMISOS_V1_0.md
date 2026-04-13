# Matriz de Permisos v1.0

## Roles evaluados

- `owner`
- `manager`
- `waiter`
- `cashier`
- `kitchen`

## Regla base

La matriz aplica sobre la sucursal activa del usuario. El plan del propietario habilita capacidades del restaurante y el rol determina el acceso operativo dentro de esa sede.

## Matriz por modulo

| Modulo / Accion | Owner | Manager | Waiter | Cashier | Kitchen |
|---|---|---|---|---|---|
| Ver dashboard operativo | Si | Si | Si | Si | Si |
| Ver checklist de inicio | Si | Si | No | No | No |
| Ver perfil y contexto operativo | Si | Si | Si | Si | Si |
| Cambiar entre sedes accesibles | Si | Si, si tiene mas de una | Si, si tiene mas de una | Si, si tiene mas de una | Si, si tiene mas de una |
| Crear nuevas sucursales | Si, si el plan lo permite | No | No | No | No |
| Editar datos del restaurante | Si | Si | No | No | No |
| Gestionar menu | Si | Si | No | No | No |
| Gestionar promociones | Si | Si | No | No | No |
| Gestionar personal | Si | No | No | No | No |
| Asignar o reemplazar gerente | Si | No | No | No | No |
| Ver gerente actual de la sucursal | Si | Si | Si | Si | Si |
| Gestionar mesas | Si | Si | Si | No | No |
| Descargar QR de mesas | Si | Si | Si | No | No |
| Usar panel de mesero | Si | Si | Si | No | No |
| Ver pedidos generales | Si | Si | No | No | No |
| Ver superficie de cocina | Si | Si | No | No | Si |
| Ver detalle de pedidos | Si | Si | No | No | Si |
| Avanzar estados de pedido | Si | Si | No | No | Si |
| Cancelar pedidos | Si | Si | No | No | No |
| Cobrar pedidos | Si | Si | No | Si | No |
| Emitir recibos | Si | Si | No | Si | No |
| Ver reportes | Si | Si | No | No | No |
| Exportar reportes | Si | Si | No | No | No |
| Ver panel admin global | No | No | No | No | No |

## Notas de interpretacion

### Owner

Tiene control total de la sucursal y del personal. Es el unico que administra equipo operativo y gerente.

### Manager

Administra la operacion local de la sucursal, pero no la estructura de personal.

### Waiter

Se enfoca en atencion de mesas y toma de pedidos operativos desde su superficie correspondiente.

### Cashier

Opera exclusivamente sobre cobros y recibos.

### Kitchen

Trabaja sobre preparacion y avance de estados, usando la superficie dedicada de cocina.

## Restricciones transversales

- una sucursal solo puede tener un gerente activo;
- las asignaciones se aplican por sucursal, no globalmente al usuario;
- una cuenta no debe reutilizarse entre propietarios distintos;
- el personal operativo no administra personal;
- el acceso siempre depende de la sede activa actual.