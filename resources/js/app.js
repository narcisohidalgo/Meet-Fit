import './bootstrap';
import './participantes';
import './ubicacion-actividad';

const mapaActividades = document.getElementById('mapa-actividades');
if (mapaActividades) {
    import('./mapa-actividades')
        .then(({ iniciarMapaActividades }) => iniciarMapaActividades(mapaActividades))
        .catch(() => {
            mapaActividades.closest('section').querySelector('[data-estado-mapa]').textContent =
                'El mapa no está disponible. Consulta los lugares en el listado.';
        });
}
