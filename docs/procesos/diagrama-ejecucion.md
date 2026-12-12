# Diagrama de ejecución

Cómo se ejecuta Shared-Binder: qué procesos hay, en qué orden se ponen en marcha, qué hace el
ETL y qué pasa en cada petición web. Refleja el entorno de desarrollo, el único que existe hoy:
nginx (perfil `full`) y `backend.Dockerfile` todavía no sirven la aplicación. Los comandos están
en el [manual de arranque y parada](ejecucion-proyecto.md).

## Visión general

Hay tres procesos independientes que comparten la base de datos. El ETL y la migración
`setup-inicial-etl` aplican el mismo fichero, `python-scripts/esquema.sql`, que crea el
catálogo (`mtg_sets` y `mtg_cards`).

```mermaid
flowchart LR
    jugador(["Jugador"]) --> navegador["Navegador<br/>Svelte 5 + Inertia"]
    scryfall["API de Scryfall"]
    esquema[/"python-scripts/esquema.sql"/]

    subgraph compose["Docker Compose · perfil db"]
        bd[("PostgreSQL 19<br/>contenedor databases")]
    end

    subgraph web["Aplicación web · composer dev"]
        laravel["php artisan serve<br/>Laravel 13 · puerto 8000"]
        vite["Vite · puerto 5173<br/>JS, CSS y SSR"]
        cola["php artisan queue:listen<br/>hoy no hay trabajos en cola"]
    end

    subgraph etl["ETL · python main.py, bajo demanda"]
        main["main.py"]
    end

    navegador -->|"páginas y datos"| laravel
    navegador -->|"JS y CSS"| vite
    laravel -->|"SSR de la primera visita"| vite
    laravel -->|"cuentas, sesiones, caché y catálogo"| bd
    cola -->|"tabla jobs"| bd
    main -->|"sets, fichero bulk y búsquedas"| scryfall
    main -->|"mtg_sets y mtg_cards"| bd
    esquema -.->|"lo aplica al arrancar"| main
    esquema -.->|"php artisan migrate"| bd
```

## Puesta en marcha

La rama de la izquierda solo se recorre la primera vez o después de vaciar la base de datos.
El ETL no forma parte del arranque diario: se lanza cuando hay que cargar o actualizar cartas,
y termina solo.

```mermaid
flowchart TD
    arrancarBd["docker compose --profile db up -d"] --> listo{"¿pg_isready responde<br/>accepting connections?"}
    listo -->|no| espera["Esperar unos segundos"] --> listo
    listo -->|sí| primera{"¿Primera vez o<br/>base de datos vacía?"}

    primera -->|sí| env["cp .env.example .env<br/>y copiar DB_PASSWORD"]
    env --> setup
    subgraph setup["composer setup"]
        s1["composer install"] --> s2["php artisan key:generate"] --> s3["php artisan migrate --force"]
        s3 --> s4["npm install --ignore-scripts"] --> s5["npm run build<br/>Wayfinder genera las rutas en TypeScript"]
    end
    s3 -.- migraciones["Crea usuarios, sesiones, caché y colas,<br/>y aplica python-scripts/esquema.sql"]
    setup --> venv["venv y pip install -r requirements.txt"]
    venv --> cargaInicial["python main.py<br/>carga inicial, unos 400 MB"]
    cargaInicial --> dev

    primera -->|no| dev["composer dev<br/>serve, queue, pail y vite"]
    dev -.->|"cuando haya que cargar o actualizar cartas"| etlBajoDemanda["python main.py"]
```

## ETL

Sin argumentos, el ETL hace la carga inicial si `mtg_sets` está vacía y, si no, carga las
expansiones nuevas y re-sincroniza las recientes. La carga inicial va en una única transacción;
las demás, en una transacción por expansión, así que un error solo deshace la expansión en
curso. En la carga inicial, el fichero se lee y se valida dentro de la transacción, a la vez que
se envía con `COPY`; en la carga por expansión, las cartas se descargan y se validan antes de
abrir la transacción. Los detalles están en la [documentación de la ingesta](ingesta.md).

