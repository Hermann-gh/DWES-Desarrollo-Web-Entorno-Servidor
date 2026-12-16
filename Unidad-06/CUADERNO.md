# CUADERNO – UT6 Seguridad e integridad de la información

**Alumno:** German  
**Módulo:** Desarrollo web en entorno servidor  
**Unidad:** UT6 – Seguridad e integridad de la información

---

## 0. Puesta en marcha del laboratorio

- [x] XAMPP instalado y Apache y MySQL funcionando.
- [x] Base de datos `ut6_seguridad` creada.
- [x] Tablas y datos de prueba importados.
- [x] Aplicación PHP funcionando en localhost.
- [x] Inicio de sesión comprobado con el usuario Ana.

## E1. Inyección SQL en el login

### 1. Ataque realizado

Se ejecutó desde PowerShell el siguiente comando contra `inicial/login.php`:

```bash
curl.exe -X POST --data-urlencode "email=' OR '1'='1' -- -" -d clave=x http://localhost/ut6/inicial/login.php
```

### 2. Resultado del ataque

El ataque funcionó. La aplicación permitió acceder sin conocer la contraseña y mostró el mensaje:

`Bienvenido/a, ana@centro.es`

### 3. ¿Por qué funcionó?

La aplicación concatenaba directamente los datos introducidos en el formulario dentro de una consulta SQL. La condición `'1'='1'` siempre es verdadera y `-- -` convierte el resto de la consulta en un comentario, anulando la comprobación de la contraseña.

### 4. Solución aplicada

Se creó `solucion/seguridad.php` a partir de `inicial/lib.php` y se modificó `solucion/login.php` para utilizar consultas preparadas mediante `prepare()` y `execute()`.

La consulta busca al usuario por email y comprueba posteriormente la contraseña en PHP. También se sustituyó el mensaje de error por uno genérico: `Credenciales incorrectas`, evitando revelar si una cuenta existe.

### 5. Comprobaciones

- El inicio de sesión legítimo con Ana (`ana@centro.es`) y su contraseña `Ana12345` funciona correctamente.
- Al repetir el ataque contra `solucion/login.php`, el acceso es rechazado y aparece `Credenciales incorrectas`.

### 6. Evidencias

**Evidencia 1. Ataque inicial**

El ataque permite acceder sin conocer la contraseña debido a la inyección SQL.

![E1 - Ataque inicial](Practica-RA6/Laboratorio/evidencias/E1-01-ataque-inicial.png)

**Evidencia 2. Inicio de sesión legítimo**

Se comprueba que Ana puede iniciar sesión correctamente después de aplicar los cambios.

![E1 - Login correcto](Practica-RA6/Laboratorio/evidencias/E1-02-login-correcto.png)

**Evidencia 3. Ataque bloqueado**

La consulta preparada impide el acceso mediante la inyección SQL y devuelve el mensaje genérico «Credenciales incorrectas».

![E1 - Ataque bloqueado](Practica-RA6/Laboratorio/evidencias/E1-03-ataque-bloqueado.png)
---
## E1b. Inyección SQL en el buscador de productos

### 1. Vulnerabilidad detectada

En el archivo `inicial/buscar.php`, el texto introducido por el usuario se concatenaba directamente en una consulta SQL mediante `LIKE`.

Esto permitía modificar la consulta e inyectar instrucciones SQL adicionales.

### 2. Comprobación del ataque

Se ejecutó el siguiente comando:

```bash
curl.exe -G --data-urlencode "q=x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios -- -" http://localhost/ut6/inicial/buscar.php
```

El ataque consiguió mostrar los correos electrónicos y los hashes de los usuarios almacenados en la base de datos.

La consulta SQL completa que llegaba a MySQL era:

```sql
SELECT nombre, precio_cent FROM productos WHERE nombre LIKE '%x' UNION SELECT CONCAT(email, ' · ', hash), 0 FROM usuarios -- -%'
```

El espacio después de `--` es necesario porque MySQL exige que los dos guiones vayan seguidos de un espacio o un carácter de control para reconocer el comentario. De esta forma, el resto de la consulta queda ignorado.

### 3. Solución aplicada

Se copió `inicial/buscar.php` a `solucion/buscar.php` y se cambió la inclusión de `lib.php` por `seguridad.php`.

Se aplicaron las siguientes medidas:

- Sustitución de la consulta vulnerable por una consulta preparada mediante `prepare()` y `execute()`, utilizando un único parámetro `?`.
- Incorporación de los comodines `%` desde PHP.
- Escape de los caracteres `%` y `_` mediante `strtr()` y el carácter `!`.
- Incorporación de `ESCAPE '!'` en la consulta SQL.
- Limitación del texto de búsqueda a 60 caracteres.
- Limitación de los resultados a un máximo de 50 filas mediante `LIMIT 50`.

### 4. Comprobaciones realizadas

- **Búsqueda normal:** al buscar `ratón`, aparece el producto correspondiente.
- **Ataque SQL:** el intento de inyección mediante `UNION SELECT` ya no permite extraer los correos ni los hashes y devuelve «No hay resultados».
- **Búsqueda del carácter `%`:** se trata como un carácter literal y no devuelve todo el catálogo.

### 5. Evidencias

**Evidencia 1. Ataque inicial**

El buscador vulnerable permite extraer los correos electrónicos y hashes de los usuarios.

![E1b - Ataque inicial](Practica-RA6/Laboratorio/evidencias/E1b-01-ataque-inicial.png)

**Evidencia 2. Búsqueda normal**

Se comprueba que la búsqueda de `ratón` funciona correctamente después de aplicar las medidas de seguridad.

![E1b - Búsqueda normal](Practica-RA6/Laboratorio/evidencias/E1b-02-busqueda-normal.png)

**Evidencia 3. Ataque bloqueado**

La consulta preparada impide la inyección SQL y evita la extracción de información de los usuarios.

![E1b - Ataque bloqueado](Practica-RA6/Laboratorio/evidencias/E1b-03-ataque-bloqueado.png)

**Evidencia 4. Búsqueda del carácter porcentaje**

Se comprueba que `%` se interpreta como un carácter literal y no como un comodín SQL.

![E1b - Búsqueda de porcentaje](Practica-RA6/Laboratorio/evidencias/E1b-04-busqueda-porcentaje.png)

## E2. Protección frente a ataques XSS

### 1. Ataque realizado

Se realizaron varias pruebas en `inicial/comentarios.php` y `inicial/login.php` para comprobar las vulnerabilidades XSS.

En los comentarios se introdujo el siguiente código:

```html
<script>alert(1)</script>
```

También se probó el acceso a la cookie de sesión mediante:

```html
<script>alert(document.cookie)</script>
```

Por último, en el formulario de inicio de sesión se introdujo `<b>hola</b>` en el campo de correo y una contraseña incorrecta para comprobar el XSS reflejado.

### 2. Resultado del ataque

Los ataques funcionaron correctamente:

- El código JavaScript introducido en los comentarios se ejecutaba al cargar la página.
- Se pudo acceder al contenido de la cookie de sesión mediante JavaScript.
- El código fuente mostraba el contenido del comentario sin escapar.
- En el login, la etiqueta `<b>` se interpretaba como HTML y mostraba la palabra «hola» en negrita.

### 3. ¿Por qué funcionó?

La aplicación mostraba directamente los datos introducidos por los usuarios sin escapar los caracteres especiales.

Esto permitía que el navegador interpretase el contenido como código HTML o JavaScript en lugar de mostrarlo como texto.

### 4. Solución aplicada

Se añadió la función `e()` en `solucion/seguridad.php`, utilizando `htmlspecialchars()` para escapar los caracteres especiales antes de mostrar los datos.

En `solucion/comentarios.php` se aplicó esta función al correo electrónico y al texto de los comentarios. También se sustituyó la inserción directa por una consulta preparada mediante `prepare()` y `execute()`, se validó que el comentario no estuviera vacío y que no superase los 500 caracteres, y se añadió una redirección HTTP 303 para evitar el reenvío del formulario.

En `solucion/login.php` se aplicó `e()` al mensaje mostrado en pantalla para evitar que se interprete contenido HTML o JavaScript.

### 5. Comprobaciones

- Al introducir `<script>alert(1)</script>` en los comentarios de `solucion/comentarios.php`, el código aparece como texto y no se ejecuta.
- Los comentarios normales se guardan y muestran correctamente.
- Se comprobó que un comentario con apóstrofes, como `L'aula de prácticas funciona correctamente.`, se guarda sin errores.
- El mensaje del inicio de sesión utiliza `e()` para evitar la interpretación de etiquetas HTML.

### 6. Evidencias

**Evidencia 1. Acceso a la cookie de sesión**

Se comprueba que JavaScript puede acceder a la cookie de sesión en la versión inicial.

![E2 - Cookie de sesión](Practica-RA6/Laboratorio/evidencias/E2-01-xss-cookie-sesion.png)

**Evidencia 2. Código XSS sin filtrar**

Se observa el código JavaScript introducido directamente en el HTML de la versión inicial.

![E2 - Código XSS sin filtrar](Practica-RA6/Laboratorio/evidencias/E2-02-codigo-xss-sin-filtrar.png)

**Evidencia 3. XSS reflejado en el login**

Se comprueba que la etiqueta HTML introducida en el campo de correo se interpreta en el mensaje de error.

![E2 - XSS reflejado](Practica-RA6/Laboratorio/evidencias/E2-03-xss-reflejado-login.png)

**Evidencia 4. XSS bloqueado**

Se comprueba que el código JavaScript aparece como texto en la versión corregida y no se ejecuta.

![E2 - XSS bloqueado](Practica-RA6/Laboratorio/evidencias/E2-04-xss-bloqueado.png)

## E2b. XSS reflejado en el buscador

### 1. Ataque realizado

Se realizaron dos pruebas sobre el buscador vulnerable de `inicial/buscar.php`:

- Se introdujo una etiqueta `<script>alert(1)</script>` mediante el parámetro `q` de la URL.
- Se utilizó `"><img src=x onerror=alert(2)>` para intentar salir del atributo `value` e introducir una imagen con código JavaScript.

### 2. Resultado del ataque

En ambos casos el código JavaScript se ejecutó y mostró una alerta en el navegador.

### 3. ¿Por qué funcionó?

El buscador imprimía directamente el contenido recibido mediante GET en el HTML, sin escapar los caracteres especiales.

Aunque el código malicioso no se guarda en la base de datos, puede viajar dentro de un enlace manipulado. Si otra persona abre ese enlace, el navegador puede ejecutar el código introducido por el atacante.

### 4. Solución aplicada

En `solucion/buscar.php` se utilizó la función `e()` de `seguridad.php` para escapar las tres salidas que podían contener datos manipulados:

- El valor del campo de búsqueda.
- El mensaje cuando no hay resultados.
- El nombre de cada producto.

La función `e()` utiliza `htmlspecialchars()` con `ENT_QUOTES`, lo que permite escapar también las comillas simples y dobles.

### 5. Comprobaciones

Se repitieron los dos ataques sobre `solucion/buscar.php`:

- El ataque con `<script>` dejó de ejecutar JavaScript.
- El ataque con `<img onerror>` tampoco consiguió ejecutar código.

El contenido se mostró como texto normal y el buscador siguió funcionando correctamente.

### 6. Evidencias

**Evidencia 1. XSS reflejado en el buscador**

Se comprueba que JavaScript se ejecuta al introducir código malicioso en el parámetro de búsqueda de la versión inicial.

![E2b - XSS reflejado inicial](Practica-RA6/Laboratorio/evidencias/E2b-01-xss-buscador-inicial.png)

**Evidencia 2. XSS en el atributo value**

Se comprueba que JavaScript también puede ejecutarse al introducir código malicioso que permite salir del atributo `value`.

![E2b - XSS en atributo value](Practica-RA6/Laboratorio/evidencias/E2b-02-xss-atributo-value.png)

**Evidencia 3. XSS bloqueado**

Se comprueba que el código malicioso aparece como texto en la versión corregida y no se ejecuta.

![E2b - XSS bloqueado](Practica-RA6/Laboratorio/evidencias/E2b-03-xss-bloqueado.png)


## E3. Validación en el servidor con listas blancas

### 1. Ataque realizado

Se envió una petición POST directamente al servidor mediante curl, sin utilizar el formulario, indicando `rol=admin` y una contraseña de ocho caracteres.

```powershell
curl.exe -X POST -d email=yo@x.es -d clave=12345678 -d rol=admin http://localhost/ut6/inicial/registro.php
```

### 2. Resultado del ataque

El servidor respondió «Usuario creado». Al consultar la tabla `usuarios` en DBeaver, se comprobó que el usuario `yo@x.es` se había registrado con el rol `admin`, aunque el formulario solo ofrecía los roles `alumno` y `profesor`.

### 3. ¿Por qué funcionó?

El servidor confiaba directamente en los datos recibidos mediante POST, sin comprobar si el rol estaba permitido ni si la contraseña cumplía los requisitos.

La validación HTML del navegador puede saltarse fácilmente enviando peticiones directamente al servidor.

### 4. Solución aplicada

En `solucion/registro.php` se incorporaron las siguientes medidas:

- Validación del email mediante `filter_var()` y comprobación de una longitud máxima de 255 caracteres.
- Contraseña de al menos 12 caracteres.
- Lista blanca de roles permitidos mediante `in_array()` con el tercer parámetro a `true`.
- Consultas preparadas para insertar los usuarios.
- Control de excepciones PDO para detectar emails duplicados mediante el código SQLSTATE `23000`.
- Respuesta HTTP 422 cuando los datos no superan la validación.
- Mensajes de error escapados mediante `e()`.

