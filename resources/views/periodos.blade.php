@extends('layouts.app')
@section('title', 'Reporte de Accesos Docentes (Periodos)')
@section('actions')
    <div style="display:flex; align-items:center; gap:1rem; flex-wrap:wrap;">
        <span style="font-size:12px; color:#94a3b8;">
            Última actualización: {{ now()->format('d/m/Y H:i') }}
        </span>
<a href="{{ route('periodos.pdf', request()->query()) }}"
   target="_blank">
    ⬇ Descargar críticos PDF
</a>
<a href="{{ route('periodos.pdf.all', request()->query()) }}"
   target="_blank">
    ⬇ Descargar completo PDF
</a>

    </div>
@endsection
@section('content')
  
@php
    $cursosFiltrados = collect($cursos)
        ->filter(fn ($curso) => (float) ($curso['creditos'] ?? 0) > 0)
        ->values();

    // Todos los periodos existentes, ordenados numéricamente.
    $periodosDisponibles = $cursosFiltrados
        ->flatMap(fn ($curso) => array_keys($curso['periodos'] ?? []))
        ->unique()
        ->sort(fn ($a, $b) => (int) $a <=> (int) $b)
        ->values();

    // Obtener el último periodo disponible de cada curso.
    $obtenerUltimoPeriodo = function ($curso) {
        $periodos = collect($curso['periodos'] ?? []);

        if ($periodos->isEmpty()) {
            return null;
        }

        return $periodos->keys()
            ->sort(fn ($a, $b) => (int) $a <=> (int) $b)
            ->last();
    };

    // Porcentaje acumulado del último periodo de cada curso.
    $pctUltimo = function ($curso) use ($obtenerUltimoPeriodo) {
        $ultimo = $obtenerUltimoPeriodo($curso);

        if ($ultimo === null) {
            return null;
        }

        $periodo = $curso['periodos'][$ultimo] ?? null;

        if ($periodo === null) {
            return null;
        }

        return min(
            (float) ($periodo['porcentaje_accesos'] ?? 0),
            100
        );
    };

    // Orden ascendente: menor porcentaje acumulado primero.
    $cursosFiltrados = $cursosFiltrados
        ->sortBy(function ($curso) use ($pctUltimo) {
            $pct = $pctUltimo($curso);

            return $pct === null ? PHP_INT_MAX : $pct;
        })
        ->values();

    $total = $cursosFiltrados->count();

    // Indicadores basados en el último periodo de cada curso.
    $criticos = $cursosFiltrados
        ->filter(function ($curso) use ($pctUltimo) {
            $pct = $pctUltimo($curso);
            return $pct !== null && $pct <= 60;
        })
        ->count();

    $buenos = $cursosFiltrados
        ->filter(function ($curso) use ($pctUltimo) {
            $pct = $pctUltimo($curso);
            return $pct !== null && $pct > 80;
        })
        ->count();

    $porcentajesUltimos = $cursosFiltrados
        ->map(fn ($curso) => $pctUltimo($curso))
        ->filter(fn ($pct) => $pct !== null);

    $promedio = $porcentajesUltimos->isNotEmpty()
        ? round($porcentajesUltimos->avg(), 1)
        : 0;

    $catColors = [
        488 => 'badge-purple',
        489 => 'badge-green',
        490 => 'badge-amber',
    ];
