-- =============================================================================
-- SEED DE DATOS PARA TESTING — Módulo 5: Gestión de Bienes
-- Basado en: Clasificador_de_Articulos.md, Catalago_Adscripciones2025.md
--            y Resguardo Real: 11 GEOVANNI 2025.md
-- =============================================================================

-- INSTRUCCIONES:
-- 1. Ejecuta este script COMPLETO en tu gestor de PostgreSQL (pgAdmin / psql).
-- 2. Luego usa el JSON del final en Postman para probar POST /api/bienes.
-- =============================================================================


-- =============================================================================
-- 1. TIPOS DE BIEN
-- =============================================================================
INSERT INTO tipos_bien (nombre, descripcion) VALUES
  ('electronico', 'Bien electrónico: equipo de cómputo, periféricos, etc.'),
  ('fisico',      'Bien físico: mobiliario, herramientas, etc.')
ON CONFLICT (nombre) DO NOTHING;


-- =============================================================================
-- 2. CATÁLOGO — SERIES (2 dígitos)
--    Solo insertamos las series necesarias para el resguardo del Mtro. Geovanni:
--      05 = Muebles de Oficina en General
--      06 = Equipo de Oficina en General
-- =============================================================================
INSERT INTO catalogo_series (codigo, nombre, descripcion) VALUES
  ('05', 'MUEBLES DE OFICINA EN GENERAL', 'Mobiliario de uso general en oficinas'),
  ('06', 'EQUIPO DE OFICINA EN GENERAL',  'Equipos de cómputo, comunicación y laboratorio')
ON CONFLICT (codigo) DO NOTHING;


-- =============================================================================
-- 3. CATÁLOGO — FAMILIAS (2 dígitos, dentro de su serie)
--    05-05: Muebles de Oficina en General
--    06-07: Equipo de Comunicación
--    06-11: Equipo de Cómputo
-- =============================================================================
INSERT INTO catalogo_familias (serie_id, codigo, nombre) VALUES
  ((SELECT id FROM catalogo_series WHERE codigo = '05'), '05', 'MUEBLES DE OFICINA EN GENERAL'),
  ((SELECT id FROM catalogo_series WHERE codigo = '06'), '07', 'EQUIPO DE COMUNICACIÓN'),
  ((SELECT id FROM catalogo_series WHERE codigo = '06'), '11', 'EQUIPO DE CÓMPUTO')
ON CONFLICT DO NOTHING;


