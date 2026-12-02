-- =====================================================================
-- UT6 · Laboratorio de seguridad · PASO 2: tablas y datos de prueba
-- phpMyAdmin → selecciona la base ut6_seguridad → Importar → este fichero
-- (o: C:\xampp\mysql\bin\mysql -u root ut6_seguridad < bd\02_tablas_y_datos.sql)
-- Vuelve a importarlo cuando quieras dejar los datos como al principio
-- (por ejemplo, después de cada ataque de demostración).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS lineas_pedido, pedidos, comentarios, facturas, movimientos, cuentas, productos, usuarios;
SET FOREIGN_KEY_CHECKS = 1;

-- InnoDB: transacciones y claves foráneas (UT6 · 2.1 y 2.3). Restricciones en la propia BD:
-- UNIQUE, CHECK (MariaDB ≥ 10.2 / MySQL ≥ 8.0.16), FOREIGN KEY; dinero en céntimos (entero).
CREATE TABLE usuarios (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email           VARCHAR(255) NOT NULL UNIQUE,
  hash            VARCHAR(255) NOT NULL,          -- 255: password_hash() puede crecer
  rol             VARCHAR(10)  NOT NULL DEFAULT 'alumno',
  intentos        INT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta DATETIME     NULL,
  CONSTRAINT chk_usuarios_rol CHECK (rol IN ('alumno', 'profesor', 'admin'))
) ENGINE=InnoDB;

CREATE TABLE comentarios (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  texto      VARCHAR(500) NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_comentarios_texto CHECK (CHAR_LENGTH(texto) BETWEEN 1 AND 500),
  CONSTRAINT fk_comentarios_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cuentas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titular    INT UNSIGNED NOT NULL,
  saldo_cent INT NOT NULL,
  CONSTRAINT chk_cuentas_saldo CHECK (saldo_cent >= 0),
  CONSTRAINT fk_cuentas_titular FOREIGN KEY (titular) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE movimientos (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  origen       INT UNSIGNED NOT NULL,
  destino      INT UNSIGNED NOT NULL,
  importe_cent INT NOT NULL,
  referencia   VARCHAR(64) NOT NULL UNIQUE,         -- idempotencia: la misma operación no se registra dos veces
  creado_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_movimientos_importe CHECK (importe_cent > 0),
  CONSTRAINT fk_movimientos_origen  FOREIGN KEY (origen)  REFERENCES cuentas(id),
  CONSTRAINT fk_movimientos_destino FOREIGN KEY (destino) REFERENCES cuentas(id)
) ENGINE=InnoDB;

CREATE TABLE productos (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre      VARCHAR(60) NOT NULL,
  precio_cent INT NOT NULL,
  stock       INT NOT NULL,
  CONSTRAINT chk_productos_stock CHECK (stock >= 0)
) ENGINE=InnoDB;

CREATE TABLE facturas (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  concepto   VARCHAR(120) NOT NULL,
  total_cent INT NOT NULL,
  fichero    VARCHAR(120) NOT NULL,
  CONSTRAINT fk_facturas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Ejercicios espejo (E6b): pedidos con varias líneas
CREATE TABLE pedidos (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT UNSIGNED NOT NULL,
  creado_en  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pedidos_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

CREATE TABLE lineas_pedido (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pedido_id   INT UNSIGNED NOT NULL,
  producto_id INT UNSIGNED NOT NULL,
  cantidad    INT NOT NULL,
  precio_cent INT NOT NULL,
  CONSTRAINT chk_lineas_cantidad CHECK (cantidad > 0),
  CONSTRAINT fk_lineas_pedido   FOREIGN KEY (pedido_id)   REFERENCES pedidos(id) ON DELETE CASCADE,
  CONSTRAINT fk_lineas_producto FOREIGN KEY (producto_id) REFERENCES productos(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Datos de prueba. Las claves están en MD5 A PROPÓSITO (ejercicio E7):
--   ana@centro.es / Ana12345 · luis@centro.es / Luis12345 · admin@centro.es / Admin12345
-- ---------------------------------------------------------------------
INSERT INTO usuarios (id, email, hash, rol) VALUES
  (1, 'ana@centro.es',   'd1659f8a4945d81e506e5fee09867042', 'alumno'),
  (2, 'luis@centro.es',  '148b7eba57bfc10168718d897a686b41', 'alumno'),
  (3, 'admin@centro.es', 'e66055e8e308770492a44bf16e875127', 'admin');

INSERT INTO cuentas (id, titular, saldo_cent) VALUES (1, 1, 10000), (2, 2, 5000);

INSERT INTO productos (id, nombre, precio_cent, stock) VALUES
  (1, 'Teclado', 2500, 5), (2, 'Ratón', 1200, 1), (3, 'Monitor', 15000, 3), (4, 'Auriculares', 3000, 0);

INSERT INTO facturas (id, usuario_id, concepto, total_cent, fichero) VALUES
  (1, 1, 'Matrícula Ana', 12000, 'factura-1.txt'), (2, 2, 'Matrícula Luis', 12000, 'factura-2.txt');

INSERT INTO movimientos (origen, destino, importe_cent, referencia) VALUES
  (1, 2, 1500, 'seed-ana-1'), (2, 1, 800, 'seed-luis-1'), (2, 1, 300, 'seed-luis-2');
