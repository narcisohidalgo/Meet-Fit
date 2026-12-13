# PROGRESS.md · Meet&Fit

## Cierre documental de la fase 0

- **Entorno activo.** `Meet-Fit-Clean`, rama local `feature/modernization` creada desde el commit saneado `f03e13f4cfa6ea7eb48fb0588b7b2c31868e5430`. `main` y `origin/main` apuntan a ese commit y `main` sigue a `origin/main`.
- **Publicación verificada en 0.7.4.** GitHub anunciaba únicamente `main` en ese commit. Los seis commits publicados coincidían con el clon limpio.
- **Documentación.** `AGENTS.md`, `ROADMAP.md` y `PROGRESS.md` fueron revisados y aprobados. El commit local de estos tres documentos consolida el cierre documental de la fase 0.
- **Tecnología.** El stack efectivo sigue siendo Laravel 10 y PHP `^8.1` con Blade, Bootstrap 5, Sass y Vite 4. PHP 8.5 y Laravel 13 son objetivos previstos sujetos a compatibilidad. [ROADMAP.md](ROADMAP.md) registra el resto de la orientación tecnológica y las 22 fases oficiales.

## Evidencias de fases completadas

| Fase | Evidencia |
| --- | --- |
| Comprobación inicial | Se registraron el estado de Git, las herramientas locales y las versiones declaradas en los manifiestos. |
| 0.7.1 | En el original se preparó únicamente la eliminación de `.env`. Se verificaron `.gitignore`, `.env.example`, los archivos de bloqueo y el correo de desarrollo mediante `log`. |
| 0.7.2 | El inventario inicial encontró cinco commits, uno que introdujo `.env`, tres que lo contienen y un único blob histórico. Una referencia auxiliar del original también conservaba ese objeto. |
| 0.7.3.1 | Python 3.14.10, pip 26.2.2, git-filter-repo 2.47.0 y Gitleaks 8.30.1 verificados fuera del proyecto. Git 2.53.0.windows.2 ya estaba disponible. |
| 0.7.3.2 | Un aviso histórico y uno en el árbol de trabajo, ambos en la misma tabla MIME de Symfony. La revisión de la entrada confirmó un falso positivo. Se comprobó individualmente el alcance de los cinco commits. |
| 0.7.3.3 | Se creó `Meet-Fit-Sanitize.git` como espejo bare e independiente. `git fsck --full` devolvió `0`. Los SHA-256 de `.gitignore` y `.env.example` coincidieron con los de `Meet-Fit-Sanitize-Inputs`. |
| 0.7.3.4.1 | Una ejecución de git-filter-repo con código `0`. Cinco commits conservados y tres reescritos. Ruta y blob de `.env` ausentes del espejo y árboles legítimos verificados por metadatos. |
| 0.7.3.4.2 | `git fsck --full` dio `0` y los cinco inventarios coincidieron con sus huellas previas. Gitleaks reprodujo solo el falso positivo de Symfony en el historial y devolvió `0` en ambos archivos preservados. |
| 0.7.3.4.3 | Se creó `Meet-Fit-Clean` con `git clone --no-local`. El commit de seguridad incorporó únicamente los dos archivos preservados, con SHA-256 idénticos tras la normalización. Se verificaron seis commits, `git fsck --full` con código `0` y la ausencia histórica de `.env`. |
| 0.7.3.5 | El push autorizado con lease explícito terminó con `0`. GitHub anunció la nueva punta de `main` y su `HEAD` simbólico. |
| 0.7.4 | Coincidencia íntegra de los historiales anunciados con el clon limpio y exclusiones de entorno confirmadas. Se prepararon el plan de relevo del entorno y los datos para una posible solicitud a GitHub Support. |
| 0.7.5 | Se configuró el `origin` oficial, se sincronizó `origin/main` y se creó la rama local `feature/modernization` desde `main`. |
| 0.7.6 | Se creó [AGENTS.md](AGENTS.md) como único archivo nuevo y se confirmó `main` → `origin/main`. |
| 0.7.7 | Se incorporaron el roadmap oficial de las fases 0 a 21 y este registro de evidencias. En el cierre se revisaron y aprobaron los tres documentos, con ajustes de seguimiento, pruebas y herramientas de desarrollo. |

## Fase 1 · Limpieza y preparación del proyecto

- **1.1 Retirada de dependencias versionadas.** `git rm -r --cached` retiró del índice 7.772 archivos de `vendor/` y 1.101 de `node_modules/`. Los 8.873 archivos físicos se conservaron y ambas carpetas siguen excluidas por `.gitignore`. `composer.json`, `composer.lock`, `package.json` y `package-lock.json` conservaron su contenido y sus entradas en Git. La consolidación local de la subfase reúne únicamente las bajas de estas dos carpetas y esta actualización de `PROGRESS.md`.

- **1.2 Limpieza de archivos innecesarios.** Retirados los 12 archivos autorizados, entre copias estáticas, plantillas sin referencias activas, imágenes redundantes, archivos vacíos y la prueba unitaria de ejemplo. La revisión estática conservó las vistas y recursos activos. La suite Feature de PHPUnit pasó con una prueba y una aserción para `GET /`. El kernel de Laravel devolvió `200` para `GET /index` y `302` para `GET /home` como invitado. La verificación de Git se limita a estas bajas y este registro.

## Decisiones adoptadas y pendientes

- El saneamiento se aisló en un espejo y la publicación afectó exclusivamente a `main`. El desarrollo continúa en el clon limpio. Los repositorios antiguos y las copias preservadas conservan su función de respaldo o evidencia.
- La revocación o rotación de las credenciales antiguas sigue sin confirmarse. El inventario público cubre las referencias anunciadas. Pueden persistir copias antiguas, forks, cachés o referencias internas. Los datos para GitHub Support están preparados para evaluar una solicitud si procede.
- **Pendiente para la fase 1.5.** Validar la instalación y el arranque reproducibles desde un checkout limpio, la compilación de Vite y la suite completa de PHPUnit. Revisar la declaración de `tests/Unit` en `phpunit.xml`, ya que esa carpeta perdió su único archivo versionado. Comprobar la carga de imágenes y del favicon en el navegador con el servidor configurado.

## Siguiente paso

Revisar el diff de la subfase 1.2. Su commit y el inicio de la siguiente subfase requieren una autorización posterior.
