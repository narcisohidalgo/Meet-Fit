# PROGRESS.md · Meet&Fit

## Cierre documental de la fase 0

- **Base de la fase 0.** El historial saneado tiene como punta local de `main` el commit `6b22e4afb67f242c9972669d0c15e8cd8808b3bc`. La rama `feature/modernization` conserva esa base como antecesora.
- **Publicación verificada en 0.7.4.** Los seis commits publicados coincidían con el clon limpio de entonces. El saneamiento posterior de metadatos se publicó y verificó sobre las dos ramas anunciadas.
- **Documentación.** `AGENTS.md`, `ROADMAP.md` y `PROGRESS.md` fueron revisados y aprobados. El commit local de estos tres documentos consolida el cierre documental de la fase 0.
- **Tecnología de partida.** Laravel 10 y PHP ^8.1 con Blade, Bootstrap 5, Sass y Vite 4. La fase 2 registra la actualización del backend.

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

- **1.3 Entorno de desarrollo.** Se prepararon `compose.yaml` y el Dockerfile con PHP 8.2.36, Composer 2.11.4, Node.js 24.24.0 y MySQL 8.4 LTS. Los servicios usan volúmenes separados, exponen la aplicación solo en loopback y mantienen el correo en `log`.

- **1.4 Instalación reproducible.** Se construyó la imagen PHP, se creó la configuración local excluida por Git y se ejecutaron `composer install` y `npm ci` en volúmenes Linux. Se verificaron los requisitos de plataforma y la conexión a MySQL. Los manifiestos y archivos de bloqueo conservaron su contenido.

- **1.5 Arranque y pruebas.** Un checkout temporal recién clonado reprodujo la instalación con los archivos de bloqueo, ejecutó las 12 migraciones en una base MySQL exclusiva de prueba y compiló Vite. `/` y `/index` respondieron `200` y `/home` redirigió al invitado con `302`. Se verificaron los cuatro recursos del manifiesto de Vite y Chrome sin interfaz cargó las imágenes, el CSS y el favicon. La suite completa de PHPUnit pasó con una prueba y una aserción tras retirar de `phpunit.xml` la referencia al directorio vacío `tests/Unit`.

## Fase 2 · Actualización de PHP y Laravel

- **Estrategia.** Composer descartó todas las versiones disponibles de Laravel 11 por avisos de seguridad. Se aplicaron los cambios pertinentes de su guía y se verificó Laravel 12.77.0 con PHP 8.3.37 y después con PHP 8.5.13. En PHP 8.5 se identificó y corrigió el uso de una constante obsoleta de PDO.
- **Resultado.** PHP 8.5.13 en Docker, Laravel 13.46.0, Sanctum 4.5.0, Tinker 3.2.0 y PHPUnit 12.5.48. Se mantuvieron Laravel UI y la estructura MVC existente. Se actualizaron la protección CSRF, la configuración de Sanctum y el esquema de PHPUnit.
- **Validación.** Instalación de Composer desde el archivo de bloqueo en un volumen vacío, requisitos de plataforma correctos y auditoría sin avisos publicados para los paquetes bloqueados. Las 12 migraciones se ejecutaron en MySQL 8.4 de prueba. Vite compiló con el bloqueo npm existente. La suite pasó con 5 pruebas y 16 aserciones, incluido acceso web con CSRF, autenticación de la API con Sanctum y renderizado del correo. Las pruebas que migran usan SQLite en memoria y el entorno de desarrollo mantiene el correo en log.

## Fase 3 · Modernización del frontend

- **Dependencias.** Vite 8.4.2, laravel-vite-plugin 3.2.1, Bootstrap 5.3.9, Sass 1.109.0, Axios 1.22.0, Popper 2.11.8 y jQuery 4.1.0, con versiones resueltas en package-lock.json. Bootstrap y jQuery se sirven con Vite. Se mantuvieron Blade, el orden de los estilos y las variables de tema, con los módulos Sass propios actualizados.
- **Validación.** En Docker con Node.js 24.24.0, npm ci, la compilación de producción y las entradas del servidor de desarrollo incluido el cliente HMR funcionaron correctamente. npm audit informó de cero vulnerabilidades. PHPUnit pasó con 5 pruebas y 16 aserciones. Chrome verificó a 390 × 844 y 1440 × 900 la portada, el formulario con selectores encadenados, el modal de participantes y la pantalla de acceso. También se comprobó el menú móvil y el inicio de sesión.
- **Pendiente técnico.** Bootstrap 5.3 aún emite avisos de obsolescencia de Sass dentro de sus propios módulos. La compilación termina correctamente con la versión bloqueada.

