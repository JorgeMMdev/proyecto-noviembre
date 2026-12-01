<?php

namespace App\Controller\Api;

use App\DAO\CategoriaDAOImplements;
use App\Helpers\Respuesta;

class CategoriasController
{
    // GET /api/categorias  (pública: la usan el registro y el panel de admin)
 public function index(): void
{
    $categoriaDAO = new CategoriaDAOImplements();
    $datos = [];

    foreach ($categoriaDAO->listar() as $c) {
        $datos[] = [
            'id'          => $c->getIdCategoria(),
            'nombre'      => $c->getNombreCategoria(),
            'descripcion' => $c->getDescripcion(),
            'servicios'   => $categoriaDAO->contarServicios($c->getIdCategoria()),
        ];
    }

    Respuesta::json($datos);
}

}