const API_URL = "api.php";

const formAsignatura = document.getElementById("form-asignatura");
const tituloFormulario = document.getElementById("titulo-formulario");
const campoId = document.getElementById("campo-id");
const campoNombre = document.getElementById("campo-nombre");
const campoCreditos = document.getElementById("campo-creditos");
const btnGuardar = document.getElementById("btn-guardar");
const btnCancelar = document.getElementById("btn-cancelar");

const selectLimit = document.getElementById("select-limit");
const tablaAsignaturas = document.getElementById("tabla-asignaturas");
const mensajeEstado = document.getElementById("mensaje-estado");
const btnAnterior = document.getElementById("btn-anterior");
const btnSiguiente = document.getElementById("btn-siguiente");
const infoPagina = document.getElementById("info-pagina");

let paginaActual = 1;

async function leerRespuesta(respuesta) {
  const tieneJson = respuesta.headers
    .get("content-type")
    ?.includes("application/json");
  const cuerpo = tieneJson ? await respuesta.json() : null;

  if (!respuesta.ok) {
    const detalleCampos = cuerpo?.error?.fields
      ? " " + Object.values(cuerpo.error.fields).join(" ")
      : "";
    throw new Error(
      (cuerpo?.error?.message ?? `Error HTTP ${respuesta.status}`) +
        detalleCampos,
    );
  }

  return cuerpo;
}

function mostrarMensaje(texto, tipo = "ok") {
  const clase = tipo === "error" ? "alerta alerta-error" : "alerta alerta-ok";
  mensajeEstado.innerHTML = `<div class="${clase}">${texto}</div>`;
}

async function cargarAsignaturas(pagina = 1) {
  paginaActual = pagina;

  const params = new URLSearchParams();
  params.set("page", String(paginaActual));
  params.set("limit", selectLimit.value);

  try {
    const respuesta = await fetch(`${API_URL}?${params.toString()}`);
    const resultado = await leerRespuesta(respuesta);

    pintarTabla(resultado.data);
    actualizarPaginacion(resultado.pagination);
  } catch (error) {
    mostrarMensaje(error.message, "error");
  }
}

function pintarTabla(asignaturas) {
  tablaAsignaturas.innerHTML = "";

  if (asignaturas.length === 0) {
    const fila = document.createElement("tr");
    const celda = document.createElement("td");
    celda.colSpan = 4;
    celda.textContent = "No hay asignaturas registradas.";
    fila.appendChild(celda);
    tablaAsignaturas.appendChild(fila);
    return;
  }

  asignaturas.forEach((asignatura) => {
    const fila = document.createElement("tr");

    const tdId = document.createElement("td");
    tdId.textContent = String(asignatura.id_asignatura);

    const tdNombre = document.createElement("td");
    tdNombre.textContent = asignatura.nombre_asignatura;

    const tdCreditos = document.createElement("td");
    tdCreditos.textContent = String(asignatura.creditos);

    const tdAcciones = document.createElement("td");
    tdAcciones.className = "acciones";

    const btnEditar = document.createElement("button");
    btnEditar.type = "button";
    btnEditar.className = "btn-editar";
    btnEditar.textContent = "Editar";
    btnEditar.addEventListener("click", () =>
      prepararEdicion(asignatura.id_asignatura),
    );

    const btnBorrar = document.createElement("button");
    btnBorrar.type = "button";
    btnBorrar.className = "btn-borrar";
    btnBorrar.textContent = "Eliminar";
    btnBorrar.addEventListener("click", () =>
      eliminarAsignatura(asignatura.id_asignatura),
    );

    tdAcciones.append(btnEditar, btnBorrar);
    fila.append(tdId, tdNombre, tdCreditos, tdAcciones);
    tablaAsignaturas.appendChild(fila);
  });
}

function actualizarPaginacion(paginacion) {
  const totalPaginas = paginacion.pages || 1;
  infoPagina.textContent = `Página ${paginacion.page} de ${totalPaginas} (${paginacion.total} asignaturas)`;
  btnAnterior.disabled = paginacion.page <= 1;
  btnSiguiente.disabled = paginacion.page >= paginacion.pages;
}

async function prepararEdicion(id) {
  try {
    const respuesta = await fetch(`${API_URL}?id=${id}`);
    const resultado = await leerRespuesta(respuesta);
    const asignatura = resultado.data;

    campoId.value = String(asignatura.id_asignatura);
    campoNombre.value = asignatura.nombre_asignatura;
    campoCreditos.value = String(asignatura.creditos);

    tituloFormulario.textContent = `Editando asignatura #${asignatura.id_asignatura}`;
    btnGuardar.textContent = "Guardar cambios";
    btnCancelar.hidden = false;
  } catch (error) {
    mostrarMensaje(error.message, "error");
  }
}

function resetearFormulario() {
  formAsignatura.reset();
  campoId.value = "";
  tituloFormulario.textContent = "Nueva asignatura";
  btnGuardar.textContent = "Crear asignatura";
  btnCancelar.hidden = true;
}

async function eliminarAsignatura(id) {
  if (!window.confirm(`¿Seguro que deseas eliminar la asignatura #${id}?`)) {
    return;
  }

  try {
    const respuesta = await fetch(`${API_URL}?id=${id}`, {
      method: "DELETE",
    });
    await leerRespuesta(respuesta);

    mostrarMensaje(`Asignatura #${id} eliminada correctamente.`);
    await cargarAsignaturas(paginaActual);
  } catch (error) {
    mostrarMensaje(error.message, "error");
  }
}

formAsignatura.addEventListener("submit", async (evento) => {
  evento.preventDefault();
  mensajeEstado.innerHTML = "";

  const id = campoId.value;
  const esEdicion = id !== "";
  const url = esEdicion ? `${API_URL}?id=${id}` : API_URL;
  const metodo = esEdicion ? "PUT" : "POST";

  const cargaUtil = {
    nombre_asignatura: campoNombre.value.trim(),
    creditos: Number.parseInt(campoCreditos.value, 10),
  };

  try {
    const respuesta = await fetch(url, {
      method: metodo,
      headers: {
        "Content-Type": "application/json",
      },
      body: JSON.stringify(cargaUtil),
    });

    const resultado = await leerRespuesta(respuesta);
    const accion = esEdicion ? "actualizada" : "creada";

    mostrarMensaje(
      `Asignatura "${resultado.data.nombre_asignatura}" ${accion} correctamente.`,
    );
    resetearFormulario();
    await cargarAsignaturas(esEdicion ? paginaActual : 1);
  } catch (error) {
    mostrarMensaje(error.message, "error");
  }
});

btnCancelar.addEventListener("click", resetearFormulario);

selectLimit.addEventListener("change", () => {
  cargarAsignaturas(1);
});

btnAnterior.addEventListener("click", () => {
  if (paginaActual > 1) {
    cargarAsignaturas(paginaActual - 1);
  }
});

btnSiguiente.addEventListener("click", () => {
  cargarAsignaturas(paginaActual + 1);
});

cargarAsignaturas(1);
