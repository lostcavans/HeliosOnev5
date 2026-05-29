# Documentación técnica — Helios One API v1

API REST en PHP puro para la base de datos `jancoassessori02` / Helios One v3.0.

## 1. Dominio de producción

Base URL: `https://heliosoneapi.jancoassessoriacontabil.com.br/v1`

## 2. Autenticación

Todas las rutas, excepto `/v1/health`, requieren API Key.

Header recomendado:

```http
X-API-Key: SUA_CHAVE_API
```

También se acepta:

```http
Authorization: Bearer SUA_CHAVE_API
```

La clave se configura en `config/config.php`, en `api_keys`, o por variable de ambiente `HELIOS_API_KEY`.

## 3. Instalación en KingHost / subdominio

1. Crear el subdominio `heliosoneapi.jancoassessoriacontabil.com.br`.
2. Subir el contenido de esta carpeta al directorio raíz del subdominio.
3. Editar `config/config.php` y colocar la contraseña real del banco en `password`, o configurar `HELIOS_DB_PASS`.
4. Cambiar obligatoriamente `TROQUE_ESTA_CHAVE_API_HELIOS_ONE` por una clave fuerte.
5. Confirmar que o Apache está com `mod_rewrite` ativo. O `.htaccess` já redireciona as rotas para `public/index.php`.
6. Testar:

```bash
curl https://heliosoneapi.jancoassessoriacontabil.com.br/v1/health
```

## 4. Formato de respuesta

Respuesta exitosa:

```json
{ "success": true, "data": [] }
```

Respuesta con error:

```json
{ "success": false, "error": "Mensaje del error" }
```

## 5. Rutas generales

| Método | Ruta | Descripción | Auth |
|---|---|---|---|
| GET | `/v1/health` | Verifica API y conexión al banco | No |
| GET | `/v1/schema` | Devuelve tablas, columnas y claves | Sí |
| GET | `/v1/stats` | Total de registros por tabla | Sí |
| GET | `/v1/{tabla}` | Lista registros | Sí |
| GET | `/v1/{tabla}/{id}` | Consulta registro por clave primaria | Sí |
| POST | `/v1/{tabla}` | Crea registro | Sí |
| PUT/PATCH | `/v1/{tabla}/{id}` | Actualiza registro por ID | Sí |
| DELETE | `/v1/{tabla}/{id}` | Elimina registro por ID | Sí |

Observación: tablas sin clave primaria simple (`bpm_data`, `gas_data`, `gps_data`, `prev_data`, `user_grup`) permiten listagem e criação. Atualização/exclusão por ID não ficam habilitadas nessa versão para evitar exclusão perigosa.

## 6. Paginación, filtros, búsqueda y orden

### Paginación

```http
GET /v1/user?page=1&per_page=25
```

Respuesta incluye:

```json
{
  "success": true,
  "data": [],
  "meta": { "page": 1, "per_page": 25, "total": 100, "total_pages": 4 }
}
```

### Filtros exactos

```http
GET /v1/mision?stat_mis=1
GET /v1/almacen?filter[id_categoria]=2
```

### Búsqueda simple

La búsqueda `q` intenta buscar en columnas textuales comunes como nombre, descripción, email, estado, status, tipo y código.

```http
GET /v1/user?q=juan
GET /v1/mision?q=rescate
```

### Orden

```http
GET /v1/user?sort=nom_user
GET /v1/user?sort=-id_user
```

## 7. Ejemplos de uso

### Listar usuarios

```bash
curl -H "X-API-Key: SUA_CHAVE_API" "https://heliosoneapi.jancoassessoriacontabil.com.br/v1/user?page=1&per_page=10"
```

El campo `pass_user` no se devuelve en respuestas públicas.

### Crear una misión

