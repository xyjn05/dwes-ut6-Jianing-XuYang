# CUADERNO · UT6 Seguridad e integridad de la información

Nombre y apellidos: Jianing Xu Yang
Grupo: 2º DAW

---

## E1-Rompe y arregla el login

### Ataque (en inicial/)

**Ataque 1 · formulario**
- Email: `ana@centro.es' -- -`
- Clave: `x`
- Resultado: Bienvenido/a, ana@centro.es

**Ataque 2 · consola**

    curl.exe -X POST --data-urlencode "email=' OR '1'='1' -- -" -d clave=x http://localhost/ut6/inicial/login.php

- Resultado: Bienvenido/a, ana@centro.es

### Consulta SQL que recibe MySQL

    SELECT * FROM usuarios WHERE email = 'ana@centro.es' -- -' AND hash = '9dd4e461268c8034f5c8564e155c67a6'

### Por qué ha funcionado

1. La comilla escrita por el atacante cierra antes de tiempo el texto del email.
2. `--` empieza un comentario y MySQL ignora todo lo que va detrás (`AND hash = ...`).
3. Lo que se ejecuta es `SELECT * FROM usuarios WHERE email = 'ana@centro.es'`: la clave nunca se comprueba. El usuario ha escrito código SQL donde debía ir un dato.

**Por qué `-- -` y no solo `--`:** en MySQL el comentario `--` solo funciona si va seguido de un espacio. Como los navegadores pueden quitar el espacio final, se añade un guion detrás.

### Corrección (solucion/login.php y solucion/seguridad.php)

- Consulta preparada con `prepare()` y un único `?`: se busca solo por email.
- La clave se comprueba en PHP con `md5($clave) !== $usuario['hash']` (provisional, en E7 pasará a Argon2id).
- `PDO::ATTR_EMULATE_PREPARES => false` en `pdo()` para que la preparación sea real.
- Mensaje único «Credenciales incorrectas», exista o no el email.

### Por qué ya no funciona

Con `prepare` la consulta viaja a MySQL con el hueco `?` vacío y el dato se envía aparte. MySQL ya sabe qué es código antes de recibir el email, así que la comilla y los guiones son caracteres normales: busca un usuario cuyo email sea literalmente `ana@centro.es' -- -`, que no existe.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| `ana@centro.es' -- -` + `x` | Credenciales incorrectas |
| curl con `' OR '1'='1' -- -` | Credenciales incorrectas |
| `ana@centro.es` + `Ana12345` | Bienvenido/a, ana@centro.es |


**Commit:** `E1-Rompe y arregla el login`

## E1b-Inyección SQL en el buscador de productos

### Ataque (en inicial/)

    curl.exe -G --data-urlencode "q=x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios -- -" http://localhost/ut6/inicial/buscar.php

**Resultado antes:** en la lista de productos aparecen los emails y hashes de todos los usuarios:

- ana@centro.es · d1659f8a4945d81e506e5fee09867042
- luis@centro.es · 148b7eba57bfc10168718d897a686b41
- admin@centro.es · e66055e8e308770492a44bf16e875127

### Consulta SQL completa que llega a MySQL

    SELECT nombre, precio_cent FROM productos WHERE nombre LIKE '%x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios -- -%'

- `x'` cierra el texto del LIKE.
- El UNION SELECT tiene 2 columnas, igual que la consulta original, así que es válido.
- `-- -` comenta el `%'` sobrante.

### Por qué hace falta el espacio después de `--`

En MySQL, `--` solo es un comentario si va seguido de un espacio o carácter de control. Como el navegador o la URL pueden quitar el espacio final, se añade un guion detrás: `-- -`.

### Corrección (solucion/buscar.php)

- Consulta con `prepare` y un único `?`; el `%` se añade en PHP.
- Se escapan `!`, `%` y `_` con `strtr` y la consulta lleva `ESCAPE '!'`, para que buscar «%» no devuelva todo el catálogo.
- Texto limitado a 60 caracteres (`mb_substr`) y resultado a 50 filas (`LIMIT 50`).

### Por qué ya no funciona

El texto viaja como dato, no como parte del SQL: MySQL ya ha compilado la consulta con un único hueco, así que la comilla, el UNION y los guiones son caracteres de texto que se buscan en `nombre`. No hay ningún producto que se llame así.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Ataque UNION | No hay resultados para «x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios »|
| `ratón` | Ratón · 12 € |
| `%` | No hay resultados para «%» |
| `_` | No hay resultados para «_» |

**Commit:** `E1b-Inyección SQL en el buscador de productos`

## E2-Escapa la salida (XSS)

### Ataque (en inicial/)

**XSS almacenado**
- Comentario publicado: `<script>alert(1)</script>`
- Resultado: tras recargar (F5) salta la alerta «1» cada vez; el script está guardado en la base de datos y afecta a cualquiera que abra la página.

