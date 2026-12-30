# Entorno local en Docker

Requiere Git, el motor Linux de Docker y Compose con soporte para up --wait. La primera compilación descarga imágenes y dependencias de sus repositorios. Después, ejecuta desde la raíz del clon.

```sh
docker compose --env-file .env.example up --build -d --wait --wait-timeout 180
docker compose --env-file .env.example ps --all
```

## Servicios y datos

- **App** sirve Meet&Fit en [localhost:8000](http://localhost:8000). La imagen se construye con Composer y npm a partir de los bloqueos versionados. El proceso web usa un usuario sin privilegios y un sistema de archivos raíz de solo lectura.
- **Secretos** crea las credenciales en volúmenes del proyecto y termina. MySQL y Laravel montan las credenciales que usan. El entorno de Laravel no recibe la contraseña de administración de MySQL.
- **MySQL** espera a que se generen las credenciales y usa una red interna. Conserva los datos en su volumen. Laravel aplica las migraciones antes de servir peticiones.
- **Mailpit** recibe correo en la red del proyecto y ofrece su [buzón local](http://localhost:8025). El puerto SMTP queda en Docker. Los mensajes se descartan al recrear el servicio y el entorno carece de reenvío.

Se publican solo la aplicación y la interfaz de correo, ambas en loopback. La imagen incluye PHP y los activos compilados. Tras editar el código, ejecuta de nuevo el comando de arranque con --build.

## Demostración

Con la opción predeterminada se crean tres actividades de demostración únicamente cuando las tablas de aplicación están vacías. La cuenta organizadora de ejemplo tiene una contraseña aleatoria y el formulario de registro permite crear una cuenta local propia. El arranque conserva cualquier dato existente y no vuelve a insertar los ejemplos. Para iniciar una base vacía, configura MEETFIT_DEMO=0 al arrancar por primera vez.

## Aislamiento y operación

Compose usa el nombre del directorio como proyecto salvo que se indique otro con -p. Mantén un nombre y un par de puertos distintos para cada instalación simultánea. Puedes definir MEETFIT_HTTP_PORT, MEETFIT_MAILPIT_PORT y MEETFIT_DEMO en un archivo local ignorado como .env.docker.local y usar ese archivo en --env-file. Los valores predeterminados son 8000, 8025 y 1. Los enlaces de recuperación se generan para localhost y el puerto definido.

Para detener el entorno conservando los datos, usa down con el mismo nombre de proyecto y archivo de variables. El volumen MySQL, el almacenamiento de Laravel y los tres volúmenes de credenciales deben conservarse juntos. Si falta una credencial de una base inicializada, el arranque se detiene antes de tocar los datos. El proyecto anterior meetfit-dev y la suite de pruebas conservan sus propios volúmenes.

```sh
docker compose --env-file .env.example down
```

El contenedor carga los secretos a través del comando meetfit. Por ejemplo, para consultar el estado de las migraciones en la instalación activa:

```sh
docker compose --env-file .env.example exec app meetfit php artisan migrate:status
```

Para administrar permisos en la instalación activa, abre Tinker con los directorios de trabajo temporales de PsySH. Usa el mismo proyecto Compose y archivo de variables que al arrancar.

```sh
docker compose --env-file .env.example exec -e HOME=/tmp -e XDG_CONFIG_HOME=/tmp -e XDG_DATA_HOME=/tmp app meetfit php artisan tinker
```

Consulta el [procedimiento para conceder y revocar permisos](seguridad.md#panel-de-administración). Los archivos de PsySH van a `/tmp`. La raíz del contenedor sigue siendo de solo lectura y los cambios de permisos se guardan en MySQL.

La [suite automatizada](pruebas.md) se ejecuta en su propio proyecto Docker, con base temporal y sin puertos publicados.
