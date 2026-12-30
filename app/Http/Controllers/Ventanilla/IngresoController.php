<?php

namespace App\Http\Controllers\Ventanilla;

use App\Http\Controllers\Controller;
use App\Models\Ventanilla\Receptor;
use App\Services\Ventanilla\CierreDiario;
use App\Services\Ventanilla\CierreExcel;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class IngresoController extends Controller
{
    /** Clave en config('ventanilla.tipos') */
    protected string $tipo = 'ingresos';

    public function index(Request $request)
    {
        $consolidado = $this->veConsolidado($request);

        if (! $consolidado && ! $this->receptorPropio($request)) {
            return view('ventanilla.control.sin-receptor', $this->textos());
        }

        $cierre = $this->cierre($request);

        return view($consolidado ? 'ventanilla.control.consolidado' : 'ventanilla.control.captura', $this->textos() + [
            'cierre' => $cierre,
            'codigos' => $cierre->codigos(),
            'receptores' => $consolidado ? Receptor::orderBy('alias')->get() : collect(),
        ]);
    }

    /** Guarda filas nuevas, corregidas y eliminadas del receptor en un solo paso. */
    public function guardar(Request $request): JsonResponse
    {
        $receptor = $this->receptorPropio($request);
        abort_unless($receptor, 403);

        $datos = $request->validate([
            'fecha_corte' => ['required', 'date_format:Y-m-d'],
            'filas' => ['present', 'array', 'max:1000'],
            'filas.*.id' => ['nullable', 'integer', 'distinct'],
            'filas.*.no_recibo' => ['required', 'regex:/^\d{1,20}$/'],
            'filas.*.codigo' => ['required', Rule::in(CierreDiario::codigosDe($this->tipo))],
            'filas.*.banco' => ['required', Rule::in(config('ventanilla.bancos'))],
            'filas.*.fecha_pago' => ['required', 'date_format:Y-m-d', 'before_or_equal:fecha_corte'],
            'filas.*.subtotal' => ['required', 'decimal:0,2', 'gt:0', 'max:9999999999'],
            'filas.*.presentacion' => ['required', 'string', 'max:30'],
            'eliminados' => ['array'],
            'eliminados.*' => ['integer'],
        ], [
            'filas.*.no_recibo.regex' => 'El No. Recibo debe llevar solo números.',
            'filas.*.fecha_pago.before_or_equal' => 'La fecha de pago no puede ser posterior a la del reporte.',
        ], [
            'filas.*.no_recibo' => 'No. Recibo',
            'filas.*.codigo' => 'código',
            'filas.*.banco' => 'banco',
            'filas.*.fecha_pago' => 'fecha de pago',
            'filas.*.subtotal' => mb_strtolower($this->textos()['config']['monto']),
            'filas.*.presentacion' => 'presentación',
        ]);

        $ids = DB::transaction(function () use ($datos, $receptor) {
            $propios = fn () => $receptor->{$this->tipo}()->whereDate('fecha_corte', $datos['fecha_corte']);

            $propios()->whereIn('id', $datos['eliminados'] ?? [])->delete();
            $existentes = $propios()->get()->keyBy('id');

            return array_map(function (array $fila) use ($datos, $receptor, $existentes) {
                $id = $fila['id'] ?? null;
                unset($fila['id']);

                if (! $id) {
                    return $receptor->{$this->tipo}()->create($fila + ['fecha_corte' => $datos['fecha_corte']])->id;
                }

                // Ya no existe (se borró en otra pestaña) o no es de este receptor
                if (! $existentes->has($id)) {
                    throw ValidationException::withMessages([
                        'fecha_corte' => 'Este cierre cambió en otra ventana. Recargue la página antes de guardar.',
                    ]);
                }

                $existentes[$id]->update($fila);

                return $id;
            }, array_values($datos['filas']));
        });

        $repetidos = $this->textos()['config']['modelo']::whereIn('no_recibo', array_column($datos['filas'], 'no_recibo'))
            ->groupBy('no_recibo')
            ->havingRaw('count(*) > 1')
            ->pluck('no_recibo');

        return response()->json(['ids' => $ids, 'repetidos' => $repetidos]);
    }

    public function imprimir(Request $request)
    {
        return view('ventanilla.control.documento', $this->documento($request) + ['pdf' => false]);
    }

    public function pdf(Request $request)
    {
        $documento = $this->documento($request);

        // dompdf guarda aquí las medidas de las fuentes y no crea la carpeta por su cuenta
        if (! is_dir(storage_path('fonts'))) {
            mkdir(storage_path('fonts'), 0755, true);
        }

        return Pdf::setOption(['chroot' => [base_path(), config('ventanilla.fuentes')], 'isFontSubsettingEnabled' => true])
            ->loadView('ventanilla.control.documento', $documento + ['pdf' => true])
            ->setPaper('letter')
            ->download($documento['cierre']->nombreArchivo('pdf'));
    }

    public function excel(Request $request, CierreExcel $excel)
    {
        $cierre = $this->cierre($request);

        return response()->streamDownload(
            fn () => print $excel->generar($cierre),
            $cierre->nombreArchivo('xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    /** Con código: solo ese memorizado. Sin código: Hoja1 y todos los memorizados. */
    private function documento(Request $request): array
    {
        $request->validate(['codigo' => ['nullable', Rule::in(CierreDiario::codigosDe($this->tipo))]]);

        $cierre = $this->cierre($request);
        $codigo = $request->query('codigo');

        return [
            'cierre' => $cierre,
            // El archivo de retornos no lleva Hoja1
            'conHoja1' => ! $codigo && $this->tipo === 'ingresos',
            'memorizados' => $cierre->memorizados($codigo),
        ];
    }

    private function cierre(Request $request): CierreDiario
    {
        $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'],
            'receptor' => ['nullable', 'integer'],
        ]);

        if ($this->veConsolidado($request)) {
            $receptor = $request->filled('receptor') ? Receptor::findOrFail($request->query('receptor')) : null;
        } else {
            $receptor = $this->receptorPropio($request);
            abort_unless($receptor, 403);
        }

        return new CierreDiario(Carbon::parse($request->query('fecha') ?: today()), $receptor, $this->tipo);
    }

    /** El rol receptor solo ve lo suyo; cualquier otro rol con permiso para la vista ve el consolidado. */
    private function veConsolidado(Request $request): bool
    {
        $usuario = $request->user();

        return $usuario->hasRole('admin_ti')
            || $usuario->roles->where('name', '!=', 'receptor')
                ->contains(fn ($rol) => $rol->hasPermissionTo("ver ventanilla_{$this->tipo}"));
    }

    private function textos(): array
    {
        return ['tipo' => $this->tipo, 'config' => config("ventanilla.tipos.{$this->tipo}")];
    }

    private function receptorPropio(Request $request): ?Receptor
    {
        return Receptor::where('user_id', $request->user()->id)->where('activo', true)->first();
    }
}
