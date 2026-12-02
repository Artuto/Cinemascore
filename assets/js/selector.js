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

function seleccionarFila(fila) {
  const datos = JSON.parse(fila.dataset.datos);

  if (fila.classList.contains('seleccionado')) {
    fila.classList.remove('seleccionado');
    estadoBoton('boton-editar', false);
    estadoBoton('boton-eliminar', false);
    estadoBoton('boton-agregar', true);

    for (const [key] of Object.entries(datos)) {
      const input = document.getElementById(key);
      if (input) {
        input.value = '';
      }
    } 

    return;
  }

  for (const [key, value] of Object.entries(datos)) {
    const input = document.getElementById(key);
    if (input) {
      input.value = value;
    }
  }

  filas.forEach(elemento => elemento.classList.remove('seleccionado'));
  fila.classList.add('seleccionado');

  estadoBoton('boton-editar', true);
  estadoBoton('boton-eliminar', true);
  estadoBoton('boton-agregar', false);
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