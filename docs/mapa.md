# Mapa y geolocalización

El mapa del catálogo representa lugares publicados con coordenadas compatibles con Web Mercator. Agrupa las actividades que comparten un lugar y sigue el resultado del filtro del catálogo. Los lugares sin coordenadas válidas permanecen en el listado.

## Proveedor

Leaflet se sirve desde Vite. El mapa base usa las teselas estándar de OpenStreetMap como servicio de mejor esfuerzo. El navegador solicita por HTTPS únicamente las teselas de la vista, conserva su `Referer` de origen y respeta la caché HTTP del proveedor. La atribución enlazada permanece visible junto al mapa. El uso debe respetar la [política de teselas](https://operations.osmfoundation.org/policies/tiles/) y las [directrices de atribución](https://osmfoundation.org/wiki/Licence/Attribution_Guidelines).

Para cambiar de proveedor, configura `MAP_TILE_URL` con una plantilla HTTPS compatible con Leaflet, `MAP_ATTRIBUTION` con el crédito exigido, `MAP_LICENSE_URL` y `MAP_PRIVACY_URL`. Configura conjuntamente los cuatro valores y comprueba las condiciones del nuevo proveedor antes de activar el cambio. Para cargas sostenidas, utiliza un servicio con condiciones adecuadas al volumen previsto.

## Privacidad

- El mapa permanece sin cargar hasta que la persona elige «Cargar mapa». La vista avisa de las peticiones de red al proveedor y enlaza su política de privacidad.
- Buscar el lugar más cercano solicita permiso solo al pulsar el botón. El navegador calcula una distancia aproximada en línea recta. La aplicación no guarda ni envía la posición, y la posición tampoco mueve el mapa ni determina qué teselas se solicitan.
- La geolocalización requiere un contexto seguro, como HTTPS o un origen local de desarrollo admitido por el navegador. Si se rechaza el permiso o falla la ubicación, siguen disponibles el mapa y el listado.

Se verificaron los estados de permiso simulados, la vista móvil y de escritorio, el `Referer`, la atribución y las solicitudes HTTPS en Chrome con teselas interceptadas. El entorno de prueba no consumió teselas del proveedor.
