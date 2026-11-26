<?php

namespace App\Services;

use App\Models\RolOpcion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;

class MenuService
{
    /**
     * Opciones de los roles del usuario, sin repetir y en el orden definido en la base.
     *
     * @return Collection<int, RolOpcion>
     */
    public function paraUsuario(Usuario $usuario): Collection
    {
        return RolOpcion::query()
            ->whereHas('roles', fn ($roles) => $roles->whereIn('rol.id_rol', $usuario->roles->modelKeys()))
            ->orderBy('orden')
            ->orderBy('id_opcion')
            ->get();
    }
}
