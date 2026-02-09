<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\OrdenCompraController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\ContabilidadController;

// ========================================
// RUTA RAÍZ - Redirige al login
// ========================================
Route::get('/', function () {
    return redirect()->route('login');
});

// ========================================
// AUTENTICACIÓN (Personal de sitio)
// ========================================
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ========================================
// RUTAS PROTEGIDAS (Solo personal autenticado)
// ========================================
Route::middleware('auth')->group(function () {

    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // RF1: Gestión de Proveedores
    Route::resource('proveedores', ProveedorController::class);
    Route::post('/proveedores/migrar-mongo', [ProveedorController::class, 'migrarAMongo'])->name('proveedores.migrar-mongo');

    // RF2: Gestión de Productos
    Route::resource('productos', ProductoController::class);
    Route::post('/productos/migrar-mongo', [ProductoController::class, 'migrarAMongo'])->name('productos.migrar-mongo');

    // API: Obtener productos por proveedor (para órdenes de compra)
    Route::get('/api/productos/proveedor/{id}', [ProductoController::class, 'porProveedor'])->name('api.productos.proveedor');

    // API: Ajustes - Buscar productos por bodega
    Route::get('/api/ajustes/buscar-productos', [\App\Http\Controllers\AjusteController::class, 'buscarProductos'])->name('api.ajustes.buscar-productos');
    Route::get('/api/ajustes/inventario-bodega', [\App\Http\Controllers\AjusteController::class, 'inventarioBodega'])->name('api.ajustes.inventario-bodega');

    // RF3: Gestión de Clientes
    // IMPORTANTE: Rutas específicas ANTES del resource
    Route::get('/clientes/buscar-por-cedula', [ClienteController::class, 'buscarPorCedula'])->name('clientes.buscar-cedula');
    Route::get('/clientes/{id}/datos', [ClienteController::class, 'getDatos'])->name('clientes.datos');
    Route::resource('clientes', ClienteController::class);
    Route::post('/clientes/migrar-mongo', [ClienteController::class, 'migrarAMongo'])->name('clientes.migrar-mongo');


    // ========================================
    // RF5: GESTIÓN DE ÓRDENES DE COMPRA
    // ========================================

    // Rutas principales CRUD
    Route::resource('compras', OrdenCompraController::class);
    Route::post('/compras/migrar-mongo', [OrdenCompraController::class, 'migrarAMongo'])->name('compras.migrar-mongo');

    // Ruta para anular una orden
    Route::post('compras/{compra}/anular', [OrdenCompraController::class, 'anular'])
        ->name('compras.anular');

    // Ruta para aprobar una orden (solo admin)
    Route::post('compras/{compra}/aprobar', [OrdenCompraController::class, 'aprobar'])
        ->name('compras.aprobar');

    // Ruta para generar PDF general (todas las órdenes con filtros)
    Route::get('compras-pdf', [OrdenCompraController::class, 'pdf'])
        ->name('compras.pdf');

    // Ruta para generar PDF de una orden específica
    Route::get('compras/{compra}/pdf', [OrdenCompraController::class, 'pdfOrden'])
        ->name('compras.pdf-orden');

    // ========================================
    // RF4: GESTIÓN DE FACTURAS (Stored Procedures)
    // ========================================

    // IMPORTANTE: Rutas específicas ANTES de las genéricas
    Route::get('/facturas/productos-disponibles', [FacturaController::class, 'productosDisponibles'])->name('facturas.productos-disponibles');
    Route::get('/facturas/create', [FacturaController::class, 'create'])->name('facturas.create');
    Route::get('/facturas', [FacturaController::class, 'index'])->name('facturas.index');
    Route::post('/facturas', [FacturaController::class, 'store'])->name('facturas.store');
    Route::get('/facturas/{id}/pdf', [FacturaController::class, 'descargarPDF'])->name('facturas.pdf');
    Route::get('/facturas/{id}', [FacturaController::class, 'show'])->name('facturas.show');
    Route::post('/facturas/{id}/anular', [FacturaController::class, 'anular'])->name('facturas.anular');
    Route::post('/facturas/migrar-mongo', [FacturaController::class, 'migrarAMongo'])->name('facturas.migrar-mongo');

    // Impresión térmica POS con diseño Premium (PDF 80mm)
    Route::get('/facturas/{id}/ticket', [FacturaController::class, 'imprimirTicket'])->name('facturas.ticket');
    Route::post('/facturas/{id}/imprimir-directo', [\App\Http\Controllers\ImpresionController::class, 'imprimirDirecto'])->name('facturas.imprimir-directo');

    // ========================================
    // RECEPCIONES DE MERCADERÍA (Stock +)
    // ========================================
    Route::get('/recepciones', [\App\Http\Controllers\RecepcionController::class, 'index'])->name('recepciones.index');
    Route::post('/recepciones', [\App\Http\Controllers\RecepcionController::class, 'store'])->name('recepciones.store');
    Route::get('/recepciones/{id}', [\App\Http\Controllers\RecepcionController::class, 'show'])->name('recepciones.show');
    Route::post('/recepciones/{id}/confirmar', [\App\Http\Controllers\RecepcionController::class, 'confirmar'])->name('recepciones.confirmar');
    Route::post('/recepciones/{id}/anular', [\App\Http\Controllers\RecepcionController::class, 'anular'])->name('recepciones.anular');

    // ========================================
    // ENTREGAS DE MERCADERÍA (Stock -)
    // ========================================
    Route::get('/entregas', [\App\Http\Controllers\EntregaController::class, 'index'])->name('entregas.index');
    Route::get('/entregas/{id}', [\App\Http\Controllers\EntregaController::class, 'show'])->name('entregas.show');

    // ========================================
    // AJUSTES DE INVENTARIO Y TRANSFERENCIAS
    // ========================================
    Route::get('/ajustes', [\App\Http\Controllers\AjusteController::class, 'index'])->name('ajustes.index');
    Route::get('/ajustes/create', [\App\Http\Controllers\AjusteController::class, 'create'])->name('ajustes.create');
    Route::post('/ajustes', [\App\Http\Controllers\AjusteController::class, 'store'])->name('ajustes.store');
    Route::get('/ajustes/transferencia', [\App\Http\Controllers\AjusteController::class, 'transferencia'])->name('ajustes.transferencia');
    Route::post('/ajustes/transferencia', [\App\Http\Controllers\AjusteController::class, 'storeTransferencia'])->name('ajustes.transferencia.store');
    Route::get('/ajustes/{id}', [\App\Http\Controllers\AjusteController::class, 'show'])->name('ajustes.show');

    // ========================================
    // CONTABILIDAD (Asientos y Cuentas)
    // ========================================
    Route::get('/contabilidad', [ContabilidadController::class, 'index'])->name('contabilidad.index');
    Route::get('/contabilidad/cuentas', [ContabilidadController::class, 'cuentas'])->name('contabilidad.cuentas');
    Route::get('/contabilidad/asiento/{id}', [ContabilidadController::class, 'show'])->name('contabilidad.show');
});