Se mantiene MD5 temporalmente, ya que el cambio a `password_hash()` se realizará en el ejercicio E7.

### 5. Comprobaciones

Se realizaron las siguientes pruebas contra `solucion/registro.php`:

- Envío de `rol=admin` y contraseña corta: HTTP 422, con los mensajes de validación correspondientes. No se crea el usuario.
- Registro con datos válidos: el servidor responde «Usuario creado».
- Segundo registro con el mismo email: HTTP 422 y mensaje «Ese email ya está registrado».

Se comprobó también que el formulario sigue funcionando y que establece una longitud mínima de 12 caracteres para la contraseña.

### 6. Evidencias

**Evidencia 1. Registro de administrador no autorizado**

Se comprueba que la versión inicial permite crear un usuario con rol `admin` mediante una petición externa.

![E3 - Registro admin no autorizado](Practica-RA6/Laboratorio/evidencias/E3-01-registro-admin-no-autorizado.png)

**Evidencia 2. Bloqueo del rol administrador**

Se comprueba que la versión corregida rechaza el rol `admin` y la contraseña corta, devolviendo HTTP 422.

![E3 - Rol admin bloqueado](Practica-RA6/Laboratorio/evidencias/E3-02-rol-admin-bloqueado.png)

**Evidencia 3. Control de email duplicado**

Se comprueba que el servidor detecta un email ya registrado y muestra un mensaje controlado, sin revelar errores técnicos.

![E3 - Email duplicado](Practica-RA6/Laboratorio/evidencias/E3-03-email-duplicado.png)

## E3b – Validación de productos

### 1. Objetivo

Aplicar validaciones en el servidor al formulario de alta de productos para impedir que se almacenen datos incorrectos o manipulados por el usuario.

### 2. Vulnerabilidad inicial

La versión inicial permitía registrar productos sin comprobar correctamente los datos recibidos. Se podía enviar un nombre vacío, un precio negativo o un stock superior al permitido.

### 3. Solución aplicada

Se ha creado `solucion/alta_producto.php`, utilizando `seguridad.php` y aplicando las siguientes medidas:

- Validación del nombre: entre 1 y 60 caracteres.
- Validación del precio: entre 0,01 € y 9999,99 €.
- Conversión del precio a céntimos para almacenarlo como número entero.
- Validación del stock: número entero entre 0 y 999.
- Uso de consultas preparadas para insertar los productos.
- Protección CSRF mediante `csrf_verificar()` y `csrf_campo()`.

Cuando los datos no superan las validaciones, el servidor responde con el código HTTP 422. Las peticiones sin un token CSRF válido se rechazan con el código HTTP 419.

### 4. Comprobaciones realizadas

- Se comprobó que la versión inicial permitía introducir datos incorrectos.
- Se verificó que la versión corregida rechazaba los datos no válidos.
- Se comprobó que las peticiones sin token CSRF eran rechazadas.
- Se realizó un alta legítima de producto, que finalizó correctamente.
- Se comprobó en la base de datos que los productos se almacenaban correctamente.

### 5. Evidencias

**Evidencia 1. Validación de datos del producto**

Se comprueba que el servidor rechaza los datos incorrectos mediante una respuesta HTTP 422.

![E3b - Validación de producto](Practica-RA6/Laboratorio/evidencias/E3b-01-validacion-producto-422.png)

**Evidencia 2. Alta legítima de producto**

Se comprueba que el formulario permite crear un producto correctamente cuando se envía un token CSRF válido.

![E3b - Alta legítima](Practica-RA6/Laboratorio/evidencias/E3b-02-alta-producto-correcta.png)


## E4 – Protección CSRF

### 1. Objetivo

Evitar que una página externa pueda provocar que un usuario autenticado realice acciones en nuestra aplicación sin su conocimiento, aprovechando que el navegador envía automáticamente la cookie de sesión.

### 2. Vulnerabilidad inicial

La versión inicial permitía enviar formularios POST sin comprobar el origen de la petición. Se creó un formulario HTML oculto que enviaba automáticamente un comentario utilizando la sesión de Ana.

La petición consiguió publicar un comentario sin que Ana lo hubiera escrito.

### 3. Solución aplicada

Se han incorporado tres funciones en `solucion/seguridad.php`:

- `csrf_token()`: genera un token aleatorio mediante `random_bytes()` y lo conserva en la sesión.
- `csrf_campo()`: incorpora el token al formulario mediante un campo oculto llamado `_token`.
- `csrf_verificar()`: compara el token recibido con el almacenado en la sesión mediante `hash_equals()`.

Se ha aplicado esta protección a los formularios POST de:

- `solucion/comentarios.php`
- `solucion/login.php`
- `solucion/registro.php`
- `solucion/alta_producto.php` (incorporado al completar E3b).

Las peticiones que no incluyen un token válido reciben una respuesta HTTP 419 y no se procesan.

### 4. Comprobaciones realizadas

- Se comprobó que la petición inicial podía publicar un comentario sin autorización expresa del usuario.
- Se verificó que el formulario de ataque contra la versión protegida recibía una respuesta HTTP 419.
- Se comprobó que el formulario legítimo de comentarios seguía funcionando con el token.
- Se verificó que el inicio de sesión continuaba funcionando correctamente.
- Se comprobó que el alta de productos también rechazaba peticiones sin token y permitía las legítimas.

**Nota:** La prueba inicial se realizó sirviendo el formulario de ataque desde localhost, debido a las restricciones de Chrome/Edge con las cookies SameSite. Por tanto, se comprobó el envío sin token, aunque no se reprodujo un origen externo real en ese navegador.

### 5. Evidencias

**Evidencia 1. Envío de comentario sin protección CSRF**

Se comprueba que el formulario de ataque consigue publicar un comentario en la versión inicial.

![E4 - Ataque CSRF inicial](Practica-RA6/Laboratorio/evidencias/E4-01-csrf-ataque-inicial.png)

**Evidencia 2. Bloqueo de petición sin token**

Se comprueba que la versión protegida rechaza la petición que no incluye un token CSRF válido mediante una respuesta HTTP 419.

![E4 - CSRF bloqueado](Practica-RA6/Laboratorio/evidencias/E4-02-csrf-bloqueado.png)

**Evidencia 3. Funcionamiento del formulario legítimo**

Se comprueba que el formulario de comentarios permite publicar correctamente cuando se envía el token CSRF válido.

![E4 - Comentario legítimo](Practica-RA6/Laboratorio/evidencias/E4-03-csrf-comentario-legitimo.png)

## E4b – Protección CSRF en el cambio de email

### 1. Objetivo
Proteger el formulario de cambio de email para impedir que una página externa pueda modificar los datos de una cuenta aprovechando una sesión autenticada.

### 2. Vulnerabilidad inicial
El archivo `inicial/cambiar_email.php` permitía cambiar el correo electrónico mediante una petición POST sin comprobar ningún token CSRF.

