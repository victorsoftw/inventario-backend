# Resguardo Individual de Bienes — Formato Oficial
> Universidad Tecnológica de la Costa · Sistema de Gestión de la Calidad  
> Documento generado por: Sistema Web de Gestión de Inventario (Edificio III)  
> Revisión: **02** · Fecha de emisión: 07/08/2025

---

## Contexto del Documento

Este es un **ejemplo real de un Resguardo Individual de Bienes** generado por el sistema. El resguardo individual es un documento oficial que:

1. Lista todos los bienes patrimoniales asignados a un profesor.
2. Establece legalmente la responsabilidad del profesor sobre esos bienes.
3. Requiere tres firmas físicas: responsable del departamento, usuario (profesor), y director.
4. Se entrega en original al departamento de inventario y copia para acuse del área.
5. Debe incluir sello de "recibido" del área de inventario.

**Tipo de documento:** PDF oficial con formato institucional → después se imprime y circula físicamente para firmas.

---

## Estructura del Documento

### Encabezado

| Campo | Valor del Ejemplo | Descripción |
|-------|-------------------|-------------|
| **Institución** | Universidad Tecnológica de la Costa | Nombre oficial de la institución |
| **Título** | RESGUARDO INDIVIDUAL DE BIENES | Nombre del documento |
| **Sistema** | Sistema de Gestión de la Calidad | Sistema institucional de referencia |
| **Fecha de emisión** | 07/08/2025 | Fecha de la última revisión del formato |
| **Revisión** | Rev. 02 | Número de revisión del formato |

---

### Sección 1: DATOS DEL RESGUARDANTE

Esta sección identifica al profesor responsable de los bienes y contiene los identificadores clave para generar el número de resguardo.

| Campo | Valor del Ejemplo | Fuente de Datos | Descripción |
|-------|-------------------|-----------------|-------------|
| **Nombre(s)** | M.G.T.I. CÉSAR GEOVANNI MACHUCA PEREIDA | `usuarios.nombre` + `usuarios.apellidos` | Nombre completo del profesor incluyendo grado académico |
| **Fecha de elaboración** | 29 · 10 · 25 | `NOW()` al momento de generar el PDF | Fecha de generación del resguardo (día · mes · año) |
| **Dirección** | DIRECCIÓN TECNOLOGÍAS DE LA INFORMACIÓN | `adscripciones` (nivel superior en jerarquía) | Dirección a la que pertenece el profesor |
| **Departamento o Área** | DIRECCIÓN TECNOLOGÍAS DE LA INFORMACIÓN | `adscripciones` (puede ser igual a Dirección) | Departamento específico del profesor |
| **Puesto** | PROFESOR DE ASIGNATURA | `usuarios.puesto` | Cargo del profesor en la universidad |
| **No. Adscripción** | **73113000** | `adscripciones.clave` según `contexto_resguardo` | Número de registro del área (8 dígitos). Este ejemplo es contexto **carrera** |
| **No. Resguardo** | **73113000-11** | Generado por trigger: `{adscripción}-{num_profesor}` | Número interno de resguardo. Formato: `{No. Adscripción}-{num_profesor con 2 dígitos}` |
| **Folio SIIA** | **00000084** | `folios_siia.folio` según `contexto_resguardo` | Folio del Sistema Integral de Inventarios del Gobierno del Estado |

#### Reglas de negocio de esta sección

- **No. Adscripción, No. Resguardo y Folio SIIA dependen del contexto:**
  - Si `bienes.contexto_resguardo = 'carrera'` → usa identificadores de carrera del profesor.
  - Si `bienes.contexto_resguardo = 'edificio'` → usa identificadores de edificio del profesor.
- El **No. Resguardo** se genera automáticamente mediante trigger al insertar el bien.
- El **Folio SIIA** es asignado manualmente por la universidad y registrado en la tabla `folios_siia`.

---

### Sección 2: RELACIÓN DE BIENES

Tabla que lista todos los bienes patrimoniales a resguardo del profesor. Solo se incluyen bienes donde:
- `bienes.responsable_id = profesor.id`
- `bienes.contexto_resguardo` coincide con el contexto del resguardo que se está generando
- `bienes.activo = TRUE` y `bienes.dado_de_baja = FALSE`

| No. inventario | Descripción | Modelo | No. Serie | Costo | Estado físico | Ubicación |
|----------------|-------------|--------|-----------|-------|---------------|-----------|
| 050500020962174 | ARCHIVERO (ARMARIO EJECUTIVO) 1 PUERTA Y 5 CAJONES | N/A | S/N | 7459.13 | B | ED. III CUB. MTRO GEOVANNI |
| 050500020969332 | ARCHIVERO PEDESTAL | TEC-ESP/NAY | CS-1131 | 3228.86 | B | ED. III CUB. MTRO GEOVANNI |
| 050500020969904 | ARMARIO ESTRUCTURAL INCLUYE CESTO PAPELERO | N/A | S/N | 3654.00 | B | ED. III CUB. MTRO GEOVANNI |
| 050500220969916 | SILLA DE VISITA | N/A | S/N | 1972.00 | B | ED. III CUB. MTRO GEOVANNI |
| 050500220969917 | SILLA DE VISITA | N/A | S/N | 1972.00 | B | ED. III CUB. MTRO GEOVANNI |
| 050500220969940 | SILLA MOVIL PARA SALA DE JUNTAS | N/A | S/N | 3862.80 | B | ED. III CUB. MTRO GEOVANNI |
| 060700340965833 | TELEFONO MITEL 5215 IP PHONE | 5215 | AABEB4325 | 25555.55 | R | ED. III CUB. MTRO GEOVANNI |
| 061100190970677 | MONITOR LED 21.5\" WIDESCREEN | V221 | 6CM5130TH7 | 2866.37 | R | ED. III CUB. MTRO GEOVANNI |
| 061100310968902 | COMPUTADORA PORTATIL | A1278 | SC02FHY5KDH2G | 18299.00 | R | ED. III CUB. MTRO GEOVANNI |
| 061100310971306 | Computadora Portátil 13\" DELL | VOSTRO 5301 | 3YCZD63 | 37031.88 | R | ED. III CUB. MTRO GEOVANNI |
| 061800100962785 | CESTO PARA BASURA DE MADERA | CES-1 | S/N | 201.00 | R | ED. III CUB. MTRO GEOVANNI |
| 061100160970962 | MINIPRINTER TERMICA | TM-T2011 | TC6Y183408 | 4565.76 | R | ED. III STORE |
| 061100160970963 | MINIPRINTER TERMICA | TM-T2011 | TC6Y190949 | 4565.76 | R | ED. III STORE |
| 061100160970964 | MINIPRINTER TERMICA | TM-T2011 | TC6Y204107 | 4565.76 | R | ED. III STORE |
| 061100160970965 | MINIPRINTER TERMICA | TM-T2011 | TC6Y161308 | 4565.76 | R | ED. III STORE |
| 061100160970966 | MINIPRINTER TERMICA | TM-T2011 | TC6Y160951 | 4565.76 | R | ED. III STORE |
| 061100160970967 | IMPRESORA DE ETIQUETAS | QL700 | G6Z390264 | 3406.92 | R | ED. III STORE |
| 061100160970968 | IMPRESORA DE ETIQUETAS | QL700 | G6Z390262 | 3406.92 | R | ED. III STORE |
| 061100160970969 | IMPRESORA DE ETIQUETAS | QL700 | G6Z390263 | 3406.92 | R | ED. III STORE |
| 061100160970970 | IMPRESORA DE ETIQUETAS | QL700 | G6Z450688 | 3406.92 | R | ED. III STORE |
| 061100160970971 | IMPRESORA DE ETIQUETAS | QL700 | G6Z390323 | 3406.92 | R | ED. III STORE |

**Total de bienes en este resguardo:** 21

#### Mapeo de campos de la tabla

| Columna en PDF | Fuente de Datos | Notas |
|----------------|-----------------|-------|
| **No. inventario** | `bienes.num_inventario` | 15 dígitos |
| **Descripción** | `bienes.descripcion` | Texto libre |
| **Modelo** | `modelos.nombre` → FK desde `bienes.modelo_id` | Si no existe: `N/A` |
| **No. Serie** | `bienes.num_serie` | Si no existe: `S/N` (Sin Número) |
| **Costo** | `bienes.costo` | Formato numérico con 2 decimales |
| **Estado físico** | `bienes.estado_fisico_oficial` | **B** = Bueno · **R** = Regular · **M** = Malo |
| **Ubicación** | `espacios.nombre` + `edificios.nombre` | Descripción textual del espacio |

---

### Sección 3: GUÍA DE LLENADO DEL FORMATO

> Esta sección aparece en el documento oficial y explica cómo llenar cada campo. Es la **documentación interna del formato** que el sistema debe implementar correctamente.

| # | Campo | Instrucción de llenado |
|---|-------|------------------------|
| 1 | **Nombre(s)** | Anotar el nombre o los nombres de la(s) persona(s) que están utilizando el bien (en el caso de laboratorios u otro bien que se utilice con más de una persona). |
| 2 | **Fecha de elaboración** | Indicar la fecha en la que se llena el formato, siguiendo este orden: DÍA, MES Y AÑO. |
| 3 | **Dirección** | Anotar el nombre de la Dirección a que pertenece. |
| 4 | **Departamento o área** | Anotar el Departamento o área al que pertenece el usuario. |
| 5 | **Puesto** | Anotar el puesto del resguardante. |
| 6 | **No. Adscripción** | Anotar el número de registro del área, en base al catálogo de Adscripciones del departamento de Bienes Muebles e Inmuebles que será proporcionado en el área de Coordinación de Inventario del departamento de Adquisidores y Control Patrimonial. |
| 7 | **No. Resguardo** | El número de resguardo interno que se obtendrá con base al número de Adscripción que tiene asignada cada dirección, incluyendo un guion con 2 dígitos, comenzando con el 01, ejemplo: `7312000-01`, se recomienda iniciar por las jerarquías. |
| 8 | **Folio SIIA** | El folio SIIA (Sistema Integral de Inventarios de Bienes muebles e inmuebles de Gobierno del Estado), se asignará en el área de Coordinación de Inventario del departamento de Adquisidores y Control Patrimonial al entregar el resguardo físicamente. |
| 9 | **No. inventario** | Anotar el número de inventario del bien. |
| 10 | **Descripción** | Hacer una descripción del bien. |
| 11 | **Modelo** | Indicar el modelo del bien. En caso de que el bien no lo describa, poner `N/A`. |
| 12 | **No. Serie** | Describir la serie. (Si no tiene: `S/N`) |
| 13 | **Costo** | Anotar el costo del bien según factura. |
| 14 | **Estado físico** | Indicar el estado físico del bien: **bueno (B)**, **regular (R)**, **malo (M)**. |
| 15 | **Ubicación** | Describir la ubicación exacta del bien y describir algún comentario (opcional). |
| 16 | **Responsable del Departamento o área** | Anotar el nombre y la firma de la persona responsable del departamento o área. |
| 17 | **Usuario responsable** | Anotar el nombre y firma de la persona que utiliza el bien. |
| 18 | **Autoriza - Director(a)** | Anotar el nombre y firma del director que autoriza el resguardo del usuario. |
| 19 | **Recibe formato - Área de Inventario** | Se sellará de recibido por parte del área de inventario. |

---

### Sección 4: FIRMAS Y AUTORIZACIONES

El formato requiere **tres firmas físicas obligatorias** más un sello:

| Rol | Nombre del Ejemplo | Fuente de Datos | Propósito |
|-----|-------------------|-----------------|-----------|
| **Responsable del Departamento o área** | MGTI. VLADIMIR IVAN GUTIERREZ MORALES | Jefe inmediato del profesor | Valida que el profesor está autorizado para tener estos bienes |
| **Usuario responsable** | M.G.T.I. CÉSAR GEOVANNI MACHUCA PEREIDA | `usuarios.nombre` + `usuarios.apellidos` del profesor | Acepta la responsabilidad legal sobre los bienes |
| **Autoriza - Director(a)** | MGTI. VLADIMIR IVAN GUTIERREZ MORALES | Director de la dirección | Autoriza formalmente el resguardo |
| **Recibe formato - Área de Inventario** | (sello institucional) | Departamento de inventario | Confirma recepción del documento físico |

#### Flujo físico del documento

1. **Sistema genera PDF** con toda la información menos las firmas.
2. **Se imprime el documento** en papel oficial.
3. **Circula físicamente** para recolectar las tres firmas.
4. **Se entrega en original** al departamento de inventario.
5. **Se sella de recibido** por el área de inventario.
6. **Se genera copia para acuse** que conserva el área del profesor.

---

### Sección 5: CLÁUSULA DE RESPONSABILIDAD

> Texto legal que aparece al final del documento:

**"La presente relación queda estrictamente en responsabilidad del resguardante. Así como también se adquiere el compromiso de que los bienes permanezcan dentro de las instalaciones, salvo previa autorización del jefe inmediato superior. Descrito lo anterior se deslinda a la Universidad de cualquier daño, pérdida o desperfecto que resulte dentro o fuera de la Institución."**

Esta cláusula establece legalmente que:
1. El profesor es **responsable directo** de los bienes listados.
2. Los bienes **no pueden salir de las instalaciones** sin autorización previa.
3. La universidad **se deslinda de responsabilidad** por daños o pérdidas causadas por el resguardante.

---

### Sección 6: NOTA ADMINISTRATIVA

**"El área deberá entregar original al departamento de inventario y copia para su acuse. Será a libre decisión si el área presenta original para su acuse."**

- **Original** → departamento de inventario (archivo institucional).
- **Copia** → área del profesor (acuse de entrega).

---

## Observaciones sobre este Ejemplo

### Contexto del resguardo
Este documento corresponde al **contexto `carrera`** (cubículo del profesor):
- **No. Adscripción:** `73113000` (carrera)
- **No. Resguardo:** `73113000-11` (carrera)
- **Folio SIIA:** `00000084` (carrera)

Si este mismo profesor tuviera bienes en salones/laboratorios (contexto `edificio`), tendría **un segundo resguardo separado** con diferente No. Adscripción, No. Resguardo y Folio SIIA.

### Ubicaciones de los bienes
- La mayoría de bienes están en **"ED. III CUB. MTRO GEOVANNI"** (cubículo del profesor).
- Algunos bienes están en **"ED. III STORE"** (almacén).

Esto es normal: un profesor puede tener bienes asignados a su nombre que físicamente están en el almacén esperando instalación o uso futuro.

---

## Requerimientos Funcionales que este Documento Cumple

Este ejemplo implementa los siguientes requerimientos del sistema:

| RF-ID | Requerimiento | Implementación en este documento |
|-------|---------------|----------------------------------|
| RF-041 | Generar PDF de Resguardo Individual con 3 firmas, folio SIIA y adscripción por contexto | ✓ Tres espacios de firma + folio SIIA y adscripción según contexto |
| RF-024 | Generar `num_resguardo` automáticamente según contexto | ✓ `73113000-11` generado por trigger |
| RF-009 | Registrar identificadores del profesor por contexto | ✓ No. Adscripción y Folio SIIA son específicos del contexto carrera |

---

*Fin del documento · Formato de Resguardo Individual de Bienes*