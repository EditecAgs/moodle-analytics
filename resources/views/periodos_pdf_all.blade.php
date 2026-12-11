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
            border-bottom: 2px solid #1a1a2e;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
        }

        .header-table td {
            border: none;
            padding: 0;
        }

        .header h1 {
            font-size: 16px;
            font-weight: bold;
            color: #1a1a2e;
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
            background: #f1f5f9;
            border-left: 3px solid #1a1a2e;
        }

        .summary span {
            font-weight: bold;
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

        .report thead tr:first-child {
            background: #1a1a2e;
            color: #fff;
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
            background: #ede9fe;
            color: #4c1d95;
            border: 1px solid #c4b5fd;
            font-size: 8px;
            padding: 5px 2px;
        }

        .report th.period-heading .period-dates {
            font-size: 6px;
            font-weight: normal;
            margin-top: 3px;
            color: #5b21b6;
        }

        .report th.subheading {
            background: #f8fafc;
            color: #334155;
            font-size: 6.5px;
            padding: 5px 2px;
        }

        .report td {
            padding: 5px 3px;
            border: 1px solid #e2e8f0;
            text-align: center;
            vertical-align: middle;
            font-size: 7px;
            overflow-wrap: break-word;
        }

        .report tbody tr {
            page-break-inside: avoid;
        }

        .course-cell {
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

        .teacher-cell {
            text-align: left !important;
        }

        .row-red td {
            background: #fff1f1;
            border-bottom-color: #fecaca;
        }

        .row-yellow td {
            background: #fefce8;
            border-bottom-color: #fde68a;
        }

        .row-green td {
            background: #f0fdf4;
            border-bottom-color: #bbf7d0;
        }

        .row-neutral td {
            background: #f8fafc;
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
    $cursos = collect($cursos);

    $periodosDisponibles = $cursos
        ->flatMap(fn ($curso) => array_keys($curso['periodos'] ?? []))
        ->unique()
        ->sort(fn ($a, $b) => (int) $a <=> (int) $b)
        ->values();

    $obtenerUltimo = function ($curso) {
        $periodos = collect($curso['periodos'] ?? [])
            ->sortKeys();

        return $periodos->isNotEmpty()
            ? $periodos->last()
            : null;
    };
@endphp

<div class="header">
    <table class="header-table">
        <tr>
            <td>
                <h1>Reporte Completo de Accesos Docentes por Periodos</h1>

                <div class="subtitle">
                    Todos los cursos con créditos válidos,
                    agrupados por periodo y ordenados por criticidad.
                </div>
            </td>

            <td class="meta">
                Generado: {{ now()->format('d/m/Y H:i') }}<br>
                TecNM Campus Aguascalientes
            </td>
        </tr>
    </table>
</div>

<div class="summary">
    Total: <span>{{ $cursos->count() }}</span>
    curso(s) con créditos válidos.
    Periodos incluidos: <span>{{ $periodosDisponibles->count() }}</span>.
</div>

<table class="legend">
    <tr>
        <td>
            <span class="dot"
                  style="background:#fecaca; border:1px solid #f87171;"></span>
            Crítico ≤ 60 %
        </td>

        <td>
            <span class="dot"
                  style="background:#fde68a; border:1px solid #fbbf24;"></span>
            Medio > 60 % y ≤ 80 %
        </td>

        <td>
            <span class="dot"
                  style="background:#bbf7d0; border:1px solid #4ade80;"></span>
            Bueno > 80 %
        </td>

        <td>
            <strong>Colores según el último periodo de cada curso.</strong>
        </td>
    </tr>
</table>

@if($cursos->isEmpty())

    <p style="text-align:center; color:#94a3b8; padding:30px;">
        No hay cursos registrados con créditos válidos.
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
                        fn ($curso) => isset($curso['periodos'][$numeroPeriodo])
                    );

                    $datosPeriodo = $cursoConPeriodo['periodos'][$numeroPeriodo]
                        ?? null;

                    $fechaInicio = $datosPeriodo['fecha_inicio_periodo'] ?? null;
                    $fechaFin = $datosPeriodo['fecha_fin_periodo'] ?? null;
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

                if ($pctUltimo === null) {
                    $rowClass = 'row-neutral';
                } elseif ($pctUltimo <= 60) {
                    $rowClass = 'row-red';
                } elseif ($pctUltimo <= 80) {
                    $rowClass = 'row-yellow';
                } else {
                    $rowClass = 'row-green';
                }
            @endphp

            <tr class="{{ $rowClass }}">
                <td class="course-cell">
                    <div class="course-name">
                        {{ $curso['nombre_curso'] ?? 'Sin nombre' }}
                    </div>

                    <div class="course-id">
                        ID {{ $curso['courseid'] ?? '—' }}
                        <br>
                        Categoría: {{ $curso['category'] ?? '—' }}
                    </div>
                </td>

                <td class="teacher-cell">
                    {{ $curso['docente_nombre'] ?? 'Sin asignar' }}
                </td>

                @foreach($periodosDisponibles as $numeroPeriodo)

                    @php
                        $periodo = $curso['periodos'][$numeroPeriodo] ?? null;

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