Se creó un formulario HTML oculto (`ataque_email.html`) que enviaba automáticamente un correo controlado por el atacante. La petición consiguió modificar el email de Ana.

### 3. Solución aplicada
Se creó `solucion/cambiar_email.php`, incorporando:
- Comprobación de sesión iniciada.
- Verificación del token CSRF mediante `csrf_verificar()`.
- Inclusión del campo oculto mediante `csrf_campo()`.
- Validación del correo con `FILTER_VALIDATE_EMAIL`.
- Control de emails duplicados mediante la captura de excepciones PDO con SQLSTATE `23000`.
- Respuestas HTTP 419 para peticiones sin token válido y HTTP 422 para datos no válidos o emails duplicados.

Queda pendiente incorporar `requiere_login()` en E8 y `registrar_evento()` en E9, cuando se implementen esas funciones.

### 4. Comprobaciones realizadas
- El ataque contra la versión inicial consiguió modificar el email de Ana.
- La petición sin token contra la solución fue rechazada con HTTP 419.
- Se comprobó que el correo no cambiaba tras el ataque bloqueado.
- El formulario legítimo permitió cambiar el correo correctamente.
- El intento de utilizar un email ya registrado fue rechazado con HTTP 422.

### 5. Evidencias

**Evidencia 1. Cambio de email sin protección CSRF**

Se comprueba que el formulario de ataque consigue modificar el correo electrónico de Ana en la versión inicial.

![E4b - Ataque CSRF inicial](Practica-RA6/Laboratorio/evidencias/E4b-01-cambio-email-inicial.png)

**Evidencia 2. Comprobación del email modificado**

Se comprueba en la base de datos que el ataque ha conseguido modificar el correo electrónico de la cuenta de Ana.

![E4b - Email modificado](Practica-RA6/Laboratorio/evidencias/E4b-02-email-modificado-db.png)

**Evidencia 3. Bloqueo de petición sin token**

Se comprueba que la versión protegida rechaza la petición que no incluye un token CSRF válido mediante una respuesta HTTP 419.

![E4b - CSRF bloqueado](Practica-RA6/Laboratorio/evidencias/E4b-03-csrf-bloqueado.png)

**Evidencia 4. Funcionamiento del formulario legítimo**

Se comprueba que el formulario permite cambiar correctamente el correo electrónico cuando se envía un token CSRF válido.

![E4b - Cambio de email correcto](Practica-RA6/Laboratorio/evidencias/E4b-04-cambio-email-correcto.png)

## E5 · Orden de listados y descargas sin travesía de rutas

### 1. Vulnerabilidades detectadas

En la versión inicial se detectaron dos problemas:

- **Inyección SQL en ORDER BY:** el parámetro `orden` se concatenaba directamente en la consulta, permitiendo introducir expresiones SQL.
- **Travesía de directorios:** el parámetro `f` se utilizaba directamente para construir la ruta del fichero, permitiendo acceder a archivos fuera de la carpeta de facturas.

### 2. Soluciones aplicadas

**listado.php**

- Se ha creado una lista blanca con las columnas permitidas: `nombre`, `precio_cent` y `stock`.
- Se limita el sentido de ordenación a `ASC` o `DESC`.
- Se valida el límite de resultados entre 1 y 100.
- El límite se envía como parámetro entero mediante `PDO::PARAM_INT`.

**descarga.php**

- Se exige que el usuario haya iniciado sesión.
- Se utiliza `basename()` para obtener únicamente el nombre del archivo.
- Se comprueba la ruta real mediante `realpath()` y `str_starts_with()`.
- Se consulta la tabla `facturas` para comprobar que el fichero pertenece al usuario o que este tiene el rol de administrador.
- Se responde con HTTP 404 cuando el acceso no está permitido.

### 3. Comprobaciones realizadas

| Prueba | Resultado |
|---|---|
| Ordenación mediante una subconsulta SQL | Se aplica el orden predeterminado por nombre. |
| Ordenación por precio ascendente y límite de 3 | Devuelve los tres productos más baratos. |
| Límite superior a 100 | Se aplica el límite predeterminado de 50. |
| Descarga sin iniciar sesión | Bloqueada. |
| Acceso mediante `../data/secreto.txt` | Bloqueado con HTTP 404. |
| Ana intenta descargar la factura de Luis | Bloqueado con HTTP 404. |
| Ana descarga su propia factura | Descarga correcta. |

### 4. Evidencias

**Evidencia 1. Listado de productos protegido**

Se comprueba que el listado de productos funciona correctamente en la versión protegida.

![E5 - Listado protegido](Practica-RA6/Laboratorio/evidencias/E5-01-listado-protegido.png)

**Evidencia 2. Ordenación y límite de resultados**

Se comprueba que los productos se ordenan correctamente por precio ascendente y que se aplica el límite solicitado.

![E5 - Ordenación validada](Practica-RA6/Laboratorio/evidencias/E5-02-ordenacion-validada.png)

**Evidencia 3. Bloqueo de la travesía de directorios**

Se comprueba que la aplicación rechaza el intento de acceder a un fichero situado fuera de la carpeta de facturas.

![E5 - Travesía de directorios bloqueada](Practica-RA6/Laboratorio/evidencias/E5-03-travesia-bloqueada.png)

## E5b · Orden de usuarios y descarga de adjuntos

### 1. Vulnerabilidades detectadas

En la versión inicial se encontraron dos problemas:

- **Inyección SQL en la ordenación de usuarios:** los parámetros `orden` y `dir` se concatenaban directamente en la consulta SQL.
- **Travesía de directorios:** el parámetro `f` permitía acceder a archivos situados fuera de la carpeta `adjuntos/`.

Además, cualquier usuario podía consultar el listado de usuarios, aunque no tuviera permisos de administrador.

### 2. Soluciones aplicadas

**usuarios.php**

- Se ha creado una lista blanca que permite ordenar únicamente por `email` y `rol`.
- Se limita el sentido de ordenación a `ASC` o `DESC`.
- Se comprueba que el usuario tenga el rol de administrador.
- Si no tiene permisos, se devuelve HTTP 403.

**adjunto.php**

- Se comprueba que el usuario haya iniciado sesión.
- Se utiliza `basename()` para obtener únicamente el nombre del archivo.
- Se comprueba la ruta real con `realpath()`.
- Se utiliza `str_starts_with()` para verificar que el archivo permanece dentro de `adjuntos/`.
- Si el archivo no existe o está fuera de la carpeta permitida, se devuelve HTTP 404.
- Se utiliza `Content-Disposition: attachment` para forzar la descarga.

**Nota:** La comprobación manual de sesión se sustituirá por `requiere_login()` cuando implementemos esta función en E8.

### 3. Comprobaciones realizadas

