<?php

namespace App\Http\Controllers;

use App\Services\MoodleService;
use Barryvdh\DomPDF\Facade\Pdf;

class DocentesControllerPeriodos extends Controller
{
    public function __construct(protected MoodleService $moodle)
    {
    }

    /**
     * Mostrar el reporte agrupado por curso y periodo.
     */
    public function index()
    {
        $categoryIds = request()->input('categories', []);

        $cursos = $this->getCursosAgrupados($categoryIds);

        return view('periodos', compact('cursos'));
    }

    /**
     * Descargar PDF de todos los cursos.
     */

public function exportPdfAll()
{
    $categoryIds = request()->input('categories', []);

    $cursos = collect($this->getCursosAgrupados($categoryIds))
        ->filter(fn ($curso) => (float) ($curso['creditos'] ?? 0) > 0)
        ->map(function ($curso) {
            $periodos = collect($curso['periodos'] ?? [])
                ->sortKeys();

            $ultimo = $periodos->last();

            $curso['_porcentaje_ultimo'] = $ultimo !== null
                ? (float) ($ultimo['porcentaje_accesos'] ?? 0)
                : null;

            return $curso;
        })
        ->sortBy(function ($curso) {
            return $curso['_porcentaje_ultimo'] ?? PHP_INT_MAX;
        })
        ->values()
        ->toArray();

    $pdf = Pdf::loadView('periodos_pdf_all', [
        'cursos' => $cursos,
    ])->setPaper('a3', 'landscape');

    return $pdf->download(
        'reporte-completo-' . now()->format('Y-m-d') . '.pdf'
    );
}

    /**
     * Descargar PDF de cursos críticos.
     */

public function exportPdf()
{
    $categoryIds = request()->input('categories', []);

    $cursos = collect($this->getCursosAgrupados($categoryIds))
        ->filter(fn ($curso) => (float) ($curso['creditos'] ?? 0) > 0)
        ->map(function ($curso) {
            $periodos = collect($curso['periodos'] ?? [])
                ->sort(fn ($a, $b) =>
                    (int) ($a['periodo'] ?? 0)
                    <=> (int) ($b['periodo'] ?? 0)
                );

            if ($periodos->isEmpty()) {
                return null;
            }

            // Obtener los datos del último periodo.
            $ultimo = $periodos->last();

            // Preparar los campos que utiliza el Blade del PDF.
            $curso['porcentaje_accesos'] = (float) (
                $ultimo['porcentaje_accesos'] ?? 0
            );

            $curso['ingresos_reales'] =
                $ultimo['ingresos_reales'] ?? 0;

            $curso['ingresos_esperados'] =
                $ultimo['ingresos_esperados'] ?? 0;

            $curso['semanas_habiles'] =
                $ultimo['semanas_habiles']
                ?? $curso['semanas_habiles']
                ?? 0;

            return $curso;
        })
        ->filter(function ($curso) {
            return $curso !== null
                && $curso['porcentaje_accesos'] <= 60;
        })
        ->sortBy('porcentaje_accesos')
        ->values()
        ->all();

    $pdf = Pdf::loadView('periodos_pdf', [
        'cursos' => $cursos,
    ])->setPaper('a4', 'landscape');

    return $pdf->download(
        'reporte-criticos-' . now()->format('Y-m-d') . '.pdf'
    );
}




