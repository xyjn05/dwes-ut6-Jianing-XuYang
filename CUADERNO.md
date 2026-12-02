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