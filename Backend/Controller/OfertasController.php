<?php

namespace App\Controller;

use App\DAO\OfertaProfesionalDAOImplements;
use App\DAO\ServicioDAOImplements;
use App\Helpers\Acceso;
use App\Helpers\Sesion;
use App\Helpers\Tarifa;
use App\Modelo\OfertaProfesional;
use Twig\Environment;

/**
 * Ofertas del profesional, desde su perfil.
 * Los formularios se abren en un modal, pero se envían con un POST normal.
 *
 * Tras cada acción se vuelve a /perfil. Si hay errores, se guardan en la sesión
 * para que el perfil vuelva a abrir el modal con los mensajes.
 */
class OfertasController
{
    private OfertaProfesionalDAOImplements $ofertaDAO;

    public function __construct(private Environment $twig)
    {
        $this->ofertaDAO = new OfertaProfesionalDAOImplements();
    }

    // POST /ofertas: añadir una oferta nueva
    public function store(): void
    {
        $sesion = Acceso::exigirLogin();

        // El servicio elegido en el desplegable. Con FILTER_VALIDATE_INT llega como número,
        // o false si han metido otra cosa
        $idServicio = filter_input(INPUT_POST, 'idServicio', FILTER_VALIDATE_INT);
        $datos = $this->leerCampos();
        $datos['idServicio'] = $idServicio;   // lo guardo con el resto para devolverlo si hay errores
        $errores = [];

        // Solo busco el servicio si el id es un número válido; si no, lo trato como inexistente
        $servicio = is_int($idServicio) ? (new ServicioDAOImplements())->buscarPorId($idServicio) : null;

        if ($servicio === null) {
            $errores['idServicio'] = 'Elige un servicio del catálogo.';
        } elseif ($this->ofertaDAO->ofrece($sesion['id'], $idServicio)) {
            $errores['idServicio'] = 'Ya ofreces este servicio.';
        } else {
            $errores += $this->validarCampos($datos, $servicio->getPrecioMedioEstimado());
        }

        // Con errores no se guarda nada: vuelvo al perfil y se reabre el modal de "Nueva oferta"
        if (!empty($errores)) {
            $this->volverConErrores('tplNuevaOferta', $datos, $errores);
        }

        // Todo bien: creo el objeto del modelo y el DAO hace el INSERT
        $this->ofertaDAO->insertar(new OfertaProfesional(
            null,                   // el id lo pone MySQL (AUTO_INCREMENT)
            $sesion['id'],          // la oferta es del usuario logueado, nunca de un id que venga del formulario
            $idServicio,
            $datos['puntosHora'],
            $datos['descripcion'],
            true                    // las ofertas nuevas empiezan activas
        ));

        $this->volver("Oferta de «{$servicio->getNombreServicio()}» añadida.");
    }

    // POST /ofertas/5/editar: guardar los cambios de una oferta
    public function postEditar(int $id): void
    {
        $sesion = Acceso::exigirLogin();

        // La oferta tiene que existir y ser mía: el id va en la URL y se puede cambiar a mano
        $oferta = $this->ofertaDAO->buscarPorId($id);
        if ($oferta === null || $oferta->getIdUsuario() !== $sesion['id']) {
            $this->volver("No puedes modificar esa oferta.", 'error');
        }

        // Necesito el servicio para saber su precio de referencia y así validar la tarifa
        $servicio = (new ServicioDAOImplements())->buscarPorId($oferta->getIdServicio());
        $datos = $this->leerCampos();

        // Un checkbox sin marcar no se envía, así que llega null.
        // Si llega algo, es que está marcada: true; si no, false
        $datos['activo'] = filter_input(INPUT_POST, 'activo') !== null;

        $errores = $this->validarCampos($datos, $servicio->getPrecioMedioEstimado());
        if (!empty($errores)) {
            // Cada oferta tiene su propio modal (tplEditarOferta5, tplEditarOferta6…),
            // así el perfil sabe cuál tiene que volver a abrir
            $this->volverConErrores("tplEditarOferta$id", $datos, $errores);
        }

        // Cambio solo lo que se puede editar. El servicio y el dueño no se tocan
        $oferta->setPuntosHora($datos['puntosHora']);
        $oferta->setDescripcionPersonal($datos['descripcion']);
        $oferta->setActivo($datos['activo']);
        $this->ofertaDAO->actualizar($oferta);   // el DAO hace el UPDATE

        $this->volver("Oferta de «{$servicio->getNombreServicio()}» guardada.");
    }

    //  Ayudantes 
    // Lee los dos campos que tienen en común añadir y editar
    private function leerCampos(): array
    {
        $descripcion = trim((string) filter_input(INPUT_POST, 'descripcion'));

        return [
            // Número entero, o false si no lo es (así validarCampos() lo detecta)
            'puntosHora'  => filter_input(INPUT_POST, 'puntosHora', FILTER_VALIDATE_INT),
            // Si la deja vacía, guardo NULL en la BD en vez de un texto vacío
            'descripcion' => $descripcion === '' ? null : $descripcion,
        ];
    }

    // Valida tarifa y descripción. Devuelve los errores por campo (vacío = todo bien)
    private function validarCampos(array $datos, int $referencia): array
    {
        $errores = [];

        // Margen permitido: entre la mitad y el doble del precio de referencia del servicio
        $min = Tarifa::minima($referencia);
        $max = Tarifa::maxima($referencia);
        if (!is_int($datos['puntosHora']) || !Tarifa::permitida($datos['puntosHora'], $referencia)) {
            $errores['puntosHora'] = "La tarifa debe estar entre $min y $max pts/h (referencia: $referencia pts/h).";
        }

        // mb_strlen cuenta bien las letras con tilde y la ñ (strlen las contaría como 2)
        if ($datos['descripcion'] !== null && mb_strlen($datos['descripcion']) > 500) {
            $errores['descripcion'] = 'La descripción no puede pasar de 500 caracteres.';
        }

        return $errores;
    }

    // To do  bien (o un error general): guardo el mensaje flash y vuelvo al perfil (patrón PRG).
    // ": never" indica que esta función nunca vuelve, porque termina con exit
    private function volver(string $mensaje, string $tipo = 'exito'): never
    {
        Sesion::flash($mensaje, $tipo);
        header('Location: /perfil');
        exit;
    }

    /** Guarda lo escrito y los errores en la sesión, y vuelve al perfil, que reabrirá el modal. */
    private function volverConErrores(string $modal, array $datos, array $errores): never
    {
        // PerfilController lee 'formOferta', lo borra y se lo pasa a la plantilla.
        // La plantilla marca ese <template> con data-abrir-al-cargar, y modalFormulario.js lo abre solo
        Sesion::escribir('formOferta', ['modal' => $modal, 'datos' => $datos, 'errores' => $errores]);
        header('Location: /perfil');
        exit;
    }
}