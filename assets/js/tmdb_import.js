const tmdbModal = document.getElementById('tmdb-modal');
const tmdbOpenButton = document.getElementById('tmdb-abrir');
const tmdbCloseButton = document.getElementById('tmdb-cerrar');
const tmdbSearchForm = document.getElementById('tmdb-busqueda');
const tmdbQueryInput = document.getElementById('tmdb-consulta');
const tmdbMediaType = document.getElementById('tmdb-tipo');
const tmdbResults = document.getElementById('tmdb-resultados');
const tmdbMessage = document.getElementById('tmdb-mensaje');

if (tmdbModal && tmdbOpenButton && tmdbCloseButton && tmdbSearchForm && tmdbMediaType) {
  const setMessage = (message, isError = false) => {
    tmdbMessage.textContent = message;
    tmdbMessage.classList.toggle('text-red-300', isError);
    tmdbMessage.classList.toggle('text-gray-400', !isError);
  };

  const apiRequest = async data => {
    const body = new URLSearchParams({
      ...data,
      _csrf_token_interno: tmdbModal.dataset.tokenInterno
    });
    const response = await fetch('../logica/tmdb.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
      body
    });
    const result = await response.json();
    if (!response.ok) {
      throw new Error(result.error || 'No se pudo completar la solicitud.');
    }
    return result;
  };

  const cerrarModal = () => {
    tmdbModal.hidden = true;
    tmdbOpenButton.focus();
  };

  tmdbOpenButton.addEventListener('click', () => {
    tmdbModal.hidden = false;
    tmdbResults.replaceChildren();
    setMessage('');
    if (tmdbModal.dataset.tmdbStaffOnly === 'true') {
      const titulo = document.getElementById('nombre_titulo');
      tmdbQueryInput.value = titulo ? titulo.value : '';
    }
    tmdbQueryInput.focus();
  });

  tmdbMediaType.addEventListener('change', () => {
    tmdbQueryInput.placeholder = tmdbMediaType.value === 'tv'
      ? 'Nombre de la serie'
      : 'Nombre de la película';
  });

  tmdbCloseButton.addEventListener('click', cerrarModal);
  tmdbModal.addEventListener('click', evento => {
    if (evento.target === tmdbModal) {
      cerrarModal();
    }
  });
  document.addEventListener('keydown', evento => {
    if (evento.key === 'Escape' && !tmdbModal.hidden) {
      cerrarModal();
    }
  });

  tmdbSearchForm.addEventListener('submit', async evento => {
    evento.preventDefault();
    tmdbResults.replaceChildren();
    setMessage('Buscando en TMDB…');
    const mediaType = tmdbMediaType.value;

    try {
      const resultado = await apiRequest({
        accion: 'buscar',
        media_type: mediaType,
        consulta: tmdbQueryInput.value.trim()
      });

      if (resultado.results.length === 0) {
        setMessage('No se encontraron resultados. Prueba con otro nombre.');
        return;
      }

      const nombreTipo = mediaType === 'tv' ? 'series' : 'películas';
      setMessage(`Se encontraron ${resultado.results.length} ${nombreTipo}. Selecciona cuál deseas importar.`);
      resultado.results.forEach(pelicula => {
        const boton = document.createElement('button');
        boton.type = 'button';
        boton.className = 'flex w-full items-center gap-4 rounded-lg border border-gray-700 bg-gray-900/60 p-3 text-left transition hover:border-blue-500 hover:bg-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500';

        if (pelicula.poster_path) {
          const poster = document.createElement('img');
          poster.src = `https://image.tmdb.org/t/p/w92${pelicula.poster_path}`;
          poster.alt = '';
          poster.loading = 'lazy';
          poster.className = 'h-16 w-11 shrink-0 rounded object-cover';
          boton.appendChild(poster);
        }

        const descripcion = document.createElement('span');
        descripcion.className = 'min-w-0';
        const titulo = document.createElement('span');
        titulo.className = 'block font-semibold text-white';
        titulo.textContent = pelicula.title;
        const fecha = document.createElement('span');
        fecha.className = 'mt-1 block text-xs text-gray-400';
        fecha.textContent = pelicula.release_date ? pelicula.release_date.slice(0, 4) : 'Año no disponible';
        descripcion.append(titulo, fecha);
        boton.appendChild(descripcion);
        boton.addEventListener('click', () => importarTitulo(pelicula.id, mediaType, boton));
        tmdbResults.appendChild(boton);
      });
    } catch (error) {
      setMessage(error.message, true);
    }
  });

  async function importarTitulo(contenidoId, mediaType, botonSeleccionado) {
    botonSeleccionado.disabled = true;
    setMessage('Importando datos del título…');

    try {
      const pelicula = await apiRequest({
        accion: 'detalle',
        media_type: mediaType,
        contenido_id: String(contenidoId)
      });
      completarFormulario(pelicula);
      cerrarModal();
    } catch (error) {
      botonSeleccionado.disabled = false;
      setMessage(error.message, true);
    }
  }

  function completarFormulario(pelicula) {
    if (tmdbModal.dataset.tmdbStaffOnly === 'true') {
      actualizarStaff(pelicula);
      return;
    }

    establecerValor('nombre_titulo', pelicula.title);
    establecerValor('sinopsis', pelicula.overview);
    establecerValor('productora', (pelicula.production_companies || []).join(', '));
    establecerValor('distribuidora', '');
    establecerValor('fecha_lanzamiento', pelicula.release_date);
    establecerValor('duracion', pelicula.runtime);
    establecerValor('pais', (pelicula.production_countries || []).join(', '));
    establecerValor('idioma', (pelicula.spoken_languages || []).join(', '));
    establecerImagenTmdb('poster', 'tmdb_poster_path', pelicula.poster_path);
    establecerImagenTmdb('banner', 'tmdb_backdrop_path', pelicula.backdrop_path);

    const generosTmdb = new Set((pelicula.genres || []).map(normalizarTexto));
    document.querySelectorAll('input[name="genero_ids[]"]').forEach(checkbox => {
      const nombre = checkbox.closest('label')?.querySelector('span')?.textContent || '';
      actualizarCheckbox(checkbox, generosTmdb.has(normalizarTexto(nombre)));
      const nombreNormalizado = normalizarTexto(nombre);
      if (nombreNormalizado === 'serie de tv' && tmdbMediaType.value === 'tv') {
        actualizarCheckbox(checkbox, true);
      } else if (nombreNormalizado === 'pelicula' && tmdbMediaType.value === 'movie') {
        actualizarCheckbox(checkbox, true);
      }
    });

    actualizarStaff(pelicula);
  }

  function actualizarCheckbox(checkbox, marcado) {
      checkbox.checked = marcado;
      checkbox.dispatchEvent(new Event('change', { bubbles: true }));
  }

  function actualizarStaff(pelicula) {
    const staffEditor = document.querySelector('[data-staff-editor]');
    if (staffEditor) {
      staffEditor.dispatchEvent(new CustomEvent('staff:actualizar', {
        detail: Array.isArray(pelicula.staff) ? pelicula.staff : []
      }));
    }
  }

  function establecerValor(id, valor) {
    const input = document.getElementById(id);
    if (input) {
      input.value = valor === null || valor === undefined ? '' : String(valor);
    }
  }

  function establecerImagenTmdb(inputId, hiddenId, ruta) {
    const input = document.getElementById(inputId);
    const hidden = document.getElementById(hiddenId);
    if (!input || !hidden) {
      return;
    }

    input.value = '';
    hidden.value = typeof ruta === 'string' ? ruta : '';
    input.required = hidden.value === '' && input.files.length === 0;
    mostrarVistaPrevia(
      inputId === 'poster' ? 'poster' : 'banner',
      hidden.value ? `https://image.tmdb.org/t/p/${inputId === 'poster' ? 'w500' : 'w780'}${hidden.value}` : '',
      'Importada desde TMDB'
    );
  }

  function normalizarTexto(texto) {
    return texto
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim()
      .toLocaleLowerCase();
  }
}

