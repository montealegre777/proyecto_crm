-- =============================================================
-- Datos demostrativos coherentes del CRM.
-- Contraseñas: ver ../docs/CREDENCIALES_DE_PRUEBA.md
-- Importar después de database/schema.sql, con la base de datos seleccionada.
-- =============================================================
SET NAMES utf8mb4;
-- Seed pensado para una instalación nueva; ejecutar una sola vez.

INSERT INTO departamento (id_departamento, nom_dep) VALUES
(1, 'Tolima'), (2, 'Cundinamarca'), (3, 'Antioquia'),
(4, 'Valle del Cauca'), (5, 'Santander');

INSERT INTO ciudad (codigo_postal, nom_ciudad, id_departamento) VALUES
('730001', 'Ibagué', 1), ('110111', 'Bogotá', 2), ('050001', 'Medellín', 3),
('760001', 'Cali', 4), ('680001', 'Bucaramanga', 5);

INSERT INTO empresa
(nit, nom_empresa, correo_empresa, telefono_empresa, direccion_empresa,
 representante_legal, correo_repre_legal, estado_empresa, codigo_postal)
VALUES
('900100001', 'ElectroFix SAS', 'info@electrofix.test', '3001111111',
 'Carrera 5 # 20-30', 'Carlos Pérez', 'carlos@electrofix.test', 1, '730001');

-- Los IDs 1, 2 y 4 conservan la numeración histórica del proyecto.
-- El rol 3 (Asistencia de Mantenimiento) queda pendiente de decisión funcional.
INSERT INTO rol (id_rol, codigo_rol, nom_rol, descripcion) VALUES
(1, 'admin', 'Administrador', 'Administración global del CRM.'),
(2, 'tecnico', 'Técnico', 'Atención y ejecución de órdenes asignadas.'),
(4, 'cliente', 'Cliente', 'Consulta de equipos, solicitudes y facturas propias.');

INSERT INTO permiso_rol (id_permiso, clave_permiso, nom_permiso, descripcion) VALUES
(1, 'dashboard.view', 'Consultar dashboard', 'Acceso a indicadores del rol.'),
(2, 'usuarios.manage', 'Administrar usuarios', 'Crear, consultar, modificar y desactivar usuarios.'),
(3, 'empresas.manage', 'Administrar empresas', 'Gestionar empresas y sedes.'),
(4, 'equipos.manage', 'Administrar equipos', 'Gestionar equipos electrónicos.'),
(5, 'equipos.own.view', 'Consultar equipos propios', 'Consultar equipos asociados al cliente autenticado.'),
(6, 'ordenes.manage', 'Administrar órdenes', 'Crear, asignar, editar y cerrar órdenes.'),
(7, 'ordenes.assigned.update', 'Actualizar órdenes asignadas', 'Actualizar las órdenes asignadas al técnico.'),
(8, 'ordenes.own.view', 'Consultar órdenes propias', 'Consultar órdenes de los equipos del cliente.'),
(9, 'diagnosticos.manage', 'Gestionar diagnósticos', 'Crear y actualizar diagnósticos técnicos.'),
(10, 'inventario.manage', 'Administrar inventario', 'Gestionar productos y movimientos de inventario.'),
(11, 'inventario.view', 'Consultar inventario', 'Consultar disponibilidad de repuestos.'),
(12, 'proveedores.manage', 'Administrar proveedores', 'Gestionar proveedores y productos ofrecidos.'),
(13, 'facturacion.manage', 'Administrar facturación', 'Crear facturas y registrar pagos.'),
(14, 'facturas.own.view', 'Consultar facturas propias', 'Consultar facturas asociadas al cliente.'),
(15, 'reportes.view', 'Consultar reportes', 'Consultar reportes administrativos y técnicos.'),
(16, 'notificaciones.manage', 'Administrar notificaciones', 'Crear y gestionar notificaciones.'),
(17, 'mensajes.use', 'Usar mensajería', 'Enviar y consultar mensajes autorizados.'),
(18, 'perfil.manage', 'Administrar perfil propio', 'Consultar y modificar datos permitidos del perfil.');

