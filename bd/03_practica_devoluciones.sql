-- =====================================================================
-- UT6 · Práctica evaluable «Securiza tu CRUD» · PASO 3: devoluciones
-- Importa este fichero DESPUÉS de 02_tablas_y_datos.sql, en la misma base ut6_seguridad
-- (phpMyAdmin → ut6_seguridad → Importar). Para dejarlo todo como al principio:
-- importa 02 y después 03.
--
-- Qué añade:
--   · tabla devoluciones (nueva), SIN las restricciones que tendrás que añadir tú
--     en bd/04_restricciones_devoluciones.sql (requisito 4 de la práctica);
--   · la cuenta de la tienda (id 3, titular admin), de la que sale el reembolso;
--   · dos pedidos ya servidos (Ana y Luis) y dos solicitudes de devolución.
-- No hace falta ninguna otra tabla: el reembolso usa cuentas y movimientos, y la
-- reposición de existencias, productos.
-- =====================================================================

SET NAMES utf8mb4;

DROP TABLE IF EXISTS devoluciones;

CREATE TABLE devoluciones (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  linea_id     INT UNSIGNED NOT NULL,          -- línea del pedido que se devuelve
  usuario_id   INT UNSIGNED NOT NULL,          -- quién la solicita
  cantidad     INT NOT NULL,                   -- unidades que devuelve
  motivo       VARCHAR(300) NOT NULL,
  estado       VARCHAR(10) NOT NULL DEFAULT 'pendiente',   -- pendiente · aprobada · rechazada · cancelada
  creada_en    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resuelta_por INT UNSIGNED NULL,              -- administrador que la aprueba o rechaza
  resuelta_en  DATETIME NULL,
  CONSTRAINT fk_devoluciones_linea   FOREIGN KEY (linea_id)     REFERENCES lineas_pedido(id),
  CONSTRAINT fk_devoluciones_usuario FOREIGN KEY (usuario_id)   REFERENCES usuarios(id),
  CONSTRAINT fk_devoluciones_admin   FOREIGN KEY (resuelta_por) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- Cuenta de la tienda: de aquí sale el dinero de cada devolución aprobada
INSERT INTO cuentas (id, titular, saldo_cent) VALUES (3, 3, 100000)
  ON DUPLICATE KEY UPDATE titular = VALUES(titular), saldo_cent = VALUES(saldo_cent);

-- Reembolsos de una importación anterior de este fichero
DELETE FROM movimientos WHERE referencia LIKE 'devolucion-%';

-- Pedidos ya servidos (las líneas se borran en cascada)
DELETE FROM pedidos WHERE id IN (101, 102);
INSERT INTO pedidos (id, usuario_id, creado_en) VALUES
  (101, 1, '2026-11-02 10:00:00'),     -- Ana
  (102, 2, '2026-11-05 12:30:00');     -- Luis

INSERT INTO lineas_pedido (id, pedido_id, producto_id, cantidad, precio_cent) VALUES
  (1001, 101, 1, 2, 2500),    -- Ana · 2 teclados
  (1002, 101, 3, 1, 15000),   -- Ana · 1 monitor
  (1003, 102, 2, 1, 1200),    -- Luis · 1 ratón
  (1004, 102, 4, 1, 3000);    -- Luis · 1 auriculares

-- Solicitudes de partida. La de Luis lleva un script en el motivo A PROPÓSITO (XSS almacenado).
INSERT INTO devoluciones (id, linea_id, usuario_id, cantidad, motivo, estado) VALUES
  (1, 1003, 2, 1, '<script>alert(1)</script> La rueda no funciona', 'pendiente'),
  (2, 1001, 1, 1, 'Una tecla no responde', 'pendiente');
