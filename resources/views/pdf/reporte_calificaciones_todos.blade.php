<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte general de calificaciones</title>

    <style>
        @page {
            size: A4 landscape;
            margin: 15px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9px;
            color: #1e293b;
            line-height: 1.4;
        }

        .header {
            display: table;
            width: 100%;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 2px solid #1e293b;
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }

        .header-right {
            text-align: right;
            color: #64748b;
            font-size: 8px;
        }

        h1 {
            font-size: 16px;
            margin-bottom: 4px;
        }

        .subtitle {
            font-size: 8px;
            color: #64748b;
        }

        .stats {
            width: 100%;
            margin-bottom: 12px;
            border-collapse: separate;
            border-spacing: 5px 0;
        }

        .stats td {
            padding: 8px;
            text-align: center;
            border-radius: 5px;
            font-weight: bold;
        }

        .stat-red {
            background: #fee2e2;
            color: #991b1b;
        }

        .stat-yellow {
            background: #fef3c7;
            color: #92400e;
        }

        .stat-green {
            background: #dcfce7;
            color: #166534;
        }

        .stat-total {
            background: #e2e8f0;
            color: #1e293b;
        }

        .stat-number {
            display: block;
            font-size: 17px;
        }

        .stat-label {
            font-size: 8px;
            text-transform: uppercase;
        }

        .legend {
            margin-bottom: 10px;
            font-size: 8px;
        }

        .legend span {
            display: inline-block;
            margin-right: 14px;
        }

        .dot {
            display: inline-block;
            width: 8px;
            height: 8px;
            margin-right: 4px;
            border-radius: 2px;
        }

        table.report {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .report thead {
            display: table-header-group;
        }

        .report thead tr {
            background: #1e293b;
            color: white;
        }

        .report th {
            padding: 7px 5px;
            font-size: 7px;
            text-align: left;
            text-transform: uppercase;
            border: 1px solid #334155;
        }

        .report td {
            padding: 6px 5px;
            vertical-align: top;
            overflow-wrap: break-word;
            border: 1px solid #e2e8f0;
            font-size: 7px;
        }

        .row-error {
            background: #fff1f2;
        }

        .row-warning {
            background: #fffbeb;
        }

        .row-success {
            background: #f0fdf4;
        }

        .curso-nombre {
            font-weight: bold;
            font-size: 8px;
            color: #0f172a;
        }

        .categoria {
            margin-top: 3px;
            color: #64748b;
            font-size: 7px;
        }

        .profesor {
            font-weight: bold;
            color: #1d4ed8;
        }

        .badge {
            display: inline-block;
            padding: 3px 5px;
            border-radius: 3px;
            font-size: 7px;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .badge-error {
            background: #fecaca;
            color: #991b1b;
        }

        .badge-warning {
            background: #fde68a;
            color: #92400e;
        }

        .badge-success {
            background: #bbf7d0;
            color: #166534;
        }

        .observaciones {
            color: #475569;
        }

        .footer {
            margin-top: 12px;
            padding-top: 6px;
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            font-size: 7px;
            text-align: right;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #64748b;
        }
    </style>
</head>
<body>

    <div class="header">
        <div class="header-left">
            <h1>Reporte General de Calificaciones</h1>
            <div class="subtitle">
                Seguimiento de calificaciones por curso y tema auditado
            </div>
        </div>

        <div class="header-right">
            <strong>TecNM Campus Aguascalientes</strong><br>
            Fecha de academia: {{ $fecha_academia }}<br>
            Fecha del reporte: {{ $fecha_reporte }}<br>
            Generado: {{ now()->format('d/m/Y H:i') }}
        </div>
    </div>

    <table class="stats">
        <tr>
            <td class="stat-red" width="25%">
                <span class="stat-number">{{ $cursos_error }}</span>
                <span class="stat-label">Cursos con problemas</span>
            </td>

            <td class="stat-yellow" width="25%">
                <span class="stat-number">{{ $cursos_warning }}</span>
                <span class="stat-label">Cursos con advertencias</span>
            </td>

            <td class="stat-green" width="25%">
                <span class="stat-number">{{ $cursos_ok }}</span>
                <span class="stat-label">Cursos completados</span>
            </td>

            <td class="stat-total" width="25%">
                <span class="stat-number">{{ $total_cursos }}</span>
                <span class="stat-label">Total de cursos</span>
            </td>
        </tr>
    </table>

    <div class="legend">
        <span>
            <i class="dot" style="background:#ef4444;"></i>
            Rojo: entregas a tiempo sin calificar
        </span>

        <span>
            <i class="dot" style="background:#f59e0b;"></i>
            Amarillo: advertencias o entregas justificadas
        </span>

        <span>
            <i class="dot" style="background:#22c55e;"></i>
            Verde: calificación completada
        </span>
    </div>

    @if(empty($cursos))
        <div class="empty">
            No hay cursos para mostrar.
        </div>
    @else

        <table class="report">
            <thead>
                <tr>
                    <th width="25%">Curso / Categoría</th>
                    <th width="18%">Profesor(es)</th>
                    <th width="9%">Tema de corte</th>
                    <th width="23%">Seguimiento</th>
                    <th width="25%">Observaciones</th>
                </tr>
            </thead>

            <tbody>
                @foreach($cursos as $curso)

                    @php
                        $rowClass = match($curso['estado']) {
                            'error' => 'row-error',
                            'warning' => 'row-warning',
                            default => 'row-success'
                        };

                        $badgeClass = match($curso['estado']) {
                            'error' => 'badge-error',
                            'warning' => 'badge-warning',
                            default => 'badge-success'
                        };

                        $estadoTexto = match($curso['estado']) {
                            'error' => 'CON PROBLEMAS',
                            'warning' => 'CON ADVERTENCIAS',
                            default => 'COMPLETO'
                        };
                    @endphp

                    <tr class="{{ $rowClass }}">
                        <td>
                            <div class="curso-nombre">
                                {{ $curso['curso'] }}
                            </div>

                            <div class="categoria">
                                {{ $curso['categoria'] }}
                            </div>
                        </td>

                        <td>
                            <div class="profesor">
                                {{ $curso['profesor'] }}
                            </div>
                        </td>

                        <td>
                            @if($curso['tema_corte'])
                                T{{ $curso['tema_corte'] }}
                            @else
                                Sin corte
                            @endif
                        </td>

                        <td>
                            <span class="badge {{ $badgeClass }}">
                                {{ $estadoTexto }}
                            </span>

                            <div>
                                {{ $curso['seguimiento'] }}
                            </div>
                        </td>

                        <td class="observaciones">
                            {{ $curso['observaciones'] }}
                        </td>
                    </tr>

                @endforeach
            </tbody>
        </table>

    @endif

    <div class="footer">
        Sistema de Monitoreo EaD · TecNM Campus Aguascalientes ·
        Reporte general generado automáticamente
    </div>

</body>
</html>