INSERT INTO rol_permiso (id_rol, id_permiso) VALUES
-- Administrador: todos los permisos.
(1,1),(1,2),(1,3),(1,4),(1,5),(1,6),(1,7),(1,8),(1,9),(1,10),(1,11),(1,12),(1,13),(1,14),(1,15),(1,16),(1,17),(1,18),
-- Técnico.
(2,1),(2,7),(2,9),(2,11),(2,15),(2,17),(2,18),
-- Cliente.
(4,1),(4,5),(4,8),(4,14),(4,17),(4,18);

-- Hashes Argon2id generados con password_hash() de PHP.
INSERT INTO usuario
(cc, foto, nom_usu, apellido_usu, correo_usu, contra, debe_cambiar_contra,
 tel_usu, estado_usu, direccion_usu, nit, id_rol, codigo_postal)
VALUES
('100000001', NULL, 'Administrador', 'Demo', 'admin@crm.test',
 '$argon2id$v=19$m=65536,t=4,p=1$L3hWNUJWeGRwTDZ6b0l4Lw$mNKv9bUJz9ednuc2S1SG6kGOdqPvVelnx0pcCtvFXJI',
 0, '3001111111', 1, 'Carrera 5 # 20-30', '900100001', 1, '730001'),
('100000002', NULL, 'Carlos', 'Técnico', 'tecnico@crm.test',
 '$argon2id$v=19$m=65536,t=4,p=1$eHAvSi51WEZYLlRDcmg4QQ$vN6+QEPhk98K9LScCMVZTvd+mOzu4gZSpCRF0fMXDXs',
 0, '3002222222', 1, 'Carrera 6 # 21-31', '900100001', 2, '730001'),
('100000004', NULL, 'Laura', 'Cliente', 'cliente@crm.test',
 '$argon2id$v=19$m=65536,t=4,p=1$eHVtd21FNS94TDJXOUxDbw$komLZi8oe6w3Zefteg+AkLd13osUHB4oQEk7GO7QPvM',
 0, '3003333333', 1, 'Calle 10 # 15-20', '900100001', 4, '730001');

INSERT INTO estado (id_estado, nom_estado) VALUES
(1, 'Registrado'), (2, 'En revisión'), (3, 'En proceso'),
(4, 'Finalizado'), (5, 'Entregado');

INSERT INTO prioridad (id_prioridad, nom_prioridad, nivel_prioridad, tiempo_respuesta) VALUES
(1, 'Baja', 1, '24:00:00'), (2, 'Media', 2, '08:00:00'),
(3, 'Alta', 3, '04:00:00'), (4, 'Crítica', 4, '02:00:00'),
(5, 'Urgente', 5, '01:00:00');

INSERT INTO tipo_equi_elec (id_tip_equi, nom_tip) VALUES
(1, 'Portátil'), (2, 'Computador de escritorio'), (3, 'Impresora'),
(4, 'Monitor'), (5, 'Tablet');

INSERT INTO accesorio_entregado (id_accesorio, nom_acce, descripcion) VALUES
(1, 'Cargador', 'Cargador de alimentación.'),
(2, 'Mouse', 'Mouse USB.'),
(3, 'Teclado', 'Teclado USB.'),
(4, 'Maletín', 'Maletín protector.');

INSERT INTO categoria (id_categoria, nom_categoria) VALUES
(1, 'Tarjetas madre'), (2, 'Memorias RAM'), (3, 'Discos SSD'),
(4, 'Fuentes de poder'), (5, 'Periféricos');

INSERT INTO metodo_pago (id_metodo, nom_met) VALUES
(1, 'Efectivo'), (2, 'Tarjeta de crédito'), (3, 'Tarjeta débito'), (4, 'Transferencia');