@endphp


    {{-- INDICADORES --}}
    <div class="metric-grid">
        <div class="metric-card purple">
            <div class="metric-label">Total cursos</div>
            <div class="metric-value">{{ $total }}</div>
            <div class="metric-sub">Cursos únicos con créditos válidos</div>
        </div>
        <div class="metric-card red">
            <div class="metric-label">Acceso crítico</div>
            <div class="metric-value">{{ $criticos }}</div>
            <div class="metric-sub">Último periodo ≤ 60 %</div>
        </div>
        <div class="metric-card green">
            <div class="metric-label">Promedio accesos</div>
            <div class="metric-value">{{ $promedio }} %</div>
            <div class="metric-sub">Todos los periodos disponibles</div>
        </div>
    </div>

    {{-- FILTRO POR CATEGORÍAS --}}
    <form method="GET" style="margin-bottom:1rem;">
        <label style="font-weight:600;">Categorías:</label>
        <br>
        <label>
            <input type="checkbox"
                   name="categories[]"
                   value="488"
                   {{ in_array('488', array_map('strval', request('categories', []))) ? 'checked' : '' }}>
            488
        </label>
        <label>
            <input type="checkbox"
                   name="categories[]"
                   value="489"
                   {{ in_array('489', array_map('strval', request('categories', []))) ? 'checked' : '' }}>
            489
        </label>
        <label>
            <input type="checkbox"
                   name="categories[]"
                   value="490"
                   {{ in_array('490', array_map('strval', request('categories', []))) ? 'checked' : '' }}>
            490
        </label>
        <button type="submit">Filtrar</button>
    </form>

    {{-- TABLA PRINCIPAL --}}
    <div class="card">
        <div style="display:flex; justify-content:space-between;
                    align-items:center; margin-bottom:1rem; flex-wrap:wrap;">
            <div style="font-size:11px; color:#94a3b8;">
                <span style="display:inline-block; width:10px; height:10px;
                             background:#fee2e2; border:1px solid #fca5a5;
                             border-radius:2px; margin-right:4px;"></span>
                Crítico ≤ 60 %
                &nbsp;&nbsp;
                <span style="display:inline-block; width:10px; height:10px;
                             background:#fef9c3; border:1px solid #fde047;
                             border-radius:2px; margin-right:4px;"></span>
                Medio 61–80 %
                &nbsp;&nbsp;
                <span style="display:inline-block; width:10px; height:10px;
                             background:#dcfce7; border:1px solid #86efac;
                             border-radius:2px; margin-right:4px;"></span>
                Bueno > 80 %
                &nbsp;&nbsp;
                <em>(según el último periodo: {{ $ultimoPeriodo ?? '—' }})</em>
            </div>
        </div>

        @if($cursosFiltrados->isEmpty())
            <div style="text-align:center; padding:2rem;
                        color:#94a3b8; font-size:13px;">
                No se encontraron datos en el reporte.
                <br>
                <small>Verifica el token, las categorías o los créditos.</small>
            </div>
        @else
            <div class="table-wrap" style="overflow-x:auto;">
                <table style="min-width:1100px; width:100%;
                              border-collapse:collapse;">
                    
<thead>
    <tr>
        <th rowspan="2" style="vertical-align:middle; min-width:200px;">
            Curso
        </th>

        <th rowspan="2" style="vertical-align:middle; min-width:160px;">
            Maestro
        </th>

        @foreach($periodosDisponibles as $numeroPeriodo)
            @php
                $cursoConPeriodo = $cursosFiltrados->first(
                    fn ($curso) => isset($curso['periodos'][$numeroPeriodo])
                );

                $datosPeriodo = $cursoConPeriodo['periodos'][$numeroPeriodo]
                    ?? null;

                $fechaInicio = $datosPeriodo['fecha_inicio_periodo'] ?? null;
                $fechaFin = $datosPeriodo['fecha_fin_periodo'] ?? null;
            @endphp

            <th colspan="3"
                style="text-align:center;
                       background:#ede9fe;
                       color:#4c1d95;
                       border:1px solid #ddd6fe;
                       padding:10px 6px;">
                <div style="font-weight:700;">
                    Periodo {{ $numeroPeriodo }}
                </div>

                <div style="font-size:11px; font-weight:400; margin-top:5px;">
                    {{ $fechaInicio ? \Carbon\Carbon::parse($fechaInicio)->format('d/m/Y') : '—' }}
                    al
                    {{ $fechaFin ? \Carbon\Carbon::parse($fechaFin)->format('d/m/Y') : '—' }}
                </div>
            </th>
        @endforeach
    </tr>

    <tr>
        @foreach($periodosDisponibles as $numeroPeriodo)
            <th style="text-align:center; min-width:100px;">
                Ingresos reales
            </th>

            <th style="text-align:center; min-width:120px;">
                Ingresos esperados
            </th>

            <th style="text-align:center; min-width:100px;">
                % Accesos
            </th>
        @endforeach
    </tr>