| Ataque o prueba | Respuesta antes | Respuesta después |
|---|---|---|
| Alumno consulta `usuarios.php` | Podía consultar el listado de usuarios. | HTTP 403: acceso denegado. |
| Inyección mediante `orden=(SELECT hash FROM usuarios LIMIT 1)` | La subconsulta era aceptada por la consulta SQL y se mostraba el listado. | Se ignora el criterio no permitido y se ordena por email. |
| Acceso mediante `f=../data/secreto.txt` | Se mostraba el contenido del fichero protegido. | HTTP 404: no encontrado. |
| Descarga de `normas-aula.txt` | El archivo se mostraba directamente. | El navegador descarga el archivo como adjunto. |

### 4. Evidencias

**Evidencia 1. Acceso de alumnos bloqueado**

![E5b - Acceso de alumnos bloqueado](Practica-RA6/Laboratorio/evidencias/E5b-01-acceso-alumnos-bloqueado.png)

**Evidencia 2. Inyección en la ordenación bloqueada**

![E5b - Inyección en ordenación bloqueada](Practica-RA6/Laboratorio/evidencias/E5b-02-inyeccion-ordenacion-bloqueada.png)

**Evidencia 3. Travesía de directorios en la versión inicial**

![E5b - Travesía inicial](Practica-RA6/Laboratorio/evidencias/E5b-03-travesia-inicial-adjunto.png)

**Evidencia 4. Travesía de directorios bloqueada**

![E5b - Travesía bloqueada](Practica-RA6/Laboratorio/evidencias/E5b-04-travesia-bloqueada.png)

**Evidencia 5. Descarga correcta del adjunto**

![E5b - Descarga correcta](Practica-RA6/Laboratorio/evidencias/E5b-05-descarga-adjunto-correcta.png)

## E6. Que no desaparezca el dinero: transacciones y concurrencia

### Objetivo

Evitar que una operación económica quede incompleta si se produce un error y proteger el stock frente a compras simultáneas.

### E6.1. Transferencias bancarias

**Vulnerabilidad detectada:**

La versión inicial realizaba dos operaciones independientes: descontar el dinero de la cuenta de origen e ingresarlo en la cuenta de destino. Si se producía un error después del descuento, el dinero desaparecía.

**Solución aplicada:**

Se ha utilizado una transacción PDO mediante `beginTransaction()`, `commit()` y `rollBack()`.

- Se inicia una transacción antes de modificar las cuentas.
- Se comprueba que la cuenta de origen tenga saldo suficiente.
- Se realiza el descuento y el ingreso.
- Si se produce un error, se ejecuta `rollBack()` para deshacer los cambios.
- Los errores técnicos se registran mediante `error_log()` y se muestra un mensaje genérico.

**Comprobación:**

Se ha simulado un fallo después de descontar el dinero.

- Versión inicial: se descontaron 10 € de la cuenta de origen sin ingresarlos en la cuenta de destino.
- Versión protegida: la transacción revirtió el descuento y evitó que desapareciera el dinero.

### E6.2. Compras simultáneas

**Vulnerabilidad detectada:**

La versión inicial consultaba el stock y después lo actualizaba en dos operaciones separadas. Varias peticiones simultáneas podían leer el mismo stock y aceptar compras que superasen las unidades disponibles.

**Solución aplicada:**

Se ha utilizado una actualización atómica:

`UPDATE productos SET stock = stock - 1 WHERE id = ? AND stock > 0`

La comprobación de existencias y el descuento se realizan en una única consulta. Se comprueba `rowCount()` para detectar si no se ha podido actualizar ningún producto. En ese caso, se devuelve HTTP 409.

**Comprobación:**

Se han lanzado tres peticiones simultáneas para comprar un ratón (ID 2), con una única unidad disponible.

- Versión inicial: las tres peticiones devolvieron HTTP 200 y aceptaron la compra.
- Versión protegida: una petición devolvió HTTP 200 y las otras dos HTTP 409 (Sin existencias).

El stock final quedó correctamente a 0.

### Evidencias

### 4. Evidencias

**Evidencia 1. Transferencia inicial: pérdida de dinero**

![E6 - Transferencia inicial](Practica-RA6/Laboratorio/evidencias/E6-01-transferencia-inicial-dinero-perdido.png)

**Evidencia 2. Transferencia protegida mediante rollback**

![E6 - Transferencia protegida](Practica-RA6/Laboratorio/evidencias/E6-02-transferencia-protegida-rollback.png)

**Evidencia 3. Concurrencia en la versión inicial**

![E6 - Concurrencia inicial](Practica-RA6/Laboratorio/evidencias/E6-03-concurrencia-inicial.png)

**Evidencia 4. Concurrencia en la versión protegida**

![E6 - Concurrencia protegida](Practica-RA6/Laboratorio/evidencias/E6-04-concurrencia-protegida.png)

## E6b. Creación de pedidos mediante transacciones y control de stock

### Vulnerabilidades detectadas

La versión inicial de `pedido.php` realizaba tres operaciones independientes: crear el pedido, descontar el stock e insertar la línea del pedido.

Esto provocaba varios riesgos:
- Si se producía un error durante el proceso, podía quedar un pedido incompleto.
- El stock podía descontarse sin que se registrase correctamente el pedido.
- No se comprobaba que existiesen unidades suficientes, permitiendo que el stock pudiera quedar negativo.
- No se validaban los datos de entrada ni se protegía la petición frente a ataques CSRF.

### Soluciones aplicadas

Se ha protegido el proceso mediante una transacción PDO:

- `beginTransaction()`: inicia la transacción.
- `commit()`: confirma todas las operaciones cuando terminan correctamente.
- `rollBack()`: deshace los cambios si se produce un error.
- Se utiliza una actualización condicional del stock para descontar unidades únicamente cuando hay existencias suficientes.
- Se valida que el identificador del producto sea válido y que la cantidad esté entre 1 y 20.
- Se incorpora la comprobación del token CSRF mediante `csrf_verificar()`.
- Los errores técnicos se registran mediante `error_log()` y se muestra un mensaje genérico al usuario.

### Comprobaciones realizadas

| Prueba | Resultado |
|---|---|
| Fallo simulado durante la creación del pedido | Se ejecuta el rollback y no queda ningún pedido incompleto. El stock permanece en 5 unidades. |
| Creación de un pedido válido de 2 unidades | Pedido creado correctamente, línea registrada y stock reducido de 5 a 3 unidades. |
| Solicitud de 4 unidades cuando solo quedan 3 | Petición rechazada con HTTP 409 Conflict. No se permite superar el stock disponible. |

### Evidencias

**Evidencia 1. Fallo simulado y rollback del pedido**

![E6b - Pedido rollback](Practica-RA6/Laboratorio/evidencias/E6b-01-pedido-rollback.png)

**Evidencia 2. Creación correcta del pedido**

![E6b - Pedido creado](Practica-RA6/Laboratorio/evidencias/E6b-02-pedido-creado-correctamente.png)

**Evidencia 3. Pedido rechazado por falta de stock**

![E6b - Stock insuficiente](Practica-RA6/Laboratorio/evidencias/E6b-03-pedido-stock-insuficiente.png)



