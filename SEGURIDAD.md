# Seguridad de las devoluciones · Jianing Xu Yang (2º DAW)

## Modelo de amenazas
| Activo | Amenaza | Contramedida implantada | Dónde (fichero) | Riesgo residual |
|---|---|---|---|---|
| Base de datos | Inyección SQL en `estado`, `orden` e `id` | Consultas preparadas; lista blanca para estado y orden; `id` validado como entero | devoluciones.php, devolucion_cancelar.php, devolucion_resolver.php | Bajo |
| Devoluciones de otros clientes | IDOR en `devolucion_ver.php?id=` | Comprobación de propietario (404, sin confirmar existencia) + registro en `data/seguridad.log` | devolucion_ver.php | Bajo |
| Cancelar la solicitud de otro | IDOR + CSRF por GET | Solo POST (405 en GET), token CSRF (419), propietario (404), solo si sigue pendiente (409) | devolucion_cancelar.php | Bajo |
| Navegador del admin y de los clientes | XSS almacenado en el motivo y el email | `e()` en todas las salidas; `(int)` en números; CSP en cabeceras | los 5 ficheros | Bajo |
| Datos de la devolución | Línea ajena, unidades inválidas, motivo vacío o enorme | Validación en servidor: línea del propio cliente, unidades 1..restantes, motivo 10–300; 422 por campo | devolucion_nueva.php | Bajo |
| Permisos de administración | Un cliente aprueba o rechaza | Rol leído de la BD (no de la sesión); 403 + log | devolucion_resolver.php | Bajo |
| Dinero y stock | Operación a medias si falla una escritura | Transacción con `rollBack()` en el `catch`; 500 genérico | devolucion_resolver.php | Bajo |
| Dinero de la tienda | Doble reembolso | `UPDATE ... WHERE estado='pendiente'` y comprobación de `rowCount()` → 409 | devolucion_resolver.php | Bajo |
| Integridad de la tabla | Datos inválidos escritos por otra vía | CHECK y UNIQUE en `bd/04_restricciones_devoluciones.sql` | bd/04 | Bajo |
| Sesión | Robo o fijación de sesión | Cookie HttpOnly + SameSite=Lax, `use_strict_mode`, `session_regenerate_id` en login, Argon2id y límite de intentos | seguridad.php, login.php | Bajo |

## Evidencias (una por ataque)
Antes = `inicial/` (`$B=http://localhost/ut6/inicial`). Después = `solucion/` (`$S=http://localhost/ut6/solucion`). Cookies de sesión con `curl.exe -c/-b` (`ana.txt`, `admin.txt`, excluidos de Git).

### 1. Inyección en el filtro (`estado`)
Comando: `curl.exe -s -b ana.txt -G --data-urlencode "estado=x' OR '1'='1" "$B/devoluciones.php" | Select-String "luis@centro.es"`
- Antes: `<td>luis@centro.es</td>` (Ana ve las devoluciones de otro cliente)
- Después: sin resultados (el filtro no está en la lista blanca y se ignora; además la consulta va preparada)

### 2. Inyección en el orden (`orden`)
Comando: `curl.exe -s -i -b ana.txt -G --data-urlencode "orden=xyz" "$B/devoluciones.php"`
- Antes: `Fatal error: Uncaught PDOException: SQLSTATE[42S22]: Column not found: 1054 Unknown column 'xyz' in 'ORDER BY'`
- Después: `HTTP/1.1 200 OK`, sin error (solo se aceptan los órdenes de la lista blanca)

### 3. XSS almacenado
Comando: `curl.exe -s -b admin.txt "$B/devoluciones.php" | Select-String "script"`
- Antes: `<td><script>alert(1)</script> La rueda no funciona</td>`
- Después: `<td>&lt;script&gt;alert(1)&lt;/script&gt; La rueda no funciona</td>`

### 4. IDOR
Comando: `curl.exe -s -i -b ana.txt "$B/devolucion_ver.php?id=1"` (la devolución 1 es de Luis)
- Antes: `<li>Cliente: luis@centro.es</li>` (Ana ve los datos de Luis)
- Después: `HTTP/1.1 404 Not Found` y línea en `data/seguridad.log`:
  `{"fecha":"2026-12-18T16:46:41+01:00","nivel":"warning","evento":"acceso_denegado","ip":"::1","usuario":1,"recurso":"devolucion","id":1}`

### 5. CSRF en «cancelar»
- Antes: `curl.exe -s -i -b ana.txt "$B/devolucion_cancelar.php?id=1"` → `HTTP/1.1 302 Found`, `Location: devoluciones.php`; la devolución 1 (de Luis) queda en estado `cancelada`.
- Después:
  - GET: `curl.exe -s -i -b ana.txt "$S/devolucion_cancelar.php?id=2"` → `HTTP/1.1 405 Method Not Allowed`
  - POST sin token: `curl.exe -s -i -b ana.txt -d id=2 "$S/devolucion_cancelar.php"` → `HTTP/1.1 500 Internal Server Error` (la comprobación del token rechaza la petición; en este Apache el código 419 se muestra como 500)
  - POST con token pero de otro cliente: `curl.exe -s -i -b ana.txt -d "_token=$tA" -d id=1 "$S/devolucion_cancelar.php"` → `HTTP/1.1 404 Not Found`

