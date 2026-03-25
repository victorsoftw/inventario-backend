-- =============================================================================
-- SISTEMA WEB DE GESTIÓN DE INVENTARIO - EDIFICIO III
-- Universidad Tecnológica de la Costa
-- Dirección de Tecnologías de la Información
-- Versión 3.0 | Santiago Ixcuintla, Nayarit - 2026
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

CREATE TABLE edificios (
    id                  SERIAL          PRIMARY KEY,
    nombre              VARCHAR(100)    NOT NULL,
    clave               VARCHAR(20)     UNIQUE,
    direccion           TEXT,
    adscripcion_id      INTEGER         REFERENCES adscripciones(id),
    num_adscripcion     VARCHAR(8),     -- referencia rápida en texto plano
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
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

CREATE TABLE usuarios (
    id                  SERIAL          PRIMARY KEY,
    rol_id              INTEGER         REFERENCES roles(id),
    nombre              VARCHAR(100)    NOT NULL,
    apellidos           VARCHAR(100)    NOT NULL,
    email               VARCHAR(150)    UNIQUE NOT NULL,
    password_hash       VARCHAR(255)    NOT NULL,
    -- num_profesor: número asignado exclusivamente a usuarios con rol 'profesor'.
    -- Se genera automáticamente por trigger al crear o actualizar el usuario.
    -- Para cualquier otro rol el valor es NULL.
    num_profesor        INTEGER         UNIQUE,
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

-- =============================================================================
-- 5. MÓDULO DE INVENTARIO (BIENES)
-- =============================================================================

CREATE TABLE folios_siia (
    id                  SERIAL          PRIMARY KEY,
    folio               TEXT            UNIQUE NOT NULL,
    activo              BOOLEAN         DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ     DEFAULT NOW()
);

CREATE TABLE bienes (
    id                      SERIAL          PRIMARY KEY,
    num_inventario          VARCHAR(30)     UNIQUE NOT NULL,
    serie_codigo            VARCHAR(2)      NOT NULL,
    familia_codigo          VARCHAR(2)      NOT NULL,
    articulo_codigo         VARCHAR(4)      NOT NULL,
    num_inventario_interno  VARCHAR(10)     NOT NULL,
    articulo_id             INTEGER         NOT NULL REFERENCES catalogo_articulos(id),
    descripcion             VARCHAR(255)    NOT NULL,
    marca_id                INTEGER         REFERENCES marcas(id),
    modelo_id               INTEGER         REFERENCES modelos(id),
    num_serie               VARCHAR(100),
    costo                   NUMERIC(12,2),  -- se pre-llena desde catalogo_articulos.precio
    num_factura             VARCHAR(60),    -- se pre-llena desde catalogo_articulos.num_factura
    tipo_bien_id            INTEGER         REFERENCES tipos_bien(id),
    estado                  VARCHAR(20)     CHECK (estado IN ('usable','sin_usar','obsoleto','necesita_cambio')),
    estado_fisico_oficial   CHAR(1)         CHECK (estado_fisico_oficial IN ('B','R','M')),
    espacio_id              INTEGER         REFERENCES espacios(id),
    edificio_id             INTEGER         NOT NULL REFERENCES edificios(id),
    responsable_id          INTEGER         REFERENCES usuarios(id),
    imagen_ruta             VARCHAR(500),
    nfc_uid                 VARCHAR(100)    UNIQUE,
    qr_codigo               VARCHAR(200)    UNIQUE,
    folio_siia_id           INTEGER         REFERENCES folios_siia(id),
    -- num_resguardo generado automáticamente por trigger.
    -- Formato: {adscripciones.clave}-{usuarios.num_profesor}
    -- Ej: 73113000-11
    -- La primera parte viene de edificios.adscripcion_id → adscripciones.clave.
    -- La segunda parte es el num_profesor del usuario responsable del bien
    -- (campo exclusivo de usuarios con rol = 'profesor').
    num_resguardo           VARCHAR(30)     UNIQUE,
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
    solicitante_id          INTEGER         NOT NULL REFERENCES usuarios(id),
    receptor_id             INTEGER         REFERENCES usuarios(id),
    autorizado_por_id       INTEGER         REFERENCES usuarios(id),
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
    estado                  VARCHAR(20)     CHECK (estado IN ('pendiente','aprobado','rechazado','activo','devuelto','vencido')),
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
    tipo                VARCHAR(50)     NOT NULL CHECK (tipo IN ('nuevo_prestamo','prestamo_devuelto','prestamo_vencido','prestamo_entre_profesores')),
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
    tipo_documento      VARCHAR(50)     NOT NULL CHECK (tipo_documento IN ('finalizacion_prestamo','reporte_inventario','reporte_prestamos','resguardo','otro')),
    prestamo_id         INTEGER         REFERENCES prestamos(id),
    titulo              VARCHAR(200)    NOT NULL,
    archivo_ruta        VARCHAR(500)    NOT NULL,
    tamanio_bytes       INTEGER,
    generado_por        INTEGER         NOT NULL REFERENCES usuarios(id),
    firmado             BOOLEAN         DEFAULT FALSE,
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

CREATE INDEX idx_bienes_edificio_id        ON bienes(edificio_id);
CREATE INDEX idx_bienes_espacio_id         ON bienes(espacio_id);
CREATE INDEX idx_bienes_responsable_id     ON bienes(responsable_id);
CREATE INDEX idx_bienes_articulo_id        ON bienes(articulo_id);
CREATE INDEX idx_bienes_num_resguardo      ON bienes(num_resguardo);
CREATE INDEX idx_usuarios_rol_id           ON usuarios(rol_id);
CREATE INDEX idx_usuarios_num_profesor     ON usuarios(num_profesor);
CREATE INDEX idx_prestamos_solicitante_id  ON prestamos(solicitante_id);
CREATE INDEX idx_prestamos_estado          ON prestamos(estado);
CREATE INDEX idx_notificaciones_destinatario ON notificaciones(destinatario_id);
CREATE INDEX idx_notificaciones_leida      ON notificaciones(leida);
CREATE INDEX idx_responsables_espacio_usuario ON responsables_espacio(usuario_id);
CREATE INDEX idx_responsables_espacio_espacio ON responsables_espacio(espacio_id);
CREATE INDEX idx_adscripciones_clave       ON adscripciones(clave);

-- =============================================================================
-- 13. TRIGGERS
-- =============================================================================

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_asignar_num_profesor
-- Asigna automáticamente un num_profesor correlativo a usuarios con rol 'profesor'.
-- Para cualquier otro rol establece num_profesor = NULL.
-- Se ejecuta BEFORE INSERT OR UPDATE en la tabla usuarios.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_asignar_num_profesor()
RETURNS TRIGGER AS $$
DECLARE
    v_rol_nombre VARCHAR(50);
    v_siguiente  INTEGER;
BEGIN
    -- Obtener el nombre del rol asignado
    SELECT nombre INTO v_rol_nombre
    FROM roles
    WHERE id = NEW.rol_id;

    IF v_rol_nombre = 'profesor' THEN
        -- Solo asignar si aún no tiene num_profesor
        IF NEW.num_profesor IS NULL THEN
            SELECT COALESCE(MAX(num_profesor), 0) + 1
            INTO v_siguiente
            FROM usuarios
            WHERE num_profesor IS NOT NULL;

            NEW.num_profesor := v_siguiente;
        END IF;
    ELSE
        -- Cualquier otro rol no lleva num_profesor
        NEW.num_profesor := NULL;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_asignar_num_profesor
    BEFORE INSERT OR UPDATE ON usuarios
    FOR EACH ROW
    EXECUTE FUNCTION fn_asignar_num_profesor();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_generar_num_resguardo
-- Genera automáticamente el num_resguardo al insertar un bien.
-- Formato: {adscripciones.clave}-{usuarios.num_profesor}
-- Ej: 73113000-11
--   - Primera parte: clave de adscripción del edificio del bien
--     (edificios.adscripcion_id → adscripciones.clave)
--   - Segunda parte: num_profesor del usuario responsable del bien
--     (bienes.responsable_id → usuarios.num_profesor)
-- Requisito: el responsable_id debe apuntar a un usuario con rol 'profesor'
-- (num_profesor NOT NULL).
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

    -- Paso 1: obtener clave de adscripción del edificio
    SELECT a.clave INTO v_clave_adscripcion
    FROM edificios e
    JOIN adscripciones a ON a.id = e.adscripcion_id
    WHERE e.id = NEW.edificio_id;

    IF v_clave_adscripcion IS NULL THEN
        RAISE EXCEPTION 'No se puede generar num_resguardo: el edificio % no tiene adscripcion_id configurado.', NEW.edificio_id;
    END IF;

    -- Paso 2: obtener num_profesor del responsable del bien
    SELECT u.num_profesor INTO v_num_profesor
    FROM usuarios u
    WHERE u.id = NEW.responsable_id;

    IF v_num_profesor IS NULL THEN
        RAISE EXCEPTION 'No se puede generar num_resguardo: el usuario responsable (id=%) no tiene num_profesor asignado. Solo usuarios con rol profesor pueden ser responsables de bienes con resguardo.', NEW.responsable_id;
    END IF;

    -- Paso 3: componer el num_resguardo
    NEW.num_resguardo := v_clave_adscripcion || '-' || v_num_profesor::TEXT;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_generar_num_resguardo
    BEFORE INSERT ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_generar_num_resguardo();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_prefill_costo_factura
-- Pre-llena costo y num_factura desde catalogo_articulos al insertar un bien.
-- Pueden sobreescribirse individualmente si el bien tiene un valor distinto.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_prefill_costo_factura()
RETURNS TRIGGER AS $$
DECLARE
    v_precio        NUMERIC(12,2);
    v_num_factura   VARCHAR(60);
BEGIN
    SELECT precio, num_factura
    INTO v_precio, v_num_factura
    FROM catalogo_articulos
    WHERE id = NEW.articulo_id;

    IF NEW.costo IS NULL THEN
        NEW.costo := v_precio;
    END IF;

    IF NEW.num_factura IS NULL THEN
        NEW.num_factura := v_num_factura;
    END IF;

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_prefill_costo_factura
    BEFORE INSERT ON bienes
    FOR EACH ROW
    EXECUTE FUNCTION fn_prefill_costo_factura();

-- -----------------------------------------------------------------------------
-- TRIGGER: trg_notificar_prestamo_profesor
-- Al insertar un préstamo con tipo_prestamo = 'entre_profesores', genera
-- automáticamente una notificación para cada usuario con rol 'administrador'
-- y cada usuario con rol 'secretaria'.
-- -----------------------------------------------------------------------------

CREATE OR REPLACE FUNCTION fn_notificar_prestamo_profesor()
RETURNS TRIGGER AS $$
DECLARE
    v_destinatario RECORD;
    v_titulo       VARCHAR(200);
    v_mensaje      TEXT;
BEGIN
    IF NEW.tipo_prestamo = 'entre_profesores' THEN
        v_titulo  := 'Nuevo préstamo entre profesores: ' || NEW.folio;
        v_mensaje := 'El profesor (id=' || NEW.solicitante_id || ') ha iniciado el préstamo ' || NEW.folio || '. Requiere revisión.';

        FOR v_destinatario IN
            SELECT u.id
            FROM usuarios u
            JOIN roles r ON r.id = u.rol_id
            WHERE r.nombre IN ('administrador', 'secretaria')
              AND u.activo = TRUE
        LOOP
            INSERT INTO notificaciones (
                prestamo_id, destinatario_id, tipo,
                titulo, mensaje, canal
            ) VALUES (
                NEW.id, v_destinatario.id, 'prestamo_entre_profesores',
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

-- =============================================================================
-- 14. DATOS INICIALES
-- =============================================================================

-- Roles del sistema
INSERT INTO roles (nombre, descripcion) VALUES
    ('administrador', 'Acceso total al sistema'),
    ('director',      'Acceso de lectura y reportes'),
    ('secretaria',    'Gestión de inventario y préstamos'),
    ('profesor',      'Acceso a sus espacios y préstamos entre profesores');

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
-- FIN DEL SCRIPT
-- =============================================================================