```bash
curl -X POST "https://heliosoneapi.jancoassessoriacontabil.com.br/v1/mision" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: SUA_CHAVE_API" \
  -d '{
    "cod_mis": "MIS-2026-001",
    "nom_mis": "Operativo de prueba",
    "des_mis": "Misión registrada desde API",
    "nivel_mis": "Media",
    "tipo_mis": "Rescate",
    "stat_mis": 1
  }'
```

### Registrar lectura BPM

```bash
curl -X POST "https://heliosoneapi.jancoassessoriacontabil.com.br/v1/bpm_data" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: SUA_CHAVE_API" \
  -d '{
    "id_user": 352,
    "bpm": 82,
    "SPo2": 98,
    "timestamp": "2026-05-02 14:00:00"
  }'
```

### Actualizar inventario

```bash
curl -X PATCH "https://heliosoneapi.jancoassessoriacontabil.com.br/v1/almacen/27" \
  -H "Content-Type: application/json" \
  -H "X-API-Key: SUA_CHAVE_API" \
  -d '{ "cantidad": 10, "ubicacion": "Depósito central" }'
```

## 8. Tablas disponibles

### `ai_predictions`
- Clave primaria: `id_pred`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_pred` | `bigint(20) unsigned NOT NULL` | No | Sí |
| `id_user` | `int(11) NOT NULL` | No | No |
| `predicted_code` | `int(11) NOT NULL` | No | No |
| `predicted_name` | `varchar(80) DEFAULT NULL` | Sí | No |
| `probability` | `decimal(6,5) DEFAULT NULL` | Sí | No |
| `horizon_sec` | `int(11) NOT NULL DEFAULT 0` | No | No |
| `model_version` | `varchar(40) NOT NULL DEFAULT 'v1'` | No | No |
| `features_json` | `longtext DEFAULT NULL` | Sí | No |
| `sensor_ts` | `datetime DEFAULT NULL` | Sí | No |
| `created_at` | `datetime NOT NULL DEFAULT current_timestamp()` | No | No |

### `almacen`
- Clave primaria: `id_item`
- Relaciones: `id_categoria` → `categorias_almacen.id_categoria`, `id_responsable` → `user.id_user`, `id_tipo_inventario` → `tipos_inventario.id_tipo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_item` | `int(11) NOT NULL` | No | Sí |
| `id_tipo_inventario` | `int(11) DEFAULT NULL` | Sí | No |
| `nombre` | `varchar(100) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `categoria` | `varchar(50) NOT NULL` | No | No |
| `id_categoria` | `int(11) DEFAULT NULL` | Sí | No |
| `cantidad` | `int(11) NOT NULL DEFAULT 0` | No | No |
| `unidad_medida` | `varchar(20) NOT NULL` | No | No |
| `minimo_stock` | `int(11) DEFAULT NULL` | Sí | No |
| `ubicacion` | `varchar(50) DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |
| `updated_at` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |
| `foto_item` | `varchar(255) DEFAULT NULL COMMENT 'Ruta de la imagen del item en el almacén'` | Sí | No |
| `estado_equipo` | `enum('disponible','no_calibrado','mantenimiento','danado','en_observacion') DEFAULT NULL` | Sí | No |
| `mantenimiento_programado` | `tinyint(1) DEFAULT 0` | Sí | No |
| `proximo_mantenimiento` | `date DEFAULT NULL` | Sí | No |
| `id_responsable` | `int(11) DEFAULT NULL` | Sí | No |

### `asignacion_equipos_especializados`
- Clave primaria: `id_asignacion`
- Relaciones: `id_asignador` → `user.id_user`, `id_item` → `almacen.id_item`, `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_asignacion` | `int(11) NOT NULL` | No | Sí |
| `id_user` | `int(11) NOT NULL` | No | No |
| `id_item` | `int(11) NOT NULL` | No | No |
| `fecha_asignacion` | `datetime NOT NULL DEFAULT current_timestamp()` | No | No |
| `fecha_desasignacion` | `datetime DEFAULT NULL` | Sí | No |
| `estado` | `enum('activa','inactiva') NOT NULL DEFAULT 'activa'` | No | No |
| `id_asignador` | `int(11) NOT NULL` | No | No |
| `observaciones` | `text DEFAULT NULL` | Sí | No |

### `asignacion_repuestos`
- Clave primaria: `id_asignacion`
- Relaciones: `id_repuesto` → `repuestos.id_repuesto`, `id_responsable` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_asignacion` | `int(11) NOT NULL` | No | Sí |
| `id_repuesto` | `int(11) NOT NULL` | No | No |
| `id_dispositivo` | `int(11) NOT NULL` | No | No |
| `cantidad` | `int(11) NOT NULL` | No | No |
| `fecha_asignacion` | `date NOT NULL` | No | No |
| `motivo` | `varchar(255) NOT NULL` | No | No |
| `id_responsable` | `int(11) NOT NULL` | No | No |

