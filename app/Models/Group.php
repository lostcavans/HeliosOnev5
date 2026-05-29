<?php

namespace App\Models;

/**
 * Alias de compatibilidad.
 *
 * La base usa la tabla "grupo" y el modelo real es Grupo.
 * Algunos controllers usan App\Models\Group, por eso este alias evita errores.
 */
class Group extends Grupo
{
}
