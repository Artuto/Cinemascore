document.querySelectorAll('form[data-validar-generos]').forEach(form => {
  const checkboxes = Array.from(form.querySelectorAll('input[name="genero_ids[]"]'));
  const contador = form.querySelector('[data-generos-contador]');
  if (checkboxes.length === 0) {
    return;
  }

  const validarSeleccion = () => {
    const cantidadSeleccionada = checkboxes.filter(checkbox => checkbox.checked).length;
    const hayGeneroSeleccionado = cantidadSeleccionada > 0;
    checkboxes.forEach(checkbox => {
      checkbox.setCustomValidity(hayGeneroSeleccionado ? '' : 'Selecciona al menos un género.');
    });
    if (contador) {
      contador.textContent = cantidadSeleccionada === 0
        ? 'Sin selección'
        : cantidadSeleccionada === 1
          ? '1 seleccionado'
          : `${cantidadSeleccionada} seleccionados`;
    }
  };

  checkboxes.forEach(checkbox => checkbox.addEventListener('change', validarSeleccion));
  validarSeleccion();
});
