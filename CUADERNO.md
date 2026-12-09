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