## E7 · Contraseñas con Argon2id y sesión segura

### Cambios realizados

- Se sustituyó el almacenamiento de contraseñas mediante MD5 por `password_hash()` utilizando Argon2id.
- Se adaptó el inicio de sesión para reconocer hashes MD5 antiguos, comprobarlos y migrarlos automáticamente a Argon2id.
- Se incorporó `password_verify()` y `password_needs_rehash()` para verificar y actualizar hashes modernos.
- Se configuró la sesión con `HttpOnly`, `SameSite=Lax` y `use_strict_mode`.
- Se utilizó `session_regenerate_id(true)` después de iniciar sesión correctamente.
- Se guardó únicamente `usuario_id` en la sesión.
- Se añadieron `usuario_actual()` y `requiere_login()` para consultar la identidad y el rol directamente en la base de datos.
- Se actualizaron `descarga.php` y `transferencia.php` para utilizar la autenticación y autorización actuales.

### Comprobaciones y evidencias

1. **Migración de contraseña:** Ana pudo iniciar sesión con su contraseña habitual y su hash pasó de MD5 a Argon2id (`$argon2id$`).
   
   ![Migración del hash a Argon2id](Practica-RA6/Laboratorio/evidencias/E7-01-migracion-hash-argon2id.png)

2. **Seguridad de sesión:** se comprobó que la cookie PHPSESSID tiene activados HttpOnly y SameSite=Lax.
   
   ![Cookie de sesión segura](Practica-RA6/Laboratorio/evidencias/E7-02-cookie-sesion-segura.png)

3. **Transferencia autorizada:** Ana pudo realizar una transferencia desde su propia cuenta.
   
   ![Transferencia autorizada](Practica-RA6/Laboratorio/evidencias/E7-03-transferencia-autorizada.png)

4. **Acceso a cuenta ajena:** se intentó utilizar una cuenta perteneciente a otro usuario. La aplicación bloqueó la operación con HTTP 403.
   
   ![Acceso a cuenta ajena bloqueado](Practica-RA6/Laboratorio/evidencias/E7-04-transferencia-cuenta-ajena-bloqueada.png)

5. **Protección CSRF:** una petición POST sin token fue rechazada con HTTP 403 y el mensaje de token no válido.
   
   ![Petición CSRF bloqueada](Practica-RA6/Laboratorio/evidencias/E7-05-csrf-bloqueado.png)

6. **Transferencia legítima con token:** se repitió la operación utilizando una sesión autenticada y un token válido. La aplicación respondió HTTP 200 y confirmó la transferencia.
   
   ![Transferencia legítima con CSRF](Practica-RA6/Laboratorio/evidencias/E7-06-transferencia-legitima-csrf.png)

### Resultado

Se comprobó la migración de contraseñas a Argon2id, la configuración segura de sesiones y la autorización de operaciones según el usuario autenticado.

También se verificó que las peticiones sin token CSRF quedan bloqueadas y que las transferencias legítimas siguen funcionando.

Nota: se utiliza HTTP 403 para rechazar las peticiones CSRF porque la instalación local de Apache devolvía HTTP 500 al utilizar el código 419.


## E7b. Cambio seguro de contraseña

### Objetivo

Proteger el cambio de contraseña frente a contraseñas débiles y comprobaciones inseguras. Se utiliza `password_hash()` con Argon2id para almacenar la nueva contraseña y `password_verify()` para verificar los hashes modernos, manteniendo compatibilidad con los hashes MD5 antiguos.

### Cambios realizados

En `solucion/cambiar_clave.php` se han aplicado las siguientes medidas:

- Se comprueba que el usuario haya iniciado sesión mediante `requiere_login()`.
- Se verifica el token CSRF antes de procesar el cambio.
- Se exige una longitud mínima de 12 caracteres para la nueva contraseña.
- Se comprueba la contraseña actual aceptando hashes MD5 antiguos mediante `hash_equals()` y hashes modernos mediante `password_verify()`.
- Se genera el nuevo hash utilizando Argon2id. Si no está disponible, se utiliza BCrypt con coste 12.
- Se actualiza la contraseña en la base de datos mediante una consulta preparada.
- Se regenera el identificador de sesión mediante `session_regenerate_id(true)`.

### Comprobaciones realizadas

1. **Vulnerabilidad inicial:** se cambió la contraseña de Luis por una clave de un solo carácter (`a`). La versión inicial almacenó el resultado mediante SHA-1, generando un hash de 40 caracteres.
2. **Validación del formulario:** el formulario impidió introducir una contraseña inferior a 12 caracteres.
3. **Validación del servidor:** se envió una petición POST directa desde PowerShell con una contraseña de 6 caracteres. El servidor respondió con HTTP 422.
4. **Contraseña actual incorrecta:** se intentó cambiar la contraseña utilizando una clave actual incorrecta. El servidor respondió con HTTP 403.
5. **Cambio correcto:** se cambió la contraseña de Luis utilizando una contraseña válida. El servidor respondió con HTTP 200.
6. **Almacenamiento seguro:** se comprobó en la base de datos que el nuevo hash comenzaba por `$argon2id$`.
7. **Inicio de sesión:** se comprobó que Luis podía iniciar sesión correctamente utilizando su nueva contraseña.


### Evidencias

1. **Hash SHA-1 inicial:** se comprobó el hash de 40 caracteres generado por la versión vulnerable.
   
   ![Hash SHA-1 inicial](Practica-RA6/Laboratorio/evidencias/E7b-01-hash-sha1-inicial.png)

2. **Validación del formulario:** se comprobó que el formulario impide introducir contraseñas inferiores a 12 caracteres.
   
   ![Validación de longitud en el navegador](Practica-RA6/Laboratorio/evidencias/E7b-02-validacion-longitud-navegador.png)

3. **Validación del servidor:** se envió una petición POST directa desde PowerShell con una contraseña de 6 caracteres. El servidor respondió HTTP 422.
   
   ![Validación de longitud en el servidor](Practica-RA6/Laboratorio/evidencias/E7b-03-validacion-longitud-servidor.png)

4. **Contraseña actual incorrecta:** se intentó cambiar la contraseña utilizando una clave actual incorrecta. El servidor respondió HTTP 403.
   
   ![Contraseña actual incorrecta](Practica-RA6/Laboratorio/evidencias/E7b-04-contrasena-actual-incorrecta.png)

5. **Almacenamiento seguro:** se comprobó en la base de datos que el nuevo hash comenzaba por `$argon2id$`.
   
   ![Hash Argon2id](Practica-RA6/Laboratorio/evidencias/E7b-05-hash-argon2id.png)

6. **Inicio de sesión:** se comprobó que Luis podía iniciar sesión correctamente utilizando su nueva contraseña.
   
   ![Inicio de sesión con nueva contraseña](Practica-RA6/Laboratorio/evidencias/E7b-06-login-nueva-contrasena.png)


### Resultado

