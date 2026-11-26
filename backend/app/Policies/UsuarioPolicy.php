<?php

namespace App\Policies;

use App\Models\Usuario;

/**
 * Permisos por rol y por propietario del recurso, evaluados en el servidor.
 * Los administradores gestionan usuarios comunes y nunca modifican a otro
 * administrador; cada usuario puede ver y editar sus propios datos permitidos.
 */
class UsuarioPolicy
{
    public function viewAny(Usuario $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function view(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esAdministrador() || $actor->is($usuario);
    }

    public function create(Usuario $actor): bool
    {
        return $actor->esAdministrador();
    }

    public function update(Usuario $actor, Usuario $usuario): bool
    {
        if ($actor->is($usuario)) {
            return true;
        }

        return $actor->esAdministrador() && ! $usuario->esAdministrador();
    }

    public function delete(Usuario $actor, Usuario $usuario): bool
    {
        return $actor->esAdministrador()
            && ! $usuario->esAdministrador()
            && ! $actor->is($usuario);
    }
}
