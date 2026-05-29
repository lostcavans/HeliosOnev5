<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Movimiento de inventario</title>
    <style>
        body { font-family: DejaVu Sans, Arial, sans-serif; color:#111827; font-size:12px; }
        .header { border-bottom:3px solid #991b1b; padding-bottom:10px; margin-bottom:16px; }
        h1 { margin:0; color:#991b1b; font-size:22px; }
        table { width:100%; border-collapse:collapse; }
        td, th { border:1px solid #d1d5db; padding:8px; text-align:left; }
        th { background:#991b1b; color:white; }
    </style>
</head>
<body>
    <div class="header">
        <h1>Guía de movimiento de inventario</h1>
        <div>Helios One v5 · GAMLPZ - La Paz, Bolivia</div>
        <div>Generado: {{ $generatedAt }}</div>
    </div>
    <table>
        <tr><th>Campo</th><th>Detalle</th></tr>
        <tr><td>ID Movimiento</td><td>{{ $movement->id_movimiento }}</td></tr>
        <tr><td>Item</td><td>{{ $movement->item_nombre ?? ('Item #' . $movement->id_item) }}</td></tr>
        <tr><td>Cantidad</td><td>{{ $movement->cantidad }} {{ $movement->unidad_medida ?? '' }}</td></tr>
        <tr><td>Motivo</td><td>{{ $movement->motivo }}</td></tr>
        <tr><td>Observaciones</td><td>{{ $movement->observaciones }}</td></tr>
        <tr><td>Fecha</td><td>{{ $movement->fecha_movimiento }}</td></tr>
        <tr><td>Responsable</td><td>#{{ $movement->id_responsable }}</td></tr>
    </table>
</body>
</html>