### `asignacion_turnos`
- Clave primaria: `id_asignacion`
- Relaciones: `id_turno` → `turnos.id_turno`, `id_user` → `user.id_user`, `id_mision` → `mision.id_mis`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_asignacion` | `int(11) NOT NULL` | No | Sí |
| `id_turno` | `int(11) NOT NULL` | No | No |
| `id_user` | `int(11) NOT NULL` | No | No |
| `fecha` | `date NOT NULL` | No | No |
| `id_mision` | `int(11) DEFAULT NULL` | Sí | No |
| `observaciones` | `text DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |
| `estado` | `tinyint(4) DEFAULT 1` | Sí | No |
| `es_recurrente` | `tinyint(1) DEFAULT 0` | Sí | No |

### `bitacora`
- Clave primaria: `id_bitacora`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_bitacora` | `int(11) NOT NULL` | No | Sí |
| `id_user` | `int(11) NOT NULL` | No | No |
| `accion` | `varchar(100) NOT NULL` | No | No |
| `tabla_afectada` | `varchar(50) NOT NULL` | No | No |
| `id_registro_afectado` | `int(11) DEFAULT NULL` | Sí | No |
| `detalles` | `text DEFAULT NULL` | Sí | No |
| `fecha_accion` | `datetime NOT NULL DEFAULT current_timestamp()` | No | No |

### `bpm_data`
- Clave primaria: `sin clave primaria simple`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | No |
| `bpm` | `float NOT NULL` | No | No |
| `SPo2` | `float NOT NULL` | No | No |
| `timestamp` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |

### `cargo`
- Clave primaria: `id_cargo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_cargo` | `int(11) NOT NULL` | No | Sí |
| `nom_cargo` | `varchar(100) NOT NULL` | No | No |
| `stat_cargo` | `int(11) NOT NULL DEFAULT 1` | No | No |
| `descripcion` | `varchar(255) DEFAULT NULL` | Sí | No |

### `categorias_almacen`
- Clave primaria: `id_categoria`
- Relaciones: `id_categoria_padre` → `categorias_almacen.id_categoria`, `id_tipo` → `tipos_inventario.id_tipo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_categoria` | `int(11) NOT NULL` | No | Sí |
| `id_tipo` | `int(11) DEFAULT NULL` | Sí | No |
| `id_categoria_padre` | `int(11) DEFAULT NULL` | Sí | No |
| `nombre` | `varchar(100) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `estado` | `enum('activo','inactivo') NOT NULL DEFAULT 'activo'` | No | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |
| `updated_at` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |

### `configuracion_arduino`
- Clave primaria: `id_config`
- Relaciones: `id_equipo` → `almacen.id_item`, `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_config` | `int(11) NOT NULL` | No | Sí |
| `id_equipo` | `int(11) NOT NULL COMMENT 'ID del equipo en tabla almacen'` | No | No |
| `id_user` | `int(11) DEFAULT NULL COMMENT 'ID del bombero asignado'` | Sí | No |
| `mac_address` | `varchar(17) DEFAULT NULL COMMENT 'MAC del Arduino'` | Sí | No |
| `ultima_actualizacion` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |
| `estado` | `enum('activo','inactivo') DEFAULT 'activo'` | Sí | No |

