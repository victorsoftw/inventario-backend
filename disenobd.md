**Universidad Tecnológica de la Costa**

Dirección de Tecnologías de la Información

**DISEÑO DE BASE DE DATOS**

Sistema Web de Gestión de Inventario --- Edificio III

*Versión 2.0 \| Santiago Ixcuintla, Nayarit --- 2026*

*Revisión y actualización con cambios aprobados*

**Resumen de Cambios --- Versión 2.0**

**Leyenda: ★ NUEVO** \| Fondo verde = campo agregado \| Fondo
rojo/tachado = campo eliminado

**El presente documento refleja las siguientes modificaciones aprobadas
sobre el diseño original v1.0:**

  --------------------------------------------------------------------------------
  **\#**   **Cambio**                   **Afecta a**          **Tipo**
  -------- ---------------------------- --------------------- --------------------
  1        Nueva tabla adscripciones    Estructura física     **NUEVA TABLA**

  2        Nueva tabla tipos_bien       Catálogos             **NUEVA TABLA**
           (electrónico / físico)                             

  3        Separar marcas y modelos en  Bienes / Ítems        **NUEVA TABLA**
           tablas propias                                     

  4        Campo imagen en              Catálogos             **CAMPO NUEVO**
           catálogo_artículos                                 

  5        Campo num_adscripcion        Edificios             **CAMPO NUEVO**
           (texto) en edificios                               

  6        Campo fecha_hora_registro en Global                **CAMPO NUEVO**
           TODAS las tablas                                   

  7        num_factura y precio se      Catálogos / Bienes    **REESTRUCTURADO**
           mueven a catalogo_articulos                        
           (NULL). En bienes se acceden                       
           por FK (articulo_id)                               

  8        Generación de reportes       Funcional             **FUNCIONALIDAD**
           (PDF/Excel) en la app                              

  9        Notificaciones al            Préstamos             **FUNCIONALIDAD**
           administrador y secretaria                         
           en préstamos                                       

  10       PDF imprimible al finalizar  Préstamos             **FUNCIONALIDAD**
           préstamo (con firma)                               

  11       Rol de profesor con acceso a Usuarios / Roles      **ROL NUEVO**
           sus aulas/laboratorios                             

  12       Préstamos entre profesores   Préstamos             **FUNCIONALIDAD**
  --------------------------------------------------------------------------------

**1. Introducción**

El presente documento describe el diseño lógico y físico actualizado de
la base de datos para el Sistema Web de Gestión de Inventario del
Edificio III de la Dirección de Tecnologías de la Información de la
Universidad Tecnológica de la Costa, Santiago Ixcuintla, Nayarit. Esta
versión 2.0 incorpora todas las modificaciones y nuevas funcionalidades
aprobadas sobre el diseño original.

La base de datos está diseñada para PostgreSQL e incorpora ahora:
control total del inventario de bienes, gestión de resguardos, préstamos
entre espacios y entre profesores, notificaciones automáticas,
generación de reportes y PDFs imprimibles con firma, y acceso
diferenciado por rol de profesor.

**2. Arquitectura de la Base de Datos**

La base de datos se organiza en 14 módulos funcionales (3 nuevos
respecto a v1.0):

  ------------------------------------------------------------------------
  **Módulo**         **Tablas principales**           **Estado**
  ------------------ -------------------------------- --------------------
  Catálogos base     catalogo_series,                 **★ tipos_bien
                     catalogo_familias,               NUEVA**
                     catalogo_articulos, tipos_bien   

  Estructura física  edificios, espacios,             **★ adscripciones
                     adscripciones                    NUEVA**

  Catálogo           marcas, modelos                  **★ AMBAS NUEVAS**
  marcas/modelos                                      

  Usuarios y roles   roles, usuarios,                 Sin cambios
                     responsables_espacio             estructurales

  Inventario de      bienes                           num_factura
  bienes                                              eliminado;
                                                      marca/modelo ahora
                                                      FK

  Resguardos         resguardos                       Sin cambios

  Préstamos          prestamos, prestamo_bienes       Soporte préstamos
                                                      entre profesores

  Notificaciones     notificaciones                   **★ NUEVA**

  Documentos         documentos_generados             **★ NUEVA**
  generados                                           

  Movimientos        movimientos_internos             Sin cambios
  internos                                            

  Auditoría          historial_auditoria              Sin cambios

  Reportes           configuracion_reportes           **★ NUEVA**
  ------------------------------------------------------------------------

**3. Descripción de Tablas**

**3.1 Módulo de Catálogos**

Define la jerarquía de clasificación de bienes con tres niveles: Serie →
Familia → Artículo, más la nueva tabla de tipos de bien.

