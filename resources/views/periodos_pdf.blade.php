<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">

    <style>
        @page {
            size: A3 landscape;
            margin: 15px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #1a1a2e;
        }

        .header {
            width: 100%;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #dc2626;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            padding: 0;
            vertical-align: top;
        }

        .header h1 {
            font-size: 16px;
            font-weight: bold;
            color: #dc2626;
        }

        .meta {
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }

        .subtitle {
            margin-top: 4px;
            color: #64748b;
            font-size: 9px;
        }

        .summary {
            margin-bottom: 10px;
            padding: 8px 12px;
            background: #fff1f1;
            border-left: 3px solid #dc2626;
        }

        .summary span {
            font-weight: bold;
            color: #dc2626;
        }

        .legend {
            width: 100%;
            margin-bottom: 10px;
            font-size: 9px;
        }

        .legend td {
            border: none;
            padding: 2px 10px 2px 0;
        }

        .dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            margin-right: 4px;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report thead {
            display: table-header-group;
        }

        .report th {
            padding: 6px 3px;
            border: 1px solid #d1d5db;
            text-align: center;
            font-size: 7px;
            font-weight: bold;
            vertical-align: middle;
            overflow-wrap: break-word;
        }

        .report th.course-heading {
            background: #1a1a2e;
            color: #fff;
        }

        .report th.period-heading {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            font-size: 8px;
            padding: 5px 2px;
        }

        .report th.period-heading .period-dates {
            font-size: 6px;
            font-weight: normal;
            margin-top: 3px;
            color: #991b1b;
        }

        .report th.subheading {
            background: #fff7f7;
            color: #7f1d1d;
            font-size: 6.5px;
            padding: 5px 2px;
        }

        .report td {
            padding: 5px 3px;
            border: 1px solid #fecaca;
            text-align: center;
            vertical-align: middle;
            font-size: 7px;
            overflow-wrap: break-word;
        }

        .report tbody tr {
            page-break-inside: avoid;
        }

        .course-cell,
        .teacher-cell {
            text-align: left !important;
        }

        .course-name {
            font-weight: bold;
            font-size: 8px;
            overflow-wrap: break-word;
        }

        .course-id {
            margin-top: 3px;
            color: #64748b;
            font-size: 7px;
        }

        .row-red td {
            background: #fff1f1;
        }

        .period-red {
            color: #dc2626;
            font-weight: bold;
        }

        .period-yellow {
            color: #ca8a04;
            font-weight: bold;
        }

        .period-green {
            color: #16a34a;
            font-weight: bold;
        }

        .empty-message {
            text-align: center;
            color: #94a3b8;
            padding: 30px;
        }

        .footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 8px;
            text-align: right;
        }
    </style>
</head>

<body>

@php
    $cursos = collect($cursos ?? []);

    /*
     * Obtener el último periodo numérico.
     * El porcentaje usado para clasificar y ordenar
     * corresponde exclusivamente a ese periodo.
     */
    $obtenerUltimo = function ($curso) {
        $periodos = collect($curso['periodos'] ?? [])
            ->sort(fn ($a, $b) =>
                (int) ($a['periodo'] ?? 0)
                <=> (int) ($b['periodo'] ?? 0)
            );

        return $periodos->isNotEmpty()
            ? $periodos->last()
            : null;
    };

    /*
     * Garantizar que el PDF solo contenga cursos
     * con créditos válidos y porcentaje final <= 60 %.
     */
    $cursos = $cursos
        ->filter(fn ($curso) =>
            (float) ($curso['creditos'] ?? 0) > 0
        )
        ->filter(function ($curso) use ($obtenerUltimo) {
            $ultimo = $obtenerUltimo($curso);

            return $ultimo !== null
                && isset($ultimo['porcentaje_accesos'])
                && (float) $ultimo['porcentaje_accesos'] <= 60;
        })
        ->sortBy(function ($curso) use ($obtenerUltimo) {
            return (float) $obtenerUltimo($curso)['porcentaje_accesos'];
        })
        ->values();

    $periodosDisponibles = $cursos
        ->flatMap(fn ($curso) =>
            array_keys($curso['periodos'] ?? [])
        )
        ->unique()
        ->sort(fn ($a, $b) => (int) $a <=> (int) $b)
        ->values();
