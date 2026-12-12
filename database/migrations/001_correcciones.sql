-- =============================================================
-- Migración 001: correcciones sobre el crm2.sql original.
-- Ejecutar UNA SOLA VEZ seleccionando previamente la BD importada.
-- Hacer backup antes. Esta migración está dirigida al dump entregado.
-- =============================================================

SET FOREIGN_KEY_CHECKS = 0;

-- Eliminar temporalmente las FK existentes para cambiar los tipos de sus columnas.
ALTER TABLE ciudad DROP FOREIGN KEY fk_ciudad_departamento;
ALTER TABLE empresa DROP FOREIGN KEY fk_empresa_ciudad;
ALTER TABLE detalle_diag_solu
  DROP FOREIGN KEY detalle_diag_solu_ibfk_1,
  DROP FOREIGN KEY detalle_diag_solu_ibfk_2;
ALTER TABLE detalle_orden_tip_servicio
  DROP FOREIGN KEY detalle_orden_tip_servicio_ibfk_1,
  DROP FOREIGN KEY detalle_orden_tip_servicio_ibfk_2;
ALTER TABLE diagnostico DROP FOREIGN KEY diagnostico_ibfk_1;
ALTER TABLE equipo_electronico
  DROP FOREIGN KEY equipo_electronico_ibfk_1,
  DROP FOREIGN KEY equipo_electronico_ibfk_2,
  DROP FOREIGN KEY equipo_electronico_ibfk_3;
ALTER TABLE factura_entrada
  DROP FOREIGN KEY factura_entrada_ibfk_1,
  DROP FOREIGN KEY factura_entrada_ibfk_2;
ALTER TABLE factura_venta
  DROP FOREIGN KEY factura_venta_ibfk_1,
  DROP FOREIGN KEY factura_venta_ibfk_2;
ALTER TABLE orden_trabajo
  DROP FOREIGN KEY fk_orden_estado,
  DROP FOREIGN KEY fk_orden_reporte,
  DROP FOREIGN KEY fk_orden_usuario;
ALTER TABLE producto DROP FOREIGN KEY producto_ibfk_1;
ALTER TABLE proveedor DROP FOREIGN KEY proveedor_ibfk_1;
ALTER TABLE reporte_dano
  DROP FOREIGN KEY fk_reporte_estado,
  DROP FOREIGN KEY fk_reporte_tipo,
  DROP FOREIGN KEY fk_reporte_usuario,
  DROP FOREIGN KEY reporte_dano_ibfk_1;
ALTER TABLE rol DROP FOREIGN KEY rol_ibfk_1;
ALTER TABLE solucion DROP FOREIGN KEY solucion_ibfk_1;
ALTER TABLE tipo_reporte_dano DROP FOREIGN KEY fk_tipo_reporte_prioridad;
ALTER TABLE usuario
  DROP FOREIGN KEY fk_usuario_ciudad,
  DROP FOREIGN KEY fk_usuario_empresa,
  DROP FOREIGN KEY fk_usuario_rol;

-- Identificadores/documentos y teléfonos son cadenas, no cantidades matemáticas.
ALTER TABLE departamento MODIFY id_departamento INT UNSIGNED NOT NULL;
ALTER TABLE rol MODIFY id_rol INT UNSIGNED NOT NULL;
ALTER TABLE permiso_rol
  MODIFY id_permiso INT UNSIGNED NOT NULL,
  ADD COLUMN clave_permiso VARCHAR(100) NULL AFTER id_permiso,
  ADD COLUMN descripcion VARCHAR(255) DEFAULT NULL;
UPDATE permiso_rol SET clave_permiso = CASE id_permiso
  WHEN 1 THEN 'system.full_access'
  WHEN 2 THEN 'technical.manage'
  WHEN 3 THEN 'maintenance_assistant.manage'
  WHEN 4 THEN 'client.access'
  ELSE CONCAT('legacy.permission.', id_permiso)
END WHERE clave_permiso IS NULL;
ALTER TABLE permiso_rol
  MODIFY clave_permiso VARCHAR(100) NOT NULL,
  ADD UNIQUE KEY uq_permiso_clave (clave_permiso);

ALTER TABLE rol
  ADD COLUMN codigo_rol VARCHAR(40) NULL AFTER id_rol,
  ADD COLUMN descripcion VARCHAR(255) DEFAULT NULL;
UPDATE rol SET codigo_rol = CASE id_rol
  WHEN 1 THEN 'admin'
  WHEN 2 THEN 'tecnico'
  WHEN 3 THEN 'asistencia_mantenimiento'
  WHEN 4 THEN 'cliente'
  ELSE CONCAT('rol_', id_rol)
END WHERE codigo_rol IS NULL;
ALTER TABLE rol
  MODIFY codigo_rol VARCHAR(40) NOT NULL,
  ADD UNIQUE KEY uq_rol_codigo (codigo_rol);