-- =============================================================================
-- 4. CATÁLOGO — ARTÍCULOS (4 dígitos, dentro de su familia)
--    Extraídos directamente del Clasificador_de_Articulos.md:
--
--  Resguardo Geovanni usa:
--    050500020... → familia 05 art. 0002 = ARCHIVEROS
--    050500220... → familia 05 art. 0022 = SILLAS
--    060700340... → familia 07 art. 0034 = TELEFONOS
--    061100190... → familia 11 art. 0019 = MONITORES
--    061100310... → familia 11 art. 0031 = COMPUTADORA PORTATIL (LAP-TOP)
-- =============================================================================
INSERT INTO catalogo_articulos (familia_id, codigo, nombre, tipo_bien_id) VALUES
  (
    (SELECT id FROM catalogo_familias WHERE codigo = '05' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '05')),
    '0002', 'ARCHIVEROS',
    (SELECT id FROM tipos_bien WHERE nombre = 'fisico')
  ),
  (
    (SELECT id FROM catalogo_familias WHERE codigo = '05' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '05')),
    '0022', 'SILLAS',
    (SELECT id FROM tipos_bien WHERE nombre = 'fisico')
  ),
  (
    (SELECT id FROM catalogo_familias WHERE codigo = '07' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')),
    '0034', 'TELEFONOS',
    (SELECT id FROM tipos_bien WHERE nombre = 'electronico')
  ),
  (
    (SELECT id FROM catalogo_familias WHERE codigo = '11' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')),
    '0019', 'MONITORES',
    (SELECT id FROM tipos_bien WHERE nombre = 'electronico')
  ),
  (
    (SELECT id FROM catalogo_familias WHERE codigo = '11' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')),
    '0031', 'COMPUTADORA PORTATIL (LAP-TOP - NOTEBOOK)',
    (SELECT id FROM tipos_bien WHERE nombre = 'electronico')
  )
ON CONFLICT DO NOTHING;


-- =============================================================================
-- 5. MARCAS (reales sacadas del resguardo)
-- =============================================================================
INSERT INTO marcas (nombre) VALUES
  ('MITEL'),
  ('DELL'),
  ('APPLE'),
  ('TEC-ESP/NAY'),
  ('SIN MARCA')
ON CONFLICT (nombre) DO NOTHING;


-- =============================================================================
-- 6. MODELOS (vinculados a sus marcas)
-- =============================================================================
INSERT INTO modelos (marca_id, nombre) VALUES
  ((SELECT id FROM marcas WHERE nombre = 'MITEL'),      '5215'),
  ((SELECT id FROM marcas WHERE nombre = 'DELL'),       'VOSTRO 5301'),
  ((SELECT id FROM marcas WHERE nombre = 'APPLE'),      'A1278'),
  ((SELECT id FROM marcas WHERE nombre = 'TEC-ESP/NAY'),'N/A'),
  ((SELECT id FROM marcas WHERE nombre = 'SIN MARCA'),  'N/A')
ON CONFLICT DO NOTHING;


-- =============================================================================
-- 7. ADSCRIPCIONES (catálogo oficial UT Costa completo)
-- =============================================================================
INSERT INTO adscripciones (clave, descripcion, adscripcion_padre_id, nivel, es_hoja) VALUES
  ('73000000', 'UNIVERSIDAD TECNOLÓGICA DE LA COSTA',                             NULL, 1, FALSE),
  ('73100000', 'RECTORÍA',                                                        (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73100100', 'ABOGADO GENERAL',                                                 (SELECT id FROM adscripciones WHERE clave = '73100000'), 3, TRUE),
  ('73100200', 'ÓRGANO INTERNO DE CONTROL',                                       (SELECT id FROM adscripciones WHERE clave = '73100000'), 3, TRUE),
  ('73100300', 'DEPARTAMENTO DE PLANEACIÓN, EVALUACIÓN Y GESTIÓN DE LA CALIDAD', (SELECT id FROM adscripciones WHERE clave = '73100000'), 3, TRUE),
  ('73110000', 'DIRECCIÓN ACADÉMICA Y DE CALIDAD EDUCATIVA',                     (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73111000', 'DIRECCIÓN CIENCIAS AGROPECUARIAS',                               (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73111100', 'CARRERA ACUICULTURA',                                             (SELECT id FROM adscripciones WHERE clave = '73111000'), 3, TRUE),
  ('73111200', 'CARRERA PRODUCCIÓN AGROBIOTECNOLÓGICA',                          (SELECT id FROM adscripciones WHERE clave = '73111000'), 3, TRUE),
  ('73111300', 'CARRERA TECNOLOGÍA DE ALIMENTOS',                                (SELECT id FROM adscripciones WHERE clave = '73111000'), 3, TRUE),
  ('73112000', 'DIRECCIÓN NEGOCIOS',                                             (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73112100', 'CARRERA CONTADURÍA',                                             (SELECT id FROM adscripciones WHERE clave = '73112000'), 3, TRUE),
  ('73112200', 'CARRERA GASTRONOMÍA',                                            (SELECT id FROM adscripciones WHERE clave = '73112000'), 3, TRUE),
  ('73112300', 'CARRERA GESTIÓN DEL CAPITAL HUMANO',                             (SELECT id FROM adscripciones WHERE clave = '73112000'), 3, TRUE),
  ('73112400', 'CARRERA MERCADOTECNIA',                                          (SELECT id FROM adscripciones WHERE clave = '73112000'), 3, TRUE),
  ('73112500', 'CARRERA TURISMO',                                                (SELECT id FROM adscripciones WHERE clave = '73112000'), 3, TRUE),
  ('73113000', 'DIRECCIÓN TECNOLOGÍAS DE LA INFORMACIÓN',                        (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73113100', 'CARRERA DESARROLLO DE SOFTWARE MULTIPLATAFORMA',                 (SELECT id FROM adscripciones WHERE clave = '73113000'), 3, TRUE),
  ('73114000', 'DEPARTAMENTO DE SERVICIOS ESCOLARES',                            (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE),
  ('73114100', 'BIBLIOTECA',                                                     (SELECT id FROM adscripciones WHERE clave = '73114000'), 3, TRUE),
  ('73115000', 'SALA DE LECTURA',                                                (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE),
  ('73116000', 'PSICÓLOGO',                                                      (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE),
  ('73117000', 'COORDINACIÓN DEPORTIVA',                                         (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE),
  ('73120000', 'DIRECCIÓN ADMINISTRACIÓN Y FINANZAS',                            (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73121000', 'SUBDIRECCIÓN ADMINISTRACIÓN Y FINANZAS',                         (SELECT id FROM adscripciones WHERE clave = '73120000'), 3, FALSE),
  ('73121100', 'DEPARTAMENTO DE ADQUISICIONES Y CONTROL PATRIMONIAL',            (SELECT id FROM adscripciones WHERE clave = '73121000'), 4, TRUE),
  ('73121200', 'DEPARTAMENTO DE CONTABILIDAD Y CONTROL PRESUPUESTAL',            (SELECT id FROM adscripciones WHERE clave = '73121000'), 4, TRUE),
  ('73121300', 'DEPARTAMENTO DE INFRAESTRUCTURA',                                (SELECT id FROM adscripciones WHERE clave = '73121000'), 4, TRUE),
  ('73121400', 'DEPARTAMENTO DE SERVICIOS ADMINISTRATIVOS',                      (SELECT id FROM adscripciones WHERE clave = '73121000'), 4, TRUE),
  ('73130000', 'DIRECCIÓN DE ARCHIVO',                                           (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE),
  ('73140000', 'DIRECCIÓN DE VINCULACIÓN',                                       (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, FALSE),
  ('73140100', 'DEPARTAMENTO DE EXTENSIÓN, DIFUSIÓN Y DIVULGACIÓN UNIVERSITARIA',(SELECT id FROM adscripciones WHERE clave = '73140000'), 3, TRUE),
  ('73140200', 'DEPARTAMENTO DE PRACTICAS Y ESTADÍAS',                           (SELECT id FROM adscripciones WHERE clave = '73140000'), 3, TRUE),
  ('73140300', 'COORDINACIÓN DE SERVICIOS TECNOLÓGICOS Y EDUCACIÓN CONTINUA',   (SELECT id FROM adscripciones WHERE clave = '73140000'), 3, TRUE),
  ('73140400', 'OFICINA DE BECAS',                                               (SELECT id FROM adscripciones WHERE clave = '73140000'), 3, TRUE),
  ('73140500', 'ENFERMERÍA',                                                     (SELECT id FROM adscripciones WHERE clave = '73140000'), 3, TRUE),
  ('73180000', 'BODEGA',                                                         (SELECT id FROM adscripciones WHERE clave = '73000000'), 2, TRUE)
ON CONFLICT (clave) DO NOTHING;


-- =============================================================================
-- 8. EDIFICIO — Edificio III (DTI), vinculado a adscripción 73113000
-- =============================================================================
INSERT INTO edificios (nombre, clave, adscripcion_id, num_adscripcion) VALUES
  (
    'Edificio III — Dirección Tecnologías de la Información',
    'ED-III',
    (SELECT id FROM adscripciones WHERE clave = '73113000'),
    '73113000'
  )
ON CONFLICT (clave) DO NOTHING;


-- =============================================================================
-- 9. ESPACIO — Cubículo del Mtro. Geovanni
-- =============================================================================
INSERT INTO espacios (edificio_id, nombre, clave, tipo) VALUES
  (
    (SELECT id FROM edificios WHERE clave = 'ED-III'),
    'Cubículo Mtro. Geovanni',
    'CUB-GEO',
    'cubiculo'
  )
ON CONFLICT DO NOTHING;


-- =============================================================================
-- 10. ROLES y USUARIO responsable (Mtro. Geovanni — rol profesor)
--     El trigger asignará num_profesor = 11 si es el primer/onceavo profesor.
-- =============================================================================
INSERT INTO roles (nombre, descripcion) VALUES
  ('administrador', 'Acceso total al sistema'),
  ('director',      'Acceso de lectura y reportes'),
  ('secretaria',    'Gestión de inventario y préstamos'),
  ('profesor',      'Acceso a sus espacios y préstamos entre profesores')
ON CONFLICT (nombre) DO NOTHING;

INSERT INTO usuarios (rol_id, nombre, apellidos, email, password_hash, puesto) VALUES
  (
    (SELECT id FROM roles WHERE nombre = 'profesor'),
    'César Geovanni',
    'Machuca Pereida',
    'geovanni.machuca@utdelacosta.edu.mx',
    '$2y$10$examplehashedpassword',   -- Cambiar con password real en producción
    'PROFESOR DE ASIGNATURA'
  )
ON CONFLICT (email) DO NOTHING;


-- =============================================================================
-- 11. ASIGNAR Mtro. Geovanni como responsable de su cubículo
-- =============================================================================
INSERT INTO responsables_espacio (usuario_id, espacio_id, rol_en_espacio, fecha_inicio)
VALUES (
  (SELECT id FROM usuarios WHERE email = 'geovanni.machuca@utdelacosta.edu.mx'),
  (SELECT id FROM espacios WHERE clave = 'CUB-GEO'),
  'principal',
  '2025-01-01'
)
ON CONFLICT DO NOTHING;


-- =============================================================================
-- 12. FOLIO SIIA del resguardo del Mtro. Geovanni
-- =============================================================================
INSERT INTO folios_siia (folio) VALUES ('00000084')
ON CONFLICT (folio) DO NOTHING;


-- =============================================================================
-- VERIFICACIÓN FINAL — Ejecuta estas consultas para confirmar los IDs
-- =============================================================================
SELECT 'articulo_id MONITOR' as campo, id FROM catalogo_articulos WHERE codigo = '0019';
SELECT 'marca_id APPLE'      as campo, id FROM marcas WHERE nombre = 'APPLE';
SELECT 'modelo_id A1278'     as campo, id FROM modelos WHERE nombre = 'A1278';
SELECT 'edificio_id ED-III'  as campo, id FROM edificios WHERE clave = 'ED-III';
SELECT 'espacio_id CUB-GEO'  as campo, id FROM espacios WHERE clave = 'CUB-GEO';
SELECT 'usuario Geovanni'    as campo, id, num_profesor FROM usuarios WHERE email = 'geovanni.machuca@utdelacosta.edu.mx';
SELECT 'folio_siia_id'       as campo, id FROM folios_siia WHERE folio = '00000084';
