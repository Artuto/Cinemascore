document.querySelectorAll('[data-staff-editor]').forEach(editor => {
  const filas = editor.querySelector('[data-staff-filas]');
  const plantilla = editor.querySelector('[data-staff-plantilla]');
  const botonAgregar = editor.querySelector('[data-staff-agregar]');

  if (!filas || !plantilla || !botonAgregar) {
    return;
  }

  const agregarFila = miembro => {
    const indice = filas.children.length;
    const fragmento = plantilla.content.cloneNode(true);
    const fila = fragmento.querySelector('tr');

    fila.querySelectorAll('[data-staff-campo]').forEach(input => {
      input.name = `staff[${indice}][${input.dataset.staffCampo}]`;
      const valor = miembro && miembro[input.dataset.staffCampo];
      input.value = typeof valor === 'string' || typeof valor === 'number'
        ? String(valor)
        : '';
    });

    fila.querySelector('[data-staff-quitar]').addEventListener('click', () => {
      fila.remove();
      actualizarIndices();
      if (filas.children.length === 0) {
        agregarFila();
      }
    });

    filas.appendChild(fragmento);
  };

  const actualizarIndices = () => {
    Array.from(filas.children).forEach((fila, indice) => {
      fila.querySelectorAll('[data-staff-campo]').forEach(input => {
        input.name = `staff[${indice}][${input.dataset.staffCampo}]`;
      });
    });
  };

  botonAgregar.addEventListener('click', () => agregarFila());
  editor.addEventListener('staff:actualizar', evento => {
    filas.replaceChildren();
    const miembros = Array.isArray(evento.detail) ? evento.detail : [];
    miembros.forEach(miembro => agregarFila(miembro));
    if (filas.children.length === 0) {
      agregarFila();
    }
  });

  agregarFila();
});