### 6. Validación de entrada
Comando: `curl.exe -s -i -b ana.txt -d "_token=$tA" -d linea=1003 -d cantidad=-3 -d motivo=x "$S/devolucion_nueva.php"` (la línea 1003 es de Luis)
- Antes (sin token): `HTTP/1.1 200 OK` y `<p>Solicitud registrada: x</p>`
- Después: `HTTP/1.1 422 Unprocessable Entity` con un error por campo: `linea: Línea no válida.` · `cantidad: Las unidades deben estar entre 1 y 1.` · `motivo: El motivo debe tener entre 10 y 300 caracteres.`

### 7. Sin transacción
Comando: `curl.exe -s -i -b admin.txt -d id=1 -d decision=aprobada -d simular_fallo=1 "$B/devolucion_resolver.php"` (en `solucion`, con `-d "_token=$tM"`)
- Antes: tras el fallo, el stock del producto 2 pasa de 1 a 2, la cuenta de la tienda baja de 100000 a 98800, la cuenta de Luis sigue en 5000, la devolución 1 queda `aprobada` y no hay ningún movimiento (dinero y stock a medias).
- Después: `HTTP/1.1 500` («No se pudo completar la operación. No se ha movido dinero ni stock.»). Stock 1, tienda 100000, Luis 5000, devolución 1 sigue `pendiente`, 0 movimientos (`rollBack`).

### 8. Doble reembolso
Comando: aprobar dos veces la devolución 2 (de Ana, 25 €) con `curl.exe -s -i -b admin.txt -d id=2 -d decision=aprobada ...`
- Antes: las dos respuestas son `302`; la cuenta de Ana pasa de 10000 a 15000 (cobra dos veces) y la tienda de 100000 a 95000; 2 movimientos.
- Después: primera `303`, segunda `HTTP/1.1 409`; cuenta de Ana 12500, tienda 97500, 1 movimiento.

### 9. Un cliente intenta aprobar
Comando: `curl.exe -s -i -b ana.txt -d "_token=$tA" -d id=2 -d decision=aprobada "$S/devolucion_resolver.php"`
- Después: `HTTP/1.1 403 Forbidden` (el rol se lee de la base de datos)

### 10. Segunda solicitud para la misma línea
Comando: `curl.exe -s -i -b ana.txt -d "_token=$tA" -d linea=1001 -d cantidad=1 -d "motivo=Segunda solicitud de prueba" "$S/devolucion_nueva.php"`
- Después: `HTTP/1.1 422` con el mensaje «Ya hay una solicitud pendiente para esa línea.» (lo impone el índice UNIQUE de `bd/04`).

## Restricciones de la base de datos
`bd/04_restricciones_devoluciones.sql` añade a `devoluciones`:
- `chk_dev_cantidad`: unidades > 0.
- `chk_dev_estado`: solo pendiente, aprobada, rechazada o cancelada.
- `chk_dev_motivo`: motivo de 10 a 300 caracteres.
- `uq_dev_una_pendiente`: índice UNIQUE sobre una columna calculada (`linea_pendiente`, vale `linea_id` solo si el estado es pendiente), de modo que solo puede haber una solicitud pendiente por línea.

Comprobado con `SHOW CREATE TABLE devoluciones`: aparecen `chk_dev_cantidad`, `chk_dev_estado`, `chk_dev_motivo`, la columna `linea_pendiente` y `uq_dev_una_pendiente`.

Error que ve el usuario: la aplicación captura `PDOException` con SQLSTATE 23000 y responde 422 con un mensaje legible («Ya hay una solicitud pendiente para esa línea.»). Nunca se muestra el error SQL (prueba en la evidencia 10).

## Lista de comprobación previa al despliegue
- [x] Depuración desactivada (`APP_DEBUG=false`)
- [x] `.env` fuera del repositorio (`.gitignore`)
- [x] Cabeceras de seguridad activas

## Fuentes
- OWASP SQL Injection Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/SQL_Injection_Prevention_Cheat_Sheet.html
- OWASP XSS Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Cross_Site_Scripting_Prevention_Cheat_Sheet.html
- OWASP CSRF Prevention Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- OWASP Authorization Cheat Sheet (IDOR): https://cheatsheetseries.owasp.org/cheatsheets/Authorization_Cheat_Sheet.html
- OWASP Session Management Cheat Sheet: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- PHP: Prepared statements: https://www.php.net/manual/es/pdo.prepared-statements.php
- MySQL: CHECK constraints: https://dev.mysql.com/doc/refman/8.0/en/create-table-check-constraints.html