## Fase 4 · Modernización de la base de datos

- **Esquema.** Se añadió una fecha tipada e indexada para el filtro de actividades. Se conservan el texto original de fechas y horas, los identificadores, las tablas históricas y las claves foráneas. Las fechas históricas sin equivalencia válida conservan el texto y tienen fecha derivada nula. Se añadieron restricciones únicas para correos, inscripciones y pares de actividad y lugar.
- **Migraciones y recuperación.** En MySQL 8.4.13 aislado se ensayaron la instalación vacía con datos de demostración, la actualización de las 12 tablas históricas con datos ficticios, la reversión de la fase, la reaplicación y la restauración de un respaldo en otra base. Coincidieron los recuentos y las huellas de los valores originales. Se comprobó que la migración se detiene antes de crear índices si existen duplicados históricos y que MySQL rechaza nuevas filas duplicadas y huérfanas en las relaciones probadas.
- **Aplicación.** Se corrigieron las relaciones de Eloquent implicadas. El filtro reconoce los dos formatos de fecha históricos y repetir una inscripción conserva un único registro y un único correo. PHPUnit pasó con 8 pruebas y 35 aserciones. El procedimiento de migración, respaldo y recuperación está en [database/README.md](database/README.md). La validación usó únicamente bases aisladas.

## Fase 5 · Refactorización de la arquitectura backend

- **Responsabilidades.** Una consulta Eloquent sirve el listado y el filtro, carga las relaciones de la vista en bloque y calcula la inscripción del usuario en la propia consulta. El controlador de participantes comparte los datos de HTML y JSON. La acción de inscripción conserva la escritura idempotente y envía el correo una vez. Los formularios de alta y perfil validan la entrada antes de persistirla.
- **Contratos.** Se conservaron las URI, los verbos y los nombres de las rutas funcionales, las vistas y la estructura JSON. Se retiraron las declaraciones de /sucio y /api/allactivities, cuyos métodos no existían. Los flujos personales pasan por la sesión existente y la eliminación se limita a las actividades del propietario. El filtro muestra el mismo estado de inscripción que el listado.
- **Validación.** En MySQL aislado, la consulta del catálogo realizó cinco consultas para una y para ocho actividades, verificó la respuesta HTML y JSON y registró un único correo al repetir la inscripción. Se verificaron la caché y el inventario de rutas. PHPUnit pasó con 13 pruebas y 71 aserciones. Pint pasó en los 11 archivos PHP modificados. Los métodos heredados de escritura conservan sus verbos para mantener los contratos de la interfaz actual.

## Fase 6 · Autenticación, autorización y seguridad

- **Escrituras y datos personales.** Las altas e inscripciones usan POST, las bajas usan DELETE y las tres operaciones pasan por la protección CSRF. Solo el propietario elimina una actividad. La lista de participantes en HTML y JSON requiere ser organizador o participante. Los nombres se renderizan como texto y se retiraron las rutas de diagnóstico.
- **Cuentas, sesiones y API.** Se añadió una política de contraseñas nuevas con 12 caracteres de mínimo y 72 bytes de máximo, límites por operación y recuperación con respuesta indistinta. El cambio o restablecimiento invalida las sesiones anteriores, rota el token de recuerdo y revoca los tokens de API. Sanctum exige un token Bearer vigente y aplica un máximo de 30 días. Se habilitaron encabezados defensivos, cookies seguras por defecto en producción y se cerró CORS.
- **Correo y datos de desarrollo.** La recuperación en producción requiere un transporte distinto de log o array. El correo local sigue en log y los seeders de demostración se limitan a desarrollo o pruebas, con contraseñas aleatorias para las cuentas generadas. La matriz de acceso y la configuración quedan en [docs/seguridad.md](docs/seguridad.md).
- **Validación.** En Docker, 24 pruebas con 155 aserciones y Pint correcto en los 28 archivos PHP revisados. Chrome verificó con MySQL aislado el catálogo de invitado, el modal con nombres literales y los formularios de alta y baja. Vite compiló desde el bloqueo npm. Las auditorías de Composer y npm no devolvieron avisos para los paquetes bloqueados.

