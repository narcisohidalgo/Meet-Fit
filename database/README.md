# Base de datos de Meet&Fit

El entorno de referencia usa MySQL 8.4 LTS con InnoDB y la intercalación `utf8mb4_unicode_ci`. Las migraciones de la fase 4 se aplican después de las históricas.

## Cambios de esquema

- `actdemandada.fecha` es una fecha indexada para el filtro. Se deriva de `dia` en formato `YYYY-MM-DD` o `DD-MM-YYYY`. Se conservan `dia` y `hora` y, si el valor histórico está vacío o no representa una fecha válida, `fecha` queda a `NULL`. Las altas y cambios de `dia` mediante el modelo `Demandada` calculan `fecha`. Las importaciones SQL deben aplicar la misma regla.
- Se exige un correo por cuenta, una inscripción por usuario y actividad, y una asociación por actividad y lugar. La intercalación de MySQL determina qué correos se consideran iguales. Las claves foráneas existentes siguen vigentes.
- La comprobación previa informa solo del número de grupos duplicados y se detiene antes de crear índices si hay conflictos. Se conservan las tablas históricas, incluida `password_resets`, y los valores originales. Los casos con duplicados requieren revisión y una decisión sobre cómo conservar cada registro antes de reintentar.

## Actualización con datos existentes

1. Verifica el destino, pausa las escrituras de la aplicación y sus procesos en segundo plano, y toma un respaldo con una cuenta autorizada. En el contenedor `db` del Compose local, los siguientes comandos guardan un volcado privado. Transfiérelo a almacenamiento protegido fuera del repositorio y verifica que se puede restaurar en una base vacía e independiente antes de migrar.

   ```sh
   umask 077
   export MYSQL_PWD="$MYSQL_PASSWORD"
   mysqldump --single-transaction --no-tablespaces --set-gtid-purged=OFF -u "$MYSQL_USER" "$MYSQL_DATABASE" > /tmp/meetfit-before-phase4.sql
   unset MYSQL_PWD
   ```

2. Ejecuta `php artisan migrate:status` y `php artisan migrate` en el entorno destino. Si se detiene por duplicados, conserva el respaldo y revisa los grupos en un entorno autorizado. Después de resolverlos, vuelve a ejecutar `php artisan migrate`. MySQL confirma los cambios de esquema por sentencia, por lo que las migraciones reconocen índices y columnas ya creados al reintentar.
3. Confirma los recuentos y una comparación de los valores originales frente al respaldo, junto con el filtro de fechas y las inscripciones. Revisa cuántas actividades tienen `fecha IS NULL` y `dia` no nulo. Reanuda las escrituras tras aceptar el resultado.

## Recuperación

- Si solo es necesario revertir las dos últimas migraciones y `php artisan migrate:status` confirma que son las de la fase 4, ejecuta `php artisan migrate:rollback --step=2` con la aplicación en mantenimiento y el código anterior listo para volver a desplegar. La reversión quita los índices de esta fase y la columna derivada. Conserva los valores de `dia`, las filas y las claves foráneas.
- Si la reversión no es suficiente, restaura el respaldo previo en una base vacía e independiente. Usa una cuenta con permisos sobre la base de recuperación y confirma explícitamente su nombre. El volcado anterior no selecciona una base por sí mismo.

  ```sh
  mysql -u CUENTA_RECUPERACION -p BASE_RECUPERACION < /ruta/protegida/meetfit-before-phase4.sql
  ```

  Comprueba el esquema, el estado de migraciones y los datos restaurados con la versión anterior de la aplicación antes de cambiar la conexión. Conserva la base afectada mientras se valida la recuperación y concilia cualquier escritura posterior al respaldo.

- Usa `php artisan migrate --seed` únicamente para una base de demostración vacía. La actualización de una base con datos usa `php artisan migrate`.
