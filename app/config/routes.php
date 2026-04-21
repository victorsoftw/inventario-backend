<?php

use app\controllers\AuthController;
use app\controllers\UsuarioController;
use app\controllers\CatalogoController;
use app\controllers\MarcaModeloController;
use app\controllers\AdscripcionController;
use app\controllers\EdificioController;
use app\controllers\EspacioController;
use app\controllers\BienController;
use app\controllers\PrestamoController;
use app\controllers\NotificacionController;
use app\controllers\ReporteController;
use app\middlewares\SecurityHeadersMiddleware;
use app\middlewares\JwtMiddleware;
use app\middlewares\AdminOrSecretariaMiddleware;
use app\middlewares\DirectorReadOnlyMiddleware;
use app\middlewares\CorsMiddleware;
use app\controllers\AuditoriaController;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// Grupo principal de la API (/api). 
// Se aplican los middlewares de CORS (para el frontend) y Seguridad a todo lo que esté dentro.
$router->group('/api', function(Router $router) use ($app) {

    // ========================================================================
    // MÓDULO 10: AUDITORÍA (RF-045A)
    // ========================================================================
    $router->group('/auditoria', function() use ($router, $app) {
        $router->get('', [ new AuditoriaController($app), 'index' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);

    // ========================================================================
    // MÓDULO 1: AUTENTICACIÓN Y CONTROL DE ACCESO
    // ========================================================================
    $router->group('/auth', function() use ($router, $app) {
        
        // Endpoint Front-end: [POST] /api/auth/login
        // Body esperado (JSON): { "email": "...", "password": "..." }
        // Objetivo: Validar credenciales y retornar token JWT.
        $router->post('/login', [ new AuthController($app), 'login' ]);

        // Endpoint Front-end: [POST] /api/auth/logout
        // Objetivo: Retornar confirmación de cierre de sesión.
        $router->post('/logout', [ new AuthController($app), 'logout' ]);
        
    });

    // ========================================================================
    // MÓDULO 2: GESTIÓN DE USUARIOS
    // ========================================================================
    $router->group('/administrador', function() use ($router, $app) {
        $router->get('/obtener', [ new UsuarioController($app), 'index' ]);
        $router->post('/crear', [ new UsuarioController($app), 'store' ]);
        $router->put('/actualizar/@id:[0-9]+', [ new UsuarioController($app), 'update' ]);
        $router->put('/actualizar-password/@id:[0-9]+', [ new UsuarioController($app), 'changePassword' ]);
        $router->delete('/desactivar/@id:[0-9]+', [ new UsuarioController($app), 'destroy' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]);    
    
    // ========================================================================
    // MÓDULO 3: GESTIÓN DE CATÁLOGOS
    // ========================================================================
    $router->group('/catalogos', function() use ($router, $app) {
        
        // Series
        $router->get('/series', [ new CatalogoController($app), 'getSeries' ]);
        $router->post('/series', [ new CatalogoController($app), 'storeSerie' ]);
        $router->put('/series/@id:[0-9]+', [ new CatalogoController($app), 'updateSerie' ]);
        $router->delete('/series/@id:[0-9]+', [ new CatalogoController($app), 'destroySerie' ]);
        
        // Familias
        $router->get('/familias', [ new CatalogoController($app), 'getFamilias' ]);
        $router->post('/familias', [ new CatalogoController($app), 'storeFamilia' ]);
        $router->put('/familias/@id:[0-9]+', [ new CatalogoController($app), 'updateFamilia' ]);
        $router->delete('/familias/@id:[0-9]+', [ new CatalogoController($app), 'destroyFamilia' ]);
        
        // Artículos
        $router->get('/articulos', [ new CatalogoController($app), 'getArticulos' ]);
        $router->post('/articulos', [ new CatalogoController($app), 'storeArticulo' ]);
        $router->put('/articulos/@id:[0-9]+', [ new CatalogoController($app), 'updateArticulo' ]);
        $router->delete('/articulos/@id:[0-9]+', [ new CatalogoController($app), 'destroyArticulo' ]);

        // Marcas   
        $router->get('/marcas', [ new MarcaModeloController($app), 'getMarcas' ]);
        $router->post('/marcas', [ new MarcaModeloController($app), 'storeMarca' ]);
        $router->put('/marcas/@id:[0-9]+', [ new MarcaModeloController($app), 'updateMarca' ]);
        $router->delete('/marcas/@id:[0-9]+', [ new MarcaModeloController($app), 'destroyMarca' ]);
        
        // Modelos
        $router->get('/modelos', [ new MarcaModeloController($app), 'getModelos' ]);
        $router->post('/modelos', [ new MarcaModeloController($app), 'storeModelo' ]);
        $router->put('/modelos/@id:[0-9]+', [ new MarcaModeloController($app), 'updateModelo' ]);
        $router->delete('/modelos/@id:[0-9]+', [ new MarcaModeloController($app), 'destroyModelo' ]);
    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]); // Módulo 3 protegido por JWT y Rol

    // ========================================================================
    // MÓDULO 4: ESTRUCTURA FÍSICA
    // ========================================================================
    $router->group('/estructura', function() use ($router, $app) {
        
        // --- Adscripciones ---
        $router->get('/adscripciones', [ new AdscripcionController($app), 'index' ]);
        $router->post('/adscripciones', [ new AdscripcionController($app), 'store' ]);
        $router->put('/adscripciones/@id:[0-9]+', [ new AdscripcionController($app), 'update' ]);
        $router->delete('/adscripciones/@id:[0-9]+', [ new AdscripcionController($app), 'destroy' ]);

        // --- Edificios ---
        $router->get('/edificios', [ new EdificioController($app), 'index' ]);
        $router->post('/edificios', [ new EdificioController($app), 'store' ]);
        $router->put('/edificios/@id:[0-9]+', [ new EdificioController($app), 'update' ]);
        $router->delete('/edificios/@id:[0-9]+', [ new EdificioController($app), 'destroy' ]);

        // --- Espacios ---
        $router->get('/espacios', [ new EspacioController($app), 'index' ]);
        $router->post('/espacios', [ new EspacioController($app), 'store' ]);
        $router->put('/espacios/@id:[0-9]+', [ new EspacioController($app), 'update' ]);
        $router->delete('/espacios/@id:[0-9]+', [ new EspacioController($app), 'destroy' ]);
        
        // Asignar Responsable
        $router->post('/espacios/@id:[0-9]+/responsable', [ new EspacioController($app), 'asignarResponsable' ]);

    }, [ JwtMiddleware::class, AdminOrSecretariaMiddleware::class ]); // Protección JWT y Rol para Estructura

    // ========================================================================
    // MÓDULO 5: GESTIÓN DE BIENES
    // ========================================================================
    $router->group('/bienes', function() use ($router, $app) {
        $router->get('', [ new BienController($app), 'index' ]);
        $router->post('', [ new BienController($app), 'store' ]); //crear bien
        $router->put('/@id:[0-9]+', [ new BienController($app), 'update' ]); //actualizar bien
        $router->patch('/@id:[0-9]+/estado', [ new BienController($app), 'cambiarEstado' ]); //cambiar estado de un bien
        $router->get('/@id:[0-9]+/etiqueta', [ new BienController($app), 'etiqueta' ]); //generar etiqueta imprimible
    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // MÓDULO 6: GESTIÓN DE PRÉSTAMOS
    // ========================================================================
    $router->group('/prestamos', function() use ($router, $app) {
        // RF-032: Listar préstamos con filtros (estado, tipo, solicitante)
        $router->get('', [ new PrestamoController($app), 'index' ]);

        // RF-070 / RF-073: Crear solicitud de préstamo (entre_profesores genera notificación via trigger BD)
        $router->post('', [ new PrestamoController($app), 'store' ]);

        // RF-033: Imprimir formulario (y aprobar automáticamente)
        $router->patch('/@id:[0-9]+/imprimir', [ new PrestamoController($app), 'imprimir' ]);

        // RF-034: Cancelar préstamo
        $router->patch('/@id:[0-9]+/cancelar', [ new PrestamoController($app), 'cancelar' ]);

        // RF-035: Registrar devolución
        $router->patch('/@id:[0-9]+/devolver', [ new PrestamoController($app), 'devolver' ]);

    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // MÓDULO 7: NOTIFICACIONES
    // ========================================================================
    $router->group('/notificaciones', function() use ($router, $app) {
        // RF-038: Listar notificaciones del usuario (?usuario_id=X&leida=false)
        $router->get('', [ new NotificacionController($app), 'index' ]);

        // RF-039: Marcar una notificación como leída
        $router->patch('/@id:[0-9]+/leer', [ new NotificacionController($app), 'marcarLeida' ]);

        // Marcar TODAS como leídas (?usuario_id=X)
        $router->patch('/leer-todas', [ new NotificacionController($app), 'marcarTodasLeidas' ]);

        // RF-040: Enviar email de notificación
        $router->post('/enviar-email', [ new NotificacionController($app), 'enviarEmail' ]);

    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // MÓDULO 8: REPORTES Y PDFs
    // ========================================================================
    $router->group('/reportes', function() use ($router, $app) {
        // RF-041: Resguardo Individual PDF
        $router->get('/resguardo/@id:[0-9]+', [ new ReporteController($app), 'resguardoIndividual' ]);

        // RF-042: Movimientos Internos PDF
        $router->post('/movimientos', [ new ReporteController($app), 'movimientosInternos' ]);

        // RF-043 + RF-044: Inventario por Espacio o Edificio (PDF o Excel)
        // ?tipo=espacio&id=1&formato=pdf  |  ?tipo=edificio&id=2&formato=excel
        $router->get('/inventario', [ new ReporteController($app), 'inventarioPorUbicacion' ]);

        // RF-036 + RF-037: Comprobante de Préstamo PDF (complementa Módulo 6)
        $router->get('/prestamo/@id:[0-9]+', [ new ReporteController($app), 'comprobantePrestamo' ]);

    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // ROL 4: PROFESOR (Módulos 2, 3 y 4)
    // ========================================================================
    // Las rutas apuntan a los controladores unificados que ya tienen el scope dinámico 
    // pero permiten separar claramente la capa HTTP para RF-067, 068, 070.
    $router->group('/profesor', function() use ($router, $app) {

        // Módulo 2: Consulta de Espacios (RF-067)
        // Ejemplo: GET /api/profesor/mis-espacios
        $router->get('/mis-espacios', [ new EspacioController($app), 'index' ]);

        // Módulo 3: Vista de Bienes por Contexto Dual (RF-068 y RF-068b)
        // Ejemplo Mis Espacios: ?contexto_resguardo=edificio
        // Ejemplo Mi Cubículo:  ?contexto_resguardo=carrera
        $router->get('/bienes', [ new BienController($app), 'index' ]);

        // Módulo 4: Solicitud de Préstamos entre Profesores (RF-070 al RF-074)
        $router->post('/prestamos', [ new PrestamoController($app), 'store' ]);
        $router->get('/prestamos', [ new PrestamoController($app), 'index' ]);

    }, [ JwtMiddleware::class ]);

    // ========================================================================
    // ROL 2: DIRECTOR (Solo Lectura) 
    // ========================================================================
    // Las siguientes rutas satisfacen el mapa exclusivo para el frontend del Director.
    // Todas interceptadas por DirectorReadOnlyMiddleware que destruye cualquier no-GET.
    $router->group('/director', function() use ($router, $app) {

        // FASE 2: Módulo 2 - Consulta de Catálogos (RF-048)
        $router->get('/catalogos/series', [ new CatalogoController($app), 'getSeries' ]);
        $router->get('/catalogos/familias', [ new CatalogoController($app), 'getFamilias' ]);
        $router->get('/catalogos/articulos', [ new CatalogoController($app), 'getArticulos' ]);
        $router->get('/catalogos/marcas', [ new MarcaModeloController($app), 'getMarcas' ]);
        $router->get('/catalogos/modelos', [ new MarcaModeloController($app), 'getModelos' ]);

        // Acceso indirecto a listados para los combos de filtros
        $router->get('/estructura/adscripciones', [ new AdscripcionController($app), 'index' ]);
        $router->get('/estructura/edificios', [ new EdificioController($app), 'index' ]);
        $router->get('/estructura/espacios', [ new EspacioController($app), 'index' ]);

        // FASE 2: Módulo 3 - Visión del Inventario Total (RF-049 y RF-050)
        // Al no ser rol 'profesor', BienController saltará el candado y verá el global
        $router->get('/bienes', [ new BienController($app), 'index' ]);
        $router->get('/bienes/@id:[0-9]+', [ new BienController($app), 'show' ]); // En caso de requerir el detalle singular
        // FASE 3: Módulo 4 - Fiscalización y Auditoría (RF-051)
        // Permisos para invocar lectura de documentos PDF de resguardos e inventarios.
        // Al correr bajo GET, superan el ReadOnlyMiddleware.
        $router->get('/reportes/inventario', [ new ReporteController($app), 'inventarioPorUbicacion' ]);
        $router->get('/reportes/resguardo/@id:[0-9]+', [ new ReporteController($app), 'resguardoIndividual' ]);
        $router->get('/reportes/prestamo/@id:[0-9]+', [ new ReporteController($app), 'comprobantePrestamo' ]);

    }, [ JwtMiddleware::class, DirectorReadOnlyMiddleware::class ]);

}, [ CorsMiddleware::class, SecurityHeadersMiddleware::class ]);