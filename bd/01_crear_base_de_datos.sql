-- =====================================================================
-- UT6 · Laboratorio de seguridad · PASO 1: crear la base de datos
-- XAMPP (MariaDB/MySQL) · phpMyAdmin → pestaña SQL → pega y ejecuta
-- (o: C:\xampp\mysql\bin\mysql -u root < bd\01_crear_base_de_datos.sql)
-- Se ejecuta UNA sola vez.
-- =====================================================================

-- utf8mb4: admite cualquier carácter (tildes, ñ, emojis). La intercalación
-- utf8mb4_spanish_ci ordena y compara como se espera en español.
CREATE DATABASE IF NOT EXISTS ut6_seguridad
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_spanish_ci;

-- Usuario propio de la aplicación con los permisos MÍNIMOS (UT6 · 4.4, ejercicio E9).
-- La versión inicial/ entra como root sin contraseña: es uno de los fallos a corregir.
-- La versión solucion/ usa este usuario (ver solucion/.env.example).
CREATE USER IF NOT EXISTS 'ut6_app'@'localhost' IDENTIFIED BY 'Cambia-esta-clave-2026';
GRANT SELECT, INSERT, UPDATE, DELETE ON ut6_seguridad.* TO 'ut6_app'@'localhost';
FLUSH PRIVILEGES;