### `equipos`
- Clave primaria: `id_equipo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_equipo` | `int(11) NOT NULL` | No | Sí |
| `nombre` | `varchar(100) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `tipo` | `varchar(50) NOT NULL` | No | No |
| `serial` | `varchar(50) DEFAULT NULL` | Sí | No |
| `fecha_adquisicion` | `date DEFAULT NULL` | Sí | No |
| `estado` | `enum('disponible','no_calibrado','mantenimiento','danado','en_observacion') NOT NULL DEFAULT 'no_calibrado'` | No | No |
| `id_responsable` | `int(11) DEFAULT NULL` | Sí | No |
| `id_categoria` | `int(11) DEFAULT NULL` | Sí | No |
| `ultimo_mantenimiento` | `date DEFAULT NULL` | Sí | No |
| `proximo_mantenimiento` | `date DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |

### `gas_data`
- Clave primaria: `sin clave primaria simple`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | No |
| `timestamp` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |
| `mq7_ppm` | `float DEFAULT NULL` | Sí | No |
| `mq4_ppm` | `float DEFAULT NULL` | Sí | No |
| `mq8_ppm` | `float DEFAULT NULL` | Sí | No |

### `gps_data`
- Clave primaria: `sin clave primaria simple`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | No |
| `latitude` | `float NOT NULL` | No | No |
| `longitude` | `float NOT NULL` | No | No |
| `speed` | `float NOT NULL` | No | No |
| `altitude` | `float NOT NULL` | No | No |
| `satelites` | `int(11) NOT NULL` | No | No |
| `timestamp` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |

### `grupo`
- Clave primaria: `id_grupo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_grupo` | `int(11) NOT NULL` | No | Sí |
| `nom_grup` | `varchar(50) NOT NULL` | No | No |
| `stat_grupo` | `tinyint(1) NOT NULL` | No | No |

### `historial_asignaciones`
- Clave primaria: `id_historial`
- Relaciones: `id_responsable` → `user.id_user`, `id_asignador` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_historial` | `int(11) NOT NULL` | No | Sí |
| `id_equipo` | `int(11) NOT NULL` | No | No |
| `tipo_equipo` | `enum('general','especializado') NOT NULL DEFAULT 'especializado'` | No | No |
| `id_responsable` | `int(11) NOT NULL` | No | No |
| `id_asignador` | `int(11) NOT NULL` | No | No |
| `fecha_asignacion` | `datetime NOT NULL` | No | No |
| `fecha_fin` | `datetime DEFAULT NULL` | Sí | No |
| `motivo` | `varchar(255) DEFAULT NULL` | Sí | No |

### `historial_estados_equipo`
- Clave primaria: `id_historial`
- Relaciones: `id_equipo` → `almacen.id_item`, `id_usuario` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_historial` | `int(11) NOT NULL` | No | Sí |
| `id_equipo` | `int(11) NOT NULL` | No | No |
| `estado_anterior` | `enum('disponible','no_calibrado','mantenimiento','danado','en_observacion') DEFAULT NULL` | Sí | No |
| `estado_nuevo` | `enum('disponible','no_calibrado','mantenimiento','danado','en_observacion') DEFAULT NULL` | Sí | No |
| `fecha_cambio` | `datetime DEFAULT current_timestamp()` | Sí | No |
| `id_usuario` | `int(11) DEFAULT NULL` | Sí | No |
| `motivo` | `text DEFAULT NULL` | Sí | No |

