-- =============================================================
-- Migración 002: tablas faltantes y relaciones N:M.
-- Ejecutar DESPUÉS de 001_correcciones.sql, una sola vez.
-- =============================================================

CREATE TABLE rol_permiso (
  id_rol INT UNSIGNED NOT NULL,
  id_permiso INT(11) UNSIGNED NOT NULL,
  PRIMARY KEY (id_rol, id_permiso),
  KEY idx_rol_permiso_permiso (id_permiso)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE proveedor_producto (
  nit_pro VARCHAR(20) NOT NULL,
  id_producto INT(11) NOT NULL,
  costo_unitario DECIMAL(10,2) DEFAULT NULL,
  referencia_proveedor VARCHAR(100) DEFAULT NULL,
  estado_relacion TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (nit_pro, id_producto),
  KEY idx_proveedor_producto_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE equipo_accesorio (
  cod_serial VARCHAR(60) NOT NULL,
  id_accesorio INT(11) NOT NULL,
  cantidad SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  observaciones VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (cod_serial, id_accesorio),
  KEY idx_equipo_accesorio_accesorio (id_accesorio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE detalle_orden_producto (
  id_detalle INT(11) NOT NULL AUTO_INCREMENT,
  id_producto INT(11) NOT NULL,
  id_orden INT(11) NOT NULL,
  cantidad SMALLINT UNSIGNED NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (id_detalle),
  UNIQUE KEY uq_orden_producto (id_orden, id_producto),
  KEY idx_detalle_producto_producto (id_producto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE notificacion (
  id_noti INT(11) NOT NULL AUTO_INCREMENT,
  mensaje TEXT NOT NULL,
  estado_noti TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=no leída; 1=leída',
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_recibido DATETIME DEFAULT NULL,
  cc VARCHAR(20) NOT NULL,
  id_orden INT(11) DEFAULT NULL,
  tipo_noti VARCHAR(40) NOT NULL DEFAULT 'general',
  PRIMARY KEY (id_noti),
  KEY idx_notificacion_usuario_estado (cc, estado_noti, fecha_envio),
  KEY idx_notificacion_orden (id_orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE pago (
  id_pago INT(11) NOT NULL AUTO_INCREMENT,
  id_factura_ven INT(11) NOT NULL,
  id_metodo INT(11) NOT NULL,
  valor_pago DECIMAL(12,2) NOT NULL,
  fecha_pago DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  referencia_pago VARCHAR(100) DEFAULT NULL,
  estado_pago ENUM('registrado','confirmado','anulado') NOT NULL DEFAULT 'registrado',
  observaciones VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_pago),
  KEY idx_pago_factura (id_factura_ven),
  KEY idx_pago_metodo (id_metodo),
  KEY idx_pago_fecha (fecha_pago)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE movimiento_inventario (
  id_movimiento INT(11) NOT NULL AUTO_INCREMENT,
  id_producto INT(11) NOT NULL,
  tipo_movimiento ENUM('entrada','salida','ajuste') NOT NULL,
  cantidad INT UNSIGNED NOT NULL,
  fecha_movimiento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cc VARCHAR(20) NOT NULL,
  id_orden INT(11) DEFAULT NULL,
  id_factura_ent INT(11) DEFAULT NULL,
  observacion VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id_movimiento),
  KEY idx_movimiento_producto_fecha (id_producto, fecha_movimiento),
  KEY idx_movimiento_usuario (cc),
  KEY idx_movimiento_orden (id_orden),
  KEY idx_movimiento_factura_entrada (id_factura_ent)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE mensaje (
  id_mensaje INT(11) NOT NULL AUTO_INCREMENT,
  cc_remitente VARCHAR(20) NOT NULL,
  cc_destinatario VARCHAR(20) NOT NULL,
  id_orden INT(11) DEFAULT NULL,
  asunto VARCHAR(150) NOT NULL,
  contenido TEXT NOT NULL,
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_lectura DATETIME DEFAULT NULL,
  estado_mensaje ENUM('enviado','leido','archivado') NOT NULL DEFAULT 'enviado',
  PRIMARY KEY (id_mensaje),
  KEY idx_mensaje_remitente_fecha (cc_remitente, fecha_envio),
  KEY idx_mensaje_destinatario_fecha (cc_destinatario, fecha_envio),
  KEY idx_mensaje_orden (id_orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE documento (
  id_documento INT(11) NOT NULL AUTO_INCREMENT,
  nombre_original VARCHAR(255) NOT NULL,
  ruta_archivo VARCHAR(500) NOT NULL,
  mime_type VARCHAR(120) NOT NULL,
  tamano_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  descripcion VARCHAR(255) DEFAULT NULL,
  fecha_subida DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  cc_subio VARCHAR(20) NOT NULL,
  cod_serial VARCHAR(60) DEFAULT NULL,
  id_orden INT(11) DEFAULT NULL,
  visible_cliente TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_documento),
  KEY idx_documento_usuario (cc_subio),
  KEY idx_documento_equipo (cod_serial),
  KEY idx_documento_orden (id_orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE login_intento (
  id_intento INT(11) NOT NULL AUTO_INCREMENT,
  correo_ingresado VARCHAR(150) NOT NULL,
  cc VARCHAR(20) DEFAULT NULL,
  ip_address VARCHAR(45) DEFAULT NULL,
  user_agent VARCHAR(255) DEFAULT NULL,
  exitoso TINYINT(1) NOT NULL DEFAULT 0,
  fecha_intento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_intento),
  KEY idx_login_correo_fecha (correo_ingresado, fecha_intento),
  KEY idx_login_usuario_fecha (cc, fecha_intento)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE token_recuperacion (
  id_token INT(11) NOT NULL AUTO_INCREMENT,
  cc VARCHAR(20) NOT NULL,
  token_hash CHAR(64) NOT NULL,
  fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME NOT NULL,
  fecha_uso DATETIME DEFAULT NULL,
  PRIMARY KEY (id_token),
  UNIQUE KEY uq_token_hash (token_hash),
  KEY idx_token_usuario_expira (cc, fecha_expiracion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Migrar las relaciones antiguas de 1:N a las nuevas tablas N:M.
INSERT IGNORE INTO rol_permiso (id_rol, id_permiso)
SELECT id_rol, id_permiso FROM rol;
INSERT IGNORE INTO proveedor_producto (nit_pro, id_producto)
SELECT nit_pro, id_producto FROM proveedor;
INSERT IGNORE INTO equipo_accesorio (cod_serial, id_accesorio)
SELECT cod_serial, id_accesorio FROM equipo_electronico;

-- Eliminar las columnas antiguas después de copiar sus relaciones.
ALTER TABLE rol DROP FOREIGN KEY fk_rol_permiso_legacy, DROP COLUMN id_permiso;
ALTER TABLE proveedor DROP FOREIGN KEY fk_proveedor_producto_legacy, DROP COLUMN id_producto;
ALTER TABLE equipo_electronico DROP FOREIGN KEY fk_equipo_accesorio_legacy, DROP COLUMN id_accesorio;

-- Relaciones de las tablas nuevas.
ALTER TABLE rol_permiso
  ADD CONSTRAINT fk_rol_permiso_rol FOREIGN KEY (id_rol)
    REFERENCES rol(id_rol) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_rol_permiso_permiso FOREIGN KEY (id_permiso)
    REFERENCES permiso_rol(id_permiso) ON UPDATE CASCADE ON DELETE CASCADE;
ALTER TABLE proveedor_producto
  ADD CONSTRAINT fk_proveedor_producto_proveedor FOREIGN KEY (nit_pro)
    REFERENCES proveedor(nit_pro) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_proveedor_producto_producto FOREIGN KEY (id_producto)
    REFERENCES producto(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE equipo_accesorio
  ADD CONSTRAINT fk_equipo_accesorio_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico(cod_serial) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_equipo_accesorio_catalogo FOREIGN KEY (id_accesorio)
    REFERENCES accesorio_entregado(id_accesorio) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE detalle_orden_producto
  ADD CONSTRAINT fk_detalle_producto_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_detalle_producto_producto FOREIGN KEY (id_producto)
    REFERENCES producto(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE notificacion
  ADD CONSTRAINT fk_notificacion_usuario FOREIGN KEY (cc)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE CASCADE,
  ADD CONSTRAINT fk_notificacion_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE pago
  ADD CONSTRAINT fk_pago_factura FOREIGN KEY (id_factura_ven)
    REFERENCES factura_venta(id_factura_ven) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_pago_metodo FOREIGN KEY (id_metodo)
    REFERENCES metodo_pago(id_metodo) ON UPDATE CASCADE ON DELETE RESTRICT;
ALTER TABLE movimiento_inventario
  ADD CONSTRAINT fk_movimiento_producto FOREIGN KEY (id_producto)
    REFERENCES producto(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_movimiento_usuario FOREIGN KEY (cc)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_movimiento_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT fk_movimiento_factura_entrada FOREIGN KEY (id_factura_ent)
    REFERENCES factura_entrada(id_factura_ent) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE mensaje
  ADD CONSTRAINT fk_mensaje_remitente FOREIGN KEY (cc_remitente)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_mensaje_destinatario FOREIGN KEY (cc_destinatario)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_mensaje_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE documento
  ADD CONSTRAINT fk_documento_usuario FOREIGN KEY (cc_subio)
    REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT fk_documento_equipo FOREIGN KEY (cod_serial)
    REFERENCES equipo_electronico(cod_serial) ON UPDATE CASCADE ON DELETE SET NULL,
  ADD CONSTRAINT fk_documento_orden FOREIGN KEY (id_orden)
    REFERENCES orden_trabajo(id_orden) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE login_intento ADD CONSTRAINT fk_login_intento_usuario
  FOREIGN KEY (cc) REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE SET NULL;
ALTER TABLE token_recuperacion ADD CONSTRAINT fk_token_recuperacion_usuario
  FOREIGN KEY (cc) REFERENCES usuario(cc) ON UPDATE CASCADE ON DELETE CASCADE;

-- factura_venta.id_metodo se conserva como dato legado/medio preferido.
-- Los pagos reales y parciales deben registrarse exclusivamente en pago.
