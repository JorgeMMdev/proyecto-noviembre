window.addEventListener("load", function () {

    // Todos los botones que abren el registro: el del menú y el de la portada
    let botones = document.querySelectorAll("[data-registro]");

    for (let boton of botones) {
        boton.onclick = async function (ev) {
            ev.preventDefault();   // no seguir el enlace: abrimos el modal

            let modal = new Modal("Registro de usuario");
            await modal.cargarURL("/plantillas/formRegistro.html");
            await modal.cargarLogica("/js/registro.js");
            modal.abrir();
        };
    }

});