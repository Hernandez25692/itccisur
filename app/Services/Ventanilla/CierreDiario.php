<?php

namespace App\Services\Ventanilla;

use App\Models\Ventanilla\Ingreso;
use App\Models\Ventanilla\Receptor;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * El cierre de un día, de ingresos o de retornos: todos los registros y su clasificación por
 * receptor y código.
 * Con un receptor, contiene únicamente lo de esa persona.
 */
class CierreDiario
{
    /** @var Collection<int, Receptor> */
    public readonly Collection $receptores;

    /** @var Collection<int, Ingreso> ingresos o retornos, en el orden de Hoja1 */
    public readonly Collection $ingresos;

    public function __construct(
        public readonly CarbonInterface $fecha,
        public readonly ?Receptor $receptor = null,
        public readonly string $tipo = 'ingresos',
    ) {
        // Un receptor inactivo sigue saliendo en los días en que sí trabajó
        $this->receptores = $receptor
            ? collect([$receptor])
            : Receptor::where('activo', true)
                ->orWhereHas($tipo, fn ($q) => $q->whereDate('fecha_corte', $fecha))
                ->orderBy('alias')
                ->get();

        $porReceptor = config("ventanilla.tipos.{$tipo}.modelo")::whereDate('fecha_corte', $fecha)
            ->whereIn('receptor_id', $this->receptores->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('receptor_id');

        $this->ingresos = $this->receptores
            ->flatMap(fn (Receptor $r) => ($porReceptor[$r->id] ?? collect())->each->setRelation('receptor', $r))
            ->values();
    }

    /** @return list<string> */
    public function codigos(): array
    {
        return self::codigosDe($this->tipo);
    }

    /** @return list<string> */
    public static function codigosDe(string $tipo): array
    {
        return array_map('strval', array_keys(config("ventanilla.tipos.{$tipo}.codigos")));
    }

    /** @return Collection<int, Ingreso> */
    public function memorizado(Receptor $receptor, string $codigo): Collection
    {
        return $this->ingresos
            ->filter(fn (Ingreso $i) => $i->receptor_id === $receptor->id && $i->codigo === $codigo)
            ->values();
    }

    /**
     * Una hoja por receptor y código, aunque no haya tenido movimiento.
     *
     * @return Collection<int, array{receptor: Receptor, codigo: string, ingresos: Collection}>
     */
    public function memorizados(?string $soloCodigo = null): Collection
    {
        $codigos = $soloCodigo ? [$soloCodigo] : $this->codigos();

        return $this->receptores->flatMap(fn (Receptor $receptor) => array_map(fn (string $codigo) => [
            'receptor' => $receptor,
            'codigo' => $codigo,
            'ingresos' => $this->memorizado($receptor, $codigo),
        ], $codigos))->values();
    }

    public function total(): float
    {
        return round((float) $this->ingresos->sum('subtotal'), 2);
    }

    public function nombreArchivo(string $extension): string
    {
        $de = $this->receptor ? ' '.$this->receptor->alias : '';

        $titulo = config("ventanilla.tipos.{$this->tipo}.archivo");

        return "{$titulo}{$de} {$this->fecha->format('d-m-Y')}.{$extension}";
    }
}