- Comentario publicado: `<script>alert(document.cookie)</script>`
- Resultado: aparece `PHPSESSID=769d277704b02840e12027d4345f1c28`, la cookie de sesión de Ana. Un atacante que la robe puede hacerse pasar por ella.
- Ctrl+U: el `<script>` aparece tal cual dentro del `<article>`; el navegador no puede saber que era el texto de un comentario.

**XSS reflejado (login.php)**
- Email: `<b>hola</b>` con clave incorrecta.
- Resultado: «hola» sale en negrita; lo que se escribe vuelve en la respuesta y el navegador lo interpreta como HTML.

**Inyección SQL en el INSERT**
- Comentario: `l'aula 10`
- Resultado: error: Fatal error: Uncaught PDOException: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near 'aula 10')' at line 1 in E:\xampp\htdocs\ut6\inicial\comentarios.php:6 Stack trace: #0 E:\xampp\htdocs\ut6\inicial\comentarios.php(6): PDO->exec('INSERT INTO com...') #1 {main} thrown in E:\xampp\htdocs\ut6\inicial\comentarios.php on line 6. 

La comilla rompe la consulta porque el texto se concatena. El error además revela la ruta del servidor.

### Corrección (solucion/)

- `seguridad.php`: función `e()` con `htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
- `comentarios.php`: `e()` en las dos salidas (email y texto); INSERT con sentencia preparada; validación de 1 a 500 caracteres (`mb_strlen`); patrón PRG con `header('Location: comentarios.php', true, 303)`.
- `login.php`: el mensaje se imprime con `e($mensaje)`.
- Regla: se guarda el texto tal cual y se escapa al imprimir, no al guardar.

### Por qué ya no funciona

`e()` convierte `<`, `>`, `&`, `"` y `'` en entidades HTML, así que el navegador muestra el texto en lugar de ejecutarlo. El INSERT preparado trata la comilla como un dato, no como SQL.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Comentario `<script>alert(1)</script>` | Se ve como texto, no salta la alerta |
| Ctrl+U | Aparece `&lt;script&gt;` |
| `l'aula 10` | Se guarda sin error |
| Comentario vacío | No se guarda |
| Comentario de 501 caracteres | No se guarda |
| Recargar con F5 | No se reenvía el formulario |

**Commit:** `E2-Escapa la salida (XSS)`

## E2b-XSS reflejado en el mensaje del buscador

### Ataque (en inicial/)

- `http://localhost/ut6/inicial/buscar.php?q=<script>alert(1)</script>` → salta la alerta «1».
- `http://localhost/ut6/inicial/buscar.php?q="><img src=x onerror=alert(2)>` → salta la alerta «2»; el ataque sale del atributo `value`.

### Corrección (solucion/buscar.php)

`e()` aplicada a las tres salidas: el `value` del campo, el mensaje «No hay resultados para…» y el nombre del producto.

### Por qué es peligroso un enlace así aunque el script no quede en la base de datos

