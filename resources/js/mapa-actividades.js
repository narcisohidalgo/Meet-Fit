import { control, icon, latLng, map, marker, tileLayer } from 'leaflet';
import 'leaflet/dist/leaflet.css';
import icono from 'leaflet/dist/images/marker-icon.png';
import iconoRetina from 'leaflet/dist/images/marker-icon-2x.png';
import sombra from 'leaflet/dist/images/marker-shadow.png';
import '../css/mapa-actividades.css';

export function iniciarMapaActividades(contenedor) {
    const seccion = contenedor.closest('section');
    const lugares = JSON.parse(contenedor.dataset.lugares);
    const cargar = seccion.querySelector('[data-cargar-mapa]');
    const localizar = seccion.querySelector('[data-usar-ubicacion]');
    const estadoMapa = seccion.querySelector('[data-estado-mapa]');
    const estadoUbicacion = seccion.querySelector('[data-estado-ubicacion]');

    seccion.querySelector('[data-controles-mapa]').hidden = false;

    cargar.addEventListener('click', () => {
        let teselas;

        try {
            teselas = new URL(contenedor.dataset.teselas);
            if (teselas.protocol !== 'https:' || teselas.username || teselas.password) {
                throw new Error('URL de teselas inválida');
            }
        } catch {
            estadoMapa.textContent = 'El mapa no está disponible. Consulta los lugares en el listado.';
            return;
        }

        cargar.disabled = true;
        seccion.querySelector('[data-figura-mapa]').hidden = false;

        const mapa = map(contenedor, { attributionControl: false, scrollWheelZoom: false, zoomControl: false });
        control.zoom({ zoomInTitle: 'Acercar', zoomOutTitle: 'Alejar' }).addTo(mapa);
        mapa.on('popupopen', ({ popup }) => {
            popup.getElement().querySelector('.leaflet-popup-close-button')?.setAttribute('aria-label', 'Cerrar información del lugar');
        });
        const pin = icon({
            iconUrl: icono, iconRetinaUrl: iconoRetina, shadowUrl: sombra,
            iconSize: [25, 41], iconAnchor: [12, 41], popupAnchor: [1, -34], shadowSize: [41, 41],
        });

        for (const lugar of lugares) {
            const etiqueta = document.createElement('span');
            etiqueta.textContent = lugar.nombre;
            marker([lugar.lat, lugar.lng], { icon: pin, alt: lugar.nombre, title: lugar.nombre })
                .bindPopup(etiqueta)
                .addTo(mapa);
        }

        mapa.fitBounds(lugares.map(({ lat, lng }) => [lat, lng]), { maxZoom: 14, padding: [24, 24] });

        const capa = tileLayer(contenedor.dataset.teselas, {
            maxZoom: 19, updateWhenIdle: true, updateWhenZooming: false, keepBuffer: 0,
            referrerPolicy: 'strict-origin-when-cross-origin',
        });
        capa.on('tileerror', () => {
            estadoMapa.textContent = 'No se pudieron cargar algunas partes del mapa. Los lugares siguen disponibles en el listado.';
        });
        capa.on('loading', () => { estadoMapa.textContent = ''; });
        capa.addTo(mapa);
    }, { once: true });

    localizar.addEventListener('click', () => {
        if (!window.isSecureContext || !navigator.geolocation) {
            estadoUbicacion.textContent = 'La ubicación requiere HTTPS o un navegador compatible. Puedes usar el listado.';
            return;
        }

        localizar.disabled = true;
        estadoUbicacion.textContent = 'Buscando tu ubicación…';
        navigator.geolocation.getCurrentPosition(({ coords }) => {
            const posicion = latLng(coords.latitude, coords.longitude);
            let cercano;
            let distancia = Infinity;

            for (const lugar of lugares) {
                const metros = posicion.distanceTo([lugar.lat, lugar.lng]);
                if (metros < distancia) {
                    cercano = lugar;
                    distancia = metros;
                }
            }

            const km = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 1 }).format(distancia / 1000);
            estadoUbicacion.textContent = cercano
                ? 'Lugar más cercano: ' + cercano.nombre + ' (' + km + ' km en línea recta).'
                : 'No se pudo calcular la distancia. Puedes usar el listado.';
            localizar.disabled = false;
        }, ({ code }) => {
            estadoUbicacion.textContent = code === 1
                ? 'Permiso de ubicación denegado. Puedes usar el mapa o el listado.'
                : 'No se pudo obtener tu ubicación. Puedes usar el mapa o el listado.';
            localizar.disabled = false;
        }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 0 });
    });
}
