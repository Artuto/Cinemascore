const filas = document.querySelectorAll('tr[data-datos]');

filas.forEach(fila => {
  fila.addEventListener('click', () => seleccionarFila(fila));
  fila.addEventListener('keydown', evento => {
    if (evento.key === 'Enter' || evento.key === ' ') {
      evento.preventDefault();
      seleccionarFila(fila);
    }
  });
});

estadoBoton('boton-editar', false);
estadoBoton('boton-eliminar', false);
estadoBoton('boton-agregar', true);
estadoBoton('tmdb-abrir', false);

function seleccionarFila(fila) {
  const datos = JSON.parse(fila.dataset.datos);

  if (fila.classList.contains('seleccionado')) {
    fila.classList.remove('seleccionado');
    estadoBoton('boton-editar', false);
    estadoBoton('boton-eliminar', false);
    estadoBoton('boton-agregar', true);
    estadoBoton('tmdb-abrir', false);

    aplicarDatos(datos, true);

    return;
  }

  aplicarDatos(datos, false);

  filas.forEach(elemento => elemento.classList.remove('seleccionado'));
  fila.classList.add('seleccionado');

  estadoBoton('boton-editar', true);
  estadoBoton('boton-eliminar', true);
  estadoBoton('boton-agregar', false);
  estadoBoton('tmdb-abrir', true);
}

function estadoBoton(id, activo) {
  const elemento = document.getElementById(id);
  if (elemento) {
    if (activo) {
      elemento.disabled = false;
      elemento.classList.remove('opacity-50', 'cursor-not-allowed');
    } else {
      elemento.disabled = true;
      elemento.classList.add('opacity-50', 'cursor-not-allowed');
    }
  }
}

function aplicarDatos(datos, limpiar) {
  for (const [key, value] of Object.entries(datos)) {
    if (key === 'genero_ids') {
      const idsSeleccionados = limpiar || !Array.isArray(value) ? [] : value.map(String);
      document.querySelectorAll('input[name="genero_ids[]"]').forEach(input => {
        input.checked = idsSeleccionados.includes(input.value);
        input.dispatchEvent(new Event('change', { bubbles: true }));
      });
      continue;
    }
    if (key === 'staff') {
      document.querySelectorAll('[data-staff-editor]').forEach(editor => {
        editor.dispatchEvent(new CustomEvent('staff:actualizar', {
          detail: limpiar || !Array.isArray(value) ? [] : value
        }));
      });
      continue;
    }

    const input = document.getElementById(key);
    if (input) {
      input.value = limpiar ? '' : value;
    }
  }
}