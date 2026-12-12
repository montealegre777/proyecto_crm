# CRM Mantenimiento de Equipos Electrónicos — SENA ADSO

Aplicación web académica desarrollada en PHP 8.2 (MVC propio), PDO, MariaDB 10.4, Bootstrap 5.3, JavaScript vanilla y Chart.js.

## Estado por etapas
- Paso 0: esquema corregido, migraciones y datos de prueba.
- Paso 1: estructura MVC.
- Paso 2: vistas para Administrador, Técnico y Cliente.
- Paso 3: backend conectado a MariaDB, autenticación, permisos, CRUD, solicitudes, órdenes, diagnósticos, movimientos de inventario, facturación, pagos, notificaciones, mensajes y documentos privados.
- Paso 4: despliegue de producción y Docker se documentará por separado.

## Instalación local en XAMPP
1. Copia la carpeta `crm-mantenimiento` en `C:\xampp\htdocs\`.
2. Copia `.env.example` como `.env` en la raíz del proyecto.
3. Inicia Apache y MySQL desde XAMPP.
4. En phpMyAdmin importa `database/schema.sql` y después `database/seed.sql`.
5. Verifica en `php.ini` que estén habilitadas las extensiones `pdo_mysql`, `fileinfo` y `openssl`; reinicia Apache después de modificarlo.
6. Ajusta `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` y `APP_URL` en `.env`.
7. Abre `http://localhost/crm-mantenimiento/public/`.

La raíz pública recomendada del servidor web es exclusivamente `public/`. No configures Apache para exponer `app/`, `database/`, `storage/` ni `docs/`.

## Usuarios de prueba
Consulta `docs/CREDENCIALES_DE_PRUEBA.md`. Las contraseñas del seed son hashes Argon2id; no se almacenan contraseñas en texto plano.

## Funcionalidades incluidas
- Login por correo y contraseña, hash Argon2id, rehash al iniciar sesión, registro de intentos fallidos, límite temporal de intentos y expiración de sesión por inactividad.
- Control de acceso por rol: `admin`, `tecnico`, `cliente`.
- CSRF en formularios POST y escape HTML de salida.
- Solicitud del cliente → creación/asignación administrativa de orden → diagnóstico técnico → consumo transaccional de repuestos → finalización → factura → pagos parciales/totales → consulta del cliente.
- Historial de mantenimiento, notificaciones, mensajería y documentos guardados fuera de `public/`.
- Listas CRUD genéricas con consultas preparadas, búsqueda y paginación; reportes transaccionales con listados de actividad.

## Rutas principales
- Público: `/publico/index`, `/publico/servicios`, `/publico/nosotros`, `/publico/contacto`.
- Autenticación: `/auth/login`, `/auth/registro`, `/auth/recuperar`, `/auth/restablecer`.
- Administrador: `/admin/dashboard`, `/admin/usuarios`, `/admin/ordenes`, `/admin/facturas_venta`, `/admin/pagos`.
- Técnico: `/tecnico/dashboard`, `/tecnico/mis_ordenes`, `/tecnico/diagnostico`, `/tecnico/inventario`.
- Cliente: `/cliente/dashboard`, `/cliente/mis_equipos`, `/cliente/solicitar_servicio`, `/cliente/mis_ordenes`, `/cliente/facturas`.

## Avisos de seguridad
- Cambia las credenciales de prueba antes de publicar el sistema.
- En producción configura `APP_DEBUG=false`, HTTPS y un usuario MariaDB de privilegios mínimos.
- Configura un servicio de correo real para recuperación de contraseña y el formulario público.
- Los archivos adjuntos se guardan en `storage/uploads`, no bajo el directorio público.
- Haz copias de seguridad periódicas y prueba el proceso de restauración.
- El frontend, autenticación y flujos han sido revisados estáticamente; la ejecución real de consultas requiere probarlo en XAMPP/MariaDB 10.4. Este entorno de generación no dispone de la extensión PHP `pdo_mysql` ni de un servidor MariaDB para ejecutar una prueba de integración real.

## Validación del Paso 3
Consulta `docs/PASO_3_BACKEND.md` para conocer los flujos conectados, controles de acceso, configuración y limitaciones de validación. La integración SQL debe probarse en XAMPP con `pdo_mysql` habilitado; el entorno de generación no dispone de esa extensión ni de un servidor MariaDB.
