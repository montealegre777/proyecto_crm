# Paso 3 — Backend y funcionalidad

## Arquitectura
- `public/index.php`: front controller y cabeceras de seguridad.
- `app/core`: carga de entorno, conexión PDO, enrutador, autenticación, CSRF y controlador base.
- `app/middleware`: sesión, expiración por inactividad y control de roles.
- `app/controllers`: autenticación, CRUD por módulos, flujo de órdenes, facturación/pagos, reportes, catálogos y documentos.
- `app/models`: acceso a datos reutilizable para usuarios, equipos, órdenes, inventario y facturación.
- `app/models/ModuleRepository.php`: CRUD y paginación controlados por un registro fijo de módulos.
- `app/config/modules.php`: tablas, columnas, campos, scopes de propietario y permisos permitidos; el nombre de tabla o columna nunca se recibe del formulario.
- `app/views`: layouts y vistas PHP con escape mediante `e()`.

## Flujo integrado
1. El cliente registra un equipo y genera una solicitud (`reporte_dano`). La solicitud solo puede asociarse a un equipo de su cuenta.
2. El administrador convierte una solicitud en una orden, elige un servicio y asigna un usuario activo con rol Técnico.
3. El técnico consulta únicamente sus órdenes, registra diagnósticos y soluciones, y puede consumir repuestos de inventario.
4. La salida de inventario, el detalle de repuestos de la orden y el movimiento de inventario se guardan en una transacción; no se permite consumir más existencias de las disponibles.
5. Los cambios de estado registran historial y generan notificaciones para el cliente.
6. El administrador genera una factura a partir de los servicios y repuestos de una orden finalizada o entregada.
7. Se pueden registrar pagos parciales o totales, sin permitir que el acumulado confirmado exceda el saldo de la factura.
8. El cliente consulta sus órdenes, estados, diagnósticos, soluciones asociadas, documentos visibles y facturas.

## Seguridad implementada
- Hash Argon2id con `password_hash()` / `password_verify()` y rehash al autenticarse.
- Token CSRF validado en operaciones POST.
- Escape de salida HTML mediante `htmlspecialchars`.
- Consultas preparadas PDO; identificadores SQL proceden de definiciones estáticas.
- Control de acceso por roles y permisos, además de filtros por propietario y técnico asignado.
- Sesiones con cookie HttpOnly, SameSite=Lax, regeneración al autenticar y expiración por inactividad.
- Registro de intentos de acceso fallidos y límite temporal por correo + IP.
- Mensajería limitada a administración y contactos vinculados mediante órdenes.
- Documentos guardados en `storage/uploads`, fuera del directorio público, con descarga autenticada y autorizada.
- Confirmación explícita para desactivar registros desde las listas CRUD.

## Módulos conectados
- Autenticación: iniciar sesión, registro de cliente, recuperar y restablecer contraseña.
- CRUD general: usuarios/clientes/técnicos, empresas, ciudades, departamentos, equipos, soluciones, servicios, productos y proveedores.
- Operación: solicitudes, órdenes, asignación, detalle, cambios de estado, diagnósticos, repuestos, historial, notificaciones y mensajería.
- Inventario y finanzas: facturas de entrada, entradas/salidas de inventario, facturas de venta y pagos parciales.
- Consulta: dashboards por rol, reportes administrativos, catálogos, perfil y documentos del cliente.

## Configuración requerida en XAMPP
1. Copia `.env.example` como `.env` en la raíz del proyecto.
2. Importa `database/schema.sql` y luego `database/seed.sql` en MariaDB.
3. En `php.ini`, habilita `pdo_mysql`, `fileinfo` y `openssl`; reinicia Apache.
4. Configura `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` y `APP_URL`.
5. Abre `http://localhost/crm-mantenimiento/public/`.
6. Configura SMTP o `mail()` en PHP para que recuperación de contraseña y contacto envíen correo fuera del modo de depuración.

## Limitaciones pendientes / alcance no validado
- No se ejecutó una prueba real de integración contra MariaDB desde el entorno donde se generó este paquete: allí no están disponibles `pdo_mysql`, un servidor MariaDB ni Docker. Se revisó el código y la correspondencia de sus definiciones con el esquema, pero la ejecución SQL debe comprobarse en XAMPP.
- El entorno de generación usa PHP 8.4; el código se mantiene en sintaxis compatible con PHP 8.2, pero la prueba final debe ejecutarse con la versión de XAMPP del usuario.
- Los reportes se calculan y muestran en pantalla; exportación PDF/Excel, 2FA y automatización de copias de seguridad quedan para una iteración posterior / Paso 4.
- La mensajería implementa conversaciones y autorización de destinatarios, pero no incluye chat en tiempo real.
- Algunas pantallas CRUD son de solo lectura cuando la operación se realiza mediante un flujo especializado (por ejemplo, movimientos, facturas y relación de permisos); esto evita permitir modificaciones que eludan las transacciones del inventario o la facturación.
- El límite de respuesta inferior a 3 segundos requiere medición con carga y datos reales; no se garantiza únicamente mediante revisión estática.

## Verificaciones de esta entrega
- `php -l`: 126 archivos PHP sin errores de sintaxis.
- 53 rutas: controladores y acciones existentes.
- 26 llamadas explícitas a vistas desde controladores: todas apuntan a archivos presentes.
- GET smoke test sin base de datos: inicio, servicios, nosotros, contacto e inicio de sesión responden HTTP 200.
- Los hashes Argon2id del seed fueron verificados con `password_verify()`.