document.querySelectorAll('input[type="file"][data-tmdb-image]').forEach(input => {
  input.addEventListener('change', () => {
    const hidden = document.getElementById(input.dataset.tmdbImage);
    if (hidden) {
      hidden.value = '';
    }
    input.required = input.files.length === 0;
    mostrarVistaPrevia(
      input.id === 'poster' ? 'poster' : 'banner',
      input.files.length > 0 ? URL.createObjectURL(input.files[0]) : '',
      'Archivo seleccionado'
    );
  });
});

function mostrarVistaPrevia(tipo, url, etiqueta) {
  const contenedor = document.querySelector(`[data-tmdb-preview="${tipo}"]`);
  if (!contenedor) {
    return;
  }

  const imagen = contenedor.querySelector('[data-tmdb-preview-image]');
  const texto = contenedor.querySelector('[data-tmdb-preview-label]');
  const objetoPreviaAnterior = imagen.dataset.previewObjectUrl;
  if (objetoPreviaAnterior) {
    URL.revokeObjectURL(objetoPreviaAnterior);
    delete imagen.dataset.previewObjectUrl;
  }
  if (!url) {
    imagen.removeAttribute('src');
    contenedor.hidden = true;
    contenedor.classList.remove('flex');
    return;
  }

  imagen.src = url;
  if (url.startsWith('blob:')) {
    imagen.dataset.previewObjectUrl = url;
  }
  texto.textContent = etiqueta;
  contenedor.classList.add('flex');
  contenedor.hidden = false;
}
