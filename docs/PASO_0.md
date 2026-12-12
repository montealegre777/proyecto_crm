# Paso 0 — Corrección de la base de datos

## Base de partida

Se tomó como base `crm2 (4) (1).sql`, que contiene 27 tablas. Se contrastó contra el diccionario `diccionario proyecto (1).xlsx` (29 entidades) y el modelo `crm actualizado (1).drawio`.

## Problema → solución

| Problema encontrado | Solución aplicada |
|---|---|
| `orden_trabajo` solo conoce el reporte; el reporte no identifica el equipo. | Se agregó `reporte_dano.cod_serial` como FK a `equipo_electronico`. La orden queda relacionada con un equipo a través de `id_reporte`, sin duplicar el serial. |
| Faltaban `notificacion` y `detalle_orden_producto`. | Se crean ambas tablas y sus claves foráneas. |
| No había registro de abonos/pagos parciales. | Se creó `pago`, relacionado con `factura_venta` y `metodo_pago`. `factura_venta.id_metodo` se conserva como campo legado nullable para no perder el dato histórico del dump. Los nuevos pagos se registran en `pago`. |
| El stock no tenía mínimo ni historial de movimientos. | Se añadió `producto.stock_minimo` y se creó `movimiento_inventario` para entradas, salidas y ajustes. El movimiento y la actualización del saldo deben ejecutarse en una misma transacción PDO. |
| `rol` tenía un solo `id_permiso`. | Se creó `rol_permiso` (N:M) y se conserva `permiso_rol` como catálogo de permisos. La migración copia las asociaciones existentes antes de retirar `rol.id_permiso`. |
| `proveedor` apuntaba a un solo producto. | Se creó `proveedor_producto` (N:M). La migración copia la relación antigua antes de retirar `proveedor.id_producto`. |
| `equipo_electronico` admitía un solo accesorio. | Se creó `equipo_accesorio` para registrar varios accesorios por equipo. Se migra la relación existente y luego se retira `equipo_electronico.id_accesorio`. |
| Teléfonos y documentos estaban definidos como `INT`. | `cc`, NIT, teléfonos y seriales se manejan como `VARCHAR`; los códigos postales también pasan a `VARCHAR(10)` para conservar ceros iniciales. |
| El dump contiene contraseñas visibles (`123456`). | En la migración los valores que no parecen hashes Argon2/bcrypt se invalidan (`NULL`) y se marca `debe_cambiar_contra=1`; no se intenta crear hashes desde SQL. En instalaciones nuevas, el seed contiene hashes Argon2id reales. |
| `historial_mantenimiento` no tenía fecha, orden ni técnico y contenía el serial huérfano `5005`. | Se agregaron `fecha`, `id_orden` y `cc_tecnico`. La migración conserva la fila huérfana pero deja `cod_serial=NULL` para que se revise y no inventa una asociación. El esquema limpio exige un serial válido. |
| Nombre incorrecto `fecha_incio`. | Se renombró a `fecha_inicio`. |
| La relación entre historial, orden y técnico era insuficiente. | Se agregaron claves foráneas para `id_orden`, `cc_tecnico` y equipo en el esquema final. |
| RNF11 requería registrar intentos fallidos; no había tabla. | Se creó `login_intento`. |
| Los módulos de soporte y documentos no tenían almacenamiento asociado. | Se crearon `mensaje`, `documento` y `token_recuperacion` para dar soporte a mensajería, archivos y restablecimiento de contraseña. |
| La política `ON DELETE CASCADE` podía borrar órdenes, facturas o trazabilidad. | El esquema final usa `RESTRICT` en relaciones históricas y `CASCADE` principalmente en tablas puente/detalles dependientes. Se recomienda desactivar registros, no borrarlos físicamente. |
| El seed antiguo asignaba órdenes a usuarios de distintos roles y mezclaba equipos de varios perfiles. | El nuevo seed tiene un administrador, un técnico y un cliente; el equipo y el reporte pertenecen al cliente, y la orden está asignada al técnico. |

## Archivos

- `database/migrations/001_correcciones.sql`: correcciones sobre la estructura antigua.
- `database/migrations/002_tablas_faltantes.sql`: tablas faltantes, relaciones N:M y tablas adicionales.
- `database/schema.sql`: instalación limpia con el esquema final.
- `database/seed.sql`: datos demostrativos coherentes.
- `docs/CREDENCIALES_DE_PRUEBA.md`: credenciales locales del seed.

## Dos formas de preparar la base

### Instalación nueva (preferida)

1. Crear/importar `database/schema.sql`.
2. Importar `database/seed.sql`.
3. Configurar `DB_NAME=crm_mantenimiento`.

### Migrar la base `crm2` existente

1. Exportar un backup completo de la base.
2. Importar el dump antiguo en una base seleccionada.
3. Ejecutar `001_correcciones.sql`.
4. Revisar los reportes históricos con `cod_serial IS NULL` y completar el serial real a partir de los soportes de servicio.
5. Revisar las órdenes cuyo usuario asignado no tenga `codigo_rol='tecnico'`.
6. Los usuarios con contraseñas invalidadas deben restablecerlas por el flujo seguro.
7. Ejecutar `002_tablas_faltantes.sql`.

Las migraciones son para el dump antiguo aportado y deben ejecutarse una sola vez sobre una copia de trabajo. No se deben ejecutar encima de `schema.sql`.

## Decisiones técnicas y límites

- La relación equipo–reporte se modela en `reporte_dano.cod_serial`; por normalización, `orden_trabajo` llega al equipo mediante su reporte (`orden_trabajo.id_reporte`).
- `orden_trabajo.cc` identifica al técnico asignado. El controlador debe validar que ese usuario tenga `rol.codigo_rol='tecnico'`; no basta una FK a `usuario`.
- `reporte_dano.cc` identifica al cliente que solicita el servicio. El controlador debe verificar que ese cliente sea propietario del equipo referenciado.
- `producto.cantidad_pro` es el saldo actual. Toda entrada/salida debe crear `movimiento_inventario` y actualizar saldo en una transacción; no se debe modificar el saldo por fuera del servicio de inventario.
- Las facturas son documentos de cobro; `pago` representa recaudos. La suma de pagos confirmados no debe superar el saldo de la factura, validación que corresponde al servicio transaccional.
- Los documentos se guardan físicamente fuera del directorio público. `documento.ruta_archivo` guarda una ruta lógica, no una URL pública directa.
- Se dejaron fuera del seed las vistas y el usuario de `Asistencia de Mantenimiento` hasta recibir confirmación sobre ese rol. Se conserva la numeración de Cliente como `id_rol=4` para no reutilizar el ID histórico 3.
