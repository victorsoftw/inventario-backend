-- =============================================================================
-- SISTEMA WEB DE GESTIÓN DE INVENTARIO - EDIFICIO III
-- Universidad Tecnológica de la Costa
-- Dirección de Tecnologías de la Información
-- Versión 7.0 Con migracion a v8.0 | Santiago Ixcuintla, Nayarit - 2026
-- Actualización: matriz de permisos por rol incorporada en datos iniciales (roles.permisos JSONB);
--                secretaria solo gestiona CRUD de profesores (no de admin/director/secretaria);
--                auditoría solo lectura para administrador.
-- =============================================================================

-- =============================================================================
-- 1. MÓDULO DE CATÁLOGOS
-- =============================================================================

CREATE TABLE catalogo_series (
    id                  SERIAL          PRIMARY KEY,
    codigo              VARCHAR(2)      UNIQUE NOT NULL,
    nombre              VARCHAR(100)    NOT NULL,
    descripcion         TEXT,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE catalogo_familias (
    id                  SERIAL          PRIMARY KEY,
    serie_id            INTEGER         NOT NULL REFERENCES catalogo_series(id),
    codigo              VARCHAR(2)      NOT NULL,
    nombre              VARCHAR(100)    NOT NULL,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE tipos_bien (
    id                  SERIAL          PRIMARY KEY,
    nombre              VARCHAR(30)     UNIQUE NOT NULL,  -- 'electronico' | 'fisico'
    descripcion         TEXT,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE catalogo_articulos (
    id                  SERIAL          PRIMARY KEY,
    familia_id          INTEGER         NOT NULL REFERENCES catalogo_familias(id),
    codigo              VARCHAR(4)      NOT NULL,
    nombre              VARCHAR(150)    NOT NULL,
    tipo_bien_id        INTEGER         REFERENCES tipos_bien(id),
    precio              NUMERIC(12,2),
    num_factura         VARCHAR(60),
    imagen_ruta         VARCHAR(500),
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 2. MÓDULO DE MARCAS Y MODELOS
-- =============================================================================

CREATE TABLE marcas (
    id                  SERIAL          PRIMARY KEY,
    nombre              VARCHAR(100)    UNIQUE NOT NULL,
    descripcion         TEXT,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE modelos (
    id                  SERIAL          PRIMARY KEY,
    marca_id            INTEGER         NOT NULL REFERENCES marcas(id),
    nombre              VARCHAR(150)    NOT NULL,
    descripcion         TEXT,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 3. MÓDULO DE ESTRUCTURA FÍSICA
-- =============================================================================

CREATE TABLE adscripciones (
    id                    SERIAL          PRIMARY KEY,
    clave                 VARCHAR(8)      UNIQUE NOT NULL,
    descripcion           VARCHAR(300)    NOT NULL,
    adscripcion_padre_id  INTEGER         REFERENCES adscripciones(id),
    nivel                 SMALLINT        NOT NULL CHECK (nivel BETWEEN 1 AND 4),
    es_hoja               BOOLEAN         DEFAULT FALSE,
    activo                BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro   TIMESTAMPTZ     DEFAULT NOW()
);

-- CAMBIO v8.0: Entidades normalizadas de nivel 2
CREATE TABLE direcciones_departamentos (
    id                  SERIAL          PRIMARY KEY,
    adscripcion_id      INTEGER         NOT NULL REFERENCES adscripciones(id),
    nombre              VARCHAR(150)    NOT NULL,
    clave_corta         VARCHAR(20),    -- ej: 'DCA', 'DN', 'RECTO'
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- CAMBIO v8.0: Entidades normalizadas de nivel 3
CREATE TABLE carreras (
    id                          SERIAL          PRIMARY KEY,
    direccion_departamento_id   INTEGER         NOT NULL REFERENCES direcciones_departamentos(id),
    adscripcion_id              INTEGER         NOT NULL REFERENCES adscripciones(id),
    nombre                      VARCHAR(150)    NOT NULL,
    clave_corta                 VARCHAR(20),    -- ej: 'ACU', 'PAB', 'TA'
    activo                      BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro         TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE edificios (
    id                          SERIAL          PRIMARY KEY,
    nombre                      VARCHAR(100)    NOT NULL,
    clave                       VARCHAR(20)     UNIQUE,
    direccion                   TEXT,
    direccion_departamento_id   INTEGER         REFERENCES direcciones_departamentos(id),
    adscripcion_id              INTEGER         REFERENCES adscripciones(id),
    num_adscripcion             VARCHAR(8),     -- referencia rápida en texto plano
    activo                      BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro         TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE espacios (
    id                  SERIAL          PRIMARY KEY,
    edificio_id         INTEGER         NOT NULL REFERENCES edificios(id),
    nombre              VARCHAR(100)    NOT NULL,
    clave               VARCHAR(30),
    tipo                VARCHAR(30)     CHECK (tipo IN ('aula','laboratorio','oficina','bodega','cubiculo','otro')),
    capacidad           INTEGER,
    descripcion         TEXT,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 4. MÓDULO DE USUARIOS Y ROLES
-- =============================================================================

CREATE TABLE roles (
    id                  SERIAL          PRIMARY KEY,
    nombre              VARCHAR(50)     UNIQUE NOT NULL,  -- 'administrador' | 'director' | 'secretaria' | 'profesor'
    descripcion         TEXT,
    permisos            JSONB           DEFAULT '{}',
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- CAMBIO v4.0: Se elimina el campo num_profesor de esta tabla.
-- Los identificadores del profesor (número en edificio, número en carrera,
-- adscripción y folio SIIA de cada contexto) se trasladan a la nueva tabla
-- profesor_identificadores, que permite manejar los dos contextos de forma
-- independiente y extensible.
CREATE TABLE usuarios (
    id                  SERIAL          PRIMARY KEY,
    rol_id              INTEGER         REFERENCES roles(id),
    nombre              VARCHAR(100)    NOT NULL,
    apellidos           VARCHAR(100)    NOT NULL,
    email               VARCHAR(150)    UNIQUE NOT NULL,
    password_hash       VARCHAR(255)    NOT NULL,
    puesto              VARCHAR(100),
    telefono            VARCHAR(20),
    activo              BOOLEAN         DEFAULT TRUE,
    creado_en           TIMESTAMPTZ     DEFAULT NOW(),
    actualizado_en      TIMESTAMPTZ     DEFAULT NOW(),
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE responsables_espacio (
    id                  SERIAL          PRIMARY KEY,
    usuario_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    espacio_id          INTEGER         NOT NULL REFERENCES espacios(id),
    rol_en_espacio      VARCHAR(20)     CHECK (rol_en_espacio IN ('principal','suplente')),
    fecha_inicio        DATE            NOT NULL,
    fecha_fin           DATE,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- CAMBIO v8.0: Tabla intermedia para asignar uno o más edificios a
-- usuarios con roles administrativos (ej. director, secretaria) 
-- para restringir su alcance/visibilidad.
CREATE TABLE usuarios_edificios (
    id                  SERIAL          PRIMARY KEY,
    usuario_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    edificio_id         INTEGER         NOT NULL REFERENCES edificios(id),
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW(),
    UNIQUE (usuario_id, edificio_id)
);

-- =============================================================================
-- 5. MÓDULO DE INVENTARIO (BIENES)
-- =============================================================================

-- CAMBIO v4.0: La tabla folios_siia se amplía para registrar a qué profesor
-- y a qué contexto pertenece cada folio. Un profesor tiene exactamente dos
-- folios SIIA: uno para edificio y uno para carrera, ambos asignados por la
-- universidad.
-- Restricción UNIQUE adicional: (usuario_id, contexto) — garantiza que cada
-- profesor tenga exactamente un folio SIIA por contexto.
CREATE TABLE folios_siia (
    id                  SERIAL          PRIMARY KEY,
    folio               TEXT            UNIQUE NOT NULL,
    usuario_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    -- 'edificio' | 'carrera'
    contexto            VARCHAR(10)     NOT NULL CHECK (contexto IN ('edificio','carrera')),
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW(),
    UNIQUE (usuario_id, contexto)
);

-- TABLA NUEVA v4.0 — núcleo del modelo dual de resguardo.
-- Cada profesor con bienes a resguardar tiene hasta dos filas en esta tabla:
--   - una para el contexto 'edificio' (salones, laboratorios)
--   - otra para el contexto 'carrera' (cubículo, uso personal)
-- Los números de profesor son asignados manualmente por la universidad y
-- capturados por la secretaria al dar de alta al profesor en el sistema.
-- Restricción UNIQUE: (usuario_id, contexto) — un profesor solo puede tener
-- un identificador de edificio y uno de carrera.
CREATE TABLE profesor_identificadores (
    id                  SERIAL          PRIMARY KEY,
    usuario_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    -- 'edificio' | 'carrera'
    contexto            VARCHAR(10)     NOT NULL CHECK (contexto IN ('edificio','carrera')),
    -- Número de profesor asignado por la universidad para este contexto.
    -- Capturado manualmente por la secretaria.
    num_profesor        INTEGER         NOT NULL,
    -- Adscripción correspondiente a este contexto (edificio o carrera).
    -- Siempre presente — se usa para generar num_resguardo.
    adscripcion_id      INTEGER         NOT NULL REFERENCES adscripciones(id),
    -- Folio SIIA fijo asignado por la universidad para este contexto.
    -- Un profesor tiene un folio SIIA de edificio y otro de carrera.
    folio_siia_id       INTEGER         NOT NULL REFERENCES folios_siia(id),
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW(),
    UNIQUE (usuario_id, contexto)
);

CREATE TABLE bienes (
    id                      SERIAL          PRIMARY KEY,
    num_inventario          VARCHAR(30)     UNIQUE,
    num_inventario_interno  VARCHAR(7)      NOT NULL CHECK (num_inventario_interno ~ '^09[0-9]{5}$'),
    articulo_id             INTEGER         NOT NULL REFERENCES catalogo_articulos(id),
    descripcion             VARCHAR(255)    NOT NULL,
    marca_id                INTEGER         REFERENCES marcas(id),
    modelo_id               INTEGER         REFERENCES modelos(id),
    num_serie               VARCHAR(100),
    costo                   NUMERIC(12,2),  -- se pre-llena desde catalogo_articulos.precio
    num_factura             VARCHAR(60),    -- se pre-llena desde catalogo_articulos.num_factura
    tipo_bien_id            INTEGER         NOT NULL REFERENCES tipos_bien(id),
    estado                  VARCHAR(20)     CHECK (estado IN ('usable','sin_usar','obsoleto','necesita_cambio')),
    estado_fisico_oficial   CHAR(1)         CHECK (estado_fisico_oficial IN ('B','R','M')),
    espacio_id              INTEGER         REFERENCES espacios(id),
    edificio_id             INTEGER         NOT NULL REFERENCES edificios(id),
    responsable_id          INTEGER         REFERENCES usuarios(id) ON DELETE SET NULL,
    -- CAMPO NUEVO v4.0: elegido por la secretaria al registrar el bien.
    -- Determina qué adscripción y num_profesor se usan para generar num_resguardo.
    -- 'edificio' → bienes en salones / laboratorios
    -- 'carrera'  → bienes en cubículo / uso personal
    contexto_resguardo      VARCHAR(10)     NOT NULL CHECK (contexto_resguardo IN ('edificio','carrera')),
    imagen_ruta             VARCHAR(500),
    nfc_uid                 VARCHAR(100)    UNIQUE,
    qr_codigo               VARCHAR(200)    UNIQUE,
    codigo_barras           VARCHAR(200)     UNIQUE,
    -- CAMBIO v4.0: folio_siia_id eliminado de bienes.
    -- El folio SIIA ahora está en profesor_identificadores (fijo por profesor y contexto).
    -- num_resguardo generado automáticamente por trigger.
    -- Formato: {adscripciones.clave}-{profesor_identificadores.num_profesor}
    -- Ej: 73113100-07 (edificio) o 73113000-08 (carrera)
    -- La adscripción y el num_profesor se determinan por contexto_resguardo,
    -- buscando en profesor_identificadores WHERE usuario_id = responsable_id
    -- AND contexto = contexto_resguardo.
    num_resguardo           VARCHAR(30)     UNIQUE,
    -- CAMPOS DE PÉRDIDA (migración 2026-06)
    -- perdido = TRUE cuando un bien ha sido reportado como perdido
    -- fecha_reporte_perdida: cuándo se registró la pérdida
    -- reportado_por_id: quién lo reportó (profesor o secretaria)
    -- observaciones_perdida: notas sobre el incidente
    perdido                 BOOLEAN         DEFAULT FALSE,
    fecha_reporte_perdida   TIMESTAMPTZ,
    reportado_por_id        INTEGER         REFERENCES usuarios(id),
    observaciones_perdida   TEXT,
    activo                  BOOLEAN         DEFAULT TRUE,
    dado_de_baja            BOOLEAN         DEFAULT FALSE,
    registrado_por          INTEGER         REFERENCES usuarios(id),
    creado_en               TIMESTAMPTZ     DEFAULT NOW(),
    actualizado_en          TIMESTAMPTZ     DEFAULT NOW(),
    fecha_hora_registro     TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 6. MÓDULO DE RESGUARDOS
-- =============================================================================

CREATE TABLE resguardos (
    id                  SERIAL          PRIMARY KEY,
    bien_id             INTEGER         NOT NULL REFERENCES bienes(id),
    usuario_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    fecha_asignacion    TIMESTAMPTZ     DEFAULT NOW(),
    fecha_liberacion    TIMESTAMPTZ,
    activo              BOOLEAN         DEFAULT TRUE,
    observaciones       TEXT,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 7. MÓDULO DE PRÉSTAMOS
-- =============================================================================

CREATE TABLE prestamos (
    id                      SERIAL          PRIMARY KEY,
    folio                   VARCHAR(30)     UNIQUE NOT NULL,
    tipo_prestamo           VARCHAR(30)     NOT NULL CHECK (tipo_prestamo IN ('administrativo','entre_profesores')),
    motivo_movimiento       VARCHAR(30)     CHECK (motivo_movimiento IN ('prestamo','cambio_usuario','revision','reparacion','otro')),
    -- CAMBIO v6.0: autorizado_por_id eliminado. El director ya no aprueba ni rechaza
    -- préstamos; solo recibe una notificación informativa para consulta.
    -- La secretaria es quien gestiona y autoriza los movimientos.
    solicitante_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    receptor_id             INTEGER         REFERENCES usuarios(id),
    espacio_origen_id       INTEGER         REFERENCES espacios(id),
    espacio_destino_id      INTEGER         REFERENCES espacios(id),
    edificio_destino_id     INTEGER         REFERENCES edificios(id),
    destino_externo         BOOLEAN         DEFAULT FALSE,
    destino_descripcion     TEXT,
    responsable_externo     VARCHAR(150),
    descripcion_bienes      TEXT,
    lugar_entrega           VARCHAR(200),
    fecha_solicitud         TIMESTAMPTZ     DEFAULT NOW(),
    fecha_prestamo          TIMESTAMPTZ,
    fecha_devolucion_est    DATE            NOT NULL,
    fecha_devolucion_real   TIMESTAMPTZ,
    -- CAMBIO v6.0: se eliminan 'aprobado' y 'rechazado' del estado.
    -- El director ya no aprueba ni rechaza. La secretaria gestiona todo el flujo.
    estado                  VARCHAR(20)     CHECK (estado IN ('pendiente','activo','devuelto','vencido','cancelado')),
    pdf_generado            BOOLEAN         DEFAULT FALSE,
    pdf_ruta                VARCHAR(500),
    observaciones           TEXT,
    fecha_hora_registro     TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE prestamo_bienes (
    id                  SERIAL          PRIMARY KEY,
    prestamo_id         INTEGER         NOT NULL REFERENCES prestamos(id),
    bien_id             INTEGER         NOT NULL REFERENCES bienes(id),
    cantidad            INTEGER         DEFAULT 1,
    condicion_salida    VARCHAR(20)     CHECK (condicion_salida IN ('usable','sin_usar','obsoleto','necesita_cambio')),
    condicion_retorno   VARCHAR(20)     CHECK (condicion_retorno IN ('usable','sin_usar','obsoleto','necesita_cambio')),
    observaciones       TEXT,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 8. MÓDULO DE NOTIFICACIONES
-- =============================================================================

CREATE TABLE notificaciones (
    id                  BIGSERIAL       PRIMARY KEY,
    prestamo_id         INTEGER         REFERENCES prestamos(id),
    destinatario_id     INTEGER         NOT NULL REFERENCES usuarios(id),
    -- CAMBIO v6.0: se agregan dos tipos nuevos:
    --   'aviso_director'   → notificación solo informativa para el director (sin acción)
    --   'formato_secretaria' → notificación a la secretaria con el formato listo para imprimir
    -- CAMBIO 2026-06: se agrega 'bien_perdido' → notifica a secretaria cuando un profesor reporta pérdida
    tipo                VARCHAR(50)     NOT NULL CHECK (tipo IN (
                            'nuevo_prestamo',
                            'prestamo_devuelto',
                            'prestamo_vencido',
                            'prestamo_entre_profesores',
                            'aviso_director',
                            'formato_secretaria',
                            'bien_perdido'
                        )),
    titulo              VARCHAR(200)    NOT NULL,
    mensaje             TEXT            NOT NULL,
    leida               BOOLEAN         DEFAULT FALSE,
    fecha_leida         TIMESTAMPTZ,
    canal               VARCHAR(30)     DEFAULT 'app',
    email_enviado       BOOLEAN         DEFAULT FALSE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 9. MÓDULO DE DOCUMENTOS GENERADOS
-- =============================================================================

CREATE TABLE documentos_generados (
    id                  SERIAL          PRIMARY KEY,
    tipo_documento      VARCHAR(50)     NOT NULL CHECK (tipo_documento IN ('finalizacion_prestamo','reporte_inventario','reporte_prestamos','resguardo','movimiento_bienes','otro')),
    prestamo_id         INTEGER         REFERENCES prestamos(id),
    titulo              VARCHAR(200)    NOT NULL,
    archivo_ruta        VARCHAR(500)    NOT NULL,
    tamanio_bytes       INTEGER,
    generado_por        INTEGER         NOT NULL REFERENCES usuarios(id),
    firmado             BOOLEAN         DEFAULT FALSE,
    -- CAMBIO v6.0: indica que este documento debe mostrarse a la secretaria
    -- como formato listo para imprimir (Movimiento Interno de Bienes u otros).
    -- La notificación de tipo 'formato_secretaria' referenciará este documento.
    para_secretaria     BOOLEAN         DEFAULT FALSE,
    contenido_json      JSONB,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 10. MÓDULO DE REPORTES
-- =============================================================================

CREATE TABLE configuracion_reportes (
    id                  SERIAL          PRIMARY KEY,
    nombre              VARCHAR(150)    UNIQUE NOT NULL,
    descripcion         TEXT,
    tipo                VARCHAR(30)     CHECK (tipo IN ('inventario','prestamos','resguardos','auditoria','personalizado')),
    formato_salida      VARCHAR(10)     DEFAULT 'pdf',
    roles_permitidos    JSONB,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 11. MÓDULO DE MOVIMIENTOS Y AUDITORÍA
-- =============================================================================

CREATE TABLE movimientos_internos (
    id                  SERIAL          PRIMARY KEY,
    bien_id             INTEGER         NOT NULL REFERENCES bienes(id),
    espacio_origen_id   INTEGER         REFERENCES espacios(id),
    espacio_destino_id  INTEGER         REFERENCES espacios(id),
    usuario_id          INTEGER         REFERENCES usuarios(id),
    motivo              TEXT,
    fecha_movimiento    TIMESTAMPTZ     DEFAULT NOW(),
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE historial_auditoria (
    id                  BIGSERIAL       PRIMARY KEY,
    usuario_id          INTEGER         REFERENCES usuarios(id),
    tabla_afectada      VARCHAR(50)     NOT NULL,
    registro_id         INTEGER,
    accion              VARCHAR(10)     CHECK (accion IN ('INSERT','UPDATE','DELETE')),
    datos_anteriores    JSONB,
    datos_nuevos        JSONB,
    ip_origen           VARCHAR(45),
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

-- =============================================================================
-- 12. ÍNDICES
-- =============================================================================

CREATE INDEX idx_bienes_edificio_id          ON bienes(edificio_id);
CREATE INDEX idx_bienes_espacio_id           ON bienes(espacio_id);
CREATE INDEX idx_bienes_responsable_id       ON bienes(responsable_id);
CREATE INDEX idx_bienes_articulo_id          ON bienes(articulo_id);
CREATE INDEX idx_bienes_num_resguardo        ON bienes(num_resguardo);
CREATE INDEX idx_bienes_contexto_resguardo   ON bienes(contexto_resguardo);
CREATE INDEX idx_usuarios_rol_id             ON usuarios(rol_id);
CREATE INDEX idx_prestamos_solicitante_id    ON prestamos(solicitante_id);
CREATE INDEX idx_prestamos_estado            ON prestamos(estado);
CREATE INDEX idx_notificaciones_destinatario ON notificaciones(destinatario_id);
CREATE INDEX idx_notificaciones_leida        ON notificaciones(leida);
CREATE INDEX idx_responsables_espacio_usuario ON responsables_espacio(usuario_id);
CREATE INDEX idx_responsables_espacio_espacio ON responsables_espacio(espacio_id);
CREATE INDEX idx_usuarios_edificios_usuario  ON usuarios_edificios(usuario_id);
CREATE INDEX idx_usuarios_edificios_edificio ON usuarios_edificios(edificio_id);
CREATE INDEX idx_adscripciones_clave         ON adscripciones(clave);
CREATE INDEX idx_direcciones_adscripcion_id  ON direcciones_departamentos(adscripcion_id);
CREATE INDEX idx_carreras_direccion_id       ON carreras(direccion_departamento_id);
CREATE INDEX idx_carreras_adscripcion_id     ON carreras(adscripcion_id);
CREATE INDEX idx_edificios_direccion_id      ON edificios(direccion_departamento_id);
-- NUEVOS v4.0
CREATE INDEX idx_profesor_identificadores_usuario  ON profesor_identificadores(usuario_id);
CREATE INDEX idx_profesor_identificadores_contexto ON profesor_identificadores(contexto);
CREATE INDEX idx_folios_siia_usuario               ON folios_siia(usuario_id);
CREATE INDEX idx_folios_siia_contexto              ON folios_siia(contexto);
-- ÍNDICE PARCIAL de pérdida (migración 2026-06): solo escanea filas perdidas
CREATE INDEX idx_bienes_perdido ON bienes(perdido) WHERE perdido = TRUE;

-- =============================================================================
-- 13. TRIGGERS
-- =============================================================================

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_generar_num_resguardo  (ACTUALIZADO v4.0)
-- Genera automáticamente el num_resguardo al insertar un bien.
-- Formato: {adscripciones.clave}-{profesor_identificadores.num_profesor}
-- Ej: 73113100-07 (edificio) | 73113000-08 (carrera)
--
-- Lógica BEFORE INSERT en bienes:
--   1. Lee bienes.responsable_id (el profesor) y bienes.contexto_resguardo
--   2. Busca en profesor_identificadores WHERE usuario_id = responsable_id
--      AND contexto = contexto_resguardo
--   3. De esa fila obtiene adscripcion_id → JOIN a adscripciones.clave
--   4. De esa misma fila obtiene num_profesor
--   5. Compone: {adscripciones.clave}-{num_profesor con cero-relleno a 2 dígitos}
--
-- Si no existe fila en profesor_identificadores para ese contexto, lanza error.
-- Esto obliga a capturar los identificadores del profesor antes de asignarle bienes.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_generar_num_resguardo()
RETURNS TRIGGER AS $$
DECLARE
    v_clave_adscripcion VARCHAR(8);
    v_num_profesor      INTEGER;
BEGIN
    -- Solo generar si aún no tiene num_resguardo
    IF NEW.num_resguardo IS NOT NULL THEN
        RETURN NEW;
    END IF;

    -- Paso 1 y 2: buscar en profesor_identificadores según responsable y contexto
    SELECT a.clave, pi.num_profesor
    INTO v_clave_adscripcion, v_num_profesor
    FROM profesor_identificadores pi
    JOIN adscripciones a ON a.id = pi.adscripcion_id
    WHERE pi.usuario_id = NEW.responsable_id
      AND pi.contexto   = NEW.contexto_resguardo
      AND pi.activo     = TRUE;

    IF v_clave_adscripcion IS NULL OR v_num_profesor IS NULL THEN
        RAISE EXCEPTION
            'No se puede generar num_resguardo: no existe un identificador activo en '
            'profesor_identificadores para el usuario id=% y contexto=%. '
            'Registre los identificadores del profesor antes de asignarle bienes.',
            NEW.responsable_id, NEW.contexto_resguardo;
    END IF;

    -- Paso 3: componer num_resguardo con num_profesor con cero-relleno a 2 dígitos
    NEW.num_resguardo := v_clave_adscripcion || '-' || LPAD(v_num_profesor::TEXT, 2, '0');

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_generar_num_resguardo
    BEFORE INSERT ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_generar_num_resguardo();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_generar_num_inventario (NUEVO v8.0)
-- Genera num_inventario a partir del catálogo
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_generar_num_inventario()
RETURNS TRIGGER AS $$
DECLARE
    v_serie_codigo    VARCHAR(2);
    v_familia_codigo  VARCHAR(2);
    v_articulo_codigo VARCHAR(4);
BEGIN
    SELECT cs.codigo, cf.codigo, ca.codigo
    INTO v_serie_codigo, v_familia_codigo, v_articulo_codigo
    FROM catalogo_articulos ca
    JOIN catalogo_familias cf ON cf.id = ca.familia_id
    JOIN catalogo_series cs ON cs.id = cf.serie_id
    WHERE ca.id = NEW.articulo_id;

    IF v_serie_codigo IS NULL THEN
        RAISE EXCEPTION
            'No se puede generar num_inventario: articulo_id=% no existe o su cadena está incompleta.',
            NEW.articulo_id;
    END IF;

    NEW.num_inventario := v_serie_codigo || v_familia_codigo || v_articulo_codigo || NEW.num_inventario_interno;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_generar_num_inventario
    BEFORE INSERT ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_generar_num_inventario();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_prefill_costo_factura (ACTUALIZADO v8.0)
-- Pre-llena costo, num_factura Y tipo_bien_id
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_prefill_costo_factura()
RETURNS TRIGGER AS $$
DECLARE
    v_precio        NUMERIC(12,2);
    v_num_factura   VARCHAR(60);
    v_tipo_bien_id  INTEGER;
BEGIN
    SELECT precio, num_factura, tipo_bien_id
    INTO v_precio, v_num_factura, v_tipo_bien_id
    FROM catalogo_articulos
    WHERE id = NEW.articulo_id;

    IF NEW.costo IS NULL THEN
        NEW.costo := v_precio;
    END IF;

    IF NEW.num_factura IS NULL THEN
        NEW.num_factura := v_num_factura;
    END IF;

    IF NEW.tipo_bien_id IS NULL THEN
        NEW.tipo_bien_id := v_tipo_bien_id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_prefill_costo_factura
    BEFORE INSERT ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_prefill_costo_factura();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_notificar_prestamo_profesor  (ACTUALIZADO v6.0)
-- Al insertar un préstamo con tipo_prestamo = 'entre_profesores':
--   1. Notifica al DIRECTOR con tipo 'aviso_director' — solo informativa, sin acción.
--   2. Notifica a la SECRETARIA con tipo 'formato_secretaria' — indica que hay
--      un formato de Movimiento Interno de Bienes listo para imprimir.
--   3. Notifica al ADMINISTRADOR con tipo 'prestamo_entre_profesores' (sin cambios).
-- El director ya NO aprueba ni rechaza préstamos en v6.0.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_notificar_prestamo_profesor()
RETURNS TRIGGER AS $$
DECLARE
    v_destinatario RECORD;
    v_titulo       VARCHAR(200);
    v_mensaje      TEXT;
    v_tipo_notif   VARCHAR(50);
BEGIN
    IF NEW.tipo_prestamo = 'entre_profesores' THEN

        FOR v_destinatario IN
            SELECT u.id, r.nombre AS rol
            FROM usuarios u
            JOIN roles r ON r.id = u.rol_id
            WHERE r.nombre IN ('administrador', 'secretaria', 'director')
              AND u.activo = TRUE
        LOOP
            IF v_destinatario.rol = 'director' THEN
                -- Solo informativa: el director ve el movimiento pero no actúa
                v_tipo_notif := 'aviso_director';
                v_titulo     := 'Aviso: préstamo entre profesores registrado — ' || NEW.folio;
                v_mensaje    := 'Se registró el préstamo ' || NEW.folio ||
                                ' (profesor id=' || NEW.solicitante_id ||
                                '). Sin acción requerida, solo para su conocimiento.';

            ELSIF v_destinatario.rol = 'secretaria' THEN
                -- Notificación con formato listo para imprimir
                v_tipo_notif := 'formato_secretaria';
                v_titulo     := 'Formato listo para imprimir: ' || NEW.folio;
                v_mensaje    := 'El formato de Movimiento Interno de Bienes del préstamo ' ||
                                NEW.folio || ' está listo. Por favor imprímalo y recabe las firmas.';

            ELSE
                -- Administrador: notificación estándar
                v_tipo_notif := 'prestamo_entre_profesores';
                v_titulo     := 'Nuevo préstamo entre profesores: ' || NEW.folio;
                v_mensaje    := 'El profesor (id=' || NEW.solicitante_id ||
                                ') ha iniciado el préstamo ' || NEW.folio || '.';
            END IF;

            INSERT INTO notificaciones (
                prestamo_id, destinatario_id, tipo,
                titulo, mensaje, canal
            ) VALUES (
                NEW.id, v_destinatario.id, v_tipo_notif,
                v_titulo, v_mensaje, 'app'
            );
        END LOOP;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_notificar_prestamo_profesor
    AFTER INSERT ON prestamos
    FOR EACH ROW
    EXECUTE FUNCTION fn_notificar_prestamo_profesor();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_actualizar_timestamps
-- Actualiza el campo actualizado_en en usuarios y bienes al hacer UPDATE.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_actualizar_timestamps()
RETURNS TRIGGER AS $$
BEGIN
    NEW.actualizado_en := NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_actualizar_timestamps_usuarios
    BEFORE UPDATE ON usuarios
    FOR EACH ROW
    EXECUTE FUNCTION fn_actualizar_timestamps();

CREATE TRIGGER trg_actualizar_timestamps_bienes
    BEFORE UPDATE ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_actualizar_timestamps();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_desvincular_bienes_inactivos
-- Si un usuario (profesor) se da de baja lógica (activo = FALSE), sus bienes
-- asignados quedan sin responsable (NULL) para que sean reasignados manualmente.
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_desvincular_bienes_inactivos()
RETURNS TRIGGER AS $$
BEGIN
    IF NEW.activo = FALSE AND OLD.activo = TRUE THEN
        UPDATE bienes
        SET responsable_id = NULL
        WHERE responsable_id = NEW.id;
    END IF;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_desvincular_bienes_inactivos
    AFTER UPDATE ON usuarios
    FOR EACH ROW
    EXECUTE FUNCTION fn_desvincular_bienes_inactivos();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_sincronizar_resguardos
-- Sincroniza la tabla 'resguardos' con 'bienes.responsable_id'.
-- Si se asigna un bien a alguien nuevo, crea el resguardo histórico.
-- Si se le quita, cierra el resguardo con fecha_liberacion actual.
-- -----------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION fn_sincronizar_resguardos()
RETURNS TRIGGER AS $$
BEGIN
    -- Caso 1: Se inserta un bien nuevo ya con un responsable
    IF TG_OP = 'INSERT' AND NEW.responsable_id IS NOT NULL THEN
        INSERT INTO resguardos (bien_id, usuario_id, fecha_asignacion, activo)
        VALUES (NEW.id, NEW.responsable_id, NOW(), TRUE);
    END IF;

    -- Caso 2: Se actualiza el responsable de un bien existente
    IF TG_OP = 'UPDATE' AND NEW.responsable_id IS DISTINCT FROM OLD.responsable_id THEN
        -- 2.1 Si tenía un responsable anterior, cerramos su resguardo
        IF OLD.responsable_id IS NOT NULL THEN
            UPDATE resguardos
            SET fecha_liberacion = NOW(), activo = FALSE
            WHERE bien_id = NEW.id AND activo = TRUE;
        END IF;

        -- 2.2 Si tiene un responsable nuevo, le abrimos un nuevo resguardo
        IF NEW.responsable_id IS NOT NULL THEN
            INSERT INTO resguardos (bien_id, usuario_id, fecha_asignacion, activo)
            VALUES (NEW.id, NEW.responsable_id, NOW(), TRUE);
        END IF;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_sincronizar_resguardos
    AFTER INSERT OR UPDATE OF responsable_id ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_sincronizar_resguardos();

    -- =============================================================================
-- TRIGGER: MOVER BIENES DURANTE PRÉSTAMOS
-- =============================================================================
-- Este trigger mueve físicamente los bienes al espacio y responsable destino 
-- cuando un préstamo es aceptado (pasa a 'activo'), y los devuelve al origen 
-- cuando finaliza (pasa a 'devuelto').

CREATE OR REPLACE FUNCTION fn_mover_bienes_prestamo()
RETURNS TRIGGER AS $$
BEGIN
    -- Cuando el préstamo es ACEPTADO (pasa a activo)
    IF NEW.estado = 'activo' AND OLD.estado != 'activo' THEN
        UPDATE bienes
        SET espacio_id = NEW.espacio_destino_id,
            responsable_id = NEW.receptor_id
        WHERE id IN (SELECT bien_id FROM prestamo_bienes WHERE prestamo_id = NEW.id);
    END IF;

    -- Cuando el préstamo es TERMINADO (pasa a devuelto)
    IF NEW.estado = 'devuelto' AND OLD.estado != 'devuelto' THEN
        UPDATE bienes
        SET espacio_id = NEW.espacio_origen_id,
            responsable_id = NEW.solicitante_id
        WHERE id IN (SELECT bien_id FROM prestamo_bienes WHERE prestamo_id = NEW.id);
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_mover_bienes_prestamo ON prestamos;
CREATE TRIGGER trg_mover_bienes_prestamo
AFTER UPDATE OF estado ON prestamos
FOR EACH ROW
EXECUTE FUNCTION fn_mover_bienes_prestamo();

-- =============================================================================
-- TRIGGER: MOVER BIENES AL AGREGAR A UN PRÉSTAMO YA ACTIVO (EJ. EXTERNOS)
-- =============================================================================
-- Los préstamos externos suelen crearse directamente en estado 'activo'.
-- El trigger anterior solo funciona al "cambiar" de estado (UPDATE).
-- Este nuevo trigger se asegura de mover el bien en el instante en que se
-- inserta el detalle del préstamo (prestamo_bienes) si el préstamo ya es activo.

CREATE OR REPLACE FUNCTION fn_mover_bien_insert_prestamo()
RETURNS TRIGGER AS $$
DECLARE
    v_estado VARCHAR(20);
    v_destino_id INTEGER;
    v_receptor_id INTEGER;
BEGIN
    SELECT estado, espacio_destino_id, receptor_id 
    INTO v_estado, v_destino_id, v_receptor_id
    FROM prestamos WHERE id = NEW.prestamo_id;

    -- Si el préstamo se creó directamente como activo (como los externos)
    IF v_estado = 'activo' THEN
        UPDATE bienes
        SET espacio_id = v_destino_id,
            responsable_id = v_receptor_id
        WHERE id = NEW.bien_id;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

DROP TRIGGER IF EXISTS trg_mover_bien_insert_prestamo ON prestamo_bienes;
CREATE TRIGGER trg_mover_bien_insert_prestamo
AFTER INSERT ON prestamo_bienes
FOR EACH ROW
EXECUTE FUNCTION fn_mover_bien_insert_prestamo();

-- =============================================================================
-- 14. DATOS INICIALES
-- =============================================================================

-- Roles del sistema
-- CAMBIO v7.0: campo permisos JSONB actualizado con la matriz completa por módulo.
-- Convención de valores:
--   "crud"         → crear, leer, actualizar, eliminar
--   "read"         → solo lectura
--   "none"         → sin acceso
--   "create_view"  → crear y ver los propios (profesor en préstamos)
--   "view_own"     → ver solo los propios (profesor en bienes/resguardos/notificaciones)
--   "view_notify"  → solo recibe notificaciones informativas (director en préstamos entre profesores)
--   "generate"     → solo generar reportes (director y secretaria en reportes)
--   "read_only"    → solo lectura sin generar (administrador en auditoría)
--
-- Regla de usuarios (imagen 1):
--   Administrador → CRUD de admin, director, secretaria y profesor
--   Secretaria    → CRUD solo de profesor; sin acceso a admin/director/secretaria
INSERT INTO roles (nombre, descripcion, permisos) VALUES
(
  'administrador',
  'Acceso total al sistema',
  '{
    "adscripciones":             "crud",
    "series_familias_articulos": "crud",
    "marcas_modelos_tipos":      "crud",
    "edificios_espacios":        "crud",
    "usuarios_admin_dir_sec":    "crud",
    "usuarios_profesor":         "crud",
    "bienes":                    "crud",
    "resguardos":                "crud",
    "prestamos_entre_profesores":"crud",
    "prestamos_externos":        "crud",
    "notificaciones":            "crud",
    "reportes":                  "crud",
    "auditoria":                 "read_only",
    "folios_siia_identificadores":"crud"
  }'
),
(
  'director',
  'Acceso de solo lectura y notificaciones informativas de préstamos',
  '{
    "adscripciones":             "none",
    "series_familias_articulos": "none",
    "marcas_modelos_tipos":      "none",
    "edificios_espacios":        "none",
    "usuarios_admin_dir_sec":    "none",
    "usuarios_profesor":         "none",
    "bienes":                    "read",
    "resguardos":                "read",
    "prestamos_entre_profesores":"view_notify",
    "prestamos_externos":        "none",
    "notificaciones":            "view_own",
    "reportes":                  "generate",
    "auditoria":                 "none",
    "folios_siia_identificadores":"none"
  }'
),
(
  'secretaria',
  'Gestión operativa de inventario, bienes, préstamos y profesores',
  '{
    "adscripciones":             "none",
    "series_familias_articulos": "crud",
    "marcas_modelos_tipos":      "none",
    "edificios_espacios":        "none",
    "usuarios_admin_dir_sec":    "none",
    "usuarios_profesor":         "crud",
    "bienes":                    "crud",
    "resguardos":                "crud",
    "prestamos_entre_profesores":"crud",
    "prestamos_externos":        "crud",
    "notificaciones":            "view_own",
    "reportes":                  "generate",
    "auditoria":                 "none",
    "folios_siia_identificadores":"crud"
  }'
),
(
  'profesor',
  'Acceso a sus espacios asignados y solicitud de préstamos entre profesores',
  '{
    "adscripciones":             "none",
    "series_familias_articulos": "none",
    "marcas_modelos_tipos":      "none",
    "edificios_espacios":        "none",
    "usuarios_admin_dir_sec":    "none",
    "usuarios_profesor":         "none",
    "bienes":                    "view_own",
    "resguardos":                "view_own",
    "prestamos_entre_profesores":"create_view",
    "prestamos_externos":        "none",
    "notificaciones":            "view_own",
    "reportes":                  "none",
    "auditoria":                 "none",
    "folios_siia_identificadores":"none"
  }'
);

-- Tipos de bien
INSERT INTO tipos_bien (nombre, descripcion) VALUES
    ('electronico', 'Bien electrónico: equipo de cómputo, periféricos, etc.'),
    ('fisico',      'Bien físico: mobiliario, herramientas, etc.');

-- Adscripciones base (ejemplo basado en catálogo real UT Costa)
INSERT INTO adscripciones (clave, descripcion, adscripcion_padre_id, nivel, es_hoja) VALUES
    ('73000000', 'UNIVERSIDAD TECNOLÓGICA DE LA COSTA',         NULL, 1, FALSE),
    ('73100000', 'RECTORÍA',                                    1,    2, FALSE),
    ('73100100', 'ABOGADO GENERAL',                             2,    3, TRUE),
    ('73100200', 'ÓRGANO INTERNO DE CONTROL',                   2,    3, TRUE),
    ('73100300', 'DEPARTAMENTO DE PLANEACIÓN, EVALUACIÓN Y GESTIÓN', 2, 3, TRUE),
    ('73110000', 'DIRECCIÓN ACADÉMICA Y DE CALIDAD EDUCATIVA',  1,    2, FALSE),
    ('73111000', 'DIRECCIÓN CIENCIAS AGROPECUARIAS',            1,    2, FALSE),
    ('73111100', 'CARRERA ACUICULTURA',                         7,    3, TRUE),
    ('73111200', 'CARRERA PRODUCCIÓN AGROBIOTECNOLÓGICA',       7,    3, TRUE),
    ('73111300', 'CARRERA TECNOLOGÍA DE ALIMENTOS',             7,    3, TRUE),
    ('73112000', 'DIRECCIÓN NEGOCIOS',                          1,    2, FALSE),
    ('73113000', 'DIRECCIÓN CIENCIAS AGROPECUARIAS',            1,    2, TRUE);

-- Configuración de reportes predefinidos
INSERT INTO configuracion_reportes (nombre, tipo, formato_salida, roles_permitidos) VALUES
    ('Inventario general',          'inventario',  'pdf',   '["administrador","director","secretaria"]'),
    ('Inventario por espacio',      'inventario',  'ambos', '["administrador","director","secretaria"]'),
    ('Inventario por edificio',     'inventario',  'ambos', '["administrador","director","secretaria"]'),
    ('Préstamos activos',           'prestamos',   'pdf',   '["administrador","director","secretaria"]'),
    ('Préstamos históricos',        'prestamos',   'excel', '["administrador","director","secretaria"]'),
    ('Resguardos vigentes',         'resguardos',  'pdf',   '["administrador","director","secretaria"]'),
    ('Bienes dados de baja',        'inventario',  'ambos', '["administrador","secretaria"]'),
    ('Bienes por responsable',      'inventario',  'pdf',   '["administrador","secretaria"]'),
    ('Bitácora de auditoría',       'auditoria',   'pdf',   '["administrador"]');

-- =============================================================================
-- FIN DEL SCRIPT — v7.0
-- =============================================================================

-- Usuarios base con credenciales para testeo:
INSERT INTO usuarios (rol_id, nombre, apellidos, email, password_hash) VALUES
(1, 'César', 'Mendoza', 'cmendoza@utdelacosta.edu.mx', '$2y$10$GOrRApFwOJVkOfiYXaGy0.65m0IsAzbJaWiU5LEXccoXM/XCLFMmC'),
(2, 'Luis', 'Espinoza', 'lespinoza@utdelacosta.edu.mx', '$2y$10$z1IXobyXHubUUDezHiEwnuNqVVOT/ByFwtSXP0COCrO28SHl71y3m'),
(3, 'Paola', 'Herrera', 'pherrera@utdelacosta.edu.mx', '$2y$10$KbQS3mxQKcXnJ5974IoOZ.28NAs8eIMwAEC4gk1qr1/Enb3am2V7G'),
(4, 'Roberto', 'Torres', 'rtorres@utdelacosta.edu.mx', '$2y$10$u2TmXPYAEUtrM5RdLonxbuBAIyIXP4dP.pO2kvacNBomr.YFcJK.m');