    /**
     * Descargar PDF con la gráfica de porcentajes.
     *
     * Conserva los porcentajes reales, incluso cuando superan 100 %.
     */
    public function exportPdfBarChart()
    {
        $categoryIds = request()->input('categories', []);

        $reporte = $this->moodle
            ->getReporteAccesosDocentesPeriodos($categoryIds);

        $cursos = collect($reporte)
            ->map(function ($curso) {
                $curso['porcentaje_accesos'] =
                    (float) $curso['porcentaje_accesos'];

                return $curso;
            })
            ->sortBy('porcentaje_accesos')
            ->values();

        $cursosValidos = $cursos
            ->where('creditos', '>', 0)
            ->values();

        $rangos = [
            'menos_25' => [
                'label' => '< 25%',
                'cursos' => [],
                'count' => 0,
                'color' => '#dc2626',
                'icon' => '🔴',
            ],
            'entre_25_50' => [
                'label' => '25% - 50%',
                'cursos' => [],
                'count' => 0,
                'color' => '#f59e0b',
                'icon' => '🟠',
            ],
            'entre_50_75' => [
                'label' => '50% - 75%',
                'cursos' => [],
                'count' => 0,
                'color' => '#eab308',
                'icon' => '🟡',
            ],
            'entre_75_100' => [
                'label' => '75% - 100%',
                'cursos' => [],
                'count' => 0,
                'color' => '#10b981',
                'icon' => '🟢',
            ],
            'mas_100' => [
                'label' => '> 100%',
                'cursos' => [],
                'count' => 0,
                'color' => '#3b82f6',
                'icon' => '🔵',
            ],
        ];

        foreach ($cursosValidos as $curso) {
            $pct = (float) $curso['porcentaje_accesos'];

            if ($pct < 25) {
                $clave = 'menos_25';
            } elseif ($pct < 50) {
                $clave = 'entre_25_50';
            } elseif ($pct < 75) {
                $clave = 'entre_50_75';
            } elseif ($pct <= 100) {
                $clave = 'entre_75_100';
            } else {
                $clave = 'mas_100';
            }

            $rangos[$clave]['cursos'][] = $curso;
            $rangos[$clave]['count']++;
        }

        $totalCursos = $cursosValidos->count();

        $pdf = Pdf::loadView('docentes_pdf_barchart', [
            'rangos' => $rangos,
            'totalCursos' => $totalCursos,
        ])->setPaper('a4', 'landscape');

        return $pdf->download(
            'reporte-grafico-' . now()->format('Y-m-d') . '.pdf'
        );
    }

    /**
     * Obtener cursos agrupados para la tabla principal.
     *
     * Cada curso aparece una sola vez y contiene sus periodos.
     */
    
private function getCursosAgrupados(array $categoryIds): array
{
    $reporte = $this->moodle
        ->getReporteAccesosDocentesPeriodos($categoryIds);

    return collect($reporte)
        ->groupBy('courseid')
        ->map(function ($registros) {
            $primero = $registros->first();

            $ordenados = $registros
                ->sortBy(fn ($r) => (int) $r['periodo'])
                ->values();

            $acumReales = 0;
            $acumEsperados = 0;
            $periodos = [];

            foreach ($ordenados as $registro) {
                // Acumular los ingresos hasta este periodo.
                $acumReales += (int) ($registro['ingresos_reales'] ?? 0);
                $acumEsperados += (int) ($registro['ingresos_esperados'] ?? 0);

                $registro['ingresos_reales_periodo'] =
                    (int) ($registro['ingresos_reales'] ?? 0);

                $registro['ingresos_esperados_periodo'] =
                    (int) ($registro['ingresos_esperados'] ?? 0);

                $registro['ingresos_reales'] = $acumReales;
                $registro['ingresos_esperados'] = $acumEsperados;

                $registro['porcentaje_accesos'] = $acumEsperados > 0
                    ? round(($acumReales / $acumEsperados) * 100, 2)
                    : 0;

                $periodos[(int) $registro['periodo']] = $registro;
            }

            return [
                'courseid' => $primero['courseid'],
                'nombre_curso' => $primero['nombre_curso'],
                'category' => $primero['category'],
                'creditos' => $primero['creditos'],
                'docente_nombre' => $primero['docente_nombre'] ?? 'Sin asignar',
                'semanas_habiles' => $primero['semanas_habiles'] ?? 0,
                'periodos' => $periodos,
            ];
        })
        ->values()
        ->toArray();
}


    /**
     * Obtener el reporte original para los PDF existentes.
     *
     * Limita los porcentajes a 100 %, como en el controlador original.
     */
    private function getCursosProcesados(array $categoryIds): array
    {
        $reporte = $this->moodle
            ->getReporteAccesosDocentesPeriodos($categoryIds);

        return collect($reporte)
            ->map(function ($curso) {
                $curso['porcentaje_accesos'] = min(
                    (float) $curso['porcentaje_accesos'],
                    100
                );

                return $curso;
            })
            ->sortBy('porcentaje_accesos')
            ->values()
            ->toArray();
    }
}