Se ha protegido el cambio de contraseña mediante validaciones en cliente y servidor, comprobación segura de la contraseña actual, almacenamiento mediante Argon2id y regeneración de la sesión.

**Pendiente:** incorporar el registro de eventos mediante `registrar_evento()`, cuya implementación corresponde al ejercicio E9.

## E8. Autorización por objeto y límite de intentos

### Objetivo

Proteger el acceso a las facturas mediante comprobaciones de autorización por usuario y limitar los intentos de inicio de sesión para prevenir ataques de fuerza bruta.

### Cambios realizados

En `solucion/factura.php` y `solucion/login.php` se han aplicado las siguientes medidas:

- Se comprueba que el usuario haya iniciado sesión mediante `requiere_login()`.
- Se valida el identificador de la factura mediante `FILTER_VALIDATE_INT`.
- Se comprueba que la factura pertenezca al usuario autenticado o que este tenga el rol de administrador.
- Se devuelve HTTP 404 cuando la factura no existe y HTTP 403 cuando el usuario no tiene autorización.
- Se establece un máximo de 5 intentos fallidos de inicio de sesión.
- Se configura un bloqueo temporal de 300 segundos (5 minutos) mediante los campos `intentos` y `bloqueado_hasta` de la tabla `usuarios`.
- Se reinicia el contador cuando el inicio de sesión es correcto.
- Se devuelve HTTP 429 cuando la cuenta permanece bloqueada.

### Comprobaciones realizadas

1. **Vulnerabilidad IDOR inicial:** se inició sesión como Ana y se accedió a `factura.php?id=2`, mostrando la factura de Luis sin comprobar su propiedad.
2. **Autorización por usuario:** se comprobó que Ana podía acceder a su factura (`id=1`), pero al intentar consultar la de Luis (`id=2`) recibía HTTP 403.
3. **Acceso de administrador:** se comprobó que el administrador podía consultar las facturas de Ana y Luis.
4. **Intentos de inicio de sesión:** se realizaron cinco intentos fallidos con la cuenta de Luis. El acceso posterior quedó bloqueado y mostró el mensaje correspondiente.
5. **Comprobación del bloqueo:** se verificó en DBeaver que el contador de intentos estaba a cero y que el campo `bloqueado_hasta` contenía una fecha futura.

### Evidencias

1. **Vulnerabilidad IDOR inicial:** se comprobó que Ana podía consultar la factura de Luis desde la versión inicial.

   ![IDOR inicial](Practica-RA6/Laboratorio/evidencias/E8-01-IDOR-factura-ajena.png)

2. **Acceso no autorizado:** se comprobó que Ana recibía HTTP 403 al intentar consultar una factura que no le pertenecía.

   ![IDOR bloqueado](Practica-RA6/Laboratorio/evidencias/E8-02-IDOR-bloqueado-403.png)

3. **Acceso de administrador:** se comprobó que el administrador podía consultar las facturas de ambos usuarios.

   ![Acceso administrador](Practica-RA6/Laboratorio/evidencias/E8-03-admin-acceso-facturas.png)

4. **Bloqueo por fuerza bruta:** se comprobó el bloqueo temporal después de alcanzar el límite de intentos fallidos.

   ![Bloqueo fuerza bruta](Practica-RA6/Laboratorio/evidencias/E8-04-bloqueo-fuerza-bruta.png)

5. **Registro del bloqueo:** se comprobó en DBeaver el contador de intentos y la fecha de finalización del bloqueo de la cuenta de Luis.

   ![Contador de intentos](Practica-RA6/Laboratorio/evidencias/E8-05-contador-intentos-bloqueo.png)

### Resultado

Se ha protegido el acceso a las facturas mediante autorización por propietario y permisos de administrador, evitando accesos IDOR. También se ha incorporado un límite de intentos de inicio de sesión con bloqueo temporal para dificultar los ataques de fuerza bruta.

## E8b. IDOR en los movimientos de una cuenta

### Objetivo

Proteger el acceso a los movimientos bancarios mediante comprobaciones de autorización por cuenta, evitando que un usuario pueda consultar los movimientos de otra persona modificando el identificador de la URL.

### Cambios realizados

En `solucion/movimientos.php` se han aplicado las siguientes medidas:

- Se utiliza `requiere_login()` para comprobar que el usuario ha iniciado sesión.
- Se valida el identificador de la cuenta mediante `FILTER_VALIDATE_INT`, exigiendo un entero mayor o igual que 1.
- Se consulta el titular de la cuenta antes de recuperar sus movimientos.
- Se comprueba que la cuenta pertenezca al usuario autenticado o que este tenga el rol de administrador.
- Se devuelve HTTP 404 cuando la cuenta no existe o el usuario no tiene autorización.
- Se realiza la consulta de movimientos únicamente después de verificar los permisos.
- Se mantiene la respuesta en formato JSON.

### Comprobaciones realizadas

1. **Vulnerabilidad IDOR inicial:** se inició sesión como Luis y se accedió a `inicial/movimientos.php?cuenta=1`, mostrando los movimientos de Ana sin comprobar la propiedad de la cuenta.
2. **Acceso no autorizado:** se comprobó que Luis recibía HTTP 404 al intentar consultar los movimientos de la cuenta de Ana (`cuenta=1`).
3. **Acceso a cuenta propia:** se comprobó que Luis podía consultar correctamente los movimientos de su cuenta (`cuenta=2`).
4. **Acceso de administrador:** se comprobó que el administrador podía consultar los movimientos de la cuenta de Ana.

### Evidencias

1. **Vulnerabilidad IDOR inicial:** Luis podía consultar los movimientos de Ana desde la versión inicial.

   ![IDOR inicial](Practica-RA6/Laboratorio/evidencias/E8b-01-IDOR-movimientos-ajenos.png)

2. **Acceso no autorizado:** la versión protegida devuelve HTTP 404 al intentar consultar una cuenta ajena.

   ![IDOR bloqueado](Practica-RA6/Laboratorio/evidencias/E8b-02-IDOR-bloqueado-404.png)

3. **Acceso a cuenta propia:** Luis puede consultar los movimientos de su propia cuenta.

   ![Cuenta propia](Practica-RA6/Laboratorio/evidencias/E8b-03-IDOR-cuenta-propia.png)

4. **Acceso de administrador:** el administrador puede consultar los movimientos de Ana.

   ![Acceso administrador](Practica-RA6/Laboratorio/evidencias/E8b-04-admin-acceso-cuenta-ajena.png)

### Resultado

Se ha protegido el acceso a los movimientos bancarios mediante autorización por propietario y permisos de administrador, evitando accesos IDOR. Se utiliza HTTP 404 en lugar de HTTP 403 para no revelar si una cuenta ajena existe.

Queda pendiente incorporar el registro del evento `acceso_denegado` mediante `registrar_evento()`, función que se implementará en E9.

## E9. Configuración segura y registro de eventos

### Objetivo

