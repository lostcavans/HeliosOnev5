@extends('layouts.app')

@section('title', 'Mantenimiento finalizado')
@section('module', 'Recursos')

@section('content')
<div class="card" style="max-width:760px;margin:0 auto;">
    <div class="card-header">
        <div>
            <h2 class="card-title">Mantenimiento finalizado</h2>
            <p class="card-subtitle">
                Se está descargando la hoja de mantenimiento #{{ $maintenanceId }}.
            </p>
        </div>
    </div>

    <div class="card-body">
        <div class="empty" style="text-align:center;">
            <strong>Descarga en proceso...</strong>
            <br>
            El sistema volverá automáticamente al inicio del módulo de mantenimiento.
            <br><br>
            <a class="btn btn-primary" href="{{ $pdfUrl }}">Descargar nuevamente</a>
            <a class="btn" href="{{ $returnUrl }}">Volver ahora</a>
        </div>
    </div>
</div>

<iframe id="maintenancePdfDownloadFrame" src="about:blank" style="display:none;width:0;height:0;border:0;"></iframe>

<script>
(function () {
    const pdfUrl = @json($pdfUrl);
    const returnUrl = @json($returnUrl);
    const frame = document.getElementById('maintenancePdfDownloadFrame');

    /*
     * Dispara a descarga sem abrir a tela do PDF.
     */
    setTimeout(function () {
        frame.src = pdfUrl;
    }, 300);

    /*
     * Depois volta para o início do módulo.
     * O tempo dá margem para o navegador iniciar o download.
     */
    setTimeout(function () {
        window.location.href = returnUrl;
    }, 2600);
})();
</script>
@endsection
