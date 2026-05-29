# Helios One v4 — Base Laravel

Sistema Laravel para bomberos, seguridad, misiones, monitoreo de salud IoT/IA, inventario, mantenimiento, backup, bitácora, reportes y avisos.

## Qué contiene este paquete

Este paquete **no reemplaza un proyecto Laravel completo instalado por Composer**. Es una base técnica organizada para copiar dentro de un Laravel nuevo o existente.

Incluye:

- Rutas web protegidas por sesión.
- Controladores de módulos principales.
- Modelos adaptados a las tablas del SQL entregado.
- Requests de validación.
- Services para reglas críticas.
- Middleware por peso de cargo.
- Middleware de expiración por inactividad.
- Generador de archivo Arduino `.ino` reemplazando `const int ID_USER = ...;`.
- Generador de PDFs usando `barryvdh/laravel-dompdf`.
- SQL importado original en `database/imports/jancoassessori02.sql`.
- Plantilla Arduino original en `storage/app/arduino/templates/`.
- Vistas Blade base con layout, topbar, sidebar, dashboard, usuarios, grupos, misiones, salud, inventario, mantenimiento y dispositivos.

## Instalación recomendada

1. Crear proyecto Laravel:

```bash
composer create-project laravel/laravel helios-one-v4
cd helios-one-v4
```

2. Instalar dependencias necesarias:

```bash
composer require barryvdh/laravel-dompdf maatwebsite/excel
```

3. Copiar el contenido de este paquete encima del proyecto Laravel.

4. Configurar `.env`:

```env
APP_NAME="Helios One v4"
APP_TIMEZONE=America/La_Paz
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=helios_one_v4
DB_USERNAME=root
DB_PASSWORD=
SESSION_LIFETIME=30
HELIOS_IDLE_TIMEOUT_MINUTES=30
```

5. Importar la base original:

```bash
mysql -u root -p helios_one_v4 < database/imports/jancoassessori02.sql
```

6. Ejecutar migraciones complementarias:

```bash
php artisan migrate
```

7. Crear enlace de storage:

```bash
php artisan storage:link
```

8. Ejecutar:

```bash
php artisan serve
```

## Mapeo de tablas existentes

El SQL entregado ya trae tablas usadas directamente por el sistema:

- `user`: funcionarios/bomberos/médicos/administrativos.
- `cargo`: cargos del sistema.
- `grupo` y `user_grup`: grupos y miembros.
- `mision`: misiones.
- `gps_data`, `bpm_data`, `gas_data`: telemetría.
- `ai_predictions`: predicción IA.
- `almacen`, `repuestos`, `movimientos_almacen`: inventario.
- `mantenimientos`: mantenimiento.
- `asignacion_equipos_especializados`: asignación de dispositivos.
- `notification`: avisos.
- `bitacora`: auditoría.

## Regla Arduino implementada

El archivo base contiene:

```cpp
const int ID_USER = 352;
```

El servicio `ArduinoSketchService` reemplaza esa línea por:

```cpp
const int ID_USER = {id_user_asignado};
```

Luego guarda el nuevo `.ino` en:

```text
storage/app/arduino/generated/
```

## Seguridad y permisos

Este paquete agrega middleware por peso:

- Peso 1: bomberos/médicos.
- Peso 2: administrativo, almacén, comandante, técnico.
- Peso 3: Super_ADM.

Como la tabla `cargo` original no trae peso, la migración complementaria agrega `peso_acceso`.

## Pendiente de integración final

Debes validar los nombres reales de cargos ya cargados en tu tabla `cargo`, porque el acceso por nombre/peso depende de esos registros.


## Integración con Helios One API v1

El documento `docs/API_DOCUMENTATION.md` fue incorporado al paquete. La API externa usa como base URL `https://heliosoneapi.jancoassessoriacontabil.com.br/v1` y exige API Key en todas las rutas excepto `/v1/health`.

Agrega en `.env`:

```env
HELIOS_API_ENABLED=true
HELIOS_API_BASE_URL=https://heliosoneapi.jancoassessoriacontabil.com.br/v1
HELIOS_API_KEY=CAMBIAR_POR_LA_LLAVE_REAL
HELIOS_API_TIMEOUT=12
HELIOS_API_CONNECT_TIMEOUT=5
HELIOS_API_VERIFY_SSL=true
```

Rutas internas creadas en Laravel:

- `/integraciones/api`: pantalla de diagnóstico.
- `/integraciones/api/health`: prueba de API y conexión.
- `/integraciones/api/schema`: esquema remoto.
- `/integraciones/api/stats`: conteos remotos.
- `/integraciones/api/dashboard-snapshot`: resumen remoto para dashboard.
- `/integraciones/api/usuario/{id}/salud`: BPM, gases, GPS y predicción IA del usuario.
- `/integraciones/api/tabla/{tabla}`: proxy seguro de consulta a tabla.
- `/integraciones/api/tabla/{tabla}/{id}`: consulta por ID.

Regla de arquitectura: el panel puede trabajar con base local por Eloquent o consumir la API con `App\Services\HeliosApi\HeliosApiClient`. Para producción, no expongas la API Key al navegador: las vistas deben llamar las rutas internas Laravel, no la URL remota directamente.