ALTER TABLE ciudad
  MODIFY codigo_postal VARCHAR(10) NOT NULL,
  MODIFY id_departamento INT UNSIGNED NOT NULL;
ALTER TABLE empresa
  MODIFY nit VARCHAR(20) NOT NULL,
  MODIFY telefono_empresa VARCHAR(15) NOT NULL,
  MODIFY codigo_postal VARCHAR(10) NOT NULL;
ALTER TABLE usuario
  MODIFY cc VARCHAR(20) NOT NULL,
  MODIFY tel_usu VARCHAR(15) NOT NULL,
  MODIFY nit VARCHAR(20) NOT NULL,
  MODIFY codigo_postal VARCHAR(10) NOT NULL,
  MODIFY correo_usu VARCHAR(150) NOT NULL,
  MODIFY id_rol INT UNSIGNED NOT NULL,
  MODIFY contra VARCHAR(255) NULL;
ALTER TABLE proveedor
  MODIFY nit_pro VARCHAR(20) NOT NULL,
  ADD COLUMN correo_proveedor VARCHAR(100) DEFAULT NULL,
  ADD COLUMN telefono_proveedor VARCHAR(15) DEFAULT NULL,
  ADD COLUMN direccion_proveedor VARCHAR(150) DEFAULT NULL;
ALTER TABLE proveedor ADD UNIQUE KEY uq_proveedor_correo (correo_proveedor);
ALTER TABLE factura_entrada MODIFY nit_pro VARCHAR(20) NOT NULL;
ALTER TABLE factura_venta MODIFY id_metodo INT(11) NULL;
ALTER TABLE usuario ADD COLUMN fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;
ALTER TABLE empresa ADD UNIQUE KEY uq_empresa_correo (correo_empresa);
ALTER TABLE usuario ADD UNIQUE KEY uq_usuario_correo (correo_usu);
ALTER TABLE equipo_electronico
  MODIFY cod_serial VARCHAR(60) NOT NULL,
  MODIFY cc VARCHAR(20) NOT NULL;
ALTER TABLE diagnostico
  MODIFY cod_serial VARCHAR(60) NOT NULL,
  ADD COLUMN id_orden INT(11) DEFAULT NULL;
ALTER TABLE diagnostico ADD KEY idx_diagnostico_orden_mig (id_orden);
ALTER TABLE detalle_orden_tip_servicio
  ADD COLUMN precio_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00;
ALTER TABLE historial_mantenimiento MODIFY cod_serial VARCHAR(60) NULL;
ALTER TABLE reporte_dano MODIFY cc VARCHAR(20) NOT NULL;
ALTER TABLE orden_trabajo
  MODIFY cc VARCHAR(20) NOT NULL,
  CHANGE COLUMN fecha_incio fecha_inicio DATETIME NOT NULL;

-- Las contraseñas del dump original están en texto plano (p. ej. 123456).
-- No se convierten con SQL: se invalidan para forzar recuperación/cambio de clave.
ALTER TABLE usuario
  ADD COLUMN debe_cambiar_contra TINYINT(1) NOT NULL DEFAULT 0 AFTER contra;
UPDATE usuario
SET contra = NULL,
    debe_cambiar_contra = 1
WHERE contra IS NOT NULL
  AND contra NOT REGEXP '^\\$(2[aby]|argon2(id|i))\\$';

-- Relaciones que faltaban para el historial. La fila antigua con serial 5005
-- no tiene equipo correspondiente; se conserva el registro y se deja sin equipo.
UPDATE historial_mantenimiento h
LEFT JOIN equipo_electronico e ON e.cod_serial = CAST(h.cod_serial AS CHAR)
SET h.cod_serial = NULL
WHERE e.cod_serial IS NULL;
ALTER TABLE historial_mantenimiento
  ADD COLUMN fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN id_orden INT(11) DEFAULT NULL,
  ADD COLUMN cc_tecnico VARCHAR(20) DEFAULT NULL;

-- El reporte identifica el equipo al que se refiere; se deja NULL en datos
-- históricos porque el dump no permite inferir inequívocamente el serial correcto.
ALTER TABLE reporte_dano
  ADD COLUMN cod_serial VARCHAR(60) DEFAULT NULL AFTER cc,
  ADD COLUMN descripcion_reporte TEXT DEFAULT NULL;

-- El stock mínimo permite generar alertas según RF52.
ALTER TABLE producto
  MODIFY cantidad_pro INT UNSIGNED NOT NULL,
  ADD COLUMN stock_minimo INT UNSIGNED NOT NULL DEFAULT 5 AFTER cantidad_pro;

-- Índices explícitos para las nuevas FK/consultas.
-- Preflight recomendado antes de ejecutar los UNIQUE añadidos arriba:
-- SELECT correo_usu, COUNT(*) FROM usuario GROUP BY correo_usu HAVING COUNT(*) > 1;
-- SELECT correo_empresa, COUNT(*) FROM empresa GROUP BY correo_empresa HAVING COUNT(*) > 1;
ALTER TABLE reporte_dano ADD KEY idx_reporte_equipo_mig (cod_serial);
ALTER TABLE historial_mantenimiento
  ADD KEY idx_historial_orden_mig (id_orden),
  ADD KEY idx_historial_tecnico_mig (cc_tecnico);

