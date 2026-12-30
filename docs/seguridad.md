# Seguridad de Meet&Fit

## Matriz de acceso

| Operación | Acceso |
| --- | --- |
| Portada, catálogo, filtros y catálogos de ubicación | Público. El filtro POST conserva la protección CSRF. |
| Formulario de alta, actividades propias e inscripciones del usuario | Sesión web. Las consultas personales se limitan a la cuenta actual. |
| Crear actividad e inscribirse | Sesión web, POST y protección CSRF. La inscripción es idempotente. |
| Editar o eliminar una actividad | Sesión web del propietario. Las escrituras usan PATCH o DELETE con protección CSRF. |
| Nombres de participantes confirmados en HTML y JSON | Organizador o participante confirmado. |
| Ver la lista de espera y retirar inscripciones de otras personas | Solo el organizador. La retirada usa DELETE y protección CSRF. |
| Consultar o cancelar la inscripción propia | Sesión web del titular. La cancelación usa DELETE y protección CSRF. |
| Consultar y modificar el perfil | Sesión de la cuenta actual. La modificación exige la contraseña actual y protección CSRF. |
| Consultar `/api/user` | Token Bearer de Sanctum vigente con permiso `perfil:leer`. La respuesta contiene solo los campos previstos de la cuenta del token. |
| Consultar el panel, las cuentas y el historial | Sesión web y permiso de administración concedido explícitamente. |
| Ocultar o restaurar una actividad | Sesión web con permiso administrativo, PATCH, CSRF, contraseña actual y límite de intentos. |

## Controles de cuenta

- Las contraseñas nuevas requieren al menos 12 caracteres y admiten hasta 72 bytes con bcrypt. El inicio de sesión sigue aceptando las contraseñas históricas válidas.
- El inicio de sesión, registro, recuperación, confirmación y escrituras autenticadas tienen límites separados. Las solicitudes de recuperación reciben el mismo mensaje para cualquier dirección válida y el enlace usa el dominio de `APP_URL`.
- Al cambiar o restablecer la contraseña se rota el token de recuerdo y se revocan los tokens de API. Laravel verifica la contraseña de las sesiones existentes en las siguientes peticiones. El cambio desde el perfil renueva la sesión actual. Los tokens de Sanctum caducan a los 30 días de su emisión.
- Los formularios de escritura requieren CSRF y los valores de participantes y catálogos se insertan como texto. Las respuestas incluyen controles de caché, encuadre, tipo de contenido y origen de formularios. CORS queda cerrado por defecto para navegadores de otros orígenes.

## Panel de administración

El panel en /admin muestra actividades, cuentas e historial. El listado de cuentas solo muestra identificador, nombre, acceso y fecha de alta. Las acciones de moderación requieren el permiso administrativo, protección CSRF, la contraseña actual y un motivo de la lista permitida. El límite es de diez intentos por minuto y cuenta.

Ocultar retira la actividad del catálogo y del mapa y pausa las nuevas inscripciones y promociones. Conserva las plazas confirmadas y permite las bajas. Restaurar reactiva el catálogo y aplica la lista de espera por orden de alta según el aforo. El cambio y el historial se guardan en la misma transacción, bajo el bloqueo de la actividad. El historial conserva fecha, identificadores, acción y motivo incluso si el organizador elimina la actividad.

No hay administradores predeterminados. El campo histórico `tipo` no concede acceso. Solo un operador autorizado debe cambiar el permiso de una cuenta existente. Comprueba el entorno y la identidad de la cuenta antes de guardar. Usa el mismo proyecto y archivo de variables que al [arrancar Docker](docker.md).

```sh
docker compose --env-file .env.example exec -e HOME=/tmp -e XDG_CONFIG_HOME=/tmp -e XDG_DATA_HOME=/tmp app meetfit php artisan tinker
```

En Tinker, sustituye el correo ficticio por el de la cuenta autorizada. `sole()` exige una única coincidencia. Si falla, detente. Para **conceder** acceso, ejecuta este bloque y comprueba que devuelve `true`.

```php
$cuenta = \App\Models\User::where('email', 'cuenta-autorizada@example.test')->sole();
$cuenta->es_administrador = true;
$cuenta->saveOrFail();
$cuenta->refresh()->es_administrador;
```

Para **revocar** acceso, ejecuta este otro bloque y comprueba que devuelve `false`.

```php
$cuenta = \App\Models\User::where('email', 'cuenta-autorizada@example.test')->sole();
$cuenta->es_administrador = false;
$cuenta->saveOrFail();
$cuenta->refresh()->es_administrador;
```

Sal con `exit`. La siguiente petición a `/admin` comprueba el permiso vigente. Las variables de la consola solo redirigen los archivos de PsySH a `/tmp` y mantienen el sistema raíz de solo lectura.

## Cancelación de actividades

Al eliminar una actividad, el organizador cancela tanto las plazas confirmadas como las solicitudes en espera. Tras confirmar la transacción se envía un correo individual por cuenta. Un fallo de envío se registra sin el destinatario y se continúa con las demás cuentas. La ocultación temporal por moderación conserva las inscripciones y no envía este aviso.

## Configuración y datos de desarrollo

- En producción configura `APP_URL` con el dominio canónico HTTPS, `APP_ENV=production` y `APP_DEBUG=false`. Mantén las cookies seguras y configura el proxy de confianza de acuerdo con la topología real.
- Docker de desarrollo captura el correo en Mailpit. Fuera de Docker, log sigue siendo el valor de la plantilla local. Protege el buzón y los registros de desarrollo, porque los enlaces de recuperación incluyen tokens de un solo uso. En producción, la recuperación requiere un transporte autorizado y excluye log, array y Mailpit, así como el failover preconfigurado que escribe en el registro.
- Los seeders de demostración se reservan al desarrollo y las pruebas. Las cuentas nuevas de demostración se generan con contraseñas aleatorias. Si una base antigua contiene cuentas de demostración, revisa y rota sus credenciales antes de reutilizarla.
- Las pruebas de esta fase usaron una base aislada y datos ficticios. El cierre del riesgo histórico se describe en [Historial saneado y alcance de la verificación](#historial-saneado-y-alcance-de-la-verificación).

## Auditoría de dependencias

La auditoría de Composer detectó 28 avisos en siete paquetes al publicar la documentación de la fase 20. El ajuste selectivo del bloqueo instala Guzzle 7.19.1 y PSR-7 2.13.8, junto con los seis componentes afectados de Symfony 8.2.2 (ErrorHandler, HttpFoundation, HttpKernel, Mailer, Mime y Routing). La auditoría local del bloqueo corregido devolvió cero avisos. [Auditorías y pruebas en main](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/50239639090)

## Historial saneado y alcance de la verificación

El cambio de contraseña de la cuenta histórica de Google revocó las contraseñas de aplicación anteriores. El entorno XAMPP quedó retirado del uso operativo y Docker conserva Mailpit. El historial saneado se publicó y verificó en las dos ramas anunciadas y la modernización se integró en main. Gitleaks y las auditorías de dependencias pasaron en la ejecución del historial publicado. [Validación de CI](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908)

La comprobación cubre los commits alcanzables desde las referencias anunciadas al publicar el saneamiento. Las cachés, referencias internas, copias privadas y clones de terceros quedan fuera de ese alcance.
