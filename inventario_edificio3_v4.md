# Sistema Web de Gestión de Inventario — Edificio III
**Universidad Tecnológica de la Costa**  
Script SQL v4.0 — Modelo dual de resguardo (edificio / carrera)  
Base de datos: PostgreSQL

---

## Extensiones

```sql
CREATE EXTENSION IF NOT EXISTS "pgcrypto";
```

---

## 1. Tablas de Catálogos y Configuración

### `roles`
```sql
CREATE TABLE roles (
    id      SERIAL PRIMARY KEY,
    nombre  VARCHAR(50) UNIQUE NOT NULL,  -- administrador | director | secretaria | profesor
    activo  BOOLEAN DEFAULT TRUE
);
```

### `adscripciones`
Adscripciones jerárquicas (8 dígitos, 4 niveles).

```sql
CREATE TABLE adscripciones (
    id                  SERIAL PRIMARY KEY,
    clave               VARCHAR(8)   UNIQUE NOT NULL,  -- ej: 73113100
    descripcion         VARCHAR(200) NOT NULL,
    padre_id            INTEGER REFERENCES adscripciones(id),
    nivel               SMALLINT     NOT NULL CHECK (nivel BETWEEN 1 AND 4),
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

### `series`
Series del catálogo de bienes (primeros 2 dígitos del num_inventario).

```sql
CREATE TABLE series (
    id                  SERIAL PRIMARY KEY,
    codigo              VARCHAR(2)   UNIQUE NOT NULL,
    descripcion         VARCHAR(150) NOT NULL,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

### `familias`
Familias del catálogo (dígitos 3-4).

```sql
CREATE TABLE familias (
    id                  SERIAL PRIMARY KEY,
    serie_id            INTEGER      NOT NULL REFERENCES series(id),
    codigo              VARCHAR(2)   NOT NULL,
    descripcion         VARCHAR(150) NOT NULL,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW(),
    UNIQUE (serie_id, codigo)
);
```

### `catalogo_articulos`
Catálogo de artículos (dígitos 5-8).

```sql
CREATE TABLE catalogo_articulos (
    id                  SERIAL PRIMARY KEY,
    familia_id          INTEGER      NOT NULL REFERENCES familias(id),
    codigo              VARCHAR(4)   NOT NULL,
    descripcion         VARCHAR(255) NOT NULL,
    precio              NUMERIC(12,2),
    num_factura         VARCHAR(60),
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW(),
    UNIQUE (familia_id, codigo)
);
```

### `marcas`
```sql
CREATE TABLE marcas (
    id                  SERIAL PRIMARY KEY,
    nombre              VARCHAR(100) UNIQUE NOT NULL,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

### `modelos`
```sql
CREATE TABLE modelos (
    id                  SERIAL PRIMARY KEY,
    marca_id            INTEGER      NOT NULL REFERENCES marcas(id),
    nombre              VARCHAR(150) NOT NULL,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW(),
    UNIQUE (marca_id, nombre)
);
```

### `tipos_bien`
```sql
CREATE TABLE tipos_bien (
    id                  SERIAL PRIMARY KEY,
    nombre              VARCHAR(50)  UNIQUE NOT NULL,  -- electronico | fisico
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 2. Estructura Física

### `edificios`
```sql
CREATE TABLE edificios (
    id                  SERIAL PRIMARY KEY,
    nombre              VARCHAR(100) NOT NULL,
    clave               VARCHAR(20),
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

### `espacios`
Aulas, laboratorios, cubículos, etc.

```sql
CREATE TABLE espacios (
    id                  SERIAL PRIMARY KEY,
    edificio_id         INTEGER      NOT NULL REFERENCES edificios(id),
    nombre              VARCHAR(100) NOT NULL,
    tipo                VARCHAR(20)  NOT NULL CHECK (tipo IN ('aula','laboratorio','cubiculo','otro')),
    capacidad           SMALLINT,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 3. Usuarios y Autenticación

> `num_profesor` eliminado en v4.0 → ver `profesor_identificadores`

```sql
CREATE TABLE usuarios (
    id                  SERIAL PRIMARY KEY,
    rol_id              INTEGER      NOT NULL REFERENCES roles(id),
    nombre              VARCHAR(100) NOT NULL,
    apellidos           VARCHAR(100) NOT NULL,
    email               VARCHAR(150) UNIQUE NOT NULL,
    password_hash       VARCHAR(255) NOT NULL,   -- bcrypt
    puesto              VARCHAR(100),             -- Docente | Director | Asistente, etc.
    telefono            VARCHAR(20),
    activo              BOOLEAN      DEFAULT TRUE,
    creado_en           TIMESTAMPTZ  DEFAULT NOW(),
    actualizado_en      TIMESTAMPTZ  DEFAULT NOW(),
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 4. Modelo Dual de Resguardo *(nuevo v4.0)*

### `folios_siia`
Ampliada en v4.0: vinculada a profesor y contexto.

```sql
CREATE TABLE folios_siia (
    id                  SERIAL PRIMARY KEY,
    folio               TEXT         UNIQUE NOT NULL,  -- ej: '00000094'
    usuario_id          INTEGER      NOT NULL REFERENCES usuarios(id),
    contexto            VARCHAR(10)  NOT NULL CHECK (contexto IN ('edificio','carrera')),
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW(),
    UNIQUE (usuario_id, contexto)   -- un folio SIIA por contexto por profesor
);
```

### `profesor_identificadores`
Núcleo del modelo dual: hasta 2 filas por profesor (edificio + carrera).

```sql
CREATE TABLE profesor_identificadores (
    id                  SERIAL PRIMARY KEY,
    usuario_id          INTEGER      NOT NULL REFERENCES usuarios(id),
    contexto            VARCHAR(10)  NOT NULL CHECK (contexto IN ('edificio','carrera')),
    num_profesor        INTEGER      NOT NULL,    -- asignado manualmente por la universidad
    adscripcion_id      INTEGER      NOT NULL REFERENCES adscripciones(id),
    folio_siia_id       INTEGER      NOT NULL REFERENCES folios_siia(id),
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW(),
    UNIQUE (usuario_id, contexto)   -- máximo un identificador por contexto por profesor
);
```

---

## 5. Responsables de Espacios

```sql
CREATE TABLE responsables_espacio (
    id                  SERIAL PRIMARY KEY,
    espacio_id          INTEGER      NOT NULL REFERENCES espacios(id),
    usuario_id          INTEGER      NOT NULL REFERENCES usuarios(id),
    fecha_inicio        DATE         NOT NULL DEFAULT CURRENT_DATE,
    fecha_fin           DATE,
    activo              BOOLEAN      DEFAULT TRUE,
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 6. Bienes *(modificada v4.0)*

```sql
CREATE TABLE bienes (
    id                      SERIAL PRIMARY KEY,

    -- Número de inventario (15 dígitos)
    num_inventario          VARCHAR(30)  UNIQUE NOT NULL,  -- ej: 061100190970677
    serie_codigo            VARCHAR(2)   NOT NULL,          -- primeros 2 dígitos
    familia_codigo          VARCHAR(2)   NOT NULL,          -- dígitos 3-4
    articulo_codigo         VARCHAR(4)   NOT NULL,          -- dígitos 5-8
    num_inventario_interno  VARCHAR(10)  NOT NULL,          -- últimos 7 dígitos

    -- Catálogo
    articulo_id             INTEGER      NOT NULL REFERENCES catalogo_articulos(id),
    descripcion             VARCHAR(255) NOT NULL,
    marca_id                INTEGER      REFERENCES marcas(id),
    modelo_id               INTEGER      REFERENCES modelos(id),
    num_serie               VARCHAR(100),                   -- 'S/N' si no aplica

    -- Valores económicos (pre-llenados del catálogo)
    costo                   NUMERIC(12,2),
    num_factura             VARCHAR(60),

    -- Clasificación
    tipo_bien_id            INTEGER      REFERENCES tipos_bien(id),
    estado                  VARCHAR(20)  NOT NULL DEFAULT 'sin_usar'
                                CHECK (estado IN ('usable','sin_usar','obsoleto','necesita_cambio')),
    estado_fisico_oficial   CHAR(1)      NOT NULL DEFAULT 'B'
                                CHECK (estado_fisico_oficial IN ('B','R','M')),

    -- Ubicación
    espacio_id              INTEGER      REFERENCES espacios(id),
    edificio_id             INTEGER      NOT NULL REFERENCES edificios(id),

    -- Resguardo (modelo dual v4.0)
    responsable_id          INTEGER      REFERENCES usuarios(id),
    contexto_resguardo      VARCHAR(10)  NOT NULL
                                CHECK (contexto_resguardo IN ('edificio','carrera')),
    num_resguardo           VARCHAR(30)  UNIQUE,   -- AUTO-GENERADO por trigger

    -- Identificación física
    imagen_ruta             VARCHAR(500),
    nfc_uid                 VARCHAR(100) UNIQUE,
    qr_codigo               VARCHAR(200) UNIQUE,

    -- Control
    activo                  BOOLEAN      DEFAULT TRUE,
    dado_de_baja            BOOLEAN      DEFAULT FALSE,
    registrado_por          INTEGER      REFERENCES usuarios(id),
    creado_en               TIMESTAMPTZ  DEFAULT NOW(),
    actualizado_en          TIMESTAMPTZ  DEFAULT NOW(),
    fecha_hora_registro     TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 7. Trigger: Generación Automática de `num_resguardo` *(v4.0)*

Formato resultante: `{clave_adscripcion}-{num_profesor con 2 dígitos mínimo}`

```sql
CREATE OR REPLACE FUNCTION fn_generar_num_resguardo()
RETURNS TRIGGER AS $$
DECLARE
    v_adscripcion_clave VARCHAR(8);
    v_num_profesor      INTEGER;
    v_identificador_id  INTEGER;
BEGIN
    -- Solo generar si hay responsable y contexto definidos
    IF NEW.responsable_id IS NULL OR NEW.contexto_resguardo IS NULL THEN
        RETURN NEW;
    END IF;

    -- Buscar el identificador del profesor para el contexto indicado
    SELECT pi.id, a.clave, pi.num_profesor
    INTO v_identificador_id, v_adscripcion_clave, v_num_profesor
    FROM profesor_identificadores pi
    JOIN adscripciones a ON a.id = pi.adscripcion_id
    WHERE pi.usuario_id = NEW.responsable_id
      AND pi.contexto   = NEW.contexto_resguardo
      AND pi.activo     = TRUE;

    IF NOT FOUND THEN
        RAISE EXCEPTION
            'No existe identificador de profesor para usuario_id=% y contexto=%. '
            'Registre primero los datos en profesor_identificadores.',
            NEW.responsable_id, NEW.contexto_resguardo;
    END IF;

    -- Componer: {clave_adscripcion}-{num_profesor con 2 dígitos mínimo}
    NEW.num_resguardo := v_adscripcion_clave || '-' || LPAD(v_num_profesor::TEXT, 2, '0');

    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_generar_num_resguardo
BEFORE INSERT ON bienes
FOR EACH ROW
EXECUTE FUNCTION fn_generar_num_resguardo();
```

### Trigger `actualizado_en`

```sql
CREATE OR REPLACE FUNCTION fn_set_actualizado_en()
RETURNS TRIGGER AS $$
BEGIN
    NEW.actualizado_en := NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

CREATE TRIGGER trg_bienes_actualizado_en
BEFORE UPDATE ON bienes
FOR EACH ROW
EXECUTE FUNCTION fn_set_actualizado_en();
```

---

## 8. Préstamos entre Profesores

### `prestamos`
```sql
CREATE TABLE prestamos (
    id                  SERIAL PRIMARY KEY,
    solicitante_id      INTEGER      NOT NULL REFERENCES usuarios(id),
    receptor_id         INTEGER      NOT NULL REFERENCES usuarios(id),
    estado              VARCHAR(20)  NOT NULL DEFAULT 'pendiente'
                            CHECK (estado IN ('pendiente','aprobado','rechazado','devuelto')),
    motivo_rechazo      TEXT,
    fecha_solicitud     TIMESTAMPTZ  DEFAULT NOW(),
    fecha_aprobacion    TIMESTAMPTZ,
    fecha_devolucion    TIMESTAMPTZ,
    pdf_ruta            VARCHAR(500),   -- ruta/URL del PDF en Google Drive
    registrado_por      INTEGER      REFERENCES usuarios(id),
    fecha_hora_registro TIMESTAMPTZ  DEFAULT NOW()
);
```

### `prestamo_bienes`
```sql
CREATE TABLE prestamo_bienes (
    id          SERIAL PRIMARY KEY,
    prestamo_id INTEGER NOT NULL REFERENCES prestamos(id),
    bien_id     INTEGER NOT NULL REFERENCES bienes(id),
    UNIQUE (prestamo_id, bien_id)
);
```

---

## 9. Notificaciones

```sql
CREATE TABLE notificaciones (
    id                  SERIAL PRIMARY KEY,
    usuario_id          INTEGER      NOT NULL REFERENCES usuarios(id),
    tipo                VARCHAR(50)  NOT NULL,   -- prestamo_nuevo | prestamo_aprobado | devolucion, etc.
    titulo              VARCHAR(200) NOT NULL,
    mensaje             TEXT,
    leida               BOOLEAN      DEFAULT FALSE,
    referencia_id       INTEGER,                 -- id del préstamo u objeto relacionado
    creado_en           TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 10. Sesiones / Tokens JWT

Opcional, para blacklist de logout.

```sql
CREATE TABLE sesiones (
    id          SERIAL PRIMARY KEY,
    usuario_id  INTEGER      NOT NULL REFERENCES usuarios(id),
    token_hash  VARCHAR(255) NOT NULL,
    expira_en   TIMESTAMPTZ  NOT NULL,
    revocado    BOOLEAN      DEFAULT FALSE,
    creado_en   TIMESTAMPTZ  DEFAULT NOW()
);
```

---

## 11. Índices de Rendimiento

```sql
-- Bienes
CREATE INDEX idx_bienes_responsable      ON bienes(responsable_id);
CREATE INDEX idx_bienes_espacio          ON bienes(espacio_id);
CREATE INDEX idx_bienes_edificio         ON bienes(edificio_id);
CREATE INDEX idx_bienes_contexto         ON bienes(contexto_resguardo);
CREATE INDEX idx_bienes_estado           ON bienes(estado);
CREATE INDEX idx_bienes_activo           ON bienes(activo);
CREATE INDEX idx_bienes_nfc              ON bienes(nfc_uid) WHERE nfc_uid IS NOT NULL;

-- Profesor identificadores
CREATE INDEX idx_prof_ident_usuario      ON profesor_identificadores(usuario_id);
CREATE INDEX idx_prof_ident_contexto     ON profesor_identificadores(usuario_id, contexto);

-- Folios SIIA
CREATE INDEX idx_folios_usuario          ON folios_siia(usuario_id);

-- Responsables de espacio
CREATE INDEX idx_resp_espacio_activo     ON responsables_espacio(espacio_id, activo);
CREATE INDEX idx_resp_espacio_usuario    ON responsables_espacio(usuario_id, activo);

-- Préstamos
CREATE INDEX idx_prestamos_solicitante   ON prestamos(solicitante_id);
CREATE INDEX idx_prestamos_receptor      ON prestamos(receptor_id);
CREATE INDEX idx_prestamos_estado        ON prestamos(estado);

-- Notificaciones
CREATE INDEX idx_notif_usuario_leida     ON notificaciones(usuario_id, leida);
```

---

## 12. Datos Iniciales (Seed)

```sql
-- Roles
INSERT INTO roles (nombre) VALUES
    ('administrador'),
    ('director'),
    ('secretaria'),
    ('profesor');

-- Tipos de bien
INSERT INTO tipos_bien (nombre) VALUES
    ('electronico'),
    ('fisico');

-- Ejemplo de edificio
INSERT INTO edificios (nombre, clave) VALUES
    ('Edificio III', 'EDIF-III');

-- Adscripciones de ejemplo (Universidad Tecnológica de la Costa)
INSERT INTO adscripciones (clave, descripcion, nivel) VALUES
    ('73113100', 'Dirección de Carrera - Edificio', 1),
    ('73113000', 'Dirección de Carrera - Carrera',  1);
```

---

*Universidad Tecnológica de la Costa — DTI 2026*