### `historial_mantenimientos`
- Clave primaria: `id_historial`
- Relaciones: `id_equipo` → `almacen.id_item`, `id_mantenimiento` → `mantenimientos.id_mantenimiento`, `id_usuario` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_historial` | `int(11) NOT NULL` | No | Sí |
| `id_mantenimiento` | `int(11) NOT NULL` | No | No |
| `id_equipo` | `int(11) NOT NULL` | No | No |
| `tipo_mantenimiento` | `enum('preventivo','correctivo','predictivo') NOT NULL` | No | No |
| `estado_anterior` | `enum('pendiente','en_proceso','completado','cancelado','reprogramado') NOT NULL` | No | No |
| `estado_nuevo` | `enum('pendiente','en_proceso','completado','cancelado','reprogramado') NOT NULL` | No | No |
| `descripcion_cambio` | `text DEFAULT NULL` | Sí | No |
| `id_usuario` | `int(11) NOT NULL` | No | No |
| `fecha_cambio` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |

### `mantenimientos`
- Clave primaria: `id_mantenimiento`
- Relaciones: `created_by` → `user.id_user`, `deleted_by` → `user.id_user`, `updated_by` → `user.id_user`, `id_equipo` → `almacen.id_item`, `id_tecnico` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_mantenimiento` | `int(11) NOT NULL` | No | Sí |
| `id_equipo` | `int(11) NOT NULL` | No | No |
| `tipo_mantenimiento` | `enum('preventivo','correctivo','predictivo') NOT NULL` | No | No |
| `descripcion` | `text NOT NULL` | No | No |
| `fecha_programada` | `date NOT NULL` | No | No |
| `fecha_realizacion` | `date DEFAULT NULL` | Sí | No |
| `estado` | `enum('pendiente','en_proceso','completado','cancelado','reprogramado') NOT NULL DEFAULT 'pendiente'` | No | No |
| `id_tecnico` | `int(11) NOT NULL` | No | No |
| `observaciones` | `text DEFAULT NULL` | Sí | No |
| `costo` | `decimal(10,2) DEFAULT NULL` | Sí | No |
| `repuestos_utilizados` | `text DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |
| `created_by` | `int(11) DEFAULT NULL` | Sí | No |
| `tipo_equipo` | `enum('especializado','general') NOT NULL DEFAULT 'especializado'` | No | No |
| `updated_at` | `timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | Sí | No |
| `updated_by` | `int(11) DEFAULT NULL` | Sí | No |
| `deleted_at` | `timestamp NULL DEFAULT NULL` | Sí | No |
| `deleted_by` | `int(11) DEFAULT NULL` | Sí | No |

