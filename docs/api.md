# API de Meet&Fit

La versión estable usa el prefijo /api/v1. El contrato en [OpenAPI 3.1](../resources/openapi/v1.json) se publica en /api/openapi.json. Swagger UI está disponible en /api/documentacion y permite probar las operaciones sobre el mismo entorno. Sirve los recursos desde la aplicación y conserva la autorización solo en la página abierta.

| Operación | Acceso |
| --- | --- |
| GET /actividades y GET /actividades/{actividadProgramada} | Catálogo público de actividades visibles. |
| GET /deportes y GET /lugares | Catálogos públicos con identificadores para programar actividades. |
| GET /perfil | Cuenta del token con permiso perfil:leer. |
| POST /actividades y PUT /actividades/{actividadProgramada} | Permiso actividades:escribir. Solo el organizador puede actualizar su actividad. |
| GET /inscripciones | Inscripciones de la cuenta del token con permiso inscripciones:leer. |
| PUT y DELETE /actividades/{actividadProgramada}/inscripcion | Inscripción propia con permiso inscripciones:escribir. |

Las listas de actividades, lugares e inscripciones se paginan de 20 en 20. Sigue los enlaces prev y next. La API devuelve 201 y Location al crear, 200 al solicitar plaza y 204 al cancelar. La inscripción puede quedar confirmada o en espera según el aforo. Repetir el alta conserva su estado y repetir la baja devuelve 204. Las actividades ocultas se excluyen del catálogo y rechazan nuevas inscripciones. La cuenta titular puede cancelar su plaza o su espera.

Las operaciones protegidas requieren un token personal de Sanctum en Authorization: Bearer, con los permisos mínimos necesarios. Un operador autorizado puede emitirlo para una cuenta ficticia del entorno local con Laravel Tinker.

```php
$cuenta = \App\Models\User::where('email', 'cuenta-de-prueba@example.test')->sole();
$cuenta->createToken('swagger-local', ['perfil:leer'], now()->addHour())->plainTextToken;
```

Copia el valor una sola vez en el cuadro Authorize de Swagger UI. La caducidad máxima de la aplicación es de 30 días. Para revocar ese token, ejecuta en Tinker la siguiente operación sobre la misma cuenta.

```php
$cuenta->tokens()->where('name', 'swagger-local')->delete();
```

Las operaciones documentadas conservan el límite general de 60 solicitudes por minuto. Los errores JSON usan message y, si falla la validación, errors por campo. Una identidad sin token válido recibe 401. Un token válido sin el permiso requerido recibe 403. La actualización de una actividad ajena responde 404. La ruta anterior /api/user conserva su formato y requiere también perfil:leer. La API v1 funciona con Bearer y conserva la política CORS cerrada.