-- Restablecer FK con política conservadora: no borrar historial crítico en cascada.
ALTER TABLE ciudad ADD CONSTRAINT fk_ciudad_departamento
  FOREIGN KEY (id_departamento) REFERENCES departamento(id_departamento)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE empresa ADD CONSTRAINT fk_empresa_ciudad
  FOREIGN KEY (codigo_postal) REFERENCES ciudad(codigo_postal)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE usuario
  ADD CONSTRAINT fk_usuario_ciudad FOREIGN KEY (codigo_postal)
    REFERENCES ciudad(codigo_postal) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_usuario_empresa FOREIGN KEY (nit)
    REFERENCES empresa(nit) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol)
    REFERENCES rol(id_rol) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE equipo_electronico
  ADD CONSTRAINT fk_equipo_accesorio_legacy FOREIGN KEY (id_accesorio)
    REFERENCES accesorio_entregado(id_accesorio) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_equipo_tipo FOREIGN KEY (id_tip_equi)
    REFERENCES tipo_equi_elec(id_tip_equi) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_equipo_usuario FOREIGN KEY (cc)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE diagnostico
  ADD CONSTRAINT fk_diagnostico_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico(cod_serial) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_diagnostico_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE detalle_diag_solu
  ADD CONSTRAINT fk_det_diag_solucion FOREIGN KEY (id_solucion)
    REFERENCES solucion(id_solucion) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_det_diag_diagnostico FOREIGN KEY (id_diagnostico)
    REFERENCES diagnostico(id_diagnostico) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE detalle_orden_tip_servicio
  ADD CONSTRAINT fk_detalle_servicio_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_detalle_servicio_tipo FOREIGN KEY (id_tipo_ser)
    REFERENCES tipo_servicio(id_tipo_ser) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE factura_entrada
  ADD CONSTRAINT fk_factura_entrada_proveedor FOREIGN KEY (nit_pro)
    REFERENCES proveedor(nit_pro) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_factura_entrada_metodo FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago(id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE factura_venta
  ADD CONSTRAINT fk_factura_venta_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_factura_venta_metodo_legacy FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago(id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE orden_trabajo
  ADD CONSTRAINT fk_orden_estado FOREIGN KEY (id_estado)
    REFERENCES estado(id_estado) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_orden_reporte FOREIGN KEY (id_reporte)
    REFERENCES reporte_dano(id_reporte) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_orden_tecnico FOREIGN KEY (cc)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE producto ADD CONSTRAINT fk_producto_categoria
  FOREIGN KEY (id_categoria) REFERENCES categoria(id_categoria)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE proveedor ADD CONSTRAINT fk_proveedor_producto_legacy
  FOREIGN KEY (id_producto) REFERENCES producto(id_producto)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE reporte_dano
  ADD CONSTRAINT fk_reporte_estado FOREIGN KEY (id_estado)
    REFERENCES estado(id_estado) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_reporte_tipo FOREIGN KEY (id_tip_report)
    REFERENCES tipo_reporte_dano(id_tip_report) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_reporte_cliente FOREIGN KEY (cc)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_reporte_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico(cod_serial) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE rol ADD CONSTRAINT fk_rol_permiso_legacy
  FOREIGN KEY (id_permiso) REFERENCES permiso_rol(id_permiso)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE solucion ADD CONSTRAINT fk_solucion_tipo
  FOREIGN KEY (id_tip_solu) REFERENCES tipo_solucion(id_tip_solu)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE tipo_reporte_dano ADD CONSTRAINT fk_tipo_reporte_prioridad
  FOREIGN KEY (id_prioridad) REFERENCES prioridad(id_prioridad)
  ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE historial_mantenimiento
  ADD CONSTRAINT fk_historial_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico(cod_serial) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT fk_historial_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT fk_historial_tecnico FOREIGN KEY (cc_tecnico)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE SET NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- ACCIÓN MANUAL OBLIGATORIA ANTES DE OPERAR EL SISTEMA MIGRADO:
-- 1. Asociar el cod_serial correcto a cada reporte histórico que quedó NULL.
--    SELECT id_reporte, cc FROM reporte_dano WHERE cod_serial IS NULL;
-- 2. Verificar las órdenes cuyo responsable no tenga rol codigo_rol='tecnico'.
--    SELECT o.id_orden, o.cc, r.codigo_rol FROM orden_trabajo o
--    JOIN usuario u ON u.cc=o.cc JOIN rol r ON r.id_rol=u.id_rol
--    WHERE r.codigo_rol <> 'tecnico';
-- 3. Los usuarios con contraseña invalidada deben restablecerla por el flujo seguro.
-- 4. Ejecutar luego 002_tablas_faltantes.sql.
