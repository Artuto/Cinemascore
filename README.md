# Cinemascore

Repositorio que contiene el codigo fuente de la aplicacion en PHP de Cinemascore

Proyecto de la materia de Fundamentos de Desarrollo Web

## Importar películas y series desde TMDB

La importación del formulario de alta consulta la API de TMDB desde el servidor. Configura la variable de entorno `TMDB_API_READ_TOKEN` con el API Read Access Token de TMDB en el entorno del servidor web. No agregues el token al código fuente ni lo envíes al navegador.

El botón permite buscar películas o series y completar los campos disponibles, las productoras, los géneros que coincidan con el catálogo local, miembros del reparto y equipo técnico, y descargar el póster y el banner. Revisa los datos antes de guardar; TMDB no proporciona el campo de distribuidora, que debe completarse manualmente. La integración requiere que PHP tenga habilitada la extensión cURL y que el servidor pueda conectarse a `api.themoviedb.org` y `image.tmdb.org`.