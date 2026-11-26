<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\OpcionMenuResource;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MenuController extends Controller
{
    public function index(Request $request, MenuService $menu): AnonymousResourceCollection
    {
        return OpcionMenuResource::collection($menu->paraUsuario($request->user()));
    }
}
