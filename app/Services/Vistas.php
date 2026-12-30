<?php

namespace App\Services;

use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Qué vistas del sistema puede abrir cada rol (config/vistas.php + permisos "ver <clave>"). */
class Vistas
{
    public const PREFIJO = 'ver ';

    /** Registra las vistas nuevas con su reparto inicial. Las que ya existen no se tocan. */
    public static function sincronizar(): void
    {
        foreach (config('vistas.vistas') as $clave => $vista) {
            $nombre = self::PREFIJO.$clave;

            if (Permission::where('name', $nombre)->where('guard_name', 'web')->exists()) {
                continue;
            }

            $permiso = Permission::create(['name' => $nombre, 'guard_name' => 'web']);
            $permiso->syncRoles(array_map(fn ($rol) => Role::findOrCreate($rol, 'web'), $vista['roles']));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /** Menú de un usuario: solo lo que puede abrir, con la opción actual marcada. */
    public static function menu(User $usuario): array
    {
        $menu = [];

        foreach (config('vistas.menu') as $seccion => $opciones) {
            foreach ($opciones as $opcion) {
                $permitida = match ($opcion['vista']) {
                    null => true,
                    'admin' => $usuario->hasRole('admin_ti'),
                    default => $usuario->can(self::PREFIJO.$opcion['vista']),
                };

                if ($permitida) {
                    $menu[$seccion][] = $opcion + [
                        'actual' => request()->routeIs(...($opcion['activo'] ?? [$opcion['ruta']]))
                            && ! (isset($opcion['excepto']) && request()->routeIs($opcion['excepto'])),
                    ];
                }
            }
        }

        return $menu;
    }
}
