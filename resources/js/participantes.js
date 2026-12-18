import { Modal } from 'bootstrap';

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modalParticipantes');
    if (!modal) return;

    const contenido = document.getElementById('modalParticipantesContent');
    const instancia = Modal.getOrCreateInstance(modal);
    let consulta;
    let activador;

    document.querySelectorAll('[data-participantes-url]').forEach((boton) => {
        boton.addEventListener('click', async () => {
            consulta?.abort();
            const actual = new AbortController();
            consulta = actual;
            activador = boton;
            contenido.textContent = 'Cargando participantes…';
            instancia.show();

            try {
                const respuesta = await fetch(boton.dataset.participantesUrl, {
                    headers: { Accept: 'application/json' },
                    signal: actual.signal,
                });
                if (!respuesta.ok) throw new Error('Consulta de participantes no disponible');

                const { participantes } = await respuesta.json();
                if (actual.signal.aborted) return;

                if (participantes.length === 0) {
                    contenido.textContent = 'Todavía no hay participantes.';
                    return;
                }

                const lista = document.createElement('ul');
                for (const nombre of participantes) {
                    const elemento = document.createElement('li');
                    elemento.textContent = nombre;
                    lista.append(elemento);
                }
                contenido.replaceChildren(lista);
            } catch {
                if (!actual.signal.aborted) contenido.textContent = 'No se pudieron cargar los participantes.';
            }
        });
    });

    modal.addEventListener('hidden.bs.modal', () => {
        consulta?.abort();
        contenido.replaceChildren();
        activador?.focus();
    });
});