## Fase 7 · Gestión de perfiles de usuario

- **Flujo.** El perfil privado muestra el correo de la cuenta en modo de solo lectura y permite editar el nombre y los apellidos opcionales. Se separó el formulario de datos del cambio de contraseña, conservando el endpoint y la confirmación con la contraseña actual.
- **Validación y titularidad.** Los nombres respetan el límite del esquema y los apellidos se pueden borrar. La sesión identifica a la persona titular. Las solicitudes que intentan indicar otra cuenta o modificar el correo, el tipo de usuario o el estado de verificación se rechazan. El perfil se sirve con caché privada y sin almacenamiento.
- **Evidencias.** Pasaron 28 pruebas y 193 aserciones, incluido el acceso de la persona titular, el rechazo a invitados, datos inválidos y campos de identidad, y la preservación de datos al cambiar solo la contraseña. Pint pasó en el PHP modificado. Vite compiló y Chrome completó ambos formularios en móvil y escritorio con MySQL aislado.

## Fase 8 · Gestión de actividades deportivas

- **Flujo.** Alta y edición comparten un formulario. El organizador puede abrir y guardar la edición desde Mis Actividades. El catálogo y la baja conservan sus rutas. Editar conserva la titularidad, el identificador y las inscripciones existentes.
- **Validación.** Las escrituras requieren una fecha de calendario válida, una hora y referencias existentes. Provincia y municipio se seleccionan en el formulario y se comprueba su coherencia con el lugar cuando se envían. Se conservan los dos formatos históricos de fecha admitidos por el servidor.
- **Evidencias.** Pasaron 31 pruebas y 218 aserciones, incluido el rechazo de edición para invitados y otras cuentas, la validación del horario y la ubicación, y la preservación de inscripciones. Pint y la compilación Vite pasaron. Chrome verificó los selectores de ubicación, la creación y la edición con MySQL aislado.

## Fase 9 · Participantes, aforo y listas de espera

- **Flujo.** Las actividades nuevas tienen un aforo inicial de 20 plazas si no se indica otro. Las anteriores conservan sus inscripciones confirmadas y su aforo sin límite. La persona inscrita puede cancelar su plaza o su espera. El organizador puede revisar estados, retirar inscripciones y ajustar el aforo. Se rechazan reducciones por debajo del número de plazas confirmadas.
- **Integridad.** Inscribir, retirar, promocionar y ajustar el aforo se serializan sobre la fila de la actividad en MySQL. La espera se promociona por orden de alta y cada persona solo puede tener una inscripción por actividad. La confirmación por correo se emite tras confirmar la transacción. La matriz de permisos y la operación de la base están documentadas.
- **Evidencias.** Pasaron 36 pruebas y 295 aserciones, incluidas las carreras MySQL por la última plaza, entre alta y baja y entre alta y reducción. La migración preservó una inscripción histórica y la reversión se bloqueó al detectar una cola pendiente. Pasaron Pint, Vite y la caché de rutas. Chrome verificó la entrada en espera, la baja por el organizador y la promoción visible.

## Fase 10 · Geolocalización y mapas