```mermaid
flowchart TD
    inicio(["python main.py"]) --> preparar["Lee los argumentos<br/>y abre el log diario en UTC"]
    preparar --> conectar["Conecta a PostgreSQL con las variables PG_*"]
    conectar --> aplicarEsquema["Aplica esquema.sql en una transacción"]
    aplicarEsquema --> compatible{"¿Las tablas tienen todas las columnas<br/>y mtg_finish todos los acabados?"}
    compatible -->|no| abortar["Error: esquema antiguo"]
    compatible -->|sí| modo{"¿Qué modo?"}

    modo -->|"--completa, o mtg_sets vacía"| setsOficiales["Lista los sets y se queda con los oficiales:<br/>en papel y ya publicados"]
    setsOficiales --> bulk["Descarga el fichero bulk all_cards,<br/>o reutiliza el de un intento fallido"]
    subgraph transaccionBulk["Una sola transacción"]
        lineas["Lee el fichero línea a línea"] --> validarBulk["Valida cada carta con Pydantic,<br/>descarta las no oficiales y comprueba los acabados"]
        validarBulk --> copiarBulk["Envía las válidas con COPY a tmp_cards<br/>mientras sigue leyendo"]
        copiarBulk --> fusionBulk["Upsert de mtg_sets y fusión en mtg_cards"]
    end
    bulk --> lineas
    fusionBulk --> borrar["Borra el fichero descargado"]
    borrar --> resumen

    modo -->|"--set CÓDIGO"| haySets{"¿mtg_sets tiene filas?"}
    haySets -->|no| abortar2["Error: falta la carga inicial"]
    haySets -->|sí| codigos["Consulta cada código en Scryfall.<br/>Si no existe o no es oficial, cuenta un error"]
    codigos --> expansion

    modo -->|"sin argumentos, mtg_sets con filas"| comparar["Lista los sets oficiales<br/>y los compara con mtg_sets"]
    comparar --> elegir["Elige los nuevos y los publicados<br/>en los últimos RESYNC_DAYS días"]
    elegir --> expansion

    expansion["Siguiente expansión:<br/>descarga sus cartas en todos los idiomas"] --> validarSet["Valida cada carta con Pydantic,<br/>descarta las no oficiales y comprueba los acabados"]
    validarSet --> guardarSet["Transacción de la expansión:<br/>COPY a tmp_cards, upsert de mtg_sets y fusión en mtg_cards"]
    guardarSet --> quedan{"¿Quedan expansiones?"}
    expansion -.->|"error de Scryfall,<br/>de red o de PostgreSQL"| deshacer["Deshace solo esa expansión<br/>y cuenta el error"]
    guardarSet -.->|error| deshacer
    deshacer --> quedan
    quedan -->|sí| expansion
    quedan -->|no| resumen

    resumen["Escribe el resumen en el log"] --> correcto{"¿Sin registros inválidos<br/>ni expansiones fallidas?"}
    correcto -->|sí| salida0(["Termina con código 0"])
    correcto -->|no| salida1(["Termina con código 1"])
    abortar --> salida1
    abortar2 --> salida1
```

Un error fuera de una expansión, como un fallo de red durante la carga inicial, también termina
con código 1 y sin guardar nada de la carga en curso.

## Petición web

El catálogo, `/cards`, es hoy la página principal. La primera visita llega como HTML completo;
después, Inertia pide solo los datos y Svelte cambia la página sin recargarla.

```mermaid
sequenceDiagram
    actor J as Jugador
    participant N as Navegador
    participant L as Laravel
    participant V as Vite
    participant BD as PostgreSQL

    J->>N: Abre /cards
    N->>L: GET /cards
    L->>BD: Sesión y usuario, tablas sessions y usuarios
    Note over L: HandleInertiaRequests comparte el nombre de la web y auth.user
    L->>BD: Cartas del idioma elegido con los filtros, 50 por página
    L->>BD: Lista de sets, que solo se envía una vez
    alt Vite en marcha
        L->>V: POST /__inertia_ssr con los datos de la página
        V-->>L: HTML de cards/Index
    else SSR no disponible
        Note over L: Envía la página sin HTML y la pinta el navegador
    end
    L-->>N: app.blade.php con el HTML y los datos de la página
    N->>V: app.ts, el CSS y el código de la página
    N->>N: Svelte hidrata la página

    J->>N: Cambia un filtro o de página
    N->>L: GET /cards con los filtros en la URL y la cabecera X-Inertia
    L->>BD: Cartas con los nuevos filtros
    L-->>N: JSON con los datos, sin la lista de sets
    N->>N: Svelte actualiza la página sin recargarla
```

## Cuentas

Fortify pone las rutas y la lógica, y las páginas son de Inertia. Recuperar la contraseña sigue
el mismo esquema que el registro; está en [Cuentas e inicio de sesión](autenticacion.md).

```mermaid
flowchart TD
    registro["POST /register"] --> limiteRegistro{"¿Menos de 10 envíos por minuto<br/>desde esa IP?"}
    limiteRegistro -->|no| aviso["Aviso en el campo del correo"]
    limiteRegistro -->|sí| crear["CreateNewUser valida los datos<br/>y crea la cuenta en usuarios"]
    crear --> correo["Envía el enlace de confirmación.<br/>En local se escribe en storage/logs/laravel.log"]
    crear --> pendiente["Sesión iniciada en /email/verify"]
    correo --> enlace{"¿Enlace sin alterar<br/>y de hace menos de 60 minutos?"}
    enlace -->|sí| catalogo["/cards"]
    enlace -->|no| pendiente

    login["POST /login"] --> limiteLogin{"¿Menos de 5 fallos por minuto<br/>para ese correo e IP?"}
    limiteLogin -->|no| aviso
    limiteLogin -->|"sí, y los datos son correctos"| catalogo
```
