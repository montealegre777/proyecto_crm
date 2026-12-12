-- =============================================================
-- CRM de mantenimiento de equipos electrónicos
-- Esquema final corregido | PHP 8.2 + MariaDB 10.4
-- Importar este archivo en una instalación nueva.
-- =============================================================
CREATE DATABASE IF NOT EXISTS crm_mantenimiento
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE crm_mantenimiento;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE departamento (
  id_departamento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_dep VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_departamento),
  UNIQUE KEY uq_departamento_nombre (nom_dep)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ciudad (
  codigo_postal VARCHAR(10) NOT NULL,
  nom_ciudad VARCHAR(100) NOT NULL,
  id_departamento INT UNSIGNED NOT NULL,
  PRIMARY KEY (codigo_postal),
  KEY idx_ciudad_departamento (id_departamento),
  CONSTRAINT fk_ciudad_departamento FOREIGN KEY (id_departamento)
    REFERENCES departamento (id_departamento) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE empresa (
  nit VARCHAR(20) NOT NULL,
  nom_empresa VARCHAR(150) NOT NULL,
  correo_empresa VARCHAR(100) NOT NULL,
  telefono_empresa VARCHAR(15) NOT NULL,
  direccion_empresa VARCHAR(150) NOT NULL,
  representante_legal VARCHAR(100) NOT NULL,
  correo_repre_legal VARCHAR(100) NOT NULL,
  estado_empresa TINYINT(1) NOT NULL DEFAULT 1,
  codigo_postal VARCHAR(10) NOT NULL,
  PRIMARY KEY (nit),
  UNIQUE KEY uq_empresa_correo (correo_empresa),
  KEY idx_empresa_ciudad (codigo_postal),
  CONSTRAINT fk_empresa_ciudad FOREIGN KEY (codigo_postal)
    REFERENCES ciudad (codigo_postal) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol (
  id_rol INT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo_rol VARCHAR(40) NOT NULL,
  nom_rol VARCHAR(80) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_rol),
  UNIQUE KEY uq_rol_codigo (codigo_rol),
  UNIQUE KEY uq_rol_nombre (nom_rol)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permiso_rol (
  id_permiso INT UNSIGNED NOT NULL AUTO_INCREMENT,
  clave_permiso VARCHAR(100) NOT NULL,
  nom_permiso VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_permiso),
  UNIQUE KEY uq_permiso_clave (clave_permiso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol_permiso (
  id_rol INT UNSIGNED NOT NULL,
  id_permiso INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_rol, id_permiso),
  KEY idx_rol_permiso_permiso (id_permiso),
  CONSTRAINT fk_rol_permiso_rol FOREIGN KEY (id_rol)
    REFERENCES rol (id_rol) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_rol_permiso_permiso FOREIGN KEY (id_permiso)
    REFERENCES permiso_rol (id_permiso) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE estado (
  id_estado INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_estado VARCHAR(60) NOT NULL,
  PRIMARY KEY (id_estado),
  UNIQUE KEY uq_estado_nombre (nom_estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE prioridad (
  id_prioridad INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_prioridad VARCHAR(50) NOT NULL,
  nivel_prioridad TINYINT UNSIGNED NOT NULL,
  tiempo_respuesta TIME DEFAULT NULL,
  PRIMARY KEY (id_prioridad),
  UNIQUE KEY uq_prioridad_nombre (nom_prioridad),
  UNIQUE KEY uq_prioridad_nivel (nivel_prioridad)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_equi_elec (
  id_tip_equi INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_tip VARCHAR(80) NOT NULL,
  PRIMARY KEY (id_tip_equi),
  UNIQUE KEY uq_tipo_equipo_nombre (nom_tip)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accesorio_entregado (
  id_accesorio INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_acce VARCHAR(80) NOT NULL,
  descripcion VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_accesorio),
  UNIQUE KEY uq_accesorio_nombre (nom_acce)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categoria (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_categoria VARCHAR(100) NOT NULL,
  PRIMARY KEY (id_categoria),
  UNIQUE KEY uq_categoria_nombre (nom_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE metodo_pago (
  id_metodo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_met VARCHAR(60) NOT NULL,
  PRIMARY KEY (id_metodo),
  UNIQUE KEY uq_metodo_nombre (nom_met)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_solucion (
  id_tip_solu INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_solu VARCHAR(120) NOT NULL,
  tiempo_estimado_solu TIME DEFAULT NULL,
  valor_solu DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_tip_solu),
  UNIQUE KEY uq_tipo_solucion_nombre (nom_solu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_servicio (
  id_tipo_ser INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_tip_pro VARCHAR(100) NOT NULL,
  costo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  descripcion_ser VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_tipo_ser),
  UNIQUE KEY uq_tipo_servicio_nombre (nom_tip_pro)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipo_reporte_dano (
  id_tip_report INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_report VARCHAR(120) NOT NULL,
  id_prioridad INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_tip_report),
  UNIQUE KEY uq_tipo_reporte_nombre (nom_report),
  KEY idx_tipo_reporte_prioridad (id_prioridad),
  CONSTRAINT fk_tipo_reporte_prioridad FOREIGN KEY (id_prioridad)
    REFERENCES prioridad (id_prioridad) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuario (
  cc VARCHAR(20) NOT NULL,
  foto VARCHAR(255) DEFAULT NULL,
  nom_usu VARCHAR(80) NOT NULL,
  apellido_usu VARCHAR(80) NOT NULL,
  correo_usu VARCHAR(150) NOT NULL,
  contra VARCHAR(255) NOT NULL,
  debe_cambiar_contra TINYINT(1) NOT NULL DEFAULT 0,
  tel_usu VARCHAR(15) NOT NULL,
  estado_usu TINYINT(1) NOT NULL DEFAULT 1,
  direccion_usu VARCHAR(150) NOT NULL,
  nit VARCHAR(20) NOT NULL,
  id_rol INT UNSIGNED NOT NULL,
  codigo_postal VARCHAR(10) NOT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (cc),
  UNIQUE KEY uq_usuario_correo (correo_usu),
  KEY idx_usuario_empresa (nit),
  KEY idx_usuario_rol (id_rol),
  KEY idx_usuario_ciudad (codigo_postal),
  CONSTRAINT fk_usuario_empresa FOREIGN KEY (nit)
    REFERENCES empresa (nit) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol)
    REFERENCES rol (id_rol) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_usuario_ciudad FOREIGN KEY (codigo_postal)
    REFERENCES ciudad (codigo_postal) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proveedor (
  nit_pro VARCHAR(20) NOT NULL,
  nom_proveedor VARCHAR(150) NOT NULL,
  estado_prove TINYINT(1) NOT NULL DEFAULT 1,
  correo_proveedor VARCHAR(100) DEFAULT NULL,
  telefono_proveedor VARCHAR(15) DEFAULT NULL,
  direccion_proveedor VARCHAR(150) DEFAULT NULL,
  PRIMARY KEY (nit_pro),
  UNIQUE KEY uq_proveedor_correo (correo_proveedor)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE producto (
  id_producto INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nom_pro VARCHAR(150) NOT NULL,
  precio_pro DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  cantidad_pro INT UNSIGNED NOT NULL DEFAULT 0,
  stock_minimo INT UNSIGNED NOT NULL DEFAULT 5,
  fecha_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  estado_pro TINYINT(1) NOT NULL DEFAULT 1,
  id_categoria INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_producto),
  KEY idx_producto_categoria (id_categoria),
  KEY idx_producto_stock (cantidad_pro, stock_minimo),
  CONSTRAINT fk_producto_categoria FOREIGN KEY (id_categoria)
    REFERENCES categoria (id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE proveedor_producto (
  nit_pro VARCHAR(20) NOT NULL,
  id_producto INT UNSIGNED NOT NULL,
  costo_unitario DECIMAL(10,2) DEFAULT NULL,
  referencia_proveedor VARCHAR(100) DEFAULT NULL,
  estado_relacion TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (nit_pro, id_producto),
  KEY idx_proveedor_producto_producto (id_producto),
  CONSTRAINT fk_proveedor_producto_proveedor FOREIGN KEY (nit_pro)
    REFERENCES proveedor (nit_pro) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_proveedor_producto_producto FOREIGN KEY (id_producto)
    REFERENCES producto (id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipo_electronico (
  cod_serial VARCHAR(60) NOT NULL,
  ram VARCHAR(50) DEFAULT NULL,
  almacenamiento VARCHAR(50) DEFAULT NULL,
  tarjeta_grafica VARCHAR(80) DEFAULT NULL,
  marca VARCHAR(80) NOT NULL,
  estado_equi TINYINT(1) NOT NULL DEFAULT 1,
  id_tip_equi INT UNSIGNED NOT NULL,
  cc VARCHAR(20) NOT NULL,
  PRIMARY KEY (cod_serial),
  KEY idx_equipo_usuario (cc),
  KEY idx_equipo_tipo (id_tip_equi),
  CONSTRAINT fk_equipo_usuario FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_equipo_tipo FOREIGN KEY (id_tip_equi)
    REFERENCES tipo_equi_elec (id_tip_equi) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE equipo_accesorio (
  cod_serial VARCHAR(60) NOT NULL,
  id_accesorio INT UNSIGNED NOT NULL,
  cantidad SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  observaciones VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (cod_serial, id_accesorio),
  KEY idx_equipo_accesorio_accesorio (id_accesorio),
  CONSTRAINT fk_equipo_accesorio_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico (cod_serial) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_equipo_accesorio_catalogo FOREIGN KEY (id_accesorio)
    REFERENCES accesorio_entregado (id_accesorio) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reporte_dano (
  id_reporte INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_fin DATETIME DEFAULT NULL,
  id_estado INT UNSIGNED NOT NULL,
  id_tip_report INT UNSIGNED NOT NULL,
  cc VARCHAR(20) NOT NULL,
  cod_serial VARCHAR(60) NOT NULL,
  descripcion_reporte TEXT DEFAULT NULL,
  PRIMARY KEY (id_reporte),
  KEY idx_reporte_estado (id_estado),
  KEY idx_reporte_tipo (id_tip_report),
  KEY idx_reporte_cliente (cc),
  KEY idx_reporte_equipo (cod_serial),
  CONSTRAINT fk_reporte_estado FOREIGN KEY (id_estado)
    REFERENCES estado (id_estado) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reporte_tipo FOREIGN KEY (id_tip_report)
    REFERENCES tipo_reporte_dano (id_tip_report) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reporte_cliente FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_reporte_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico (cod_serial) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orden_trabajo (
  id_orden INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_inicio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_fin DATETIME DEFAULT NULL,
  descripcion_orden TEXT NOT NULL,
  cc VARCHAR(20) NOT NULL COMMENT 'Usuario responsable; debe tener rol tecnico',
  id_reporte INT UNSIGNED NOT NULL,
  id_estado INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_orden),
  UNIQUE KEY uq_orden_reporte (id_reporte),
  KEY idx_orden_tecnico (cc),
  KEY idx_orden_estado (id_estado),
  KEY idx_orden_fecha (fecha_inicio),
  CONSTRAINT fk_orden_tecnico FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_orden_reporte FOREIGN KEY (id_reporte)
    REFERENCES reporte_dano (id_reporte) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_orden_estado FOREIGN KEY (id_estado)
    REFERENCES estado (id_estado) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE diagnostico (
  id_diagnostico INT UNSIGNED NOT NULL AUTO_INCREMENT,
  descripcion_diag TEXT NOT NULL,
  estado_diag TINYINT(1) NOT NULL DEFAULT 1,
  fecha_diag DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cod_serial VARCHAR(60) NOT NULL,
  id_orden INT UNSIGNED DEFAULT NULL,
  PRIMARY KEY (id_diagnostico),
  KEY idx_diagnostico_equipo (cod_serial),
  KEY idx_diagnostico_orden (id_orden),
  CONSTRAINT fk_diagnostico_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico (cod_serial) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_diagnostico_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE solucion (
  id_solucion INT UNSIGNED NOT NULL AUTO_INCREMENT,
  descrip_solu TEXT NOT NULL,
  id_tip_solu INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_solucion),
  KEY idx_solucion_tipo (id_tip_solu),
  CONSTRAINT fk_solucion_tipo FOREIGN KEY (id_tip_solu)
    REFERENCES tipo_solucion (id_tip_solu) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_diag_solu (
  id_det_diag_solu INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_solucion INT UNSIGNED NOT NULL,
  id_diagnostico INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_det_diag_solu),
  UNIQUE KEY uq_diagnostico_solucion (id_diagnostico, id_solucion),
  KEY idx_det_diag_solucion (id_solucion),
  CONSTRAINT fk_det_diag_solucion FOREIGN KEY (id_solucion)
    REFERENCES solucion (id_solucion) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_det_diag_diagnostico FOREIGN KEY (id_diagnostico)
    REFERENCES diagnostico (id_diagnostico) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_orden_tip_servicio (
  id_detalle_ord_ser INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_orden INT UNSIGNED NOT NULL,
  id_tipo_ser INT UNSIGNED NOT NULL,
  cantidad SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  precio_unitario DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id_detalle_ord_ser),
  UNIQUE KEY uq_orden_tipo_servicio (id_orden, id_tipo_ser),
  KEY idx_detalle_orden_servicio_tipo (id_tipo_ser),
  CONSTRAINT fk_detalle_servicio_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detalle_servicio_tipo FOREIGN KEY (id_tipo_ser)
    REFERENCES tipo_servicio (id_tipo_ser) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE detalle_orden_producto (
  id_detalle INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_producto INT UNSIGNED NOT NULL,
  id_orden INT UNSIGNED NOT NULL,
  cantidad SMALLINT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_detalle),
  UNIQUE KEY uq_orden_producto (id_orden, id_producto),
  KEY idx_detalle_producto_producto (id_producto),
  CONSTRAINT fk_detalle_producto_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto_producto FOREIGN KEY (id_producto)
    REFERENCES producto (id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE factura_entrada (
  id_factura_ent INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_fac_ent DATE NOT NULL,
  total_ent DECIMAL(12,2) NOT NULL,
  nit_pro VARCHAR(20) NOT NULL,
  id_metodo INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_factura_ent),
  KEY idx_factura_entrada_proveedor (nit_pro),
  KEY idx_factura_entrada_metodo (id_metodo),
  CONSTRAINT fk_factura_entrada_proveedor FOREIGN KEY (nit_pro)
    REFERENCES proveedor (nit_pro) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_factura_entrada_metodo FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago (id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE factura_venta (
  id_factura_ven INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha_fac_ven DATE NOT NULL,
  total_ven DECIMAL(12,2) NOT NULL,
  id_orden INT UNSIGNED NOT NULL,
  id_metodo INT UNSIGNED DEFAULT NULL COMMENT 'Campo legado; los pagos reales se registran en pago',
  PRIMARY KEY (id_factura_ven),
  UNIQUE KEY uq_factura_venta_orden (id_orden),
  KEY idx_factura_venta_metodo_legado (id_metodo),
  CONSTRAINT fk_factura_venta_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_factura_venta_metodo_legado FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago (id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pago (
  id_pago INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_factura_ven INT UNSIGNED NOT NULL,
  id_metodo INT UNSIGNED NOT NULL,
  valor_pago DECIMAL(12,2) NOT NULL,
  fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  referencia_pago VARCHAR(100) DEFAULT NULL,
  estado_pago ENUM('registrado','confirmado','anulado') NOT NULL DEFAULT 'registrado',
  observaciones VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_pago),
  KEY idx_pago_factura (id_factura_ven),
  KEY idx_pago_metodo (id_metodo),
  KEY idx_pago_fecha (fecha_pago),
  CONSTRAINT fk_pago_factura FOREIGN KEY (id_factura_ven)
    REFERENCES factura_venta (id_factura_ven) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_pago_metodo FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago (id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimiento_inventario (
  id_movimiento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  id_producto INT UNSIGNED NOT NULL,
  tipo_movimiento ENUM('entrada','salida','ajuste') NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cc VARCHAR(20) NOT NULL,
  id_orden INT UNSIGNED DEFAULT NULL,
  id_factura_ent INT UNSIGNED DEFAULT NULL,
  observacion VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_movimiento),
  KEY idx_movimiento_producto_fecha (id_producto, fecha_movimiento),
  KEY idx_movimiento_usuario (cc),
  KEY idx_movimiento_orden (id_orden),
  KEY idx_movimiento_factura_entrada (id_factura_ent),
  CONSTRAINT fk_movimiento_producto FOREIGN KEY (id_producto)
    REFERENCES producto (id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movimiento_usuario FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_movimiento_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_movimiento_factura_entrada FOREIGN KEY (id_factura_ent)
    REFERENCES factura_entrada (id_factura_ent) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historial_mantenimiento (
  id_historia INT UNSIGNED NOT NULL AUTO_INCREMENT,
  observaciones TEXT DEFAULT NULL,
  costo_total DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cod_serial VARCHAR(60) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_orden INT UNSIGNED DEFAULT NULL,
  cc_tecnico VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (id_historia),
  KEY idx_historial_equipo_fecha (cod_serial, fecha),
  KEY idx_historial_orden (id_orden),
  KEY idx_historial_tecnico (cc_tecnico),
  CONSTRAINT fk_historial_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico (cod_serial) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_historial_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_historial_tecnico FOREIGN KEY (cc_tecnico)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notificacion (
  id_noti INT UNSIGNED NOT NULL AUTO_INCREMENT,
  mensaje TEXT NOT NULL,
  estado_noti TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=no leída; 1=leída',
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_recibido DATETIME DEFAULT NULL,
  cc VARCHAR(20) NOT NULL,
  id_orden INT UNSIGNED DEFAULT NULL,
  tipo_noti VARCHAR(40) NOT NULL DEFAULT 'general',
  PRIMARY KEY (id_noti),
  KEY idx_notificacion_usuario_estado (cc, estado_noti, fecha_envio),
  KEY idx_notificacion_orden (id_orden),
  CONSTRAINT fk_notificacion_usuario FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_notificacion_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mensaje (
  id_mensaje INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cc_remitente VARCHAR(20) NOT NULL,
  cc_destinatario VARCHAR(20) NOT NULL,
  id_orden INT UNSIGNED DEFAULT NULL,
  asunto VARCHAR(150) NOT NULL,
  contenido TEXT NOT NULL,
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_lectura DATETIME DEFAULT NULL,
  estado_mensaje ENUM('enviado','leido','archivado') NOT NULL DEFAULT 'enviado',
  PRIMARY KEY (id_mensaje),
  KEY idx_mensaje_remitente_fecha (cc_remitente, fecha_envio),
  KEY idx_mensaje_destinatario_fecha (cc_destinatario, fecha_envio),
  KEY idx_mensaje_orden (id_orden),
  CONSTRAINT fk_mensaje_remitente FOREIGN KEY (cc_remitente)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_mensaje_destinatario FOREIGN KEY (cc_destinatario)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_mensaje_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE documento (
  id_documento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre_original VARCHAR(255) NOT NULL,
  ruta_archivo VARCHAR(500) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  tamano_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  descripcion VARCHAR(255) DEFAULT NULL,
  fecha_subida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cc_subio VARCHAR(20) NOT NULL,
  cod_serial VARCHAR(60) DEFAULT NULL,
  id_orden INT UNSIGNED DEFAULT NULL,
  visible_cliente TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_documento),
  KEY idx_documento_usuario (cc_subio),
  KEY idx_documento_equipo (cod_serial),
  KEY idx_documento_orden (id_orden),
  CONSTRAINT fk_documento_usuario FOREIGN KEY (cc_subio)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_documento_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico (cod_serial) ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_documento_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo (id_orden) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_intento (
  id_intento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  correo_ingresado VARCHAR(150) NOT NULL,
  cc VARCHAR(20) DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  exitoso TINYINT(1) NOT NULL DEFAULT 0,
  fecha_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_intento),
  KEY idx_login_correo_fecha (correo_ingresado, fecha_intento),
  KEY idx_login_usuario_fecha (cc, fecha_intento),
  CONSTRAINT fk_login_intento_usuario FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE token_recuperacion (
  id_token INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cc VARCHAR(20) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME NOT NULL,
  fecha_uso DATETIME DEFAULT NULL,
  PRIMARY KEY (id_token),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_usuario_expira (cc, fecha_expiracion),
  CONSTRAINT fk_token_recuperacion_usuario FOREIGN KEY (cc)
    REFERENCES usuario (cc) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