@endphp

<div class="header">
    <table class="header-table">
        <tr>
            <td style="width:70%;">
                <h1>Reporte de Accesos Críticos por Periodos</h1>

                <div class="subtitle">
                    Cursos con créditos válidos cuyo porcentaje acumulado
                    de accesos en el último periodo es menor o igual al 60 %.
                </div>
            </td>

            <td class="meta" style="width:30%;">
                Generado: {{ now()->format('d/m/Y H:i') }}<br>
                TecNM Campus Aguascalientes
            </td>
        </tr>
    </table>
</div>

<div class="summary">
    Total de cursos críticos:
    <span>{{ $cursos->count() }}</span>.
    Periodos incluidos:
    <span>{{ $periodosDisponibles->count() }}</span>.
    Criterio: porcentaje del último periodo ≤ 60 %.
</div>

@if($cursos->isEmpty())

    <p class="empty-message">
        No hay cursos críticos con créditos válidos.
    </p>

@else

<table class="report">
    <thead>
        <tr>
            <th class="course-heading" rowspan="2" style="width:15%;">
                Curso
            </th>

            <th class="course-heading" rowspan="2" style="width:9%;">
                Maestro
            </th>

            @foreach($periodosDisponibles as $numeroPeriodo)
                @php
                    $cursoConPeriodo = $cursos->first(
                        fn ($curso) =>
                            isset($curso['periodos'][$numeroPeriodo])
                    );

                    $datosPeriodo =
                        $cursoConPeriodo['periodos'][$numeroPeriodo] ?? null;

                    $fechaInicio =
                        $datosPeriodo['fecha_inicio_periodo'] ?? null;

                    $fechaFin =
                        $datosPeriodo['fecha_fin_periodo'] ?? null;
                @endphp

                <th class="period-heading" colspan="3">
                    <div>Periodo {{ $numeroPeriodo }}</div>

                    <div class="period-dates">
                        {{ $fechaInicio
                            ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y')
                            : '—' }}
                        al
                        {{ $fechaFin
                            ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y')
                            : '—' }}
                    </div>
                </th>
            @endforeach
        </tr>

        <tr>
            @foreach($periodosDisponibles as $numeroPeriodo)
                <th class="subheading">Ingresos reales</th>
                <th class="subheading">Ingresos esperados</th>
                <th class="subheading">% Accesos</th>
            @endforeach
        </tr>
    </thead>

    <tbody>
        @foreach($cursos as $curso)
            @php
                $ultimo = $obtenerUltimo($curso);

                $pctUltimo = $ultimo !== null
                    ? (float) ($ultimo['porcentaje_accesos'] ?? 0)
                    : null;
            @endphp

            <tr class="row-red">
                <td class="course-cell">
                    <div class="course-name">
                        {{ $curso['nombre_curso'] ?? 'Sin nombre' }}
                    </div>

                </td>

                <td class="teacher-cell">
                    {{ $curso['docente_nombre'] ?? 'Sin asignar' }}
                </td>

                @foreach($periodosDisponibles as $numeroPeriodo)
                    @php
                        $periodo =
                            $curso['periodos'][$numeroPeriodo] ?? null;

                        $pct = $periodo !== null
                            ? (float) ($periodo['porcentaje_accesos'] ?? 0)
                            : null;

                        if ($pct === null) {
                            $pctClass = '';
                        } elseif ($pct <= 60) {
                            $pctClass = 'period-red';
                        } elseif ($pct <= 80) {
                            $pctClass = 'period-yellow';
                        } else {
                            $pctClass = 'period-green';
                        }
                    @endphp

                    @if($periodo !== null)
                        <td>
                            {{ $periodo['ingresos_reales'] ?? 0 }}
                        </td>

                        <td>
                            {{ $periodo['ingresos_esperados'] ?? 0 }}
                        </td>

                        <td class="{{ $pctClass }}">
                            {{ number_format($pct, 1) }} %
                        </td>
                    @else
                        @for($i = 0; $i < 3; $i++)
                            <td style="color:#94a3b8;">—</td>
                        @endfor
                    @endif
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>

@endif

<div class="footer">
    Sistema de Monitoreo EaD · TecNM Campus Aguascalientes
</div>

</body>
</html>