### `medical_events`
- Clave primaria: `id_event`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_event` | `bigint(20) unsigned NOT NULL` | No | Sí |
| `id_user` | `int(11) NOT NULL` | No | No |
| `event_code` | `int(11) NOT NULL` | No | No |
| `event_name` | `varchar(80) NOT NULL` | No | No |
| `severity` | `tinyint(4) NOT NULL DEFAULT 1` | No | No |
| `occurred_at` | `datetime NOT NULL` | No | No |
| `notes` | `varchar(255) DEFAULT NULL` | Sí | No |
| `created_at` | `datetime NOT NULL DEFAULT current_timestamp()` | No | No |

### `mision`
- Clave primaria: `id_mis`
- Relaciones: `id_grupo` → `grupo.id_grupo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_mis` | `int(11) NOT NULL` | No | Sí |
| `cod_mis` | `varchar(20) NOT NULL` | No | No |
| `nom_mis` | `varchar(100) NOT NULL` | No | No |
| `des_mis` | `varchar(200) NOT NULL` | No | No |
| `nivel_mis` | `enum('baja','media','alta','critica') NOT NULL DEFAULT 'media'` | No | No |
| `tipo_mis` | `enum('rescate','busqueda','evacuacion','incendio','medica','entrenamiento','otra') NOT NULL DEFAULT 'otra'` | No | No |
| `ubicacion_lat` | `decimal(10,8) DEFAULT NULL` | Sí | No |
| `ubicacion_lng` | `decimal(11,8) DEFAULT NULL` | Sí | No |
| `id_grupo` | `int(11) NOT NULL` | No | No |
| `fec_mis` | `datetime NOT NULL` | No | No |
| `stat_mis` | `int(11) NOT NULL` | No | No |
| `fin_mis` | `datetime DEFAULT NULL` | Sí | No |

### `movimientos_almacen`
- Clave primaria: `id_movimiento`
- Relaciones: `id_item` → `almacen.id_item`, `id_responsable` → `user.id_user`, `id_tipo` → `tipos_movimiento_almacen.id_tipo`, `id_usuario` → `user.id_user`, `id_item` → `almacen.id_item`, `id_responsable` → `user.id_user`, `id_mision` → `mision.id_mis`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_movimiento` | `int(11) NOT NULL` | No | Sí |
| `id_item` | `int(11) NOT NULL` | No | No |
| `id_usuario` | `int(11) NOT NULL` | No | No |
| `id_tipo` | `int(11) NOT NULL` | No | No |
| `cantidad` | `int(11) NOT NULL` | No | No |
| `motivo` | `varchar(255) DEFAULT NULL` | Sí | No |
| `observaciones` | `text DEFAULT NULL` | Sí | No |
| `id_responsable` | `int(11) NOT NULL` | No | No |
| `id_mision` | `int(11) DEFAULT NULL` | Sí | No |
| `fecha_movimiento` | `datetime NOT NULL` | No | No |
| `destino` | `varchar(100) DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |

### `notification`
- Clave primaria: `id_not`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_not` | `int(11) NOT NULL` | No | Sí |
| `id_user` | `int(11) NOT NULL` | No | No |
| `msg` | `text NOT NULL` | No | No |
| `date_create` | `datetime NOT NULL` | No | No |
| `date_end` | `date NOT NULL` | No | No |
| `target` | `int(11) NOT NULL COMMENT 'ID del cargo destinatario'` | No | No |
| `status_not` | `tinyint(1) NOT NULL DEFAULT 1 COMMENT '1=activa, 0=inactiva'` | No | No |

### `prev_data`
- Clave primaria: `sin clave primaria simple`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | No |
| `estado_prev` | `int(11) NOT NULL` | No | No |
| `timestamp_prev` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |

### `reg_user`
- Clave primaria: `id_reg`
- Relaciones: `id_user` → `user.id_user`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | No |
| `id_reg` | `int(11) NOT NULL` | No | Sí |
| `log` | `tinyint(1) NOT NULL` | No | No |
| `mac` | `varchar(100) NOT NULL` | No | No |
| `ip` | `varchar(100) NOT NULL` | No | No |
| `datetime` | `datetime NOT NULL` | No | No |

### `repuestos`
- Clave primaria: `id_repuesto`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_repuesto` | `int(11) NOT NULL` | No | Sí |
| `nombre` | `varchar(100) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `modelo_compatible` | `varchar(100) NOT NULL` | No | No |
| `cantidad` | `int(11) NOT NULL DEFAULT 0` | No | No |
| `ubicacion` | `varchar(50) DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |

### `tipos_inventario`
- Clave primaria: `id_tipo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_tipo` | `int(11) NOT NULL` | No | Sí |
| `nombre` | `varchar(50) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `estado` | `enum('activo','inactivo') NOT NULL DEFAULT 'activo'` | No | No |

### `tipos_movimiento_almacen`
- Clave primaria: `id_tipo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_tipo` | `int(11) NOT NULL` | No | Sí |
| `nombre` | `varchar(50) NOT NULL` | No | No |
| `descripcion` | `text DEFAULT NULL` | Sí | No |
| `es_entrada` | `tinyint(1) NOT NULL DEFAULT 0` | No | No |
| `estado` | `enum('activo','inactivo') NOT NULL DEFAULT 'activo'` | No | No |

