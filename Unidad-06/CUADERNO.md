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

## Ejercicios pendientes

- [ ] E1b – Inyección SQL en el buscador.
- [ ] E2 – XSS.
- [ ] E2b – XSS reflejado.
- [ ] E3 – Validación en el servidor.
- [ ] E3b – Validación de productos.
- [ ] E4 – Protección CSRF.
- [ ] E4b – Cambio de email.
- [ ] E5 – Orden y descargas.
- [ ] E5b – Usuarios y adjuntos.
- [ ] E6 – Transacciones y concurrencia.
- [ ] E6b – Pedidos.
- [ ] E7 – Contraseñas y sesión.
- [ ] E7b – Cambio de contraseña.
- [ ] E8 – Autorización y límite de intentos.
- [ ] E8b – Movimientos.
- [ ] E9 – Despliegue y seguridad.
- [ ] E9b – Formulario de contacto.