**catalogo_series**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  codigo                    VARCHAR(2)        UNIQUE NOT NULL   Código de 2 dígitos (ej:
                                                                \'06\')

  nombre                    VARCHAR(100)      NOT NULL          Nombre de la serie (ej:
                                                                \'EQUIPO DE OFICINA\')

  descripcion               TEXT              ---               Descripción opcional

  activo                    BOOLEAN           DEFAULT TRUE      Estado activo/inactivo

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro
                                                                del registro**
  ------------------------------------------------------------------------------------------

**catalogo_familias**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  serie_id                  INTEGER           FK →              Serie a la que pertenece
                                              catalogo_series   

  codigo                    VARCHAR(2)        NOT NULL          Código de 2 dígitos (ej:
                                                                \'11\')

  nombre                    VARCHAR(100)      NOT NULL          Nombre de la familia (ej:
                                                                \'EQUIPO DE CÓMPUTO\')

  activo                    BOOLEAN           DEFAULT TRUE      Estado activo/inactivo

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro
                                                                del registro**
  ------------------------------------------------------------------------------------------

**catalogo_articulos**

> *MODIFICADO: Se agregan precio y num_factura en esta tabla (donde se
> registra el artículo por primera vez). Ambos son opcionales (NULL). En
> bienes se referencian como FK hacia este catálogo, evitando duplicar
> datos de adquisición.*

  ---------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**            **Restricción**     **Descripción**
  ------------------------- ------------------- ------------------- ---------------------------
  id                        SERIAL              PK                  Identificador único

  familia_id                INTEGER             FK →                Familia a la que pertenece
                                                catalogo_familias   

  codigo                    VARCHAR(4)          NOT NULL            Código de 4 dígitos (ej:
                                                                    \'0019\')

  nombre                    VARCHAR(150)        NOT NULL            Nombre del artículo (ej:
                                                                    \'MONITOR\')

  tipo_bien_id              INTEGER             FK → tipos_bien     Referencia al tipo de bien
                                                                    (electrónico/físico)

  **precio**                **NUMERIC(12,2)**   **NULL**            **Precio de adquisición del
                                                                    artículo. NULL si aún no se
                                                                    registra**

  **num_factura**           **VARCHAR(60)**     **NULL**            **Número de factura de
                                                                    compra del artículo. NULL
                                                                    si aún no se registra**

  **imagen_ruta**           **VARCHAR(500)**    **---**             **Ruta relativa de imagen
                                                                    ilustrativa del artículo en
                                                                    el catálogo**

  **fecha_hora_registro**   **TIMESTAMPTZ**     **DEFAULT NOW()**   **Fecha y hora de
                                                                    registro**
  ---------------------------------------------------------------------------------------------

**★ tipos_bien \[NUEVA\]**

> *TABLA NUEVA: Reemplaza el campo tipo_bien VARCHAR en
> catálogo_artículos y bienes, normalizando los tipos en una tabla
> propia. Permite agregar nuevos tipos en el futuro sin cambiar el
> schema.*

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  **id**                    **SERIAL**        **PK**            **Identificador único**

  **nombre**                **VARCHAR(30)**   **UNIQUE NOT      **Nombre del tipo:
                                              NULL**            \'electronico\' \|
                                                                \'fisico\'**

  **descripcion**           **TEXT**          **---**           **Descripción del tipo de
                                                                bien**

  **activo**                **BOOLEAN**       **DEFAULT TRUE**  **Estado activo/inactivo**

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de creación
                                                                del registro**
  ------------------------------------------------------------------------------------------

**3.2 Módulo de Marcas y Modelos (NUEVO)**

> *CAMBIO: Los campos marca y modelo que antes eran VARCHAR libres en la
> tabla bienes, ahora son tablas independientes normalizadas. Esto
> permite estandarizar nombres de marcas, evitar duplicados por errores
> de escritura y facilitar filtros y reportes por marca/modelo.*

**★ marcas \[NUEVA\]**

  -------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- ----------------------------
  **id**                    **SERIAL**         **PK**            **Identificador único**

  **nombre**                **VARCHAR(100)**   **UNIQUE NOT      **Nombre de la marca (ej:
                                               NULL**            \'Dell\', \'HP\',
                                                                 \'Logitech\')**

  **descripcion**           **TEXT**           **---**           **Descripción opcional de la
                                                                 marca**

  **activo**                **BOOLEAN**        **DEFAULT TRUE**  **Estado activo/inactivo**

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de registro**
  -------------------------------------------------------------------------------------------

**★ modelos \[NUEVA\]**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- ---------------------------
  **id**                    **SERIAL**         **PK**            **Identificador único**

  **marca_id**              **INTEGER**        **FK → marcas NOT **Marca a la que pertenece
                                               NULL**            este modelo**

  **nombre**                **VARCHAR(150)**   **NOT NULL**      **Nombre del modelo (ej:
                                                                 \'Inspiron 15 3000\')**

  **descripcion**           **TEXT**           **---**           **Especificaciones técnicas
                                                                 o descripción del modelo**

  **activo**                **BOOLEAN**        **DEFAULT TRUE**  **Estado activo/inactivo**

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de
                                                                 registro**
  ------------------------------------------------------------------------------------------

**3.3 Módulo de Estructura Física**

**★ adscripciones \[NUEVA\]**

> *TABLA NUEVA: Basada en el Catálogo de Adscripciones del Inventario
> del Departamento de Bienes Muebles e Inmuebles de la Universidad
> Tecnológica de la Costa. La clave de 8 dígitos define la jerarquía:
> los primeros 2 dígitos identifican la institución, los siguientes 2 la
> dirección/área, los siguientes 2 el departamento y los últimos 2 la
> unidad/carrera. La tabla es auto-referenciada mediante
> adscripcion_padre_id para modelar el árbol jerárquico.*

  -----------------------------------------------------------------------------------------------
  **Campo**                  **Tipo**           **Restricción**       **Descripción**
  -------------------------- ------------------ --------------------- ---------------------------
  **id**                     **SERIAL**         **PK**                **Identificador único
                                                                      interno**

  **clave**                  **VARCHAR(8)**     **UNIQUE NOT NULL**   **Clave oficial de 8
                                                                      dígitos (ej: \'73000000\',
                                                                      \'73100000\',
                                                                      \'73100100\')**

  **descripcion**            **VARCHAR(300)**   **NOT NULL**          **Nombre o descripción
                                                                      oficial (ej: \'RECTORÍA\',
                                                                      \'CARRERA ACUICULTURA\')**

  **adscripcion_padre_id**   **INTEGER**        **FK →                **Referencia al nodo padre
                                                adscripciones(id)**   en la jerarquía. NULL =
                                                                      nodo raíz (institución)**

  **nivel**                  **SMALLINT**       **NOT NULL CHECK      **Nivel jerárquico:
                                                (1..4)**              1=Institución, 2=Dirección,
                                                                      3=Departamento,
                                                                      4=Unidad/Carrera**

  **es_hoja**                **BOOLEAN**        **DEFAULT FALSE**     **TRUE si es nodo hoja (sin
                                                                      hijos). Los edificios solo
                                                                      se asignan a nodos hoja o
                                                                      nivel 3+**

  **activo**                 **BOOLEAN**        **DEFAULT TRUE**      **Estado activo/inactivo**

  **fecha_hora_registro**    **TIMESTAMPTZ**    **DEFAULT NOW()**     **Fecha y hora de
                                                                      registro**
  -----------------------------------------------------------------------------------------------

> *Ejemplo de jerarquía (basado en catálogo real UT Costa):*

  ----------------------------------------------------------------------------------
  **clave**      **nivel**   **descripcion**
  -------------- ----------- -------------------------------------------------------
  **73000000**   **1**       **UNIVERSIDAD TECNOLÓGICA DE LA COSTA**

  **73100000**   **2**       **→ RECTORÍA**

  73100100       3           → ABOGADO GENERAL

  73100200       3           → ÓRGANO INTERNO DE CONTROL

  73100300       3           → DEPARTAMENTO DE PLANEACIÓN, EVALUACIÓN Y GESTIÓN

  **73110000**   **2**       **→ DIRECCIÓN ACADÉMICA Y DE CALIDAD EDUCATIVA**

  **73111000**   **2**       **→ DIRECCIÓN CIENCIAS AGROPECUARIAS**

  73111100       3           → CARRERA ACUICULTURA

  73111200       3           → CARRERA PRODUCCIÓN AGROBIOTECNOLÓGICA

  73111300       3           → CARRERA TECNOLOGÍA DE ALIMENTOS

  **73112000**   **2**       **→ DIRECCIÓN NEGOCIOS**
  ----------------------------------------------------------------------------------

*Nota: Los registros nivel 1 tienen adscripcion_padre_id = NULL. Nivel 2
apunta al nivel 1. Nivel 3 apunta al nivel 2. El campo es_hoja = TRUE
indica que ese nodo puede ser asignado a un edificio.*

**edificios**

> *MODIFICADO: El campo adscripcion_id ahora apunta a la tabla
> adscripciones (clave jerárquica de 8 dígitos). El campo
> num_adscripcion guarda la clave en texto plano como referencia
> rápida.*

  ----------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**       **Descripción**
  ------------------------- ----------------- --------------------- ----------------------------
  id                        SERIAL            PK                    Identificador único

  nombre                    VARCHAR(100)      NOT NULL              Nombre del edificio (ej:
                                                                    \'Edificio III\')

  clave                     VARCHAR(20)       UNIQUE                Clave corta del edificio
                                                                    (ej: \'ED-III\')

  direccion                 TEXT              ---                   Dirección o ubicación física

  **adscripcion_id**        **INTEGER**       **FK →                **Adscripción a la que
                                              adscripciones(id)**   pertenece el edificio (nodo
                                                                    del catálogo jerárquico)**

  **num_adscripcion**       **VARCHAR(8)**    **---**               **Clave de adscripción en
                                                                    texto plano (ej:
                                                                    \'73112100\'). Referencia
                                                                    rápida sin JOIN**

  activo                    BOOLEAN           DEFAULT TRUE          Estado activo/inactivo

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()**     **Fecha y hora de registro**
  ----------------------------------------------------------------------------------------------

**espacios**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  edificio_id               INTEGER           FK → edificios    Edificio al que pertenece

  nombre                    VARCHAR(100)      NOT NULL          Nombre del espacio (ej:
                                                                \'Lab. Cómputo 1\')

  clave                     VARCHAR(30)       ---               Clave corta (ej: \'LAB-01\')

  tipo                      VARCHAR(30)       CHECK             aula \| laboratorio \|
                                                                oficina \| bodega \|
                                                                cubículo \| otro

  capacidad                 INTEGER           ---               Capacidad de personas

  descripcion               TEXT              ---               Descripción libre del
                                                                espacio (tomado de
                                                                inventario_documentacion)

  activo                    BOOLEAN           DEFAULT TRUE      Estado activo/inactivo

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro**
  ------------------------------------------------------------------------------------------

**3.4 Módulo de Usuarios y Roles**

> *CAMBIO: Se agrega el rol \'profesor\' a la tabla roles. Los
> profesores pueden ver sus aulas/laboratorios asignados, los bienes en
> ellos y realizar préstamos entre ellos.*

**roles**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  nombre                    VARCHAR(50)       UNIQUE NOT NULL   Nombre del rol:
                                                                administrador \| director \|
                                                                secretaria \| profesor
                                                                (NUEVO)

  descripcion               TEXT              ---               Descripción del rol

  permisos                  JSONB             DEFAULT \'{}\'    Permisos granulares en
                                                                formato JSON

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro**
  ------------------------------------------------------------------------------------------

> *Valores del campo nombre: \'administrador\' \| \'director\' \|
> \'secretaria\' \| \'profesor\'. El rol profesor permite acceso de solo
> lectura al inventario de sus espacios y puede gestionar préstamos
> entre profesores.*

**usuarios**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  rol_id                    INTEGER           FK → roles        Rol asignado al usuario

  nombre                    VARCHAR(100)      NOT NULL          Nombre(s) del usuario

  apellidos                 VARCHAR(100)      NOT NULL          Apellidos del usuario

  email                     VARCHAR(150)      UNIQUE NOT NULL   Correo electrónico (login)

  password_hash             VARCHAR(255)      NOT NULL          Contraseña encriptada
                                                                (bcrypt)

  num_profesor              INTEGER           UNIQUE NULL       Número asignado al profesor.
                                                                Generado automáticamente por
                                                                trigger al asignar rol =
                                                                'profesor'. NULL para otros
                                                                roles.

  puesto                    VARCHAR(100)      ---               Cargo: Docente, Director,
                                                                Asistente, etc.

  telefono                  VARCHAR(20)       ---               Número de contacto (de
                                                                inventario_documentacion)

  activo                    BOOLEAN           DEFAULT TRUE      Estado activo/inactivo del
                                                                usuario

  creado_en                 TIMESTAMPTZ       DEFAULT NOW()     Fecha y hora de creación

  actualizado_en            TIMESTAMPTZ       DEFAULT NOW()     Fecha y hora de última
                                                                actualización

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro
                                                                explícito (alias de
                                                                creado_en para consistencia
                                                                global)**
  ------------------------------------------------------------------------------------------

**num_profesor --- Trigger trg_asignar_num_profesor (BEFORE INSERT OR
UPDATE): Se ejecuta automáticamente al crear o modificar un usuario. Si
el rol asignado es 'profesor', genera y asigna el siguiente número
entero disponible en la secuencia de profesores. Para cualquier otro rol
(administrador, director, secretaria), el campo se establece en NULL.
Esto garantiza que num_profesor sea único, numérico, automático y
exclusivo para usuarios con rol profesor.**

**responsables_espacio**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ----------------------------
  id                        SERIAL            PK                Identificador único

  usuario_id                INTEGER           FK → usuarios     Usuario responsable (puede
                                                                ser profesor)

  espacio_id                INTEGER           FK → espacios     Espacio asignado (aula o
                                                                laboratorio)

  rol_en_espacio            VARCHAR(20)       CHECK             principal \| suplente
                                                                (tomado de
                                                                inventario_documentacion)

  fecha_inicio              DATE              NOT NULL          Inicio de la responsabilidad

  fecha_fin                 DATE              ---               NULL = responsable actual
                                                                vigente

  activo                    BOOLEAN           DEFAULT TRUE      Si la asignación está
                                                                vigente

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de registro**
  ------------------------------------------------------------------------------------------

**3.5 Módulo de Inventario (Bienes)**

> *CAMBIOS v2.0: Los campos costo y num_factura permanecen en bienes
> pero se sincronizan desde catalogo_articulos vía articulo_id (FK).
> num_resguardo se genera automáticamente combinando la clave de
> adscripción del edificio con el num_profesor del usuario responsable
> (solo usuarios con rol = 'profesor'). folio_siia ahora es FK. marca y
> modelo son FK a sus tablas. tipo_bien es FK a tipos_bien.*

**★ folios_siia \[NUEVA\]**

> *TABLA NUEVA: Catálogo de folios del Sistema SIIA del estado. Solo
> almacena el número de folio como tipo TEXT. Los bienes referencian su
> folio con folio_siia_id (FK).*

  -----------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ---------------------------
  **id**                    **SERIAL**        **PK**            **Identificador único**

  **folio**                 **TEXT**          **UNIQUE NOT      **Número de folio SIIA en
                                              NULL**            texto (formato libre, ej:
                                                                \'SIIA-2024-00123\')**

  **activo**                **BOOLEAN**       **DEFAULT TRUE**  **Estado activo/inactivo
                                                                del folio**

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de
                                                                registro**
  -----------------------------------------------------------------------------------------

**bienes**

  ---------------------------------------------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**            **Restricción**                    **Descripción**
  ------------------------- ------------------- ---------------------------------- ------------------------------------------------
  id                        SERIAL              PK                                 Identificador único

  num_inventario            VARCHAR(30)         UNIQUE NOT NULL                    Número completo ej: 061100190970677

  serie_codigo              VARCHAR(2)          NOT NULL                           Primeros 2 dígitos del código (ej: \'06\')

  familia_codigo            VARCHAR(2)          NOT NULL                           Dígitos 3-4 del código (ej: \'11\')

  articulo_codigo           VARCHAR(4)          NOT NULL                           Dígitos 5-8 del código (ej: \'0019\')

  num_inventario_interno    VARCHAR(10)         NOT NULL                           Últimos 7 dígitos (ej: \'0970677\')

  articulo_id               INTEGER             FK → catalogo_articulos NOT NULL   Artículo del catálogo. De aquí se toman costo y
                                                                                   num_factura por defecto

  descripcion               VARCHAR(255)        NOT NULL                           Descripción del bien (ej: MONITOR LED 21.5\")

  **marca_id**              **INTEGER**         **FK → marcas**                    **Marca del bien**

  **modelo_id**             **INTEGER**         **FK → modelos**                   **Modelo del bien**

  num_serie                 VARCHAR(100)        ---                                Número de serie (\'S/N\' si no aplica)

  **costo**                 **NUMERIC(12,2)**   **FK --- valor de                  **Costo del bien. Se toma de
                                                catalogo_articulos.precio**        catalogo_articulos.precio vía articulo_id. Puede
                                                                                   sobreescribirse por bien**

  **num_factura**           **VARCHAR(60)**     **FK --- valor de                  **Num. factura del bien. Se toma de
                                                catalogo_articulos.num_factura**   catalogo_articulos.num_factura vía articulo_id.
                                                                                   Puede sobreescribirse por bien**

  **tipo_bien_id**          **INTEGER**         **FK → tipos_bien**                **Tipo del bien (electrónico/físico)**

  estado                    VARCHAR(20)         CHECK                              usable \| sin_usar \| obsoleto \|
                                                                                   necesita_cambio

  estado_fisico_oficial     CHAR(1)             CHECK B/R/M                        Estado para formato oficial: Bueno/Regular/Malo

  espacio_id                INTEGER             FK → espacios                      Ubicación actual del bien

  edificio_id               INTEGER             FK → edificios NOT NULL            Edificio donde se encuentra (necesario para
                                                                                   generar num_resguardo)

  responsable_id            INTEGER             FK → usuarios                      Responsable actual del bien

  imagen_ruta               VARCHAR(500)        ---                                Ruta en disco del archivo de imagen del bien

  nfc_uid                   VARCHAR(100)        UNIQUE                             Identificador único del tag NFC

  qr_codigo                 VARCHAR(200)        UNIQUE                             Contenido codificado en el código QR

  **folio_siia_id**         **INTEGER**         **FK → folios_siia**               **Folio SIIA (antes VARCHAR directo, ahora FK a
                                                                                   catálogo). NULL si no tiene folio asignado**

  **num_resguardo**         **VARCHAR(30)**     **UNIQUE --- AUTO-GENERADO**       **Generado por trigger:
                                                                                   {adscripciones.clave}-{usuarios.num_profesor}.
                                                                                   Ej: 73113000-11. La primera parte se obtiene via
                                                                                   edificios.adscripcion_id → adscripciones.clave
                                                                                   (campo siempre presente). La segunda parte es el
                                                                                   num_profesor del usuario responsable del bien
                                                                                   (campo exclusivo de usuarios con rol =
                                                                                   'profesor').**

  activo                    BOOLEAN             DEFAULT TRUE                       Si el bien está activo en el sistema

  dado_de_baja              BOOLEAN             DEFAULT FALSE                      Si el bien ha sido dado de baja definitivamente

  registrado_por            INTEGER             FK → usuarios                      Usuario que registró el bien

  creado_en                 TIMESTAMPTZ         DEFAULT NOW()                      Fecha y hora de registro

  actualizado_en            TIMESTAMPTZ         DEFAULT NOW()                      Fecha y hora de última modificación

  **fecha_hora_registro**   **TIMESTAMPTZ**     **DEFAULT NOW()**                  **Fecha y hora de registro (consistencia
                                                                                   global)**
  ---------------------------------------------------------------------------------------------------------------------------------

> *costo y num_factura: son campos propios de la tabla bienes que se
> pre-llenan automáticamente con los valores de
> catalogo_articulos.precio y catalogo_articulos.num_factura al crear el
> bien (vía trigger o lógica del backend). Pueden sobreescribirse
> individualmente si un bien específico tiene un valor distinto al del
> catálogo.*
>
> *num_resguardo --- Trigger trg_generar_num_resguardo (BEFORE INSERT):
> Lee edificios.adscripcion_id del edificio asignado al bien → hace JOIN
> a adscripciones.clave (ej: \'73113000\'). Luego toma el num_profesor
> del usuario responsable del bien desde la tabla usuarios (campo
> presente solo cuando rol = \'profesor\'). Se usa adscripcion_id en vez
> de num_adscripcion porque adscripcion_id es FK obligatoria (NOT NULL)
> y la clave en adscripciones siempre existe, garantizando que el
> resguardo pueda generarse.*

**3.6 Módulo de Préstamos**

> *CAMBIO FUNCIONAL: Los préstamos ahora pueden ser iniciados por
> profesores (entre ellos). Se agrega campo tipo_prestamo para
> diferenciar préstamos administrativos de préstamos entre profesores.
> Se generará PDF imprimible al finalizar el préstamo.*

**prestamos**

  ----------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- -------------------------
  id                        SERIAL             PK                Identificador único

  folio                     VARCHAR(30)        UNIQUE NOT NULL   Folio legible (ej:
                                                                 PREST-2024-001)

  **tipo_prestamo**         **VARCHAR(30)**    **CHECK NOT       **administrativo \|
                                               NULL**            entre_profesores.
                                                                 Diferencia el origen del
                                                                 préstamo**

  solicitante_id            INTEGER            FK → usuarios NOT Persona que solicita el
                                               NULL              préstamo (puede ser
                                                                 profesor)

  receptor_id               INTEGER            FK → usuarios     Profesor receptor (para
                                                                 préstamos
                                                                 entre_profesores)

  autorizado_por_id         INTEGER            FK → usuarios     Secretaria o admin que
                                                                 aprueba el préstamo

  espacio_origen_id         INTEGER            FK → espacios     Espacio de donde salen
                                                                 los bienes

  espacio_destino_id        INTEGER            FK → espacios     Espacio destino (NULL si
                                                                 es externo)

  edificio_destino_id       INTEGER            FK → edificios    Edificio destino si es
                                                                 préstamo inter-edificio

  destino_externo           BOOLEAN            DEFAULT FALSE     TRUE si el destino no es
                                                                 un espacio registrado

  destino_descripcion       TEXT               ---               Descripción del destino
                                                                 externo (ej: \'Evento de
                                                                 inauguración\')

  responsable_externo       VARCHAR(150)       ---               Nombre del responsable si
                                                                 el préstamo es externo

  descripcion_bienes        TEXT               ---               Descripción detallada de
                                                                 los bienes prestados
                                                                 (campo descriptivo)

  lugar_entrega             VARCHAR(200)       ---               Lugar físico de entrega
                                                                 del préstamo

  fecha_solicitud           TIMESTAMPTZ        DEFAULT NOW()     Fecha y hora de la
                                                                 solicitud

  fecha_prestamo            TIMESTAMPTZ        ---               Fecha y hora en que se
                                                                 entregó físicamente

  fecha_devolucion_est      DATE               NOT NULL          Fecha estimada de
                                                                 devolución

  fecha_devolucion_real     TIMESTAMPTZ        ---               Fecha y hora real de
                                                                 devolución

  estado                    VARCHAR(20)        CHECK             pendiente \| aprobado \|
                                                                 rechazado \| activo \|
                                                                 devuelto \| vencido

  **pdf_generado**          **BOOLEAN**        **DEFAULT FALSE** **TRUE cuando se ha
                                                                 generado el PDF de
                                                                 finalización del
                                                                 préstamo**

  **pdf_ruta**              **VARCHAR(500)**   **---**           **Ruta del PDF generado
                                                                 al finalizar el préstamo
                                                                 (para impresión con
                                                                 firma)**

  observaciones             TEXT               ---               Notas adicionales

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de
                                                                 registro**
  ----------------------------------------------------------------------------------------

**prestamo_bienes**

  -----------------------------------------------------------------------------------------
  **Campo**                 **Tipo**          **Restricción**   **Descripción**
  ------------------------- ----------------- ----------------- ---------------------------
  id                        SERIAL            PK                Identificador único

  prestamo_id               INTEGER           FK → prestamos    Préstamo al que pertenece
                                              NOT NULL          

  bien_id                   INTEGER           FK → bienes NOT   Bien prestado
                                              NULL              

  cantidad                  INTEGER           DEFAULT 1         Número de unidades
                                                                prestadas (de
                                                                inventario_documentacion)

  condicion_salida          VARCHAR(20)       CHECK             Estado del bien al momento
                                                                de prestarse

  condicion_retorno         VARCHAR(20)       CHECK             Estado del bien al ser
                                                                devuelto

  observaciones             TEXT              ---               Notas adicionales sobre el
                                                                bien en este préstamo

  **fecha_hora_registro**   **TIMESTAMPTZ**   **DEFAULT NOW()** **Fecha y hora de
                                                                registro**
  -----------------------------------------------------------------------------------------

**3.7 Módulo de Notificaciones (NUEVO)**

> *TABLA NUEVA: Registra las notificaciones enviadas al administrador y
> a la secretaria cuando un profesor realiza un préstamo. También
> controla las notificaciones de préstamos vencidos.*

**★ notificaciones \[NUEVA\]**

  --------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- -----------------------------
  **id**                    **BIGSERIAL**      **PK**            **Identificador único**

  **prestamo_id**           **INTEGER**        **FK →            **Préstamo que generó la
                                               prestamos**       notificación**

  **destinatario_id**       **INTEGER**        **FK → usuarios   **Usuario que recibe la
                                               NOT NULL**        notificación (admin o
                                                                 secretaria)**

  **tipo**                  **VARCHAR(50)**    **CHECK NOT       **nuevo_prestamo \|
                                               NULL**            prestamo_devuelto \|
                                                                 prestamo_vencido \|
                                                                 prestamo_entre_profesores**

  **titulo**                **VARCHAR(200)**   **NOT NULL**      **Título de la notificación
                                                                 (ej: \'Nuevo préstamo
                                                                 solicitado\')**

  **mensaje**               **TEXT**           **NOT NULL**      **Cuerpo del mensaje de
                                                                 notificación con detalles del
                                                                 préstamo**

  **leida**                 **BOOLEAN**        **DEFAULT FALSE** **FALSE = notificación
                                                                 pendiente de leer**

  **fecha_leida**           **TIMESTAMPTZ**    **---**           **Cuándo fue leída la
                                                                 notificación**

  **canal**                 **VARCHAR(30)**    **DEFAULT         **Canal de envío: app \|
                                               \'app\'**         email \| ambos**

  **email_enviado**         **BOOLEAN**        **DEFAULT FALSE** **TRUE si ya se envió el
                                                                 correo electrónico**

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de creación de
                                                                 la notificación**
  --------------------------------------------------------------------------------------------

> *Lógica de negocio: cuando un profesor crea un préstamo (tipo_prestamo
> = \'entre_profesores\'), el sistema inserta automáticamente un
> registro en notificaciones para CADA usuario con rol administrador y
> CADA usuario con rol secretaria. Esto se puede implementar como
> trigger PostgreSQL o lógica en el backend.*

**3.8 Módulo de Documentos Generados (NUEVO)**

> *TABLA NUEVA: Registra todos los PDFs e informes generados por el
> sistema. Al finalizar un préstamo, el sistema genera un PDF con los
> detalles (bienes, lugar, profesor, fechas) que puede imprimirse para
> ser firmado por ambas partes.*

**★ documentos_generados \[NUEVA\]**

  ----------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- -------------------------
  **id**                    **SERIAL**         **PK**            **Identificador único**

  **tipo_documento**        **VARCHAR(50)**    **CHECK NOT       **finalizacion_prestamo
                                               NULL**            \| reporte_inventario \|
                                                                 reporte_prestamos \|
                                                                 resguardo \| otro**

  **prestamo_id**           **INTEGER**        **FK →            **Préstamo relacionado
                                               prestamos**       (NULL para reportes
                                                                 generales)**

  **titulo**                **VARCHAR(200)**   **NOT NULL**      **Título descriptivo del
                                                                 documento**

  **archivo_ruta**          **VARCHAR(500)**   **NOT NULL**      **Ruta relativa del PDF
                                                                 en el servidor**

  **tamaño_bytes**          **INTEGER**        **---**           **Tamaño del archivo en
                                                                 bytes**

  **generado_por**          **INTEGER**        **FK → usuarios   **Usuario que generó el
                                               NOT NULL**        documento**

  **firmado**               **BOOLEAN**        **DEFAULT FALSE** **TRUE cuando el
                                                                 documento impreso ha sido
                                                                 firmado y escaneado**

  **contenido_json**        **JSONB**          **---**           **Snapshot de los datos
                                                                 al momento de generar el
                                                                 documento (para
                                                                 auditoría)**

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de
                                                                 generación del
                                                                 documento**
  ----------------------------------------------------------------------------------------

**3.9 Módulo de Reportes**

> *NUEVA FUNCIONALIDAD: La aplicación debe generar reportes. Se agrega
> una tabla de configuración de reportes predefinidos, y los reportes
> generados se registran en documentos_generados (tipo_documento =
> \'reporte_inventario\' \| \'reporte_prestamos\').*

**★ configuracion_reportes \[NUEVA\]**

  ------------------------------------------------------------------------------------------
  **Campo**                 **Tipo**           **Restricción**   **Descripción**
  ------------------------- ------------------ ----------------- ---------------------------
  **id**                    **SERIAL**         **PK**            **Identificador único**

  **nombre**                **VARCHAR(150)**   **UNIQUE NOT      **Nombre del reporte (ej:
                                               NULL**            \'Inventario por
                                                                 espacio\')**

  **descripcion**           **TEXT**           **---**           **Descripción del reporte y
                                                                 los datos que incluye**

  **tipo**                  **VARCHAR(30)**    **CHECK**         **inventario \| prestamos
                                                                 \| resguardos \| auditoria
                                                                 \| personalizado**

  **formato_salida**        **VARCHAR(10)**    **DEFAULT         **pdf \| excel \| ambos**
                                               \'pdf\'**         

  **roles_permitidos**      **JSONB**          **---**           **Array de roles que pueden
                                                                 generar este reporte**

  **activo**                **BOOLEAN**        **DEFAULT TRUE**  **Estado activo/inactivo**

  **fecha_hora_registro**   **TIMESTAMPTZ**    **DEFAULT NOW()** **Fecha y hora de
                                                                 registro**
  ------------------------------------------------------------------------------------------

> *Tipos de reporte disponibles: Inventario general, Inventario por
> espacio, Inventario por edificio, Préstamos activos, Préstamos
> históricos, Resguardos vigentes, Bienes dados de baja, Bienes por
> responsable, Bitácora de auditoría (solo admin). Formatos: PDF
> imprimible y Excel descargable.*

**3.10 Módulos sin Cambios Estructurales**

Las siguientes tablas permanecen con su estructura original, solo se les
agrega el campo fecha_hora_registro para consistencia global:

  -----------------------------------------------------------------------
  **Tabla**                      **Cambio aplicado**
  ------------------------------ ----------------------------------------
  resguardos                     **✓ fecha_hora_registro agregado**

  movimientos_internos           **✓ fecha_hora_registro agregado**

  historial_auditoria            **✓ fecha_hora_registro agregado**

  responsables_espacio           **✓ fecha_hora_registro agregado**
  -----------------------------------------------------------------------

**4. Relaciones Principales**

  -------------------------------------------------------------------------------------------
  **Tabla Origen**         **→**   **Tabla Destino**        **Tipo de Relación**
  ------------------------ ------- ------------------------ ---------------------------------
  bienes                   →       marcas                   Cada bien referencia una marca

  bienes                   →       modelos                  Cada bien referencia un modelo

  bienes                   →       tipos_bien               Cada bien tiene un tipo
                                                            (electrónico/físico)

  modelos                  →       marcas                   Cada modelo pertenece a una marca

  edificios                →       adscripciones            Cada edificio tiene una
                                                            adscripción

  catalogo_articulos       →       tipos_bien               Cada artículo del catálogo tiene
                                                            un tipo

  prestamos                →       usuarios (receptor)      Receptor del préstamo entre
                                                            profesores

  notificaciones           →       prestamos                Notificaciones generadas por
                                                            préstamos

  notificaciones           →       usuarios                 Destinatario de la notificación

  documentos_generados     →       prestamos                PDF generado al finalizar el
                                                            préstamo

  configuracion_reportes   ---     ---                      Catálogo de reportes disponibles

  bienes                   →       espacios                 Muchos bienes en un espacio

  bienes                   →       usuarios (responsable)   Muchos bienes por responsable

  bienes                   →       catalogo_articulos       Cada bien pertenece a un artículo

  espacios                 →       edificios                Muchos espacios por edificio

  usuarios                 →       roles                    Muchos usuarios por rol

  responsables_espacio     →       usuarios + espacios      M:N usuarios-espacios con
                                                            vigencia

  resguardos               →       bienes + usuarios        Historial de asignación de bienes

  prestamos                →       usuarios + espacios      Solicitud con origen y destino

  prestamo_bienes          →       prestamos + bienes       M:N bienes por préstamo

  historial_auditoria      →       usuarios                 Cada acción registrada por
                                                            usuario

  **bienes**               **→**   **folios_siia**          **Cada bien referencia su folio
                                                            SIIA (FK)**

  **bienes → articulo_id** **→**   **catalogo_articulos**   **precio y num_factura se heredan
                                                            desde el catálogo de artículos**
  -------------------------------------------------------------------------------------------

**5. Acceso y Permisos por Rol**

  --------------------------------------------------------------------------------------------
  **Funcionalidad**         **Administrador**   **Director**   **Secretaria**   **Profesor**
  ------------------------- ------------------- -------------- ---------------- --------------
  Ver inventario general    ✓                   ✓              ✓                Solo sus
                                                                                espacios

  Ver bienes por espacio    ✓                   ✓              ✓                Solo sus
                                                                                espacios
                                                                                asignados

  Ver aulas/labs a su cargo ✓                   ✓              ✓                **✓ NUEVO**

  Ver cantidad de bienes e  ✓                   ✓              ✓                **✓ NUEVO**
  ítems                                                                         

  Crear/editar bienes       ✓                   ✗              ✓                ✗

  Hacer préstamos admin     ✓                   ✗              ✓                ✗

  **Hacer préstamos entre   **✓**               **✗**          **✓ (gestión)**  **✓ NUEVO**
  profesores**                                                                  

  Ver sus préstamos activos ✓                   ✓              ✓                **✓ NUEVO**

  Recibir notificaciones    ✓                   ✗              ✓                **✓ de sus
                                                                                préstamos**

  Generar reportes          ✓                   ✓              ✓                ✗

  Generar PDF de préstamo   ✓                   ✗              ✓                **✓ de sus
                                                                                préstamos**

  Ver auditoría             ✓                   ✗              ✗                ✗

  Gestionar usuarios        ✓                   ✗              ✗                ✗
  --------------------------------------------------------------------------------------------

**6. Consideraciones Técnicas**

**6.1 PDF de Finalización de Préstamo**

Al finalizar un préstamo (estado cambia a \'devuelto\'), el sistema
genera automáticamente un PDF con la siguiente información:

• Folio del préstamo y fecha

• Datos del solicitante y receptor (nombre, número de empleado, cargo)

• Lista detallada de bienes prestados (descripción, marca, modelo,
número de serie, condición de salida y retorno)

• Lugar de origen y destino del préstamo

• Fechas de préstamo y devolución

• Espacio para firma del solicitante y receptor

• Espacio para firma de la secretaria o administrador

El PDF se almacena en el servidor y su ruta se guarda en
prestamos.pdf_ruta y en documentos_generados. Puede imprimirse desde la
aplicación para recabar firmas físicas.

**6.2 Notificaciones**

Cuando un profesor crea un préstamo (tipo_prestamo =
\'entre_profesores\'), el sistema notifica automáticamente a todos los
usuarios con rol \'administrador\' y rol \'secretaria\'. Las
notificaciones pueden ser:

• In-app: aparecen en la campana/panel de notificaciones al iniciar
sesión

• Por correo electrónico: se envía un email al destinatario con los
detalles del préstamo

El campo canal en notificaciones controla qué canales se utilizan. El
campo email_enviado indica si el correo ya fue despachado por el
servicio de cola de emails.

**6.3 Vista del Profesor**

El rol profesor tiene acceso restringido a la aplicación. Al ingresar,
puede ver:

• Sus aulas y laboratorios asignados (mediante responsables_espacio)

• El inventario de bienes de cada uno de sus espacios con cantidades

• Sus préstamos activos e historial de préstamos propios

• Iniciar un nuevo préstamo entre profesores (seleccionando bienes de
sus espacios, el profesor receptor y el lugar)

**6.4 Préstamos entre Profesores**

Los préstamos entre profesores utilizan el mismo flujo que los préstamos
administrativos, con estas diferencias:

• tipo_prestamo = \'entre_profesores\'

• El campo receptor_id apunta al profesor que recibe los bienes

• Se notifica automáticamente al administrador y secretaria

• El PDF generado incluye el campo a qué profesor se presta

• La secretaria o administrador puede aprobar, rechazar o registrar la
devolución

**6.5 Generación Automática de num_resguardo**

El campo num_resguardo en bienes se genera automáticamente mediante un
trigger de PostgreSQL (BEFORE INSERT). El usuario nunca lo captura
manualmente. El formato sigue el estándar oficial del Departamento de
Bienes Muebles e Inmuebles de la UT Costa:

Formato: {adscripciones.clave} - {usuarios.num_profesor}

Ejemplo: 73113000-11

Lógica del trigger trg_generar_num_resguardo:

1\. Toma edificios.adscripcion_id del edificio asignado al bien (FK NOT
NULL, siempre tiene valor)

2\. Hace JOIN a adscripciones.clave para obtener la clave de 8 dígitos
(ej: \'73113000\')

3\. Obtiene el num_profesor del usuario responsable del bien desde la
tabla usuarios (solo usuarios con rol = 'profesor' tienen este campo
distinto de NULL)

4\. Usa num_profesor directamente (sin cero-relleno, igual al formato
oficial)

5\. Compone: {adscripciones.clave}-{usuarios.num_profesor} → 73113000-11

  ---------------------------------------------------------------------------
  **adscripciones.clave   **Descripción adscripción**    **num_resguardo
  del edificio**                                         generado**
  ----------------------- ------------------------------ --------------------
  73113000                DIRECCIÓN CIENCIAS             73113000-1
                          AGROPECUARIAS                  

  73113000                DIRECCIÓN CIENCIAS             73113000-2
                          AGROPECUARIAS                  

  73113000                DIRECCIÓN CIENCIAS             73113000-11
                          AGROPECUARIAS                  

  73112000                DIRECCIÓN NEGOCIOS             73112000-1

  73100000                RECTORÍA                       73100000-1
  ---------------------------------------------------------------------------

> *Se usa edificios.adscripcion_id (FK NOT NULL → adscripciones) en
> lugar de edificios.num_adscripcion porque adscripcion_id es
> obligatorio y su JOIN a adscripciones.clave siempre devuelve un valor.
> El campo num_adscripcion en edificios es opcional y podría estar
> vacío, lo que rompería la generación del resguardo. El num_profesor se
> obtiene de la tabla usuarios y solo existe (distinto de NULL) para
> usuarios con rol = 'profesor'; es generado automáticamente por trigger
> al asignar dicho rol.*

**6.6 Costo y Número de Factura en Bienes**

Los campos costo y num_factura existen en la tabla bienes como campos
propios, pero su valor de origen viene del catálogo de artículos. Al
registrar un nuevo bien, el backend (o un trigger) copia automáticamente
el precio y num_factura desde catalogo_articulos (via articulo_id) hacia
los campos correspondientes en bienes.

Esto permite dos cosas:

1\. Que el bien siempre tenga sus propios valores de costo/factura sin
depender de un JOIN para mostrarlos

2\. Que se pueda sobreescribir el valor en un bien específico si difiere
del catálogo (ej: una compra con precio diferente)

Si el artículo en catalogo_articulos tiene precio = NULL o num_factura =
NULL, los campos en bienes quedan también en NULL hasta que se capture
el dato.

**6.7 Folios SIIA**

El folio SIIA se gestiona como catálogo en la tabla folios_siia. El
campo folio es de tipo TEXT para soportar cualquier formato que use la
Secretaría de Finanzas. Los bienes lo referencian con folio_siia_id
(FK). Si un bien no tiene folio asignado, el campo queda NULL.

**6.8 Consistencia de Timestamps**

Todas las tablas incluyen el campo fecha_hora_registro con tipo
TIMESTAMPTZ y DEFAULT NOW(). El tipo TIMESTAMPTZ garantiza el
almacenamiento con zona horaria correcta, evitando inconsistencias en
entornos multi-zona.

**6.9 NFC y Códigos QR**

Se mantiene la funcionalidad original: cada bien genera automáticamente
un identificador NFC (nfc_uid) y un código QR (qr_codigo). Al leer
cualquiera de estos, la aplicación devuelve todas las características
del bien. El rol profesor puede escanear NFC/QR para ver información del
bien en su espacio.

*Fin del Documento --- Diseño de Base de Datos v2.0*