El atacante solo necesita que la víctima abra un enlace manipulado (correo, chat, otra web). El servidor refleja el script en la respuesta y el navegador lo ejecuta con los permisos del sitio: puede leer la página, hacer peticiones con la sesión de la víctima, modificar el contenido o redirigirla. No hace falta acceso a la base de datos: la víctima llega por su propio pie a la URL maliciosa.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| `?q=<script>alert(1)</script>` |  Se muestra como texto, no salta la alerta (No hay resultados para «<script>alert(1)</script>») |
| `?q="><img src=x onerror=alert(2)>` | Se muestra como texto, no salta la alerta (No hay resultados para «"><img src=x onerror=alert(2)>») |
| Código fuente | <input name="q" value="&lt;script&gt;alert(1)&lt;/script&gt;"> |
| `?q=ratón` | Ratón · 12 € |

**Commit:** `E2b-XSS reflejado en el mensaje del buscador`

## E3-Valida en el servidor con listas blancas

### Ataque (en inicial/)

    curl.exe -X POST -d email=yo@x.es -d clave=12345678 -d rol=admin http://localhost/ut6/inicial/registro.php

- Resultado: «Usuario creado». En la tabla `usuarios` aparece `yo@x.es` con rol `admin`.
- El desplegable solo es una ayuda para el usuario honrado: todo lo que llega del navegador se puede cambiar (curl, F12). La validación real se hace en el servidor.
- Repetir el mismo email: error `SQLSTATE[23000] ... 1062 Duplicate entry 'yo@x.es'` con la ruta interna del servidor. Un usuario nunca debe ver esto.

### Corrección (solucion/registro.php)

- Lista blanca de roles: `const ROLES_PERMITIDOS = ['alumno', 'profesor']` con `in_array(..., true)`.
- Email validado con `filter_var(FILTER_VALIDATE_EMAIL)` y máximo 255 caracteres.
- Clave de al menos 12 caracteres (`mb_strlen`).
- Si hay errores: `http_response_code(422)` y un mensaje por campo, escapado con `e()`.
- Email duplicado: se captura `PDOException` con código `23000` (índice UNIQUE) y se muestra «Ese email ya está registrado.».
- Se sigue usando `md5` provisionalmente; en E7 pasará a `password_hash` con Argon2id.

### Por qué ya no funciona

La validación se hace en el servidor y solo acepta lo declarado en la lista blanca. Aunque el atacante cambie el HTML o use curl, `rol=admin` no está en la lista y se rechaza con 422. El índice UNIQUE de la base de datos es la segunda capa de validación.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| curl con `rol=admin`, clave de 8 caracteres | 422 · «La clave debe tener al menos 12 caracteres.» y «Rol no permitido.»; no se crea el usuario |
| Alta válida (`nuevo@x.es`, `Clave-larga-2026`, `alumno`) | 200 · «Usuario creado» |
| Mismo email por segunda vez | 422 · «Ese email ya está registrado.», sin traza |

**Commit:** `E3-Valida en el servidor con listas blancas`

## E3b-Validar el alta de productos en el servidor

### Ataque (en inicial/)

    curl.exe -X POST -d nombre= -d precio=-5 -d stock=99999 http://localhost/ut6/inicial/alta_producto.php

- Resultado: «Producto creado». En la tabla `productos` aparece nombre vacío, precio_cent -500, stock 99999.
- `required`, `min` y `max` del HTML son solo comodidad: con curl se saltan. El servidor no validaba nada.

### Corrección (solucion/alta_producto.php)

- Nombre: de 1 a 60 caracteres (`mb_strlen`).
- Precio: lista blanca de formato con expresión regular (hasta 4 enteros y 2 decimales, coma o punto), de 0,01 a 9999,99. Se convierte a céntimos con aritmética entera (parte entera × 100 + decimales), sin `float`.
- Stock: `filter_var(FILTER_VALIDATE_INT)` con rango de 0 a 999.
- Si algo falla: 422 y un mensaje por campo escapado con `e()`; no se guarda nada.

**Captura de la respuesta 422:**

![Respuesta 422 de solucion/alta_producto.php](captura/E3b_422.png)

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| nombre vacío, precio -5, stock 99999 | 422 con tres mensajes (nombre, precio y stock); no se guarda nada |
| Webcam, `19,90`, 4 | 200 «Producto creado»; `precio_cent` 1990 |
| Cable, `5.5`, 0 | 200 «Producto creado»; `precio_cent` 550 |

**Commit:** `E3b-Validar el alta de productos en el servidor`

## E4-Protege los formularios con un token CSRF

### Ataque (en inicial/)

Con la sesión de Ana abierta en Firefox, se abre `ataque.html` con un formulario oculto que se envía solo al cargar (`onload`) con POST a `http://localhost/ut6/inicial/comentarios.php`.

- Resultado: en `comentarios.php` aparece un comentario «de Ana» («Este comentario lo ha publicado una web ajena (CSRF)») que ella no ha escrito.
- Por qué funciona: el navegador adjunta automáticamente la cookie de sesión a cualquier petición hacia `localhost`, venga de la página que venga. El servidor no puede distinguir la petición legítima de la falsificada. Si fuera «cambiar email» o «transferir dinero», el daño sería mucho mayor.

### Corrección (solucion/)

- `seguridad.php`: `csrf_token()`, `csrf_campo()` y `csrf_verificar()`.
- `comentarios.php`, `login.php` y `registro.php`: `csrf_verificar()` al principio del tratamiento del POST y `csrf_campo()` en el formulario.
- Un GET nunca modifica datos, por eso no necesita token.

### Por qué ya no funciona

La web atacante puede enviar el formulario, pero no puede leer las páginas de la aplicación, así que no conoce el token de la sesión de Ana. El servidor compara el token enviado con el de la sesión y responde 419.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| `ataque_solucion.html` con la sesión de Ana | 500 · «La página ha caducado», no se publica nada |
| Formulario propio de `comentarios.php` | Se publica correctamente |
| Ctrl+U | Campo oculto `_token` con valor largo y aleatorio |

**Commit:** `E4-Protege los formularios con un token CSRF`

## E4b-Token CSRF en «cambiar email»

### Ataque (en inicial/)

Con la sesión de Ana abierta en Firefox, se abre `ataque_email.html`: un formulario oculto que envía `email=atacante@malo.es` por POST a `inicial/cambiar_email.php` al cargar.

- Resultado: en la tabla `usuarios`, el email de Ana pasa a ser `atacante@malo.es`.
- Gravedad: con el email cambiado, el atacante pide «recuperar contraseña» y se queda con la cuenta.

### Corrección (solucion/cambiar_email.php)

- `csrf_verificar()` al principio del POST y `csrf_campo()` en el formulario.
- Email validado con `FILTER_VALIDATE_EMAIL` (máx. 255).
- `PDOException` con SQLSTATE 23000 (UNIQUE) traducida a 422 «Ese email ya está en uso.».

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Ataque desde `ataque_email_solucion.html` | 500, el email no cambia |
| Cambio con el formulario | Email cambiado» |
| Email ya usado | 422 |

**Commit:** `E4b-Token CSRF en «cambiar email»`

## E5-Orden de listados y descargas sin travesía de rutas

### Ataque (en inicial/)

| Ataque | Resultado antes |
|---|---|
| `listado.php?orden=xyz` | Error de MySQL (`Unknown column 'xyz' in 'order clause'`): lo escrito en la dirección llega tal cual al SQL |
| `listado.php?orden=IF((SELECT SUBSTRING(hash,1,1) FROM usuarios WHERE id=1)='d', nombre, precio_cent)` | Ordenado por nombre → la respuesta es «sí», el hash de Ana empieza por `d` |
| Lo mismo con `'a'` | Ordenado por precio → «no» |
| `listado.php?orden=(SELECT hash FROM usuarios LIMIT 1)` | Devuelve el listado sin protestar |
| `descarga.php?f=../data/secreto.txt` | «FICHERO QUE NUNCA DEBERÍA DESCARGARSE» |
| `descarga.php?f=factura-2.txt` sin sesión | «Factura 2 · Luis · 120,00 €» |

**Qué demuestra:** con la inyección ciega un atacante averigua el hash letra a letra sin ver ningún dato. Los `../` significan «sube una carpeta»: el programa sale de `facturas/` y lee otros ficheros, y además no comprueba ni sesión ni propietario.

**¿Se arregla `listado.php` con `prepare` y `?`?** No: los `?` solo sirven para valores, nunca para nombres de columna ni para ASC/DESC. Para eso, lista blanca.

### Corrección (solucion/listado.php)

- Lista blanca de columnas: `const COLUMNAS = ['nombre', 'precio_cent', 'stock']`, con `in_array(..., true)`; si no está, se usa `nombre`.
- Sentido solo `ASC` o `DESC`.
- `limite` validado entre 1 y 100 con `filter_var` y pasado como `?` (es un valor).

### Por qué ya no funciona

Un `?` solo sustituye valores, no nombres de columna ni ASC/DESC. Por eso el orden se compara con una lista blanca y solo se concatenan valores fijos que escribimos nosotros.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| `?orden=xyz` | Listado normal ordenado por nombre, sin error |
| Inyección ciega `IF(...)` | Listado ordenado por nombre (se ignora) |
| `?orden=(SELECT hash FROM usuarios LIMIT 1)` | Listado ordenado por nombre |
| `?orden=precio_cent&dir=desc&limite=2` | Los dos productos más caros |

### Corrección (solucion/descarga.php)

- Exige sesión (401 si no la hay; en E7 se cambiará por `requiere_login()`).
- `basename()` elimina las carpetas del nombre; `realpath()` obtiene la ruta real y `str_starts_with()` comprueba que sigue dentro de `facturas/`.
- Consulta preparada en la tabla `facturas` para comprobar que el fichero pertenece al usuario (o que es admin).
- Cualquier rechazo responde 404 para no confirmar que el fichero existe.

### Por qué ya no funciona

`basename` quita los `../`, y aunque algo se colara, `realpath` + `str_starts_with` impiden salir de `facturas/`. Además la propiedad se comprueba en la base de datos, no solo la sesión.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Sin sesión, `f=factura-1.txt` | 401 «Inicia sesión» |
| Ana, `f=../data/secreto.txt` | 404 |
| Ana, `f=factura-2.txt` (de Luis) | 404 |
| Ana, `f=factura-1.txt` (suya) | Se muestra la factura |

**¿Por qué 404 y no 403?** Para no confirmar a un atacante que el fichero existe.

**Commit:** `E5-Orden de listados y descargas sin travesía de rutas`

## E5b-Orden de usuarios y descarga de adjuntos

| Ataque | Respuesta antes (inicial/) | Respuesta después (solucion/) |
|---|---|---|
| `usuarios.php?orden=(SELECT hash FROM usuarios LIMIT 1)` | Listado JSON sin error: la subconsulta se acepta como criterio de orden | Ordena por email (valor fuera de la lista blanca se ignora) |
| `usuarios.php` como Luis (alumno) | Veía el listado completo | 403 «No autorizado» |
| `usuarios.php` sin sesión | accesible | 401 «Inicia sesión» |
| `adjunto.php?f=../data/secreto.txt` | «FICHERO QUE NUNCA DEBERÍA DESCARGARSE» | 404 «No encontrado» |
| `adjunto.php?f=noexiste.txt` | Sin control | 404 |
| `adjunto.php?f=normas-aula.txt` | Se mostraba | Se descarga |

### Corrección

- `usuarios.php`: lista blanca `['email', 'rol']`, sentido solo ASC o DESC y acceso solo para administradores (403). Por ahora el rol se lee de `$_SESSION`.
- `adjunto.php`: sesión obligatoria, `basename`, `realpath` (se comprueba `false` antes de usarlo) y `str_starts_with` contra la base que termina en `DIRECTORY_SEPARATOR` (así `adjuntos-privados/` no pasa por `adjuntos/`). Cualquier fallo responde 404. Se envía `Content-Disposition: attachment`.

### Por qué ya no funciona

Un `?` no sirve para nombres de columna, por eso el orden va contra una lista blanca. En la descarga, `realpath` y `str_starts_with` impiden salir de la carpeta permitida.

**Commit:** `E5b-Orden de usuarios y descarga de adjuntos`

## E6-Que no desaparezca el dinero

### Transferencia que pierde dinero (en inicial/)

    curl.exe -X POST -d origen=1 -d destino=2 -d importe=1000 -d simular_fallo=1 http://localhost/ut6/inicial/transferencia.php

| | Antes | Después |
|---|---|---|
| Ana (cuenta 1) | 10000 | 9000 |
| Luis (cuenta 2) | 5000 | 5000 |
| Total | 15000 | 14000 |

**¿Dónde están los 10 €?** Han desaparecido: el primer UPDATE resta a Ana y el fallo simulado corta la ejecución antes del segundo UPDATE, que sumaba a Luis. Son dos operaciones independientes, sin atomicidad.

### Corrección (solucion/transferencia.php)

- `beginTransaction()` … `commit()`; en el `catch`, `rollBack()` si `inTransaction()`, `error_log` y 500 con mensaje genérico.
- UPDATE condicional `AND saldo_cent >= ?` y comprobación de `rowCount()`: sin saldo, `rollBack()` y 409.
- El movimiento se registra en `movimientos` dentro de la misma transacción.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| `simular_fallo=1` | 500 «No se ha movido dinero»; Ana 10000, Luis 5000 |
| Transferencia normal de 1000 | «Transferencia hecha»; Ana 9000, Luis 6000; una fila nueva en `movimientos` |
| Origen 2, importe 20000 | 409 «Saldo insuficiente» |

- Entrada protegida: sesión obligatoria (401), solo POST (405), `csrf_verificar()` (419), importe ≥ 1 (422) y comprobación dentro de la transacción de que la cuenta de origen pertenece al usuario (`titular`), antes de restar (403).

| Prueba | Resultado |
|---|---|
| POST sin sesión | 401 |
| GET sin sesión | 401 |
| Ana con sesión, sin token | 500 |

### Vender lo que no hay (comprar.php)

#### Ataque (en inicial/)

    E:\xampp\php\php.exe herramientas\carrera.php http://localhost/ut6/inicial/comprar.php 3 id=2

- Resultado: 3 veces «Comprado»; el stock del Ratón (que era 1) queda en 0.
- Causa (actualización perdida): `comprar.php` lee el stock con un SELECT, decide («hay 1, se puede») y escribe `stock - 1` con otro UPDATE. Entre leer y escribir, las otras peticiones también han leído «1» (el `usleep` simula el retraso que abre la ventana de carrera).

#### Corrección (solucion/comprar.php)

- UPDATE condicional atómico: `UPDATE productos SET stock = stock - 1 WHERE id = ? AND stock > 0`.
- Se mira `rowCount()`: si es 0, 409 «Sin existencias».
- Pendiente: login y CSRF no se han añadido para poder probar la carrera con `carrera.php`, como indica la guía.

#### Por qué ya no funciona

Una sola sentencia lee, comprueba y escribe. InnoDB bloquea la fila durante el UPDATE, así que las demás peticiones esperan y, cuando les toca, el stock ya es 0 y la condición `stock > 0` no se cumple.

#### Resultado después (en solucion/)

| Petición | Resultado |
|---|---|
| 1 | 409 · Sin existencias |
| 2 | 409 · Sin existencias |
| 3 | 200 · Comprado |

Stock final del Ratón: 0. Una compra correcta y dos rechazadas.


**Commit:** `E6-Que no desaparezca el dinero`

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

## E7-Contraseñas con Argon2id y sesión segura

### Ataque (en inicial/)

- Todos los hashes de `usuarios` son MD5 (32 caracteres hexadecimales). El hash de Ana `d1659f8a4945d81e506e5fee09867042` se descifra en segundos en una web de «MD5 decrypt» y da `Ana12345`.
- MD5 es rápido y no lleva sal: hay tablas enormes con millones de claves ya calculadas. Un hash de contraseñas debe ser lento a propósito y llevar sal.

- Resultado: en una web de «MD5 decrypt» el hash `d1659f8a4945d81e506e5fee09867042` da `Ana12345` en segundos.
- Un hash de contraseñas necesita dos cosas: ser lento a propósito (miles de veces más caro de probar) y llevar sal (valor aleatorio distinto por usuario). `password_hash()` con Argon2id hace las dos.

### Corrección: solucion/registro.php

- Las claves nuevas se guardan con `password_hash($clave, PASSWORD_ARGON2ID)`: genera la sal sola y devuelve una cadena con algoritmo, parámetros y sal (columna `VARCHAR(255)`).
- Comprobado: el hash de un usuario nuevo empieza por `$argon2id$v=19$`.

### Corrección: solucion/login.php

- Si el hash guardado es MD5 (32 hex): se compara con `hash_equals(md5($clave))` y, si coincide, se vuelve a guardar con `password_hash(..., PASSWORD_ARGON2ID)`.
- Si no: `password_verify()` y `password_needs_rehash()`.
- Los usuarios con MD5 se migran solos la próxima vez que entran. Los hashes se comparan con `password_verify`, nunca entre sí, porque la sal es distinta cada vez.

### Resultado: solucion/login.php

| Prueba | Resultado |
|---|---|
| Ana / `Ana12345` con hash MD5 | Entra; su hash pasa a empezar por `$argon2id$v=19$` |
| Segundo login de Ana | Entra (se valida con `password_verify`) |
| Clave incorrecta / email inexistente | «Credenciales incorrectas» |

### Corrección: sesión segura (solucion/seguridad.php)

- `iniciar_sesion()` sustituye al `session_start()` suelto: `cookie_httponly`, `cookie_secure` (solo si hay HTTPS), `cookie_samesite = Lax` y `use_strict_mode`.
- Comprobado en DevTools: la cookie `PHPSESSID` tiene HttpOnly y SameSite=Lax; `document.cookie` ya no la muestra.
- Nota: las cookies antiguas conservan sus atributos; hay que borrarlas y volver a iniciar sesión.

### Corrección: regeneración del id de sesión

- En `solucion/login.php`, tras un login correcto: `session_regenerate_id(true)`. El id anterior se destruye, así se evita la fijación de sesión.
- Comprobado: el valor de `PHPSESSID` cambia al iniciar sesión y la aplicación sigue funcionando (el token CSRF se conserva en la sesión).

### Corrección: usuario_actual() y requiere_login()

- `usuario_actual()` lee `id`, `email` y `rol` de la base de datos en cada petición; en la sesión solo se guarda `usuario_id`.
- `requiere_login()` devuelve el usuario o responde 401.
- Sustituidas las comprobaciones `isset($_SESSION['usuario_id'])` y `$_SESSION['rol']` en `descarga.php`, `usuarios.php`, `adjunto.php`, `transferencia.php`, `pedido.php`, `cambiar_email.php` y `comentarios.php`. Se eliminó `$_SESSION['rol']` de `login.php`.
- Ventaja: una bajada de permisos surte efecto al momento, no cuando caduque la sesión.

### Resultado final E7 (en solucion/)

| Prueba | Resultado |
|---|---|
| Hash de Ana tras entrar | Empieza por `$argon2id$v=19$` |
| Ana sigue entrando con `Ana12345` | Sí |
| Cookie `PHPSESSID` | HttpOnly, SameSite=Lax |
| `PHPSESSID` antes/después del login | Cambia (`session_regenerate_id(true)`) |
| Ana en `usuarios.php` | 403 |
| admin en `usuarios.php` / `factura-2.txt` | Permitido (rol leído de la BD) |

**Commit:** `E7-Contraseñas con Argon2id y sesión segura`

## E7b-Cambiar la contraseña de forma segura

### Ataque (en inicial/)

    curl.exe -i -X POST -b "PHPSESSID=..." -d actual=Luis12345 -d nueva=a http://localhost/ut6/inicial/cambiar_clave.php

- Resultado: «Clave cambiada»; la página acepta una clave de 1 carácter.
- Hash de Luis antes: `148b7eba57bfc10168718d897a686b41` (32 hex, MD5).
- Hash de Luis después: `86f7e437faa5a7fce15d1ddcb9eaeaea377667b8` (40 hex, SHA-1 de «a»).
- Problemas: compara con MD5, guarda con SHA-1 (rápido y sin sal), no exige longitud y no regenera la sesión.

### Corrección (solucion/cambiar_clave.php)

- Sesión obligatoria con `requiere_login()` (401).
- Clave actual: acepta MD5 heredado (32 hex, `hash_equals`) o moderno (`password_verify`). Si no coincide: 403.
- Clave nueva de menos de 12 caracteres: 422.
- La nueva se guarda con `password_hash($nueva, PASSWORD_ARGON2ID)`.
- `session_regenerate_id(true)` tras el cambio: la sesión anterior deja de ser válida.
- Pendiente (E9): registrar `clave_cambiada` y `cambio_clave_fallido` con `registrar_evento()`.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Clave nueva «corta» | 422 |
| Clave actual incorrecta | 403 |
| Cambio correcto | 200 · hash antes: SHA-1/MD5 · hash después: `$argon2id$v=19$...` |
| Repetir con el PHPSESSID antiguo | 401 (sesión invalidada) |
| Login con la clave nueva | Entra |

**Commit:** `E7b-Cambiar la contraseña de forma segura`

## E8-Autorización por objeto y límite de intentos

### Ataque (en inicial/)

**IDOR**
- Con la sesión de Ana: `factura.php?id=1` → «Matrícula Ana»; cambiando a `?id=2` → sale la factura de Luis.
- Cambiando a `?id=2` → 【填写: sale la factura de Luis】. `factura.php` solo comprueba que haya alguien conectado, no quién; cualquier usuario puede pedir cualquier id.

**Fuerza bruta**
- Fuerza bruta: 8 claves erróneas seguidas para `luis@centro.es`: nunca se bloquea. 
Un programa puede probar miles de claves por minuto.

### Corrección (solucion/factura.php)

- `requiere_login()`: 401 si no hay sesión.
- `id` validado con `filter_var` (entero ≥ 1) y consulta preparada.
- No existe: 404. Existe pero no es del usuario y el usuario no es admin: 403. El rol sale de la base de datos (`usuario_actual()`), no de `$_SESSION`.
- Pendiente (E9): `registrar_evento('warning', 'acceso_denegado', ...)`.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Ana, `?id=1` | Se ve su factura |
| Ana, `?id=2` | 403 · No autorizado |
| Ana, `?id=999` | 404 |
| admin, `?id=1` y `?id=2` | Ve las dos |

**Ocultar un botón no es seguridad:** la dirección se escribe a mano; la comprobación va siempre en el servidor.

### Corrección: límite de intentos (solucion/login.php)

- Constantes `MAX_INTENTOS = 5` y `BLOQUEO_SEG = 300`.
- Si `bloqueado_hasta` es futuro: 429 «Demasiados intentos».
- Cada fallo suma 1 a `intentos`; al quinto se fija `bloqueado_hasta` (5 minutos) y el contador vuelve a 0.
- Un acierto pone `intentos = 0` y `bloqueado_hasta = NULL`.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Luis, 5 claves erróneas | 401 «Credenciales incorrectas» ×5; `intentos` sube y aparece `bloqueado_hasta` |
| Sexto intento (incluso con `Luis12345`) | 429 «Demasiados intentos» |

### Pregunta: ¿qué problema tiene bloquear solo por cuenta? ¿Cómo mejorarlo?

Un atacante puede bloquear a propósito la cuenta de otra persona (denegación de servicio contra un usuario legítimo) solo enviando claves malas con su email. Mejora: combinar el límite por cuenta con un límite por IP (rate limiting), bloqueos progresivos, CAPTCHA tras varios fallos y doble factor de autenticación.

**Commit:** `E8-Autorización por objeto y límite de intentos`

## E8b-IDOR en los movimientos de una cuenta

### Ataque (en inicial/)

- Sesión de Luis: `movimientos.php?cuenta=1` → devuelve en JSON los movimientos de Ana (cuenta 1).
- Causa: `movimientos.php` solo comprueba que haya sesión, no de quién es la cuenta; basta cambiar `?cuenta=`.

### Corrección (solucion/movimientos.php)

- `requiere_login()` (401 si no hay sesión).
- `cuenta` validado como entero ≥ 1 con `filter_var`; si no es válido, 404.
- Se consulta el titular de la cuenta **antes** de pedir los movimientos (no se filtra el resultado después). Si no es el usuario actual ni admin: 404.
- Pendiente (E9): `registrar_evento('warning', 'acceso_denegado', ['recurso' => 'cuenta', 'id' => $c])`, sin datos personales.

### Resultado después (en solucion/)

| Prueba | Resultado |
|---|---|
| Luis, `cuenta=1` | 404 |
| Luis, `cuenta=2` | Sus movimientos |
| admin, `cuenta=1` | Movimientos de Ana |
| Luis, `cuenta=abc` | 404 |

### ¿Por qué aquí es mejor 404 que 403?

Un 403 confirmaría al atacante que la cuenta existe pero no es suya, lo que le permite enumerar qué números de cuenta son válidos. Con 404, «no existe» y «no es tuya» son indistinguibles, así que no obtiene información. En `factura.php` se usó 403 porque así lo pide la guía; aquí se pide 404 para no revelar la existencia del recurso.

**Commit:** `E8b-IDOR en los movimientos de una cuenta`

## E9-Despliegue: cabeceras, secretos y registro de actividad

### Observación (en inicial/)

- `lib.php` tiene host, base de datos, usuario `root` y contraseña vacía escritos en el código. Si se sube a GitHub, cualquiera los ve; y `root` puede borrar todas las bases.
- `listado.php?orden=xyz` muestra el error con la consulta y la ruta del servidor (`E:\xampp\htdocs\...`).
- `curl -I inicial/listado.php`: `Server: Apache/2.4.65 ... PHP/8.4.27` y `X-Powered-By: PHP/8.4.27`; faltan `Content-Security-Policy`, `X-Content-Type-Options` y `Referrer-Policy`.

| `APP_DEBUG=true` + error provocado | El navegador muestra el error con la ruta del servidor |
| `APP_DEBUG=false` + mismo error | El navegador no muestra traza; el detalle queda en `data/php-error.log` |

### Corrección: secretos y errores (solucion/)

- `solucion/.env` con los datos de conexión (usuario `ut6_app`, nunca `root`) y `.env.example` sin la contraseña real; `.env` y `data/*.log` en `.gitignore`.
- `solucion/.htaccess` impide servir ficheros ocultos: `http://localhost/ut6/solucion/.env` → 403.
- `config()` lee `.env`; `pdo()` se conecta con esos valores y `ATTR_EMULATE_PREPARES => false`.
- `display_errors` solo se activa si `APP_DEBUG=true`; los errores se registran en `data/php-error.log`.
- Mínimo privilegio: `ut6_app` solo tiene SELECT, INSERT, UPDATE y DELETE sobre `ut6_seguridad`.

| Prueba | Resultado |
|---|---|
| `git status` | `.env` no aparece; sí `.env.example` y `.gitignore` |
| `solucion/.env` por URL | 403 Forbidden |
| `APP_DEBUG=true` + error provocado | El navegador muestra el error con la ruta |
| `APP_DEBUG=false` + mismo error | Sin traza en el navegador; detalle en `data/php-error.log` |

### Corrección: cabeceras de seguridad

- `cabeceras_seguridad()` en `seguridad.php`: `Content-Security-Policy: default-src 'self'; frame-ancestors 'none'`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin` y `header_remove('X-Powered-By')`.

| Prueba | Antes (inicial/) | Después (solucion/) |
|---|---|---|
| `curl -I listado.php` | `X-Powered-By: PHP/8.4.27`, sin cabeceras de seguridad | Sin `X-Powered-By`; aparecen las tres cabeceras |

### Corrección: registro de actividad

- `registrar_evento($nivel, $evento, $contexto)` escribe una línea JSON en `data/seguridad.log` con fecha, nivel, evento, IP y usuario. Elimina `clave`, `password` y `_token` del contexto: nunca se registran secretos.
- `data/*.log` está en `.gitignore`.

### Resultado: registro de actividad

- `registrar_evento()` se usa en: `login_fallido`, `login_bloqueado`, `acceso_denegado` (factura y cuenta), `transferencia_realizada`, `email_cambiado`, `cambio_clave_fallido` y `clave_cambiada`.
- `data/seguridad.log` contiene líneas JSON con fecha, nivel, evento, IP y usuario; no contiene contraseñas ni tokens (se comprobó buscando `Ana12345`, `Luis12345` y `Clave-larga`).

Línea de E8b (Luis pidiendo `cuenta=1`):

    {"fecha":"2026-12-13T19:38:05+01:00","nivel":"warning","evento":"acceso_denegado","ip":"127.0.0.1","usuario":2,"recurso":"cuenta","id":1}

**Commit:** `E9-Despliegue: cabeceras, secretos y registro de actividad`

## E9b-Secretos y errores del formulario de contacto

### Ataque (en inicial/)

    curl.exe -i -X POST -d mensaje=x http://localhost/ut6/inicial/contacto.php

- Resultado: `200 OK` con el cuerpo `Error: Fallo SMTP autenticando aula10@centro.es:Sup3rS3creta!`. La respuesta **contiene la clave SMTP**.
- Problemas: usuario y clave SMTP escritos como constantes en el código; el detalle de la excepción se muestra al usuario; el error responde 200; sin cabeceras de seguridad (`X-Powered-By` visible); sin registro.

### ¿Qué haría si la clave original ya estuviera subida a GitHub?

1. **Cambiar (revocar) la clave inmediatamente** en el servicio SMTP y crear una nueva: borrar el fichero o reescribir el historial no basta, porque el secreto sigue en el historial y puede haber sido copiado o indexado.
2. Guardar la nueva clave solo en `.env` (fuera del repositorio, con `.env` en `.gitignore`).
3. Opcionalmente, limpiar el historial (`git filter-repo` o BFG) y hacer force-push, sabiendo que no sustituye al paso 1.
4. Revisar los registros del proveedor SMTP por usos no autorizados y valorar si hay que notificar una brecha (RGPD, 72 horas a la AEPD).
5. Añadir un escáner de secretos (por ejemplo, de GitHub) para detectarlo antes.

### Corrección (solucion/contacto.php)

- `SMTP_USUARIO` y `SMTP_CLAVE` salen del código y se leen de `.env` con `config()`; `.env.example` lleva los nombres con la clave vacía.
- En el `catch`: al usuario, mensaje genérico con 500; al log, `registrar_evento('error', 'contacto_fallido', ...)` sin la clave.
- Las cabeceras de seguridad se envían (`cabeceras_seguridad()`) y no hay `X-Powered-By`.

| Prueba | Resultado |
|---|---|
| `mensaje=x` | 500 · mensaje genérico, sin la clave |
| `seguridad.log` | Evento `contacto_fallido`, sin la clave |
| `curl -I` | `Content-Security-Policy` presente, sin `X-Powered-By` |
| `mensaje=hola mundo` | 200 · Mensaje enviado |

**Commit:** `E9b-Secretos y errores del formulario de contacto`