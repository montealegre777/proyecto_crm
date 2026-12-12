# Paso 2 — Vistas del CRM

## Contenido
- Vistas públicas: inicio, servicios, nosotros y contacto.
- Autenticación: iniciar sesión, registro, recuperar y restablecer contraseña.
- Administrador: dashboard, usuarios, clientes, empresas, ciudades, departamentos, equipos, órdenes, diagnósticos, soluciones, servicios, productos, movimientos, alertas, proveedores, facturas, pagos, reportes, documentos, catálogos y roles/permisos.
- Técnico: dashboard, órdenes asignadas, detalle, diagnóstico, inventario e historial por equipo.
- Cliente: dashboard, equipos, solicitud de servicio, órdenes, seguimiento, diagnósticos/soluciones y facturas.
- Compartidas: perfil, notificaciones, mensajes y páginas 403/404/500.

## Vista previa local
1. Copia `crm-mantenimiento` dentro de `C:\xampp\htdocs\`.
2. Inicia Apache en XAMPP.
3. Abre `http://localhost/crm-mantenimiento/public/`.
4. Navega con los enlaces del menú o añade `?view=admin/dashboard`, `?view=tecnico/dashboard` o `?view=cliente/dashboard`.

## Alcance de esta etapa
Esta entrega es exclusivamente de presentación. Los datos de las tablas son ilustrativos; los formularios validan en el navegador, pero no guardan información. La autenticación, CSRF, permisos efectivos, consultas PDO, persistencia y lógica de negocio pertenecen al Paso 3. Bootstrap, Bootstrap Icons y Chart.js se cargan desde CDN, por lo que se requiere conexión a Internet al previsualizar.

Se implementan tres perfiles: Administrador, Técnico y Cliente. No se incorporó el perfil adicional de Asistencia de Mantenimiento porque requiere autorización explícita.