INSERT INTO tipo_solucion (id_tip_solu, nom_solu, tiempo_estimado_solu, valor_solu) VALUES
(1, 'Cambio de memoria RAM', '01:30:00', 120000.00),
(2, 'Reinstalación de sistema operativo', '02:00:00', 80000.00),
(3, 'Cambio de disco SSD', '01:45:00', 250000.00),
(4, 'Reparación de fuente de poder', '03:00:00', 180000.00);

INSERT INTO solucion (id_solucion, descrip_solu, id_tip_solu) VALUES
(1, 'Se reemplazó el módulo de memoria RAM defectuoso y se ejecutaron pruebas de estabilidad.', 1),
(2, 'Se reinstaló el sistema operativo y se configuraron los controladores.', 2),
(3, 'Se sustituyó la unidad de almacenamiento por un SSD y se verificó su funcionamiento.', 3),
(4, 'Se reparó la fuente y se realizaron pruebas de suministro eléctrico.', 4);

INSERT INTO tipo_servicio (id_tipo_ser, nom_tip_pro, costo, descripcion_ser) VALUES
(1, 'Mantenimiento preventivo', 80000.00, 'Limpieza interna y revisión general.'),
(2, 'Mantenimiento correctivo', 150000.00, 'Diagnóstico y reparación de fallas.'),
(3, 'Instalación de software', 50000.00, 'Instalación y configuración de software.'),
(4, 'Cambio de componentes', 200000.00, 'Sustitución de componentes defectuosos.');

INSERT INTO tipo_reporte_dano (id_tip_report, nom_report, id_prioridad) VALUES
(1, 'Mantenimiento preventivo', 1),
(2, 'Actualización de software', 1),
(3, 'Falla de hardware', 3),
(4, 'Pérdida de datos', 4),
(5, 'Incidente crítico', 5);

INSERT INTO proveedor
(nit_pro, nom_proveedor, estado_prove, correo_proveedor, telefono_proveedor, direccion_proveedor)
VALUES
('900200001', 'Tech Import SAS', 1, 'ventas@techimport.test', '6015550101', 'Bogotá'),
('900200002', 'Global Parts SAS', 1, 'ventas@globalparts.test', '6015550102', 'Bogotá');

INSERT INTO producto
(id_producto, nom_pro, precio_pro, cantidad_pro, stock_minimo, fecha_actualizacion, estado_pro, id_categoria)
VALUES
(1, 'Memoria RAM DDR4 8GB', 120000.00, 9, 2, '2026-12-11 08:00:00', 1, 2),
(2, 'Disco SSD Kingston 512GB', 250000.00, 8, 2, '2026-12-11 08:00:00', 1, 3),
(3, 'Fuente de poder 600W', 180000.00, 5, 1, '2026-12-11 08:00:00', 1, 4);

INSERT INTO proveedor_producto (nit_pro, id_producto, costo_unitario, referencia_proveedor, estado_relacion) VALUES
('900200001', 1, 85000.00, 'RAM8-D4', 1),
('900200002', 1, 88000.00, 'MEM-8GB', 1),
('900200002', 2, 190000.00, 'SSD512-K', 1),
('900200001', 3, 140000.00, 'PSU-600', 1);

INSERT INTO equipo_electronico
(cod_serial, ram, almacenamiento, tarjeta_grafica, marca, estado_equi, id_tip_equi, cc)
VALUES
('SN-LEN-5001', '8GB', '256GB SSD', 'Intel UHD', 'Lenovo', 1, 1, '100000004');

INSERT INTO equipo_accesorio (cod_serial, id_accesorio, cantidad, observaciones) VALUES
('SN-LEN-5001', 1, 1, 'Cargador original entregado con el equipo.'),
('SN-LEN-5001', 2, 1, 'Mouse USB entregado con el equipo.');

INSERT INTO reporte_dano
(id_reporte, fecha_inicio, fecha_fin, id_estado, id_tip_report, cc, cod_serial, descripcion_reporte)
VALUES
(1, '2026-12-10 08:30:00', '2026-12-10 15:30:00', 5, 3, '100000004', 'SN-LEN-5001',
 'El equipo presenta reinicios inesperados y errores de memoria.');

