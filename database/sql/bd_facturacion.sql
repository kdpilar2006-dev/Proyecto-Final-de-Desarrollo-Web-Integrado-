-- =============================================================
--  Sistema de Facturación y Control de Inventarios
--  Base de datos MySQL (XAMPP / phpMyAdmin)
--  10 tablas según el diagrama entidad-relación del proyecto.
--
--  Uso: phpMyAdmin > Importar > seleccionar este archivo.
--  (Alternativa a: php artisan migrate --seed)
-- =============================================================

CREATE DATABASE IF NOT EXISTS bd_facturacion
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bd_facturacion;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS devolucion, detalle_factura, factura, forma_de_pago,
  articulo, tipo_articulo, proveedor, cliente, ciudad, tipo_de_documento;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE tipo_de_documento (
  id_tipo_documento INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Descripcion VARCHAR(10) NOT NULL,
  PRIMARY KEY (id_tipo_documento)
) ENGINE=InnoDB;

CREATE TABLE ciudad (
  Codigo_ciudad INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Nombre_ciudad VARCHAR(30) NOT NULL,
  PRIMARY KEY (Codigo_ciudad)
) ENGINE=InnoDB;

CREATE TABLE cliente (
  Documento VARCHAR(15) NOT NULL,
  cod_tipo_documento INT UNSIGNED NOT NULL,
  Nombres VARCHAR(30) NOT NULL,
  Apellidos VARCHAR(30) NOT NULL,
  Direccion VARCHAR(20) NULL,
  cod_ciudad INT UNSIGNED NOT NULL,
  Telefono VARCHAR(20) NULL,
  PRIMARY KEY (Documento),
  CONSTRAINT fk_cliente_tipodoc FOREIGN KEY (cod_tipo_documento) REFERENCES tipo_de_documento (id_tipo_documento),
  CONSTRAINT fk_cliente_ciudad FOREIGN KEY (cod_ciudad) REFERENCES ciudad (Codigo_ciudad)
) ENGINE=InnoDB;

CREATE TABLE proveedor (
  No_documento VARCHAR(20) NOT NULL,
  cod_tipo_documento INT UNSIGNED NOT NULL,
  Nombre VARCHAR(20) NOT NULL,
  Apellido VARCHAR(20) NOT NULL,
  Nombre_comercial VARCHAR(20) NOT NULL,
  direccion VARCHAR(20) NULL,
  cod_ciudad INT UNSIGNED NOT NULL,
  Telefono VARCHAR(15) NULL,
  PRIMARY KEY (No_documento),
  CONSTRAINT fk_proveedor_tipodoc FOREIGN KEY (cod_tipo_documento) REFERENCES tipo_de_documento (id_tipo_documento),
  CONSTRAINT fk_proveedor_ciudad FOREIGN KEY (cod_ciudad) REFERENCES ciudad (Codigo_ciudad)
) ENGINE=InnoDB;

CREATE TABLE tipo_articulo (
  id_tipoarticulo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  descripcion_articulo VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_tipoarticulo)
) ENGINE=InnoDB;

CREATE TABLE articulo (
  id_articulo INT UNSIGNED NOT NULL AUTO_INCREMENT,
  descripcion VARCHAR(30) NOT NULL,
  precio_venta INT NOT NULL,
  precio_costo INT NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  cod_tipo_articulo INT UNSIGNED NOT NULL,
  cod_proveedor VARCHAR(20) NOT NULL,
  fecha_ingreso VARCHAR(15) NOT NULL,
  PRIMARY KEY (id_articulo),
  CONSTRAINT fk_articulo_tipo FOREIGN KEY (cod_tipo_articulo) REFERENCES tipo_articulo (id_tipoarticulo),
  CONSTRAINT fk_articulo_proveedor FOREIGN KEY (cod_proveedor) REFERENCES proveedor (No_documento)
) ENGINE=InnoDB;

CREATE TABLE forma_de_pago (
  id_formapago INT UNSIGNED NOT NULL AUTO_INCREMENT,
  Descripcion_formapago VARCHAR(20) NOT NULL,
  PRIMARY KEY (id_formapago)
) ENGINE=InnoDB;