</thead>

                    <tbody>
                        @foreach($cursosFiltrados as $curso)
                            
@php
    $pctU = $pctUltimo($curso);

    if ($pctU === null) {
        $rowBg = '#f8fafc';
        $pctColor = '#94a3b8';
    } elseif ($pctU <= 60) {
        $rowBg = '#fff1f1';
        $pctColor = '#dc2626';
    } elseif ($pctU <= 80) {
        $rowBg = '#fefce8';
        $pctColor = '#ca8a04';
    } else {
        $rowBg = '#f0fdf4';
        $pctColor = '#16a34a';
    }
@endphp

                            <tr>
                                {{-- INFORMACIÓN DEL CURSO --}}
                                <td style="vertical-align:middle; background:{{ $rowBg }};">
                                    <div style="font-weight:600; color:#1a1a2e;">
                                        {{ $curso['nombre_curso'] }}
                                    </div>
                                    <div style="font-size:11px; color:#94a3b8;">
                                        ID {{ $curso['courseid'] }}
                                    </div>
                                    @php
                                        $badgeClass =
                                            $catColors[$curso['category'] ?? 0]
                                            ?? 'badge-gray';
                                    @endphp
                                    <div style="margin-top:5px;">
                                        <span class="badge {{ $badgeClass }}">
                                            {{ $curso['category'] ?? 'Sin categoría' }}
                                        </span>
                                    </div>
                                </td>

                                {{-- DOCENTE --}}
                                <td style="vertical-align:middle; color:#64748b;
                                           background:{{ $rowBg }};">
                                    {{ $curso['docente_nombre'] ?? 'Sin asignar' }}
                                </td>

                                {{-- DATOS DE CADA PERIODO --}}
                               
{{-- DATOS DE CADA PERIODO --}}
@foreach($periodosDisponibles as $numeroPeriodo)
    @php
        $periodo = $curso['periodos'][$numeroPeriodo] ?? null;

        $pct = $periodo !== null
            ? min(
                (float) ($periodo['porcentaje_accesos'] ?? 0),
                100
            )
            : null;

        // El color se basa en el último periodo del curso.
        if ($pctU === null) {
            $pctColor = '#94a3b8';
        } elseif ($pctU <= 60) {
            $pctColor = '#dc2626';
        } elseif ($pctU <= 80) {
            $pctColor = '#ca8a04';
        } else {
            $pctColor = '#16a34a';
        }
    @endphp

    @if($periodo)
        {{-- INGRESOS REALES --}}
        <td style="text-align:center; background:{{ $rowBg }};">
            {{ $periodo['ingresos_reales'] ?? 0 }}
        </td>

        {{-- INGRESOS ESPERADOS --}}
        <td style="text-align:center; background:{{ $rowBg }};">
            {{ $periodo['ingresos_esperados'] ?? 0 }}
        </td>

        {{-- PORCENTAJE --}}
        <td style="text-align:center; background:{{ $rowBg }};">
            @if($pct !== null)
                <div style="display:flex; align-items:center;
                            justify-content:center; gap:6px;">
                    <div style="width:45px; height:6px;
                                background:#e2e8f0;
                                border-radius:999px; overflow:hidden;">
                        <div style="width:{{ $pct }}%;
                                    height:100%;
                                    background:{{ $pctColor }};
                                    border-radius:999px;">
                        </div>
                    </div>

                    <span style="font-weight:600;
                                 color:{{ $pctColor }};
                                 font-size:12px;">
                        {{ number_format($pct, 1) }} %
                    </span>
                </div>
            @else
                —
            @endif
        </td>
    @else
        {{-- EL CURSO NO TIENE DATOS EN ESTE PERIODO --}}
        @for($i = 0; $i < 3; $i++)
            <td style="text-align:center;
                       color:#94a3b8;
                       background:{{ $rowBg }};">
                —
            </td>
        @endfor
    @endif
@endforeach

                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection