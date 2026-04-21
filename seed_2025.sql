-- 1. ACTUALIZAR ROLES CON MATRIZ DE PERMISOS JSONB (v7)
UPDATE roles SET permisos = '{
  "usuarios": {
    "crear": ["administrador", "director", "secretaria", "profesor"],
    "editar": ["administrador", "director", "secretaria", "profesor"],
    "ver": true
  }
}'::jsonb WHERE nombre = 'administrador';

UPDATE roles SET permisos = '{
  "usuarios": {
    "crear": ["profesor"],
    "editar": ["profesor"],
    "ver": true
  }
}'::jsonb WHERE nombre = 'secretaria';

-- 2. ADSCRIPCIONES (Ajuste del catálogo a 2025)
UPDATE adscripciones SET descripcion = 'DIRECCIÓN TECNOLOGÍAS DE LA INFORMACIÓN' WHERE clave = '73113000';

-- 3. EDIFICIOS Y ESPACIOS
INSERT INTO edificios (nombre, clave, adscripcion_id, activo) VALUES 
('Edificio III', 'ED-III', (SELECT id FROM adscripciones WHERE clave = '73113000'), TRUE);

INSERT INTO espacios (edificio_id, nombre, clave, tipo, activo) VALUES 
((SELECT id FROM edificios WHERE clave = 'ED-III'), 'CUBICULO MTRO GEOVANNI', 'CUB-GEO', 'cubiculo', TRUE);

-- 4. USUARIOS BASE (Fase Administrador)
-- El hash corresponde a la contraseña plana: 123
INSERT INTO usuarios (rol_id, nombre, apellidos, email, password_hash, puesto, telefono) VALUES 
((SELECT id FROM roles WHERE nombre = 'administrador'), 'Carlos', 'Admin', 'cadmin@utdelacosta.edu.mx', '$2y$10$w09vVIfXJ00aC5P2S7Z6ZOl0s.XwZ0rI1tS1.V6dYIfdF8E1yXq.S', 'Administrador de Sistemas', '3111234567'),
((SELECT id FROM roles WHERE nombre = 'director'), 'Laura', 'Directora', 'ldirectora@utdelacosta.edu.mx', '$2y$10$w09vVIfXJ00aC5P2S7Z6ZOl0s.XwZ0rI1tS1.V6dYIfdF8E1yXq.S', 'Directora de Carrera', '3117654321'),
((SELECT id FROM roles WHERE nombre = 'secretaria'), 'Patricia', 'Secretaria', 'pherrera@utdelacosta.edu.mx', '$2y$10$w09vVIfXJ00aC5P2S7Z6ZOl0s.XwZ0rI1tS1.V6dYIfdF8E1yXq.S', 'Asistente Administrativa', '3119876543'),
((SELECT id FROM roles WHERE nombre = 'profesor'), 'César Geovanni', 'Machuca Pereida', 'cgmachuca@utdelacosta.edu.mx', '$2y$10$w09vVIfXJ00aC5P2S7Z6ZOl0s.XwZ0rI1tS1.V6dYIfdF8E1yXq.S', 'PROFESOR DE ASIGNATURA', '3111234570');

-- 5. CATÁLOGO DE BIENES (Listado Oficial 2025 de Geovanni - Creado por el Admin)
INSERT INTO catalogo_series (codigo, nombre, descripcion) VALUES 
('05', 'MOBILIARIO', 'Mobiliario de oficina e institucional'),
('06', 'ELECTRONICA', 'Equipo de cómputo y electrónica');

INSERT INTO catalogo_familias (serie_id, codigo, nombre) VALUES 
((SELECT id FROM catalogo_series WHERE codigo = '05'), '05', 'ARCHIVEROS Y SILLAS'),
((SELECT id FROM catalogo_series WHERE codigo = '06'), '07', 'COMUNICACIONES'),
((SELECT id FROM catalogo_series WHERE codigo = '06'), '11', 'COMPUTACION');

INSERT INTO catalogo_articulos (familia_id, codigo, nombre, tipo_bien_id, precio) VALUES 
((SELECT id FROM catalogo_familias WHERE codigo = '05' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '05')), '0002', 'ARCHIVERO / ARMARIO TIPO EJECUTIVO', (SELECT id FROM tipos_bien WHERE nombre = 'fisico'), 7459.13),
((SELECT id FROM catalogo_familias WHERE codigo = '05' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '05')), '0022', 'SILLA DE VISITA / MOVIL JUNTAS', (SELECT id FROM tipos_bien WHERE nombre = 'fisico'), 1972.00),
((SELECT id FROM catalogo_familias WHERE codigo = '07' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')), '0034', 'TELEFONO IP MITEL', (SELECT id FROM tipos_bien WHERE nombre = 'electronico'), 25555.55),
((SELECT id FROM catalogo_familias WHERE codigo = '11' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')), '0019', 'MONITOR LED', (SELECT id FROM tipos_bien WHERE nombre = 'electronico'), 2866.37),
((SELECT id FROM catalogo_familias WHERE codigo = '11' AND serie_id = (SELECT id FROM catalogo_series WHERE codigo = '06')), '0031', 'COMPUTADORA PORTATIL', (SELECT id FROM tipos_bien WHERE nombre = 'electronico'), 18299.00);

-- FIN DEL TRABAJO DEL ADMIN. El resto se hace por API como Secretaria.
