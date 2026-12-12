# CRM Mantenimiento de Equipos Electrónicos — SENA ADSO

Aplicación web académica desarrollada en PHP 8.2 (MVC propio), PDO, MariaDB 10.4, Bootstrap 5.3, JavaScript vanilla y Chart.js.

## Estado por etapas
- Paso 0: esquema corregido, migraciones y datos de prueba.
- Paso 1: estructura MVC.
- Paso 2: vistas para Administrador, Técnico y Cliente.
- Paso 3: backend conectado a MariaDB, autenticación, permisos, CRUD, solicitudes, órdenes, diagnósticos, movimientos de inventario, facturación, pagos, notificaciones, mensajes y documentos privados.
- Paso 4: despliegue en un dominio (hosting PHP + MySQL), sin contenedores.

## Requisitos
- PHP 8.2 con extensiones `pdo_mysql`, `fileinfo` y `openssl`.
- MariaDB 10.4 o MySQL 8.
- Apache con `mod_rewrite` (o Nginx equivalente).

## Instalación local en XAMPP
1. Copia la carpeta `crm-mantenimiento` en `C:\xampp\htdocs\`.
2. Copia `.env.example` como `.env` en la raíz del proyecto.
3. Inicia Apache y MySQL desde XAMPP.
4. En phpMyAdmin crea una base de datos llamada `crm_mantenimiento` (cotejamiento `utf8mb4_unicode_ci`), selecciónala e importa primero `database/schema.sql` y luego `database/seed.sql`.
5. Verifica en `php.ini` que estén habilitadas las extensiones `pdo_mysql`, `fileinfo` y `openssl`; reinicia Apache después de modificarlo.
6. Ajusta `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` y `APP_URL` en `.env`.
7. Abre `http://localhost/crm-mantenimiento/public/`.

La raíz pública recomendada del servidor web es exclusivamente `public/`. No configures el servidor para exponer `app/`, `database/`, `storage/` ni `docs/`.

## Publicar en un dominio (sin Docker)
El proyecto no requiere Docker ni Composer. Pasos para un hosting compartido (cPanel, Hostinger, etc.):

1. Sube el proyecto por FTP/Gestor de archivos o con `git clone` (cPanel → *Git Version Control*).
2. En cPanel crea el dominio/subdominio y define su **Document Root** en la carpeta `public/`. Si no puedes cambiar el docroot, accede vía `https://tudominio.com/public/` (el `.htaccess` raíz ya bloquea `app/`, `database/`, `storage/` y `docs/`).
3. Selecciona **PHP 8.2** y activa `pdo_mysql`, `fileinfo` y `openssl`.
4. Crea la base de datos MySQL y su usuario en cPanel. Importa `database/schema.sql` y luego `database/seed.sql` desde phpMyAdmin **con la base de datos seleccionada**.
5. Crea el archivo `.env` directamente en el servidor (no lo subas a Git) con los datos reales:
   ```
   APP_NAME="CRM Mantenimiento"
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://tudominio.com
   APP_TIMEZONE=America/Bogota

   DB_HOST=localhost
   DB_PORT=3306
   DB_NAME=tu_usuario_crm
   DB_USER=tu_usuario_crm
   DB_PASS=tu_clave
   DB_CHARSET=utf8mb4

   SESSION_LIFETIME=30
   MAIL_TO=soporte@tudominio.com
   ```
6. Da permisos de escritura a `storage/uploads` y `storage/logs`.
7. Activa HTTPS (Let's Encrypt desde cPanel) y verifica el acceso.

El archivo `.gitignore` ya excluye `.env`, subidas, logs, backups y archivos de Vercel, por lo que el repositorio se mantiene limpio y sin secretos. El `.env.example` sí se versiona como plantilla.

## Funcionalidades incluidas
- Login por correo y contraseña, hash Argon2id, rehash al iniciar sesión, registro de intentos fallidos, límite temporal de intentos y expiración de sesión por inactividad.
- Control de acceso por rol: `admin`, `tecnico`, `cliente`.
- CSRF en formularios POST y escape HTML de salida.
- Solicitud del cliente → creación/asignación administrativa de orden → diagnóstico técnico → consumo transaccional de repuestos → finalización → factura → pagos parciales/totales → consulta del cliente.
- Historial de mantenimiento, notificaciones, mensajería y documentos guardados fuera de `public/`.
- Listas CRUD genéricas con consultas preparadas, búsqueda y paginación; reportes transaccionales con listados de actividad.

## Usuarios de prueba
Consulta `docs/CREDENCIALES_DE_PRUEBA.md`. Las contraseñas del seed son hashes Argon2id; no se almacenan contraseñas en texto plano. Cámbialas antes de publicar.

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

## Validación del Paso 3
Consulta `docs/PASO_3_BACKEND.md` para conocer los flujos conectados, controles de acceso, configuración y limitaciones de validación. La integración SQL debe probarse con `pdo_mysql` habilitado y un servidor MariaDB/MySQL disponible.