Centralizar la configuración de la aplicación mediante variables de entorno, reforzar las cabeceras HTTP y registrar los eventos de seguridad sin almacenar información sensible.

### Cambios realizados

- Creación del archivo `.env` con la configuración de la aplicación y las credenciales de la base de datos.
- Creación de `.env.example` como plantilla sin credenciales reales.
- Implementación de `config()` en `seguridad.php` para leer la configuración.
- Modificación de la conexión PDO para utilizar el usuario `ut6_app` en lugar de `root`.
- Configuración de `APP_DEBUG` para controlar la visualización de errores.
- Implementación de `cabeceras_seguridad()` con Content-Security-Policy, X-Content-Type-Options y Referrer-Policy.
- Eliminación de la cabecera `X-Powered-By`.
- Implementación de `registrar_evento()` para guardar eventos en formato JSONL en `data/seguridad.log`.
- Exclusión de `.env` y de los registros de seguridad mediante `.gitignore`.
- Registro de eventos de inicio de sesión fallido, inicio de sesión correcto, bloqueo de cuenta, acceso denegado y transferencia realizada correctamente.

### Comprobaciones realizadas

1. Se comprobó que la conexión a la base de datos funciona utilizando las credenciales de `ut6_app`.
2. Se verificaron las cabeceras HTTP mediante una petición con `curl.exe -I`.
3. Se comprobó que no aparece la cabecera `X-Powered-By`.
4. Se verificó que la aplicación carga correctamente con `APP_DEBUG=false`.
5. Se realizó un inicio de sesión fallido y se comprobó su registro en `seguridad.log`.
6. Se comprobó que el registro incluye el correo del usuario, pero no su contraseña.
7. Se forzó temporalmente el bloqueo de la cuenta de Luis y se verificó el evento `login_bloqueado`.
8. Se realizó una transferencia de 1 € entre dos cuentas y se comprobó el evento `transferencia_correcta`.
9. Se verificó que Git ignora `.env` y `seguridad.log`, mientras que permite incluir `.env.example`.

### Evidencias

1\. **Registro de inicio de sesión fallido:** se registra el intento con credenciales incorrectas sin almacenar la contraseña.

   ![Registro login fallido](Practica-RA6/Laboratorio/evidencias/E9-01-registro-login-fallido.png)

2\. **Modo producción:** la aplicación carga correctamente con APP_DEBUG desactivado.

   ![Modo producción](Practica-RA6/Laboratorio/evidencias/E9-02-modo-produccion-sin-errores.png)

3\. **Transferencia correcta:** se registra la transferencia bancaria una vez confirmada la operación.

   ![Transferencia correcta](Practica-RA6/Laboratorio/evidencias/E9-03-registro-transferencia-correcta.png)

4\. **Inicio de sesión bloqueado:** se registra el intento de acceso durante el bloqueo temporal de la cuenta.

   ![Login bloqueado](Practica-RA6/Laboratorio/evidencias/E9-04-registro-login-bloqueado.png)

### Resultado

Se ha centralizado la configuración de la aplicación, protegido la información sensible, reforzado las cabeceras HTTP y añadido un sistema de registro de eventos de seguridad. Las comprobaciones realizadas confirman el funcionamiento de las medidas implementadas.

## E9b. Protección de credenciales y gestión de errores SMTP

### Objetivo

Evitar la exposición de credenciales SMTP en el código fuente y en los mensajes de error, utilizando variables de entorno y un registro seguro de eventos.

### Cambios realizados

- Se han eliminado las credenciales SMTP del código de `contacto.php`.
- Se han trasladado `SMTP_USUARIO` y `SMTP_CLAVE` al archivo `.env`, que está excluido del repositorio mediante `.gitignore`.
- Se han añadido ambas variables vacías a `.env.example`.
- Se ha modificado el bloque `try/catch` para devolver un mensaje genérico y un código HTTP 500 cuando falla el envío.
- Se ha incorporado el registro del evento `contacto_fallido` mediante `registrar_evento()`, evitando guardar las credenciales en el registro.

### Comprobaciones realizadas

1. **Exposición inicial de credenciales:** al enviar `mensaje=x` a `inicial/contacto.php`, la respuesta mostraba el correo y la contraseña SMTP.

2. **Respuesta protegida:** al realizar la misma petición a `solucion/contacto.php`, se obtiene un error HTTP 500 con un mensaje genérico, sin revelar las credenciales.

3. **Registro de seguridad:** se comprueba que el evento `contacto_fallido` queda registrado en `seguridad.log`, con un detalle genérico y sin información sensible.

4. **Cabeceras HTTP:** se comprueba la presencia de `Content-Security-Policy`, `X-Content-Type-Options` y `Referrer-Policy`, así como la ausencia de `X-Powered-By`.

### Evidencias

1. **Filtración de credenciales en la versión inicial:**

   ![Filtración de credenciales](Practica-RA6/Laboratorio/evidencias/E9b-01-filtracion-credenciales-inicial.png)

2. **Respuesta genérica en la versión protegida:**

   ![Error genérico de contacto](Practica-RA6/Laboratorio/evidencias/E9b-02-error-generico-contacto.png)

3. **Registro del fallo de contacto sin credenciales:**

   ![Registro de contacto fallido](Practica-RA6/Laboratorio/evidencias/E9b-03-registro-contacto-fallido.png)

4. **Comprobación de las cabeceras de seguridad:**

   ![Cabeceras de seguridad](Practica-RA6/Laboratorio/evidencias/E9b-04-cabeceras-seguridad.png)

### Pregunta: ¿Qué harías si las credenciales SMTP originales ya se hubieran publicado en GitHub?

Cambiaría o revocaría inmediatamente las credenciales SMTP y generaría unas nuevas, ya que las anteriores deben considerarse comprometidas. También eliminaría los secretos del código y los trasladaría a un archivo `.env` excluido de Git. Aunque se borre el secreto en un nuevo commit, seguirá pudiendo consultarse en el historial del repositorio, por lo que también habría que limpiar dicho historial si fuera necesario.

### Resultado

Se ha protegido el formulario de contacto frente a la exposición de credenciales SMTP, se han ocultado los detalles técnicos de los errores y se ha implementado un registro seguro de los fallos.

---

## Ejercicios pendientes

- [x] E1b – Inyección SQL en el buscador.
- [x] E2 – XSS.
- [x] E2b – XSS reflejado.
- [x] E3 – Validación en el servidor.
- [x] E3b – Validación de productos.
- [x] E4 – Protección CSRF.
- [x] E4b – Cambio de email.
- [x] E5 – Orden y descargas.
- [x] E5b – Usuarios y adjuntos.
- [x] E6 – Transacciones y concurrencia.
- [x] E6b – Pedidos.
- [x] E7 – Contraseñas y sesión.
- [x] E7b – Cambio de contraseña.
- [x] E8 – Autorización y límite de intentos.
- [x] E8b – Movimientos.
- [x] E9 – Despliegue y seguridad.
- [x] E9b – Formulario de contacto.