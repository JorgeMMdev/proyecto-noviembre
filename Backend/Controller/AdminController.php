<?php

namespace App\Controller;

use App\Helpers\Acceso;

class AdminController
{
    public function index(): void
    {
        Acceso::exigirAdmin();

        header('Location: /categorias');
        exit;
    }
}