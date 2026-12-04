# Análisis de calidad con SonarQube Cloud

SonarQube Cloud busca bugs, vulnerabilidades, *code smells*, código duplicado y secretos
(contraseñas, tokens...) en el código del proyecto.

## Qué se analiza

| Fichero | Reglas |
| --- | --- |
| `shared-binder/`: la aplicación Laravel | PHP |
| `shared-binder/resources/js/`, `vite.config.ts` y `svelte.config.js` | TypeScript y JavaScript |
| `shared-binder/resources/css/` | CSS |
| Componentes `.svelte` | Solo HTML: SonarQube no admite Svelte, y el TypeScript de `<script>` no se analiza |
| `python-scripts/`: el ETL | Python |
| `backend.Dockerfile` | Docker |
| `docker-compose.yaml` | Solo secretos: SonarQube no tiene reglas para Docker Compose |

Los tests (`shared-binder/tests/` y `python-scripts/tests/`) se analizan como tests, con
reglas propias.

## Cuándo se ejecuta

El workflow `.github/workflows/sonarqube.yml` lo lanza en cada push a `main` y en cada pull
request que cambie alguno de esos ficheros o la configuración, que está en
`sonar-project.properties`.

El análisis no usa ningún token guardado en GitHub: se autentica con OIDC (*secretless
analysis*). El paso **SonarQube Cloud Auth** (`SonarSource/sonarqube-auth-action`) consigue
de SonarQube Cloud un token que solo vale para este proyecto y caduca a los 30 minutos. Ese
paso también da la organización y la clave del proyecto, y el análisis usa esos valores en
lugar de los de `sonar-project.properties`.

Los pull requests de Dependabot también se analizan: no reciben los secretos de Actions, pero
sí el token de OIDC. Los de forks fallan en el paso de autenticación con `No GitHub OIDC token
is available to this job`, porque GitHub no les da el permiso `id-token: write`. El cambio se
analiza al llegar a `main`.

## Qué no se analiza

- El SQL, como `python-scripts/esquema.sql`.
- El TypeScript dentro de los componentes Svelte. Para que se analice, tiene que estar en
  un fichero `.ts` aparte.
- La cobertura de tests: el análisis no ejecuta los tests.
- El código de terceros y el generado: `vendor/`, `node_modules/`, `storage/`,
  `bootstrap/cache/`, `bootstrap/ssr/`, `public/build/` y las rutas de Wayfinder
  (`resources/js/actions/`, `routes/` y `wayfinder/`).
- Las plantillas Blade, que son HTML con directivas y no PHP.

## Puesta en marcha

Se hace una sola vez, con el repositorio ya importado en SonarQube Cloud:

1. En el proyecto, en **Administration → Analysis Method**, desactiva **Automatic Analysis**.
   SonarQube Cloud no admite los dos métodos a la vez: si sigue activo, el análisis desde
   GitHub Actions falla.
2. En la organización, en **Administration → Organization settings → Analysis**, activa
   **Enable secretless analysis for GitHub Actions**. Solo puede hacerlo un administrador de
   la organización.

Si el paso **SonarQube Cloud Auth** falla con `Access denied`, el análisis sin secretos no
está activado en la organización, o se ha desactivado (paso 2). Si falla con `This repository
is not bound to a SonarQube Cloud project`, el repositorio no está vinculado al proyecto a
través de la integración con GitHub.