### `turnos`
- Clave primaria: `id_turno`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_turno` | `int(11) NOT NULL` | No | Sí |
| `nombre` | `varchar(50) NOT NULL` | No | No |
| `hora_inicio` | `time NOT NULL` | No | No |
| `hora_fin` | `time NOT NULL` | No | No |
| `descripcion` | `varchar(255) DEFAULT NULL` | Sí | No |

### `user`
- Clave primaria: `id_user`
- Relaciones: `created_by` → `user.id_user`, `id_cargo` → `cargo.id_cargo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_user` | `int(11) NOT NULL` | No | Sí |
| `id_dis` | `int(11) NOT NULL` | No | No |
| `nom_user` | `varchar(50) NOT NULL` | No | No |
| `apel_user` | `varchar(50) NOT NULL` | No | No |
| `cel_user` | `varchar(10) NOT NULL` | No | No |
| `cel_emergencia` | `varchar(10) DEFAULT NULL` | Sí | No |
| `dir_user` | `varchar(50) NOT NULL` | No | No |
| `fec_nac_user` | `date NOT NULL` | No | No |
| `lugar_nacimiento` | `varchar(100) DEFAULT NULL` | Sí | No |
| `nacionalidad` | `varchar(50) DEFAULT 'Boliviana'` | Sí | No |
| `estado_civil` | `varchar(20) DEFAULT NULL` | Sí | No |
| `tipo_sangre` | `varchar(5) DEFAULT NULL` | Sí | No |
| `email_user` | `varchar(80) NOT NULL` | No | No |
| `CI_user` | `varchar(8) NOT NULL` | No | No |
| `gen_user` | `int(1) NOT NULL` | No | No |
| `pass_user` | `varchar(255) NOT NULL` | No | No |
| `status_user` | `int(11) NOT NULL` | No | No |
| `foto_user` | `varchar(255) DEFAULT NULL` | Sí | No |
| `id_cargo` | `int(11) NOT NULL` | No | No |
| `rango` | `varchar(50) DEFAULT NULL` | Sí | No |
| `matricula` | `varchar(20) DEFAULT NULL` | Sí | No |
| `fecha_ingreso` | `date DEFAULT NULL` | Sí | No |
| `departamento` | `varchar(10) DEFAULT NULL` | Sí | No |
| `estacion` | `varchar(100) DEFAULT NULL` | Sí | No |
| `especialidad` | `varchar(50) DEFAULT NULL` | Sí | No |
| `turno` | `varchar(20) DEFAULT NULL` | Sí | No |
| `created_at` | `timestamp NOT NULL DEFAULT current_timestamp()` | No | No |
| `updated_at` | `timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()` | No | No |
| `created_by` | `int(11) DEFAULT NULL` | Sí | No |
| `status_observaciones` | `text DEFAULT NULL` | Sí | No |

### `user_grup`
- Clave primaria: `sin clave primaria simple`
- Relaciones: `id_user` → `user.id_user`, `id_grupo` → `grupo.id_grupo`
- Columnas:

| Columna | Tipo | Nulo | Auto incremento |
|---|---|---:|---:|
| `id_grupo` | `int(11) NOT NULL` | No | No |
| `id_user` | `int(11) NOT NULL` | No | No |

## 9. Recomendaciones de seguridad

- No dejar la API Key padrão em produção.
- Não expor dumps `.sql`, arquivos `.env`, backups ou logs dentro do subdomínio.
- Crear un usuario MySQL específico para la API. Para producción, evitar `DROP` y `ALTER` si la API no los necesita.
- Activar HTTPS en el subdominio antes de usar en aplicaciones móviles/web.
- No usar `DELETE` desde clientes finales sin una capa de permisos adicional.
- Para autenticação por usuário do sistema, criar uma tabela separada de tokens o integrar JWT con reglas por rol. Esta primera versión usa API Key para integraciones de backend a backend.