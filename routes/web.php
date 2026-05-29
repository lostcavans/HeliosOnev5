<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\HealthMonitorController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\MissionController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\DeviceAssignmentController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ApiIntegrationController;

/*
|--------------------------------------------------------------------------
| Ruta inicial
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

/*
|--------------------------------------------------------------------------
| Autenticación
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])
        ->name('login');

    Route::post('/login', [LoginController::class, 'login'])
        ->name('login.post');
});

/*
|--------------------------------------------------------------------------
| Sistema Helios One
|--------------------------------------------------------------------------
*/

Route::middleware(['auth.helios', 'idle.timeout'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])
        ->name('logout');

    /*
    |--------------------------------------------------------------------------
    | Dashboard / Actividades / Mapas / Salud
    |--------------------------------------------------------------------------
    */

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard');

    Route::get('/topbar/critical-alerts', [DashboardController::class, 'criticalAlerts'])
        ->name('topbar.critical-alerts');

    Route::get('/actividades', [ActivityController::class, 'index'])
        ->name('activities.index');

    Route::get('/mapa', [MapController::class, 'index'])
        ->name('maps.index');

    Route::get('/mapa/usuario/{usuario}/foto', [MapController::class, 'userPhoto'])
        ->name('maps.user-photo');

    Route::get('/mapa/grupo/{group}', [MapController::class, 'groupSummary'])
        ->name('maps.group-summary');

    Route::get('/mapa-alias', [MapController::class, 'index'])
        ->name('map.index');

    Route::get('/mapa-alias/grupo/{group}', [MapController::class, 'groupSummary'])
        ->name('map.group-summary');

    Route::get('/monitoreo-salud', [HealthMonitorController::class, 'index'])
        ->name('health.index');

    Route::get('/monitoreo-salud/grupo/{group}', [HealthMonitorController::class, 'groupData'])
        ->name('health.group-data');

    /*
    |--------------------------------------------------------------------------
    | ABM principales
    |--------------------------------------------------------------------------
    */

    Route::get('/usuarios/{usuario}/foto', [UserController::class, 'photo'])
        ->name('users.photo');

    Route::resource('/usuarios', UserController::class)
        ->names('users');

    Route::post('/grupos/asignar-miembro', [GroupController::class, 'assign'])
        ->name('groups.assign');

    Route::resource('/grupos', GroupController::class)
        ->names('groups');

    Route::resource('/misiones', MissionController::class)
        ->names('missions');

    Route::post('/misiones/{mission}/cerrar', [MissionController::class, 'close'])
        ->name('missions.close');

    Route::resource('/turnos', ShiftController::class)
        ->names('shifts');

    Route::resource('/cargos', RoleController::class)
        ->names('roles')
        ->middleware('access.weight:3');

    /*
    |--------------------------------------------------------------------------
    | Inventario
    |--------------------------------------------------------------------------
    */

    Route::resource('/inventario', InventoryController::class)
        ->names('inventory');

    Route::post('/inventario/{item}/entrada', [InventoryController::class, 'stockIn'])
        ->name('inventory.stock-in');

    Route::get('/inventario/movimiento/{movement}/pdf', [InventoryController::class, 'movementPdf'])
        ->name('inventory.movement-pdf');

    /*
    |--------------------------------------------------------------------------
    | Mantenimiento y gestor de dispositivos
    |--------------------------------------------------------------------------
    */

    Route::middleware('access.weight:2')->group(function () {
        Route::resource('/mantenimientos', MaintenanceController::class)
            ->names('maintenance');

        Route::post('/mantenimientos/{maintenance}/finalizar', [MaintenanceController::class, 'finish'])
            ->name('maintenance.finish');

        Route::get('/mantenimientos/{maintenance}/pdf', [MaintenanceController::class, 'pdf'])
            ->name('maintenance.pdf');

        Route::resource('/gestor-dispositivos', DeviceAssignmentController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->names('device-assignments');

        Route::get('/gestor-dispositivos/{assignment}/ino', [DeviceAssignmentController::class, 'downloadIno'])
            ->name('device-assignments.download-ino');

        Route::patch('/gestor-dispositivos/{assignment}/desasignar', [DeviceAssignmentController::class, 'unassign'])
            ->name('device-assignments.unassign');

        Route::get('/gestor-dispositivos/{assignment}/pdf', [DeviceAssignmentController::class, 'pdf'])
            ->name('device-assignments.pdf');

        Route::get('/dispositivos', [DeviceAssignmentController::class, 'index'])
            ->name('devices.index');

        Route::get('/dispositivos/create', [DeviceAssignmentController::class, 'create'])
            ->name('devices.create');

        Route::post('/dispositivos', [DeviceAssignmentController::class, 'store'])
            ->name('devices.store');

        Route::get('/dispositivos/{assignment}', [DeviceAssignmentController::class, 'show'])
            ->name('devices.show');

        Route::get('/dispositivos/{assignment}/ino', [DeviceAssignmentController::class, 'downloadIno'])
            ->name('devices.download-ino');

        Route::patch('/dispositivos/{assignment}/desasignar', [DeviceAssignmentController::class, 'unassign'])
            ->name('devices.unassign');

        Route::get('/dispositivos/{assignment}/pdf', [DeviceAssignmentController::class, 'pdf'])
            ->name('devices.pdf');
    });

    /*
    |--------------------------------------------------------------------------
    | Backup
    |--------------------------------------------------------------------------
    */

    Route::middleware('access.weight:3')->group(function () {
        Route::get('/backup', [BackupController::class, 'index'])
            ->name('backups.index');

        Route::post('/backup/exportar', [BackupController::class, 'export'])
            ->name('backups.export');

        Route::post('/backup/importar', [BackupController::class, 'import'])
            ->name('backups.import');

        Route::get('/backup-alias', [BackupController::class, 'index'])
            ->name('backup.index');

        Route::post('/backup-alias/exportar', [BackupController::class, 'export'])
            ->name('backup.export');

        Route::post('/backup-alias/importar', [BackupController::class, 'import'])
            ->name('backup.import');
    });

    /*
    |--------------------------------------------------------------------------
    | Bitácora / Reportes / Avisos
    |--------------------------------------------------------------------------
    */

    Route::get('/bitacora', [AuditLogController::class, 'index'])
        ->name('audit.index');

    Route::get('/reportes', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reportes/misiones', [ReportController::class, 'missions'])
        ->name('reports.missions');

    Route::get('/reportes/salud', [ReportController::class, 'health'])
        ->name('reports.health');

    Route::get('/reportes/inventario', [ReportController::class, 'inventory'])
        ->name('reports.inventory');

    Route::resource('/avisos', NotificationController::class)
        ->names('notifications')
        ->middleware('access.weight:2');

    /*
    |--------------------------------------------------------------------------
    | Integración API Helios
    |--------------------------------------------------------------------------
    */

    Route::middleware('access.weight:2')
        ->prefix('integraciones/api')
        ->name('integrations.api.')
        ->group(function () {
            Route::get('/', [ApiIntegrationController::class, 'index'])
                ->name('index');

            Route::get('/health', [ApiIntegrationController::class, 'health'])
                ->name('health');

            Route::get('/schema', [ApiIntegrationController::class, 'schema'])
                ->name('schema');

            Route::get('/stats', [ApiIntegrationController::class, 'stats'])
                ->name('stats');

            Route::get('/dashboard-snapshot', [ApiIntegrationController::class, 'dashboard'])
                ->name('dashboard');

            Route::get('/usuario/{userId}/salud', [ApiIntegrationController::class, 'userHealth'])
                ->name('user-health');

            Route::get('/tabla/{table}', [ApiIntegrationController::class, 'table'])
                ->name('table');

            Route::get('/tabla/{table}/{id}', [ApiIntegrationController::class, 'show'])
                ->name('show');
        });
});