- **Mapa.** Leaflet 1.9.4 se carga mediante Vite y muestra lugares distintos con coordenadas válidas del catálogo que se está consultando. El listado sigue disponible para lugares sin coordenadas utilizables. Se corrigió el orden latitud y longitud en los datos de demostración que genera la factoría.
- **Privacidad y proveedor.** Las teselas estándar de OpenStreetMap se solicitan por HTTPS al pulsar Cargar mapa, con atribución visible, Referer de origen y caché del navegador. La ubicación se pide solo para calcular localmente el lugar más cercano, sin guardar o enviar las coordenadas del dispositivo ni mover la vista del mapa. La configuración admite otro proveedor. [Política y validación del mapa](docs/mapa.md).
- **Evidencias.** Pasaron 38 pruebas y 303 aserciones, Pint y la compilación Vite. La auditoría npm no encontró vulnerabilidades. En Chrome se verificaron móvil y escritorio, permisos de ubicación concedido, denegado e indisponible, atribución, Referer y ausencia de peticiones cartográficas previas al consentimiento. Las teselas se interceptaron durante el ensayo.

## Fase 11 · Buscador y filtros avanzados

- **Catálogo.** Búsqueda por texto literal en deporte, lugar, municipio y provincia, combinable con el deporte, la provincia, el día, un intervalo de fechas y las plazas libres. Los filtros viajan en la URL y se conservan al navegar. Cada página muestra hasta 20 actividades en orden de alta y el mapa muestra sus lugares. La ruta anterior de filtros sigue operativa.
- **Consultas.** Los filtros se aplican en SQL antes de paginar. La carga anticipada evita consultas por fila y la paginación prescinde del recuento global. La disponibilidad contempla el aforo ilimitado y cuenta solo las inscripciones confirmadas. El plan de MySQL usó los índices existentes para relacionar lugares y consultar inscripciones. No se modificaron el esquema ni las dependencias.
- **Evidencias.** Pasaron 42 pruebas y 345 aserciones, Pint, Vite y la caché de rutas. Con MySQL aislado se comprobaron dos páginas y una página vacía, la búsqueda sin acentos y el aforo. Chrome validó el formulario, el cambio de página y el estado vacío en móvil y escritorio.

## Fase 12 · Notificaciones y correo electrónico

- **Avisos.** El participante recibe un correo en español, en HTML y texto, cuando consigue una plaza, entra en espera, recibe una plaza tras la espera o el organizador retira su inscripción. El envío se intenta después de confirmar la transacción y una petición repetida no duplica el aviso. La recuperación conserva el enlace de un solo uso y la misma respuesta pública si la dirección no existe o falla el transporte.
- **Desarrollo.** Docker usa Mailpit 1.35.1 con SMTP interno y buzón temporal en 127.0.0.1:8025. No hay reenvío ni credenciales de un proveedor. El servidor de Laravel conserva las variables de Compose al arrancar con un archivo local. Fuera de Docker se conserva log como valor de la plantilla.
- **Evidencias.** Pasaron 45 pruebas y 378 aserciones, Pint, la validación de Compose y la compilación Vite. Con cuentas ficticias, la prueba SMTP comprobó cinco tipos de correo, destinatarios, ausencia de duplicados y un token de recuperación válido. Una prueba HTTP del contenedor verificó el envío a Mailpit desde el formulario de recuperación y la interfaz accesible solo por loopback. La operación queda descrita en [README.md](README.md).

## Fase 13 · Panel de administración

