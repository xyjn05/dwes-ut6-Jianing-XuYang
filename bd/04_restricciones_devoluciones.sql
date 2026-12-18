-- =====================================================================
-- UT6 · Práctica «Securiza tu CRUD» · PASO 4: restricciones de devoluciones
-- Ejecutar DESPUÉS de 02 y 03, como root (phpMyAdmin → ut6_seguridad → SQL).
-- El usuario ut6_app NO tiene permiso ALTER: esto lo hace el administrador de la BD.
-- Si vuelves a importar 03, vuelve a ejecutar este fichero.
-- =====================================================================
USE ut6_seguridad;

ALTER TABLE devoluciones
  ADD CONSTRAINT chk_dev_cantidad CHECK (cantidad > 0),
  ADD CONSTRAINT chk_dev_estado   CHECK (estado IN ('pendiente','aprobada','rechazada','cancelada')),
  ADD CONSTRAINT chk_dev_motivo   CHECK (CHAR_LENGTH(motivo) BETWEEN 10 AND 300),
  -- una sola solicitud pendiente por línea: columna calculada (solo vale algo si está pendiente) + índice UNIQUE
  ADD COLUMN linea_pendiente INT UNSIGNED GENERATED ALWAYS AS (IF(estado = 'pendiente', linea_id, NULL)) STORED,
  ADD UNIQUE KEY uq_dev_una_pendiente (linea_pendiente);
