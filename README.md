# Laboratorio UT6 · Seguridad e integridad de la información (0613 DWES)

Mini-aplicación PHP 8.2+ con MySQL/MariaDB (XAMPP) y **vulnerabilidades a propósito** (`inicial/`) y su versión
corregida (`solucion/`). Solo para uso en local. **No la publiques nunca en un servidor accesible.**

## Puesta en marcha con XAMPP
1. Copia esta carpeta en `C:\xampp\htdocs\ut6` y arranca **Apache** y **MySQL** en el panel de XAMPP.
2. **Crea la base de datos (una vez):** `http://localhost/phpmyadmin` → pestaña **SQL** → pega `bd/01_crear_base_de_datos.sql` → **Continuar**.
   Crea la base `ut6_seguridad` (utf8mb4) y el usuario `ut6_app` con permisos mínimos.
3. **Tablas y datos:** elige `ut6_seguridad` en el panel izquierdo → **Importar** → `bd/02_tablas_y_datos.sql`.
   Vuelve a importarlo cuando quieras dejar los datos como al principio (después de cada ataque).
4. En `solucion/`, copia `.env.example` como `.env`.
5. Versión vulnerable: `http://localhost/ut6/inicial/login.php` · versión corregida: `http://localhost/ut6/solucion/login.php`.

Por consola (opcional): `C:\xampp\mysql\bin\mysql -u root < bd\01_crear_base_de_datos.sql` y
`C:\xampp\mysql\bin\mysql -u root ut6_seguridad < bd\02_tablas_y_datos.sql`.

Si aparece «could not find driver», activa `extension=pdo_mysql` en `C:\xampp\php\php.ini` y reinicia Apache.
En la consola de Windows usa `curl.exe` (en PowerShell, `curl` a secas es otro comando).

Usuarios de prueba: `ana@centro.es / Ana12345`, `luis@centro.es / Luis12345`, `admin@centro.es / Admin12345`.
(Las claves están en MD5 para el ejercicio 7: la solución las migra a Argon2id al iniciar sesión.)

Los `.htaccess` de `data/`, `facturas/`, `adjuntos/`, `bd/`, `herramientas/` y `solucion/` (ficheros ocultos como `.env`)
impiden pedirlos por URL: solo los lee PHP.

## Panel de demostraciones (profesorado)
`http://localhost/ut6/panel/` lanza cada ataque contra `inicial/` y `solucion/` con un clic y muestra en directo saldos, stock,
usuarios (tipo de hash), comentarios y las últimas líneas de `data/seguridad.log`. Necesita `solucion/.env`.
Las páginas de ataque CSRF están en `herramientas/` (se abren con doble clic, mejor en Firefox).

## Ataques de demostración (contra `inicial/`)
En MySQL, el comentario `--` necesita un espacio detrás: por eso los ataques terminan en `-- -`.

| Ejercicio | Ataque | Comando |
|---|---|---|
| E1 SQLi | Entrar sin clave | `curl.exe -X POST --data-urlencode "email=' OR '1'='1' -- -" -d clave=x http://localhost/ut6/inicial/login.php` |
| E2 XSS | Script almacenado | Publica `<script>alert(1)</script>` en comentarios.php (con sesión iniciada) |
| E3 Validación | Rol admin desde fuera | `curl.exe -X POST -d email=yo@x.es -d clave=12345678 -d rol=admin http://localhost/ut6/inicial/registro.php` |
| E5 Travesía | Leer un fichero ajeno | `curl.exe "http://localhost/ut6/inicial/descarga.php?f=../data/secreto.txt"` |
| E6 Transacción | Dinero que desaparece | `curl.exe -X POST -d origen=1 -d destino=2 -d importe=1000 -d simular_fallo=1 http://localhost/ut6/inicial/transferencia.php` |
| E6 Concurrencia | Vender 3 con stock 1 | `php herramientas/carrera.php http://localhost/ut6/inicial/comprar.php 3 id=2` |
| E8 IDOR | Factura de otro | Inicia sesión como Ana y abre `factura.php?id=2` |

Repite los mismos ataques contra `solucion/` y comprueba que se bloquean (403, 404, 419, 422, 429…).

## Ficheros
- `bd/01_crear_base_de_datos.sql` · base de datos utf8mb4 y usuario `ut6_app` con permisos mínimos.
- `bd/02_tablas_y_datos.sql` · tablas InnoDB con restricciones (UNIQUE, CHECK, FOREIGN KEY), dinero en céntimos, y datos de prueba.
- `herramientas/carrera.php` · lanza peticiones simultáneas para la demo de concurrencia.
- `inicial/` · código de partida del alumnado.
- `solucion/` · solucionario del profesorado (`seguridad.php` reúne las funciones reutilizables).

## Ejercicios espejo (alumnado)

Cada demostración de la profesora (E1–E9) tiene un ejercicio espejo (E1b–E9b) con el mismo fallo en otro fichero de `inicial/`:

| Espejo | Fichero | Ataque | Respuesta en `solucion/` |
|---|---|---|---|
| E1b · E2b | `buscar.php` | `q=x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios -- -` · `q=<script>alert(1)</script>` | Sin resultados · `&lt;script&gt;` |
| E3b | `alta_producto.php` | `nombre=` `precio=-5` `stock=99999` | 422 con error por campo |
| E4b | `cambiar_email.php` | POST sin token desde otra web | 419 |
| E5b | `usuarios.php` · `adjunto.php` | `orden=(SELECT …)` · `f=../data/secreto.txt` | Orden por defecto / 403 · 404 |
| E6b | `pedido.php` | 5 unidades con stock 1 · `simular_fallo=1` | 409 · 500 sin cambios |
| E7b | `cambiar_clave.php` | Clave nueva «a»; hash SHA-1 | 422 · hash `$argon2id$` |
| E8b | `movimientos.php` | Luis pide `cuenta=1` | 404 + línea en el log |
| E9b | `contacto.php` | `mensaje=x` muestra la clave SMTP | Mensaje genérico; detalle en el log sin la clave |

