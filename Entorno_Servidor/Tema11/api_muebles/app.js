const formFiltros = document.getElementById("form-filtros");
const inputTitle = document.getElementById("filtro-title");
const selectCompany = document.getElementById("filtro-company");
const inputPrice = document.getElementById("filtro-price");
const selectLimit = document.getElementById("filtro-limit");
const btnLimpiar = document.getElementById("btn-limpiar");

const contenedorCatalogo = document.getElementById("catalogo");
const mensajeEstado = document.getElementById("mensaje-estado");
const btnAnterior = document.getElementById("btn-anterior");
const btnSiguiente = document.getElementById("btn-siguiente");
const infoPagina = document.getElementById("info-pagina");

let paginaActual = 1;

async function cargarMuebles(pagina = 1) {
  paginaActual = pagina;
  mensajeEstado.innerHTML = "";

  const params = new URLSearchParams();
  params.set("page", String(paginaActual));
  params.set("limit", selectLimit.value);

  if (inputTitle.value.trim() !== "") {
    params.set("title", inputTitle.value.trim());
  }
  if (selectCompany.value !== "") {
    params.set("company", selectCompany.value);
  }
  if (inputPrice.value.trim() !== "") {
    params.set("price", inputPrice.value.trim());
  }

  try {
    const respuesta = await fetch(`muebles_api.php?${params.toString()}`);
    const resultado = await respuesta.json();

    if (!respuesta.ok) {
      const textoError =
        resultado.error?.message || "Error al consultar la API.";
      mostrarError(textoError);
      contenedorCatalogo.innerHTML = "";
      actualizarPaginacion({ page: 1, pages: 0, total: 0 });
      return;
    }

    pintarCatalogo(resultado.data);
    actualizarPaginacion(resultado.pagination);
  } catch (error) {
    mostrarError("No se pudo conectar con el servidor.");
  }
}

function pintarCatalogo(muebles) {
  if (muebles.length === 0) {
    contenedorCatalogo.innerHTML =
      "<p>No se encontraron muebles con esos filtros.</p>";
    return;
  }

  contenedorCatalogo.innerHTML = muebles
    .map(
      (mueble) => `
    <article class="tarjeta">
      <img src="${mueble.image}" alt="${mueble.title}">
      <div class="tarjeta-info">
        <span class="empresa">${mueble.company}</span>
        <h3>${mueble.title}</h3>
        <p class="precio">${mueble.price.toFixed(2)} €</p>
      </div>
    </article>
  `,
    )
    .join("");
}

function actualizarPaginacion(paginacion) {
  const totalPaginas = paginacion.pages || 1;
  infoPagina.textContent = `Página ${paginacion.page} de ${totalPaginas} (${paginacion.total} muebles)`;

  btnAnterior.disabled = paginacion.page <= 1;
  btnSiguiente.disabled = paginacion.page >= paginacion.pages;
}

function mostrarError(mensaje) {
  mensajeEstado.innerHTML = `<div class="error">${mensaje}</div>`;
}

formFiltros.addEventListener("submit", (evento) => {
  evento.preventDefault();
  cargarMuebles(1);
});

selectLimit.addEventListener("change", () => {
  cargarMuebles(1);
});

btnLimpiar.addEventListener("click", () => {
  formFiltros.reset();
  cargarMuebles(1);
});

btnAnterior.addEventListener("click", () => {
  if (paginaActual > 1) {
    cargarMuebles(paginaActual - 1);
  }
});

btnSiguiente.addEventListener("click", () => {
  cargarMuebles(paginaActual + 1);
});

cargarMuebles(1);
