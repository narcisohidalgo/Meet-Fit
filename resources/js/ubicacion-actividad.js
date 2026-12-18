document.addEventListener('DOMContentLoaded', () => {
    const formulario = document.getElementById('form-confirmar-R');
    if (!formulario) return;

    const { provincia, municipio, lugar } = formulario.elements;
    const estado = document.getElementById('estado-ubicacion');
    let consulta;

    const reiniciar = (campo, etiqueta) => campo.replaceChildren(new Option(etiqueta, ''));

    const cargar = async (url, valor, campo) => {
        consulta?.abort();
        estado.textContent = '';
        if (!valor) return;

        const actual = new AbortController();
        consulta = actual;
        estado.textContent = 'Cargando ubicaciones…';

        try {
            const respuesta = await fetch(url + '/' + encodeURIComponent(valor), {
                headers: { Accept: 'application/json' },
                signal: actual.signal,
            });
            if (!respuesta.ok) throw new Error('Catálogo no disponible');
            const opciones = await respuesta.json();
            if (actual.signal.aborted) return;
            estado.textContent = opciones.length ? '' : 'No hay ubicaciones para esta selección.';

            for (const opcion of opciones) {
                campo.append(new Option(opcion.nombre, opcion.id));
            }
        } catch {
            if (!actual.signal.aborted) estado.textContent = 'No se pudo cargar la ubicación. Cambia la selección para reintentar.';
        }
    };

    provincia.addEventListener('change', () => {
        reiniciar(municipio, 'Selecciona un municipio');
        reiniciar(lugar, 'Selecciona un lugar');
        cargar(provincia.dataset.municipiosUrl, provincia.value, municipio);
    });

    municipio.addEventListener('change', () => {
        reiniciar(lugar, 'Selecciona un lugar');
        cargar(municipio.dataset.lugaresUrl, municipio.value, lugar);
    });
});