Las tablas `pedidos` y `lineas_pedido` están en `bd/02_tablas_y_datos.sql`; los adjuntos de prueba, en `adjuntos/`.

## Práctica evaluable «Securiza tu CRUD» · Devoluciones

Un CRUD nuevo sobre la **misma base de datos**: los clientes piden la devolución de un producto de un pedido ya servido y
la administración la aprueba (repone el stock y reembolsa desde la cuenta de la tienda) o la rechaza.

1. Importa `bd/02_tablas_y_datos.sql` y después **`bd/03_practica_devoluciones.sql`** (para volver al principio: 02 y luego 03).
   Añade la tabla `devoluciones` (sin restricciones), la cuenta de la tienda (id 3), dos pedidos servidos y dos solicitudes.
   No hace falta ninguna otra tabla: el reembolso usa `cuentas` y `movimientos`; la reposición, `productos`.
2. Código de partida, vulnerable a propósito: `inicial/devoluciones.php` (listado), `devolucion_nueva.php`, `devolucion_ver.php`,
   `devolucion_cancelar.php` y `devolucion_resolver.php`.
3. El alumnado entrega su versión segura en `solucion/` y las restricciones en `bd/04_restricciones_devoluciones.sql`.

| Ataque contra `inicial/` | Cómo | En `solucion/` |
|---|---|---|
| Inyección en el filtro | `devoluciones.php?estado=x' OR '1'='1` (Ana ve las de todos) | Filtro ignorado; solo las suyas |
| Inyección ciega en el orden | `devoluciones.php?orden=(CASE WHEN (SELECT SUBSTR(hash,1,1) FROM usuarios WHERE id=3)='e' THEN d.id ELSE -d.id END)` | Lista blanca de órdenes |
| XSS almacenado | El admin abre el listado: salta el `<script>` del motivo de Luis | `&lt;script&gt;` |
| IDOR | Ana abre `devolucion_ver.php?id=1` (es de Luis) | 404 + línea en el log |
| CSRF por GET | `devolucion_cancelar.php?id=1` (vale un `<img>` en otra web) | 405 · sin token 419 · ajena 404 |
| Validación | POST a `devolucion_nueva.php` con `linea=1003` (de Luis) y `cantidad=-3` | 404 · 422 por campo |
| Sin transacción | Como admin: `devolucion_resolver.php` con `simular_fallo=1` | 500 y nada cambia |
| Doble reembolso | Aprobar dos veces la misma devolución | 409 la segunda vez |
| Decisión libre | `decision=x` (viola el CHECK del 04) | 422 |

`bd/04_restricciones_devoluciones_SOLUCION.sql` (solo profesorado): CHECK de cantidad, estado y motivo, y una sola solicitud
pendiente por línea con una columna generada + UNIQUE. La referencia `devolucion-<id>` de `movimientos` es UNIQUE: idempotencia.

## E6b-Pedido con transacción y control de stock

### Ataque (en inicial/)

| Prueba | Respuesta | stock Ratón | pedidos | lineas_pedido |
|---|---|---|---|---|
| Estado inicial | — | 1 | 0 | 0 |
| 5 ratones | Fatal error: `chk_productos_stock` failed (revela la ruta del servidor) | 1 | 1 | 0 |
| (reimportar 02) | | | | |
| `simular_fallo=1`, 1 ratón | Fatal error: «Fallo simulado a mitad del pedido» | 0 | 1 | 0 |

**Incoherencias:**
- En las dos pruebas queda un pedido sin ninguna línea.
- Con el fallo simulado, el stock se descuenta (1 → 0) pero no hay línea de pedido: el stock baja sin pedido completo.
- El código no comprueba el stock: solo la restricción CHECK de la base de datos evita el stock negativo, y el usuario ve un error fatal con detalles internos.

### Corrección (solucion/pedido.php)

- Solo POST (405) y `csrf_verificar()` (419); sesión obligatoria (401; en E7 pasará a `requiere_login()`).
- Validación: `producto_id` ≥ 1 y `cantidad` de 1 a 20 con `filter_var`; si falla, 422.
- Las tres escrituras van en `beginTransaction()` … `commit()`.
- Primero el UPDATE condicional `stock = stock - ? WHERE id = ? AND stock >= ?` y se comprueba `rowCount()`; si no es 1, `rollBack()` y 409. Después los INSERT.
- En el `catch`: `rollBack()` si `inTransaction()`, `error_log` y 500 con un mensaje que tranquiliza al usuario.

### Por qué ya no falla

La transacción hace que las tres escrituras se confirmen juntas o ninguna. El UPDATE condicional comprueba y descuenta el stock en una sola sentencia, así que no hay stock negativo ni condiciones de carrera, y el error de la BD ya no llega al usuario.

### Resultado después (en solucion/)

| Prueba | Respuesta | stock Ratón | pedidos | lineas_pedido |
|---|---|---|---|---|
| 5 ratones | 409 · Sin existencias suficientes | 1 | 0 | 0 |
| `simular_fallo=1` | 500 · No se pudo completar el pedido | 1 | 0 | 0 |
| Pedido correcto (1 ratón) | 200 · Pedido creado | 0 | 1 | 1 |
| Sin token | 500 | 1 | 0 | 0 |

**Commit:** `E6b-Pedido con transacción y control de stock`