CREATE TABLE factura (
  Nnm_factura VARCHAR(20) NOT NULL,
  cod_cliente VARCHAR(15) NOT NULL,
  Nombre_empleado VARCHAR(30) NOT NULL,
  Fecha_facturacion VARCHAR(15) NOT NULL,
  cod_formapago INT UNSIGNED NOT NULL,
  total_factura DECIMAL(10,0) NOT NULL,
  IVA DECIMAL(10,0) NOT NULL,
  PRIMARY KEY (Nnm_factura),
  CONSTRAINT fk_factura_cliente FOREIGN KEY (cod_cliente) REFERENCES cliente (Documento),
  CONSTRAINT fk_factura_formapago FOREIGN KEY (cod_formapago) REFERENCES forma_de_pago (id_formapago)
) ENGINE=InnoDB;

CREATE TABLE detalle_factura (
  cod_factura VARCHAR(20) NOT NULL,
  cod_articulo INT UNSIGNED NOT NULL,
  cantidad INT NOT NULL,
  total DECIMAL(10,0) NOT NULL,
  PRIMARY KEY (cod_factura, cod_articulo),
  CONSTRAINT fk_detalle_factura FOREIGN KEY (cod_factura) REFERENCES factura (Nnm_factura),
  CONSTRAINT fk_detalle_articulo FOREIGN KEY (cod_articulo) REFERENCES articulo (id_articulo)
) ENGINE=InnoDB;

CREATE TABLE devolucion (
  cod_detallefactura VARCHAR(20) NOT NULL,
  cod_detallearticulo INT UNSIGNED NOT NULL,
  Motivo VARCHAR(15) NOT NULL,
  Fecha_devolucion VARCHAR(10) NOT NULL,
  cantidad INT NOT NULL,
  PRIMARY KEY (cod_detallefactura, cod_detallearticulo),
  CONSTRAINT fk_devolucion_detalle FOREIGN KEY (cod_detallefactura, cod_detallearticulo)
    REFERENCES detalle_factura (cod_factura, cod_articulo)
) ENGINE=InnoDB;

-- ------------------------- Catálogos -------------------------
INSERT INTO tipo_de_documento (id_tipo_documento, Descripcion) VALUES
  (1,'DNI'),(2,'RUC'),(3,'C.E.'),(4,'Pasaporte');

INSERT INTO ciudad (Codigo_ciudad, Nombre_ciudad) VALUES
  (1,'Lima'),(2,'Arequipa'),(3,'Trujillo'),(4,'Chiclayo'),
  (5,'Piura'),(6,'Cusco'),(7,'Huancayo'),(8,'Chimbote');

INSERT INTO tipo_articulo (id_tipoarticulo, descripcion_articulo) VALUES
  (1,'Abarrotes'),(2,'Bebidas'),(3,'Limpieza'),(4,'Útiles de oficina'),(5,'Tecnología');

INSERT INTO forma_de_pago (id_formapago, Descripcion_formapago) VALUES
  (1,'Efectivo'),(2,'Tarjeta de débito'),(3,'Tarjeta de crédito'),
  (4,'Transferencia'),(5,'Yape / Plin');

-- ----------------------- Datos de prueba ----------------------
INSERT INTO cliente VALUES
  ('70123456',1,'María Elena','Quispe Rojas','Av. Grau 123',8,'943111222'),
  ('45678912',1,'Carlos Alberto','Díaz Torres','Jr. Lima 450',1,'987654321'),
  ('20601234567',2,'Comercial Andina','S.A.C.','Av. Pardo 890',8,'043321654');

INSERT INTO proveedor VALUES
  ('20100070970',2,'Jorge','Salazar','Distrib. del Norte','Panamericana km 5',3,'044223344'),
  ('20512345678',2,'Lucía','Paredes','Tecno Import','Av. Arequipa 1020',1,'014567890');

INSERT INTO articulo (descripcion, precio_venta, precio_costo, stock, cod_tipo_articulo, cod_proveedor, fecha_ingreso) VALUES
  ('Arroz extra 5 kg',25,19,60,1,'20100070970',CURDATE()),
  ('Aceite vegetal 1 L',10,7,80,1,'20100070970',CURDATE()),
  ('Gaseosa 3 L',12,8,40,2,'20100070970',CURDATE()),
  ('Detergente 2 kg',22,16,4,3,'20100070970',CURDATE()),
  ('Cuaderno A4 100 hojas',8,5,120,4,'20512345678',CURDATE()),
  ('Mouse inalámbrico',45,30,15,5,'20512345678',CURDATE()),
  ('Memoria USB 32 GB',35,22,3,5,'20512345678',CURDATE());
