<?php

namespace App\Policies;

use App\Models\Usuario;

/**
 * Permisos por rol y por propietario del recurso, evaluados en el servidor.
 * Los administradores gestionan usuarios comunes; nunca modifican a otro administrador.
 */
class UsuarioPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function view(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esAdministrador();
    }

    public function create(Usuario $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function update(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esAdministrador() && ! $usuario->esAdministrador();
    }

    public function delete(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esAdministrador()
            && ! $usuario->esAdministrador()
            && ! $actor->is($usuario);
    }
}
