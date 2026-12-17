# AGENTS.md · Meet&Fit

## Objetivo y tecnologías

Meet&Fit organiza actividades deportivas. Prioriza una experiencia fiable, un código mantenible y una instalación reproducible para un proyecto de portfolio.

- **Actual.** PHP (`^8.5`), Laravel 13 y Eloquent. Vistas Blade con Bootstrap 5.3, Sass, jQuery y Leaflet, compiladas con Vite 8. Composer y npm gestionan las dependencias. Las herramientas de desarrollo incluyen PHPUnit 12, Laravel Pint y Mailpit para el correo local en Docker.
- **Planificado.** Modernizar el stack y el flujo de desarrollo por fases aprobadas. Las versiones objetivo y las migraciones pertenecen a `ROADMAP.md` cuando exista.

## Arquitectura y calidad

- Sigue la estructura MVC de Laravel. Declara las rutas en `routes/`, mantén los controladores centrados en HTTP y usa los modelos Eloquent para persistencia y relaciones. Extrae lógica cuando reduzca duplicación o complejidad real.
- Reutiliza el código, los nombres del dominio y las convenciones del repositorio. Mantén las vistas centradas en presentación y valida y autoriza las operaciones del servidor antes de persistir datos. Conserva los contratos existentes salvo que la fase apruebe un cambio.
- Mantén `composer.lock` y `package-lock.json`. Actualiza dependencias o retira artefactos versionados únicamente en la fase correspondiente.

## Seguridad y autorizaciones

- Trabaja en `Meet-Fit-Metadata-Clean` para preparar el historial saneado. Mantén aislados el repositorio original, el respaldo, el espejo de saneamiento y el clon anterior. Las copias preservadas sirven como insumos verificados. Evita trasladar `.git`, fusionar ramas antiguas o reutilizar su configuración de entorno.
- Guarda los secretos fuera de Git. Usa valores ficticios en `.env.example` y conserva las reglas de exclusión de `.env` y sus variantes. Evita exponer credenciales en diffs, registros o informes. Crea el entorno local a partir de la plantilla con credenciales vigentes. Usa Mailpit para el correo en Docker de desarrollo y log como valor predeterminado fuera de Docker. En las pruebas de correo utiliza cuentas ficticias y evita servicios externos.
- Solicita autorización explícita antes de crear commits, hacer push, cambiar remotos, reescribir historial, eliminar datos o actuar sobre repositorios históricos o sistemas compartidos. Verifica el destino y limita la acción al alcance aprobado.

## Fases, pruebas y aceptación

- Confirma el objetivo, los archivos previstos y los criterios de aceptación de la fase activa. Aplica cambios acotados, revisa el diff y verifica el resultado antes de cerrar la fase.
- Ejecuta las comprobaciones pertinentes al cambio. Usa `php artisan test` para cambios de PHP y `npm run build` si afecta a los recursos frontend. Añade pruebas cuando cubran un comportamiento nuevo o una regresión. Usa entornos y datos de prueba aislados.
- Presenta informes formales únicamente al cerrar cada fase principal. En las subfases, comunica el resultado y las incidencias relevantes. Si una comprobación queda bloqueada, indica cuál y por qué.

## Continuidad y eficiencia

- Al iniciar cada fase, consulta obligatoriamente `ROADMAP.md` para su alcance y `PROGRESS.md` para el estado y las evidencias. Actualiza `PROGRESS.md` al finalizar cada fase principal. Durante una subfase, actualízalo solo ante incidencias críticas o interrupciones que requieran conservar el contexto. Mantén este archivo centrado en reglas permanentes.
- Aprovecha el contexto y las evidencias vigentes. Limita el contexto, las instrucciones, las consultas y las salidas a lo necesario. Prefiere comandos sencillos y agrupa operaciones relacionadas cuando sea seguro. Repite una verificación válida solo con justificación técnica. Mantén la seguridad, la calidad y la cobertura de pruebas.