- **Panel y acceso.** Las cuentas con permiso administrativo explícito pueden consultar actividades, cuentas e historial en listados paginados. El permiso parte de denegado y es independiente del campo histórico tipo. La consulta de cuentas omite correos. La moderación exige sesión web, CSRF, contraseña actual, un motivo válido y límite por cuenta.
- **Moderación.** Ocultar retira del catálogo y del mapa y pausa altas y promociones. Se mantienen las inscripciones y se permiten bajas. Restaurar reanuda la cola según el aforo. El cambio y su auditoría son atómicos. Las operaciones repetidas con el mismo estado no duplican el historial. El aprovisionamiento queda descrito en [Seguridad](docs/seguridad.md#panel-de-administración).
- **Evidencias.** Pasaron 52 pruebas y 506 aserciones, Pint, Vite y la caché de rutas. En MySQL aislado la migración conservó cuentas, actividades e inscripciones previas sin conceder permisos por el rol antiguo. También pasó la carrera entre moderación e inscripción. Chrome verificó el flujo de moderación en móvil y escritorio con una cuenta ficticia. No se concedieron permisos fuera de la prueba.

## Fase 14 · Diseño y experiencia de usuario

- **Interfaz.** La portada deportiva incorpora una fotografía original generada para Meet&Fit. La navegación, la tipografía, los controles y los estados visuales se comparten entre el catálogo, las actividades propias, las inscripciones, el perfil, la autenticación y el panel administrativo. El catálogo y las listas personales usan tarjetas adaptables.
- **Accesibilidad.** Documento en español, enlace de salto al contenido, foco visible, formularios etiquetados, mensajes de carga y error y devolución del foco al cerrar el diálogo de participantes. Las tablas de administración conservan su estructura y el desplazamiento se limita a su contenedor en móvil. El mapa mantiene el consentimiento y la ubicación local.
- **Evidencias.** Pasaron 52 pruebas y 506 aserciones y se compiló Vite. Chrome verificó el reflujo a 320 píxeles y la vista de escritorio a 1.440 píxeles, navegación por teclado, estados sin resultados, carga de ubicaciones y activación del mapa con teselas simuladas. Axe-core no detectó incidencias automáticas en las 16 vistas y estados comprobados. La portada definitiva, con una fotografía luminosa de deporte en grupo, pasó la inspección visual y axe-core a 320, 390, 1024 y 1440 píxeles. También se verificó el enlace al catálogo. Bootstrap todavía emite avisos de deprecación de Sass.

## Fase 15 · API REST y documentación OpenAPI

- **Contrato.** La API v1 publica diez operaciones para actividades, deportes, lugares, perfil e inscripciones. Reutiliza los filtros, la validación de horarios y ubicación, la titularidad, el aforo y la lista de espera del sitio web. Se conserva la API anterior en /api/user. El contrato y el uso de tokens quedan descritos en [docs/api.md](docs/api.md).
- **Seguridad.** Las operaciones privadas requieren Bearer de Sanctum y permisos por operación. Se limita la respuesta a campos explícitos. Las actividades ocultas quedan fuera del catálogo. La API devuelve errores JSON y mantiene el límite de solicitudes. Swagger UI se sirve localmente con la validación remota desactivada y autorización que se borra al recargar.
- **Evidencias.** Pasaron 58 pruebas y 723 aserciones, Pint, la caché de rutas y la compilación Vite. Opis verifica las respuestas reales contra el contrato y Redocly validó OpenAPI sin avisos con las reglas mínimas. Chrome ejecutó una petición autenticada desde Swagger UI con una cuenta ficticia y comprobó que la autorización no persiste. Composer y npm no notificaron vulnerabilidades.

## Fase 16 · Pruebas automatizadas

- **Cobertura.** La suite anterior cubría el 93,36 % de las líneas PHP de app/. Las nuevas pruebas validan límites de fechas y coordenadas, la reserva ante un fallo SMTP, la reversión de promociones en MySQL y el aislamiento de las respuestas privadas de la API. Las pruebas funcionales mantienen la verificación CSRF activa bajo PHPUnit.
- **Navegador.** Playwright automatiza la publicación y el paso de espera a plaza confirmada con tres cuentas, la recuperación mediante Mailpit y el consentimiento separado para mapa y ubicación en móvil. La ubicación se simula y las teselas se interceptan durante esa prueba.
- **Evidencias.** Pasaron 79 pruebas PHPUnit con 766 aserciones y tres recorridos Chromium. PCOV midió un 94,68 % de cobertura de líneas en app/. Pint, la compilación Vite y la auditoría npm pasaron. La ejecución se repitió con una base MySQL recién creada, buzón temporal y puertos privados. Los comandos se recogen en la [guía de pruebas](docs/pruebas.md).

## Fase 17 · Docker y contenerización

- **Instalación.** Compose construye la imagen de Laravel y los activos de Vite desde los bloqueos versionados. Un servicio de inicio genera las credenciales en volúmenes del proyecto. La aplicación aplica las migraciones, arranca sin privilegios de root y carga tres ejemplos solo cuando la base está vacía. La demostración se puede desactivar.
- **Aislamiento y persistencia.** Solo se publican la web y la interfaz de Mailpit en loopback. MySQL usa una red interna y la aplicación carece de acceso a la credencial de administración. La base, las sesiones y las claves persisten al recrear contenedores. El buzón es temporal. El inicializador se detiene si faltan credenciales de una base inicializada.
- **Evidencias.** Arrancaron dos proyectos limpios aislados, uno con ejemplos y otro sin ellos. Se comprobaron el catálogo, la API, Swagger UI, el registro, la reserva y el correo capturado por Mailpit. Tras recrear servicios persistieron las claves, la sesión y la reserva, con los mismos ejemplos. Pasaron 79 pruebas PHPUnit, 766 aserciones, tres recorridos E2E y Pint. El procedimiento está en la [guía de Docker](docs/docker.md).

## Fase 18 · GitHub Actions, CI/CD y calidad del código

- **Automatización.** Un workflow reutiliza Compose para instalar desde los archivos de bloqueo, compilar Vite y ejecutar PHPUnit y Chromium. Comprueba el manifiesto PHP, el estilo con Pint, OpenAPI con Redocly, avisos de Composer y npm y posibles secretos con Gitleaks. La acción de checkout y las imágenes de análisis están fijadas por SHA o digest.
- **Alcance.** Los cambios solo documentales en pull requests mantienen actionlint y el control de secretos. Las ejecuciones nuevas cancelan las anteriores de la misma referencia. CI requiere lectura del repositorio y usa MySQL temporal y Mailpit. No requiere secretos de GitHub ni programa ejecuciones o despliegues.
- **Evidencias locales.** En un checkout aislado pasaron la instalación, Vite, 79 pruebas PHPUnit con 766 aserciones, tres recorridos Chromium, actionlint, Pint en el alcance configurado, OpenAPI y las auditorías de dependencias. Se verificaron los alcances de push y pull request y el escaneo de los 20 commits desde el saneamiento. La excepción local de Gitleaks se limita a la clave ficticia del Compose de pruebas. Vite conserva los avisos previos de Sass. Los 28 archivos con diferencias de estilo previas quedan fuera de la comprobación incremental hasta que se modifiquen.
- **Evidencias en GitHub Actions.** La primera integración continua finalizó correctamente para el contenido que corresponde al commit saneado `83f6d4d1547ee27d140a2c91a75ba2b5ad0a0360` de `feature/modernization`. Pasaron la instalación, Vite, actionlint, el control de secretos, Pint, la validación de OpenAPI, 79 pruebas PHPUnit con 766 aserciones y tres recorridos Chromium. Las auditorías de Composer y npm no detectaron vulnerabilidades.

## Fase 19 · Auditoría final del proyecto

- **Correcciones.** Permiso de lectura del perfil en la API histórica, paginación de las listas personales y renderizado de formularios con datos rechazados. Se retiraron del índice cinco artefactos antiguos de Vite y se corrigió el inventario tecnológico.
- **Evidencias.** Instalación Docker desde clon limpio con 16 migraciones y tres ejemplos. Pasaron 81 pruebas PHPUnit con 787 aserciones, tres recorridos E2E y las comprobaciones de teclado a 320 píxeles. [Informe de auditoría y seguimiento](docs/auditoria-final.md).

## Fase 20 · Documentación y preparación del portfolio

- El README reúne las funcionalidades, la arquitectura, las decisiones verificables, el arranque en Docker, la API y las pruebas. La ficha técnica incluye texto para el CV, un recorrido de demostración y preguntas de entrevista. [Material técnico](docs/portfolio-tecnico.md)
- Las cuatro capturas proceden de Chromium sobre un clon limpio de la fase 19 con Docker y datos ficticios. Se comprobaron la portada, el catálogo a 390 píxeles, Swagger UI y una inscripción confirmada desde la interfaz.
- Se reutilizó la ejecución de GitHub Actions de la fase 19 con 81 pruebas PHPUnit y tres recorridos E2E.

- La primera ejecución de GitHub Actions de la fase 20 se detuvo por 28 avisos de Composer en siete paquetes. El bloqueo corregido usa Guzzle 7.19.1, los seis componentes afectados de Symfony 8.2.2 y PSR-7 2.13.8, requerido por Guzzle.
- En Docker con PHP 8.5.13 y Laravel 13.46.0 pasaron las auditorías Composer y npm sin avisos, 81 pruebas PHPUnit con 787 aserciones y tres recorridos Chromium. También se verificaron Compose, Vite, el manifiesto, la plataforma, Pint, actionlint, OpenAPI y el escaneo de secretos. La ejecución remota del bloqueo corregido pasó las auditorías y las suites. Los resultados corresponden al contenido de `39983f107cb796a78214eba2c324dc1c5417570f` antes del saneamiento de metadatos.

## Decisiones adoptadas y pendientes

- **Riesgo de credenciales cerrado.** El titular confirmó que cambió la contraseña de Google y la huella de esa cuenta coincidió con la del SMTP histórico. Google revoca las contraseñas de aplicación anteriores al cambiar la contraseña. Meet&Fit solo se ejecutó localmente en XAMPP y la revisión confirmó la retirada del entorno operativo. Docker genera credenciales propias y conserva Mailpit. [Evidencias y alcance](docs/auditoria-final.md).
- **Historial publicado y verificado.** El 17 de diciembre de 2026 se publicaron `main` en `6b22e4afb67f242c9972669d0c15e8cd8808b3bc` y `feature/modernization` en `99429c00b1ebc2b00f01c147456f430485b92483` mediante un push atómico con leases explícitos. Las dos ramas fueron las únicas referencias anunciadas y ninguno de los 10.705 objetos alcanzables contenía las direcciones privadas comprobadas. Se conservaron los árboles de aplicación, los nombres, las fechas y las relaciones de los commits saneados.
- **Validación posterior a la publicación.** La ejecución en `feature/modernization` pasó Gitleaks, OpenAPI, las auditorías de Composer y npm sin avisos, 81 pruebas PHPUnit con 787 aserciones y tres recorridos Chromium. [GitHub Actions](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908)
- **GitHub Support.** El inventario público revisado el 18 de diciembre mostró cero forks y cero pull requests visibles. La revisión se limitó a referencias y metadatos públicos. La revocación protege las credenciales y no hay constancia de una referencia residual pública. Queda documentado cuándo reevaluar una solicitud de retirada. [Evaluación de referencias residuales](docs/auditoria-final.md#evaluación-de-referencias-residuales)

## Fase 21 · Preparación de la presentación profesional

- Se reutilizaron las capturas con datos ficticios y los materiales de entrevista. La presentación y los guiones enlazan la ejecución del historial saneado y las evidencias del ensayo local en Chromium. [Presentación para recruiters](docs/portfolio/presentacion-recruiters.pptx) · [Guion de entrevista](docs/portfolio/entrevista.md) · [Demo local](docs/portfolio/demo.md) · [Borrador de LinkedIn](docs/portfolio/linkedin-borrador.md)

## Cierre definitivo del proyecto

- **Integración.** El PR #1 incorporó `feature/modernization` a `main` mediante el commit `7692606da0d3ff8d314ce1c61c31da0e8f89453a`. Se verificaron ambos padres y la coincidencia del árbol integrado con la rama revisada. [PR #1](https://github.com/narcisohidalgo/Meet-Fit/pull/1)
- **Validación en main.** GitHub Actions completó el escaneo de secretos, la compilación, la validación OpenAPI y las auditorías de Composer y npm sin avisos. Pasaron 81 pruebas PHPUnit con 787 aserciones y tres recorridos Chromium. [GitHub Actions](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/50237244068)
- **Netlify.** El titular confirmó que detuvo las compilaciones automáticas y configuró los registros como privados. Los fallos de despliegue anteriores correspondían a controles externos que GitHub no exigía para `main`. El entorno de demo documentado sigue siendo Docker local.
- **Alcance del cierre.** La comprobación de privacidad cubre el historial alcanzable desde las ramas saneadas. Cachés, referencias internas, copias privadas y clones de terceros quedan fuera de ese alcance. [Auditoría final](docs/auditoria-final.md#evaluación-de-referencias-residuales)

El cierre técnico y documental del proyecto queda registrado. La publicación en LinkedIn queda pendiente de autorización expresa.