INSERT INTO orden_trabajo
(id_orden, fecha_inicio, fecha_fin, descripcion_orden, cc, id_reporte, id_estado)
VALUES
(1, '2026-12-10 09:00:00', '2026-12-10 15:30:00',
 'Diagnóstico, sustitución de memoria RAM y pruebas de funcionamiento.',
 '100000002', 1, 5);

INSERT INTO diagnostico
(id_diagnostico, descripcion_diag, estado_diag, fecha_diag, cod_serial, id_orden)
VALUES
(1, 'Se detectó un módulo RAM defectuoso. Tras el reemplazo, las pruebas de memoria finalizaron correctamente.',
 1, '2026-12-10 10:00:00', 'SN-LEN-5001', 1);

INSERT INTO detalle_diag_solu (id_det_diag_solu, id_solucion, id_diagnostico) VALUES
(1, 1, 1);

INSERT INTO detalle_orden_tip_servicio
(id_detalle_ord_ser, id_orden, id_tipo_ser, cantidad, precio_unitario)
VALUES (1, 1, 2, 1, 150000.00);

INSERT INTO factura_entrada
(id_factura_ent, fecha_fac_ent, total_ent, nit_pro, id_metodo)
VALUES (1, '2026-12-01', 850000.00, '900200001', 4);

INSERT INTO detalle_orden_producto
(id_detalle, id_producto, id_orden, cantidad, precio_unitario)
VALUES (1, 1, 1, 1, 120000.00);

-- Stock actual = 10 unidades recibidas - 1 unidad utilizada = 9.
INSERT INTO movimiento_inventario
(id_movimiento, id_producto, tipo_movimiento, cantidad, fecha_movimiento, cc, id_orden, id_factura_ent, observacion)
VALUES
(1, 1, 'entrada', 10, '2026-12-01 10:00:00', '100000001', NULL, 1, 'Ingreso de compra inicial.'),
(2, 1, 'salida', 1, '2026-12-10 12:30:00', '100000002', 1, NULL, 'Repuesto utilizado en la orden 1.');

INSERT INTO factura_venta
(id_factura_ven, fecha_fac_ven, total_ven, id_orden, id_metodo)
VALUES (1, '2026-12-10', 270000.00, 1, NULL);

INSERT INTO pago
(id_pago, id_factura_ven, id_metodo, valor_pago, fecha_pago, referencia_pago, estado_pago, observaciones)
VALUES
(1, 1, 1, 200000.00, '2026-12-10 15:40:00', 'PAGO-EFECTIVO-001', 'confirmado', 'Primer abono.'),
(2, 1, 4, 70000.00, '2026-12-10 15:45:00', 'PAGO-TRANSF-001', 'confirmado', 'Saldo cancelado por transferencia.');

INSERT INTO historial_mantenimiento
(id_historia, observaciones, costo_total, cod_serial, fecha, id_orden, cc_tecnico)
VALUES
(1, 'Cambio de memoria RAM DDR4 de 8GB y pruebas de estabilidad satisfactorias.',
 270000.00, 'SN-LEN-5001', '2026-12-10 15:30:00', 1, '100000002');

INSERT INTO notificacion
(id_noti, mensaje, estado_noti, fecha_envio, fecha_recibido, cc, id_orden, tipo_noti)
VALUES
(1, 'La orden de mantenimiento de su equipo fue marcada como entregada.', 0,
 '2026-12-10 15:31:00', NULL, '100000004', 1, 'orden'),
(2, 'La orden 1 fue completada y está lista para entrega.', 1,
 '2026-12-10 15:31:00', '2026-12-10 15:35:00', '100000002', 1, 'orden');

INSERT INTO mensaje
(id_mensaje, cc_remitente, cc_destinatario, id_orden, asunto, contenido, fecha_envio, estado_mensaje)
VALUES
(1, '100000004', '100000001', 1, 'Consulta sobre mantenimiento',
 'Gracias por la atención. Confirmo que recibí la actualización del servicio.',
 '2026-12-10 16:00:00', 'enviado');

