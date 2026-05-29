@extends('layouts.app')

@section('title', 'Backup completo')
@section('module', 'Control')

@section('content')
<style>
    .backup-note {
        margin-top: 14px;
        color: #94a3b8;
        font-size: 13px;
        line-height: 1.45;
    }

    .backup-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        align-items: center;
    }

    .backup-export-status {
        color: #94a3b8;
        font-size: 13px;
    }
</style>

<div class="grid grid-3">
    <div class="card metric-card">
        <div class="metric-icon">💾</div>
        <div class="metric-label">Tipo de backup</div>
        <div class="metric-value" style="font-size:24px;">Completo</div>
        <div class="metric-help">Estructura + datos.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">🧱</div>
        <div class="metric-label">Estructura</div>
        <div class="metric-value" style="font-size:24px;">CREATE</div>
        <div class="metric-help">Tablas, índices y claves.</div>
    </div>

    <div class="card metric-card">
        <div class="metric-icon">📦</div>
        <div class="metric-label">Datos</div>
        <div class="metric-value" style="font-size:24px;">INSERT</div>
        <div class="metric-help">Registros completos.</div>
    </div>
</div>

<div class="grid grid-2" style="margin-top:18px;">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Generar backup completo</h2>
                <p class="card-subtitle">
                    Exporta un archivo SQL con estructura y datos completos de la base conectada.
                </p>
            </div>
        </div>

        <div class="card-body">
            <iframe
                id="backupExportFrame"
                name="backupExportFrame"
                style="display:none;width:0;height:0;border:0;"
                title="Descarga de backup"
            ></iframe>

            <form
                method="POST"
                target="backupExportFrame"
                id="backupExportForm"
                data-no-loader="true"
                data-skip-loader="true"
                action="{{ \Illuminate\Support\Facades\Route::has('backups.export') ? route('backups.export') : route('backup.export') }}"
            >
                @csrf

                <div class="backup-actions">
                    <button
                        class="btn btn-primary"
                        type="button"
                        id="backupExportButton"
                        data-no-loader="true"
                        data-skip-loader="true"
                    >
                        Descargar backup completo
                    </button>

                    <span class="backup-export-status" id="backupExportStatus"></span>
                </div>
            </form>

            <div class="backup-note">
                La descarga se ejecuta en segundo plano para que la pantalla no quede en loading infinito.
                El SQL se genera con <strong>SHOW CREATE TABLE</strong> y todos los datos de las tablas.
            </div>

            <div class="backup-note">
                Vista usada por el sistema:
                <strong>resources/views/backups/index.blade.php</strong>.
                La carpeta <strong>backup</strong> queda solo como alias de compatibilidad.
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Restaurar backup</h2>
                <p class="card-subtitle">
                    Importa un archivo SQL generado por Helios.
                </p>
            </div>
        </div>

        <div class="card-body">
            <form
                method="POST"
                enctype="multipart/form-data"
                action="{{ \Illuminate\Support\Facades\Route::has('backups.import') ? route('backups.import') : route('backup.import') }}"
                onsubmit="return confirm('¿Confirma restaurar este backup? Esta acción puede modificar la base de datos.')"
            >
                @csrf

                <div class="field">
                    <label>Archivo SQL</label>
                    <input type="file" name="backup" accept=".sql,.txt" required>
                </div>

                <div class="inline-actions" style="margin-top:18px;">
                    <button class="btn btn-red" type="submit">
                        Restaurar backup
                    </button>
                </div>
            </form>

            <div class="backup-note">
                Use esta opción solo con respaldo validado. La restauración ejecuta comandos SQL sobre la base actual.
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    const form = document.getElementById('backupExportForm');
    const button = document.getElementById('backupExportButton');
    const frame = document.getElementById('backupExportFrame');
    const status = document.getElementById('backupExportStatus');

    if (!form || !button || !frame) {
        return;
    }

    function forceHideGlobalLoader() {
        /*
         * El layout tiene loader global para navegación/formularios.
         * En descargas de archivos no hay recarga final de página, por eso queda infinito.
         * Esta función apaga los loaders más comunes sin afectar otros módulos.
         */
        const possibleLoaders = [
            '#globalLoader',
            '#pageLoader',
            '#heliosLoader',
            '#appLoader',
            '.global-loader',
            '.page-loader',
            '.helios-loader',
            '.loading-overlay',
            '.loader-overlay',
            '.preloader',
            '[data-loader]',
            '[data-page-loader]'
        ];

        possibleLoaders.forEach(function (selector) {
            document.querySelectorAll(selector).forEach(function (loader) {
                loader.classList.remove('show', 'active', 'is-active', 'is-visible', 'visible', 'loading');
                loader.style.display = 'none';
                loader.style.opacity = '0';
                loader.style.pointerEvents = 'none';
                loader.setAttribute('aria-hidden', 'true');
            });
        });

        document.body.classList.remove('loading', 'is-loading', 'page-loading', 'has-loader', 'overflow-hidden');
        document.documentElement.classList.remove('loading', 'is-loading', 'page-loading', 'has-loader', 'overflow-hidden');
    }

    function startBackupDownload() {
        const original = button.textContent;

        button.disabled = true;
        button.textContent = 'Preparando...';

        if (status) {
            status.textContent = 'La descarga iniciará en unos segundos.';
        }

        /*
         * Ejecuta el POST manualmente hacia el iframe.
         * No usamos submit normal del botón para no activar el loader global.
         */
        form.setAttribute('target', 'backupExportFrame');
        form.submit();

        forceHideGlobalLoader();

        setTimeout(forceHideGlobalLoader, 150);
        setTimeout(forceHideGlobalLoader, 500);
        setTimeout(forceHideGlobalLoader, 1200);
        setTimeout(forceHideGlobalLoader, 2500);

        setTimeout(function () {
            button.disabled = false;
            button.textContent = original;

            if (status) {
                status.textContent = 'Si el archivo ya descargó, puede continuar usando el sistema.';
            }

            forceHideGlobalLoader();
        }, 3000);
    }

    /*
     * Captura antes que el loader global del layout.
     */
    button.addEventListener('click', function (event) {
        event.preventDefault();
        event.stopPropagation();
        event.stopImmediatePropagation();

        startBackupDownload();
    }, true);

    /*
     * Protección adicional: si algún script intenta enviar el form,
     * también evitamos que quede cargando.
     */
    form.addEventListener('submit', function () {
        setTimeout(forceHideGlobalLoader, 100);
        setTimeout(forceHideGlobalLoader, 800);
        setTimeout(forceHideGlobalLoader, 2000);
    }, true);

    frame.addEventListener('load', function () {
        forceHideGlobalLoader();
    });

    window.addEventListener('pageshow', forceHideGlobalLoader);
})();
</script>
@endsection
