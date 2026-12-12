# Cuentas e inicio de sesión

La web usa [Laravel Fortify](https://laravel.com/docs/fortify). Fortify pone las rutas y la
lógica: valida los datos, limita los intentos y firma los enlaces de los correos. Las páginas
son de Inertia y Svelte, y están en `resources/js/pages/auth/`. Las une
`app/Providers/FortifyServiceProvider.php`.

| Función | Ruta | Página |
| --- | --- | --- |
| Iniciar sesión | `/login` | `auth/Login.svelte` |
| Crear cuenta | `/register` | `auth/Register.svelte` |
| Confirmar el correo | `/email/verify` y el enlace del correo | `auth/VerifyEmail.svelte` |
| Recuperar la contraseña | `/forgot-password` y `/reset-password/{token}` | `auth/ForgotPassword.svelte` y `auth/ResetPassword.svelte` |
| Cerrar sesión | `POST /logout` | El botón de la cabecera |
| Confirmar la contraseña | `/user/confirm-password` | `auth/ConfirmPassword.svelte` |

Fortify registra siempre la página para confirmar la contraseña. La pedirá el middleware
`password.confirm` antes de las acciones delicadas; hoy ninguna ruta lo usa.

Fortify trae también la verificación en dos pasos, las passkeys y los formularios para cambiar
el perfil y la contraseña con la sesión iniciada. Están desactivados en `config/fortify.php`
hasta que hagan falta. De momento, para cambiar la contraseña hay que cerrar sesión y usar
«¿Has olvidado la contraseña?»: esas páginas y el enlace del correo solo funcionan sin sesión.
Con la sesión iniciada, el enlace lleva a `/cards` y la contraseña no cambia.

## Registro

Se piden nombre, apellidos, nombre de usuario, correo y contraseña. Lo valida
`app/Actions/Fortify/CreateNewUser.php`:

- **Nombre y apellidos**: obligatorios, porque aparecen en los PDF de los préstamos. Se
  guardan cifrados (ver
  [El nombre y los apellidos se guardan cifrados](../base-de-datos/diagrama-entidad-relacion.md#el-nombre-y-los-apellidos-se-guardan-cifrados)).
- **Nombre de usuario**: de 3 a 30 caracteres, solo letras latinas (con tilde o sin ella),
  números, guiones y guiones bajos. Es único sin distinguir mayúsculas: si existe `ana`, nadie
  puede registrar `Ana`. Las tildes sí cuentan: `jose` y `josé` son usuarios distintos.
  - Valen las letras sin signos y las de U+00C0 a U+017F, que cubren los idiomas de Europa
    occidental y central (`ñ`, `ç`, `à`, `ö`, `ł`…). Otros alfabetos no, porque tienen letras
    iguales a la vista que la colación no iguala: con una `а` cirílica, alguien podría
    registrar un `аna` que se confunde con `ana`.
  - Una tilde que llega como carácter aparte (`e` + `◌́`) se une a su letra antes de validar
    (forma NFC), así que se guarda igual que si se hubiera escrito `é`.
- **Correo**: único sin distinguir mayúsculas, como el nombre de usuario. También se inicia
  sesión sin distinguirlas.
- **Contraseña**: la regla está en `AppServiceProvider`. En producción pide al menos 12
  caracteres, con mayúsculas, minúsculas, números y símbolos, y que no aparezca en filtraciones
  conocidas (lo consulta en el servicio Have I Been Pwned, que solo recibe el principio del
  hash). En los demás entornos basta con 8 caracteres. Se guarda con Argon2id
  (`config/hashing.php`), que necesita mucha memoria por cada intento: probar contraseñas
  contra una copia filtrada de la base de datos sale mucho más caro que con bcrypt, el
  algoritmo por defecto de Laravel.

Las comparaciones sin mayúsculas las hace PostgreSQL con la colación `ignora_mayusculas` (ver
[el modelo de datos](../base-de-datos/diagrama-entidad-relacion.md#el-correo-el-usuario-y-el-id-de-jugador-no-distinguen-mayúsculas)).

Al registrarse, el jugador ya tiene la sesión iniciada y llega a `/email/verify`, que le pide
abrir el enlace que le acaba de llegar. El enlace caduca a los 60 minutos; desde esa página se
pide otro. Un enlace caducado o alterado lleva también a esa página, con un aviso
(`bootstrap/app.php`).

## El correo verificado

Los préstamos se firman con un enlace que llega por correo (ver
[Los PDF los firman los dos jugadores por correo](../base-de-datos/diagrama-entidad-relacion.md#los-pdf-los-firman-los-dos-jugadores-por-correo-y-los-sella-shared-binder)),
así que firmar exigirá el correo verificado: las rutas de los préstamos llevarán el middleware
`verified`. Hoy ninguna ruta lo exige. Mientras no lo confirme, el jugador ve en la cabecera un
aviso con un enlace para pedir otro correo.

## A dónde lleva cada paso

| Paso | Destino | Dónde se configura |
| --- | --- | --- |
| Iniciar sesión, confirmar el correo | `/cards` | `home` en `config/fortify.php` |
| Registrarse | `/email/verify` | `redirects.register` en `config/fortify.php` |
| Cerrar sesión | `/` | Por defecto en Fortify |
| Abrir `/login` o `/register` con la sesión iniciada | `/cards` | `redirectUsersTo()` en `bootstrap/app.php` |

`/cards` es el destino porque el catálogo es, de momento, la única parte de la web con
contenido. Cuando existan las carpetas, el destino será la del jugador.

## Límites de intentos

- **Inicio de sesión**: 5 intentos fallidos por minuto para cada combinación de correo e IP.
  Lo cuenta Fortify, y entrar bien no suma. El aviso sale en el campo del correo.
- **Crear cuenta, pedir el enlace para cambiar la contraseña y cambiarla**: 10 envíos por
  minuto de cada formulario desde una IP (el limitador `cuentas` de `FortifyServiceProvider`).
  Frena a quien prueba correos en masa para saber cuáles tienen cuenta, o usa los formularios
  para mandar correos a cualquiera.
- **Otro enlace de confirmación**: 6 por minuto (el límite de Fortify).
- **Enlace para cambiar la contraseña**: uno por minuto para cada cuenta
  (`auth.passwords.users.throttle` en `config/auth.php`).

Al pasar el límite del inicio de sesión o el de `cuentas`, el formulario avisa en español en el
campo del correo, en vez de mostrar la página de error 429 de Laravel. Los otros dos límites no
avisan así:

- **Otro enlace de confirmación**: sale la página de error 429 de Laravel, en inglés. Fortify
  aplica el mismo límite al abrir el enlace del correo.
- **Enlace para cambiar la contraseña**: no avisa. El formulario responde igual que si lo
  hubiera enviado (ver [Qué correos tienen cuenta](#qué-correos-tienen-cuenta)).

## Qué correos tienen cuenta

Recuperar la contraseña no lo revela:

- **«¿Has olvidado la contraseña?»** responde siempre «Te hemos enviado por correo un
  enlace…», aunque el correo no tenga cuenta o ya se pidiera un enlace hace menos de un
  minuto. En esos dos casos no se envía nada.
- **Cambiar la contraseña** con un correo sin cuenta da el mismo error que un enlace caducado.

El registro sí lo revela («Ese correo ya está en uso»), como en cualquier web con registro
abierto. El límite por IP lo hace lento.

## Los correos en local

Con `MAIL_MAILER=log` (el valor de `.env.example`), los correos no se envían: se escriben en
`shared-binder/storage/logs/laravel.log`. Para confirmar una cuenta de prueba, busca allí el
enlace del último correo. En los tests, `MAIL_MAILER=array` los guarda en memoria.

## Idioma

La web está en español (`APP_LOCALE=es`). Las traducciones están en `lang/es/` y `lang/es.json`,
y solo cubren los textos que se usan: los mensajes de inicio de sesión y de contraseñas, las
reglas de validación de los formularios y los dos correos. Un mensaje sin traducir sale en
inglés (`APP_FALLBACK_LOCALE=en`).

## El primer administrador

`usuarios.es_administrador` vale `false` para todas las cuentas nuevas, y la web no tiene forma
de cambiarlo. El primer administrador se marca a mano:

```bash
docker exec databases psql -U test-user -d app-datahase -c "UPDATE usuarios SET es_administrador = true WHERE nombre_usuario = '<nombre de usuario>';"
```

## Pasar de `users` a `usuarios`

Si tu base de datos local se creó antes del cambio, todavía tiene la tabla `users` de Laravel, y
`php artisan migrate` no crea `usuarios`, porque da la migración por ejecutada. Con la base de
datos en marcha:

```bash
docker exec databases psql -U test-user -d app-datahase -c "DROP TABLE users;"
cd shared-binder
php artisan migrate:refresh
```

`migrate:refresh` deshace todas las migraciones y las vuelve a aplicar:

- **Se borran y se vuelven a crear** las tablas de Laravel: sesiones, caché, colas y cuentas.
  Se cierran las sesiones y se pierden las cuentas de prueba.
- **El catálogo se queda como está**: la migración del ETL no borra nada al deshacerse, y
  `esquema.sql` no cambia las tablas que ya existen. No hace falta volver a lanzar el ETL.

`users` se borra a mano porque la migración ya solo conoce `usuarios`. La base de datos
`testing` no necesita nada: los tests la vacían entera antes de empezar.
