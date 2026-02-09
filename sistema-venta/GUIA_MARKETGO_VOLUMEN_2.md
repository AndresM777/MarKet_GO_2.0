# 📚 GUÍA PARA PRINCIPIANTES - MARKETGO VOLUMEN 2

> **Continuación: Controladores, Vistas, Comandos, Sincronización y Troubleshooting**

---

## 8. CONTROLADORES EXPLICADOS EN DETALLE

### 8.1 ProveedorController.php - Gestión de Proveedores

**Ubicación:** `app/Http/Controllers/ProveedorController.php`

#### Método: index() - Listar Proveedores

```php
public function index(Request $request)
{
    // 1. Obtener parámetro de búsqueda (si existe)
    $buscar = $request->get('buscar');
    
    // 2. Consulta base
    $query = Proveedor::query();
    
    // 3. Si hay búsqueda, filtrar
    if ($buscar) {
        $query->where(function($q) use ($buscar) {
            $q->where('id_proveedor', 'ILIKE', "%{$buscar}%")
              ->orWhere('prv_nombre', 'ILIKE', "%{$buscar}%")
              ->orWhere('prv_ruc', 'ILIKE', "%{$buscar}%")
              ->orWhere('prv_telefono', 'ILIKE', "%{$buscar}%")
              ->orWhere('prv_celular', 'ILIKE', "%{$buscar}%");
        });
    }
    
    // 4. Ordenar y paginar (15 por página)
    $proveedores = $query->orderBy('id_proveedor', 'DESC')
                         ->paginate(15);
    
    // 5. Retornar vista con datos
    return view('proveedores.index', compact('proveedores', 'buscar'));
}
```

**Explicación:**
- `ILIKE` = búsqueda sin importar mayúsculas/minúsculas (PostgreSQL)
- `paginate(15)` = divide en páginas de 15 elementos
- `compact('proveedores')` = pasa variable `$proveedores` a la vista

#### Método: store() - Guardar Nuevo Proveedor

```php
public function store(Request $request)
{
    // PASO 1: VALIDAR DATOS
    $validated = $request->validate([
        'prv_nombre' => 'required|string|max:60',
        'prv_ruc' => [
            'required',
            'string',
            'size:13',                           // Exactamente 13 caracteres
            'unique:proveedores,prv_ruc',        // No puede repetirse
            'regex:/^[0-9]{10}001$/'             // 10 dígitos + 001
        ],
        'prv_telefono' => 'required|string|size:9|regex:/^[0-9]{9}$/',
        'prv_celular' => 'required|string|size:10|regex:/^[0-9]{10}$/',
        'prv_email' => 'required|email|max:60',
        'prv_direccion' => 'required|string|max:60',
        'id_ciudad' => 'required|exists:ciudades,id_ciudad',
        'latitud' => 'nullable|numeric|between:-90,90',
        'longitud' => 'nullable|numeric|between:-180,180',
    ], [
        // Mensajes personalizados en español
        'prv_ruc.regex' => 'El RUC debe contener 13 dígitos y terminar en 001.',
        'prv_telefono.size' => 'El teléfono debe tener exactamente 9 dígitos.',
        // ...
    ]);
    
    // PASO 2: GENERAR CÓDIGO AUTOMÁTICO
    $ultimoProveedor = DB::table('proveedores')
        ->orderByRaw("CAST(SUBSTRING(id_proveedor FROM '[0-9]+') AS INTEGER) DESC")
        ->first();
    
    $nuevoNumero = $ultimoProveedor 
        ? ((int) filter_var($ultimoProveedor->id_proveedor, FILTER_SANITIZE_NUMBER_INT)) + 1
        : 1;
    
    $nuevoCodigo = 'PRV' . str_pad($nuevoNumero, 4, '0', STR_PAD_LEFT);
    // Resultado: PRV0001, PRV0002, PRV0003...
    
    // PASO 3: GUARDAR EN BASE DE DATOS (con transacción)
    DB::beginTransaction();
    try {
        $proveedor = Proveedor::create([
            'id_proveedor' => $nuevoCodigo,
            'prv_nombre' => strtoupper($validated['prv_nombre']),
            'prv_ruc' => $validated['prv_ruc'],
            'prv_telefono' => $validated['prv_telefono'],
            'prv_celular' => $validated['prv_celular'],
            'prv_email' => strtolower($validated['prv_email']),
            'prv_direccion' => strtoupper($validated['prv_direccion']),
            'id_ciudad' => $validated['id_ciudad'],
            'estado_prv' => 'ACT'
        ]);
        
        // PASO 4: GUARDAR COORDENADAS GPS (si existen)
        if ($request->filled('latitud') && $request->filled('longitud')) {
            Proveedor::setUbicacionGPS(
                $nuevoCodigo,
                $validated['latitud'],
                $validated['longitud']
            );
        }
        
        DB::commit();
        
        // PASO 5: REDIRIGIR CON MENSAJE DE ÉXITO
        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor creado exitosamente.');
            
    } catch (\Exception $e) {
        DB::rollBack();
        return back()->withErrors(['error' => 'Error al guardar: ' . $e->getMessage()])
                    ->withInput();
    }
}
```

**Conceptos Clave:**

**1. Transacciones (DB::beginTransaction())**
```php
DB::beginTransaction();  // Inicia transacción
try {
    // Operaciones...
    DB::commit();  // Si todo OK, confirma cambios
} catch (\Exception $e) {
    DB::rollBack();  // Si hay error, deshace TODO
}
```
**¿Por qué?** Si falla guardar el GPS, también se reversa el proveedor.

**2. Validación**
```php
'prv_ruc' => 'required|unique:proveedores,prv_ruc|size:13'
```
- `required` = obligatorio
- `unique:tabla,columna` = no puede repetirse
- `size:13` = exactamente 13 caracteres

**3. Flash Messages**
```php
return redirect()->route('proveedores.index')
    ->with('success', 'Mensaje');
```
En la vista:
```blade
@if(session('success'))
    <div class="alert alert-success">{{ session('success') }}</div>
@endif
```

### 8.2 FacturaController.php - Punto de Venta

#### Método: create() - Cargar POS

```php
public function create()
{
    // 1. Obtener productos disponibles (con stock)
    $productos = DB::table('v_productos_con_stock')
        ->where('estado_pro', 'ACT')
        ->where('pb_stock_disponible', '>', 0)
        ->get();
    
    // 2. Obtener bodegas
    $bodegas = Bodega::where('estado_bod', 'ACT')->get();
    
    // 3. Obtener clientes frecuentes
    $clientes = Cliente::activos()->limit(100)->get();
    
    // 4. Obtener QR de transferencia (si existe)
    $qrTransferencia = public_path('images/qr-transferencia.png');
    
    return view('facturas.create', compact('productos', 'bodegas', 'clientes', 'qrTransferencia'));
}
```

#### Método: store() - Procesar Venta

```php
public function store(Request $request)
{
    // 1. Validar datos
    $validated = $request->validate([
        'id_cliente' => 'required|exists:clientes,id_cliente',
        'productos' => 'required|json',
        'fac_forma_pago' => 'required|in:EFE,TRA,FPE',
        'fac_total' => 'required|numeric|min:0',
    ]);
    
    // 2. Decodificar productos JSON
    $productos = json_decode($validated['productos'], true);
    
    // 3. Obtener usuario autenticado
    $cajero = auth()->user()->usuario;
    
    // 4. Ejecutar Stored Procedure
    DB::beginTransaction();
    try {
        $resultado = DB::select("
            SELECT sp_crear_factura(?, ?, ?, ?, ?) as factura_id
        ", [
            $validated['id_cliente'],
            json_encode($productos),
            'BOD0001',  // Bodega por defecto
            $cajero,
            $validated['fac_total']
        ]);
        
        $facturaId = $resultado[0]->factura_id;
        
        DB::commit();
        
        // 5. Retornar JSON si es AJAX
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'factura_id' => $facturaId,
                'pdf_url' => route('facturas.pdf', $facturaId),
                'ticket_url' => route('facturas.ticket', $facturaId)
            ]);
        }
        
        // 6. O redirigir si es formulario normal
        return redirect()->route('facturas.show', $facturaId)
            ->with('success', 'Factura creada exitosamente');
            
    } catch (\Exception $e) {
        DB::rollBack();
        
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
        
        return back()->withErrors(['error' => $e->getMessage()]);
    }
}
```

**Conceptos:**

**1. JSON en Request**
```php
// JavaScript envía:
{
  "productos": "[{\"id\":\"PROD001\",\"cantidad\":2}]"
}

// PHP decodifica:
$productos = json_decode($request->productos, true);
// Resultado: array con productos
```

**2. AJAX vs Formulario Normal**
```php
if ($request->expectsJson()) {
    return response()->json(['data' => ...]);
} else {
    return redirect()->route(...);
}
```

**3. Stored Procedures desde Laravel**
```php
$resultado = DB::select("SELECT sp_crear_factura(?, ?, ?) as id", [$param1, $param2]);
$id = $resultado[0]->id;
```

---

## 9. VISTAS BLADE EXPLICADAS

### 9.1 Layouts - Plantilla Base

**Archivo:** `resources/views/layouts/app.blade.php`

```blade
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'MarketGo')</title>
    
    {{-- Bootstrap CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    
    {{-- CSS personalizado --}}
    @stack('styles')
</head>
<body>
    {{-- NAVBAR --}}
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="{{ route('dashboard') }}">
                <i class="bi bi-shop"></i> MarketGo
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('proveedores.index') }}">
                            <i class="bi bi-truck"></i> Proveedores
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('productos.index') }}">
                            <i class="bi bi-box"></i> Productos
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('clientes.index') }}">
                            <i class="bi bi-people"></i> Clientes
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('facturas.create') }}">
                            <i class="bi bi-cash-register"></i> Facturar
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle"></i> {{ auth()->user()->usuario }}
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="dropdown-item">
                                        <i class="bi bi-box-arrow-right"></i> Cerrar Sesión
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    
    {{-- CONTENIDO PRINCIPAL --}}
    <main class="container-fluid py-4">
        {{-- Mensajes Flash --}}
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        
        {{-- Aquí se inserta el contenido de cada página --}}
        @yield('content')
    </main>
    
    {{-- Bootstrap JS --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    {{-- Scripts personalizados --}}
    @stack('scripts')
</body>
</html>
```

**Sintaxis Blade:**

| Directiva | Descripción | Ejemplo |
|-----------|-------------|---------|
| `@yield('nombre')` | Espacio para contenido | `@yield('content')` |
| `@section('nombre')...@endsection` | Define contenido | En páginas hijas |
| `@extends('layout')` | Hereda de layout | `@extends('layouts.app')` |
| `{{ $variable }}` | Imprimir variable escapada | `{{ $proveedor->prv_nombre }}` |
| `{!! $html !!}` | Imprimir HTML sin escapar | `{!! $descripcion !!}` |
| `@if...@endif` | Condicional | `@if($activo) ... @endif` |
| `@foreach...@endforeach` | Bucle | `@foreach($items as $item)` |
| `@csrf` | Token CSRF (seguridad) | En formularios POST |
| `@stack('nombre')` | Espacio para push | Scripts/styles |
| `@push('nombre')...@endpush` | Añadir a stack | En páginas |

### 9.2 Vista de Lista - proveedores/index.blade.php

```blade
@extends('layouts.app')

@section('title', 'Proveedores - MarketGo')

@section('content')
<div class="row">
    <div class="col-12">
        <div class="card shadow">
            <div class="card-header bg-primary text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-truck"></i> Gestión de Proveedores
                    </h5>
                    <a href="{{ route('proveedores.create') }}" class="btn btn-light btn-sm">
                        <i class="bi bi-plus-circle"></i> Nuevo Proveedor
                    </a>
                </div>
            </div>
            
            <div class="card-body">
                {{-- Formulario de búsqueda --}}
                <form method="GET" action="{{ route('proveedores.index') }}" class="mb-3">
                    <div class="input-group">
                        <input type="text" 
                               name="buscar" 
                               class="form-control" 
                               placeholder="Buscar por nombre, RUC, teléfono..."
                               value="{{ $buscar ?? '' }}">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-search"></i> Buscar
                        </button>
                        @if($buscar)
                            <a href="{{ route('proveedores.index') }}" class="btn btn-secondary">
                                <i class="bi bi-x-circle"></i> Limpiar
                            </a>
                        @endif
                    </div>
                </form>
                
                {{-- Tabla de proveedores --}}
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Razón Social</th>
                                <th>RUC</th>
                                <th>Teléfono</th>
                                <th>Celular</th>
                                <th>Email</th>
                                <th>Ciudad</th>
                                <th>Estado</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($proveedores as $proveedor)
                                <tr>
                                    <td><code>{{ $proveedor->id_proveedor }}</code></td>
                                    <td>{{ $proveedor->prv_nombre }}</td>
                                    <td>{{ $proveedor->prv_ruc }}</td>
                                    <td>{{ $proveedor->prv_telefono }}</td>
                                    <td>{{ $proveedor->prv_celular }}</td>
                                    <td>{{ $proveedor->prv_email }}</td>
                                    <td>{{ $proveedor->ciudad->ciu_descripcion ?? 'N/A' }}</td>
                                    <td>
                                        @if($proveedor->estado_prv === 'ACT')
                                            <span class="badge bg-success">Activo</span>
                                        @else
                                            <span class="badge bg-danger">Inactivo</span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="{{ route('proveedores.show', $proveedor->id_proveedor) }}" 
                                               class="btn btn-info"
                                               title="Ver">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="{{ route('proveedores.edit', $proveedor->id_proveedor) }}" 
                                               class="btn btn-warning"
                                               title="Editar">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" 
                                                  action="{{ route('proveedores.destroy', $proveedor->id_proveedor) }}"
                                                  onsubmit="return confirm('¿Estás seguro?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-danger" title="Eliminar">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-muted">
                                        <i class="bi bi-inbox"></i> No hay proveedores registrados
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                
                {{-- Paginación --}}
                <div class="d-flex justify-content-end">
                    {{ $proveedores->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
```

**Explicación:**

**1. `@forelse...@empty...@endforelse`**
```blade
@forelse($items as $item)
    {{-- Si HAY items --}}
    <li>{{ $item }}</li>
@empty
    {{-- Si NO hay items --}}
    <p>No hay datos</p>
@endforelse
```

**2. Operador de Fusión Null `??`**
```blade
{{ $proveedor->ciudad->ciu_descripcion ?? 'N/A' }}
```
Si `$proveedor->ciudad` es null, muestra 'N/A'

**3. `@method('DELETE')`**
```blade
<form method="POST" action="...">
    @csrf
    @method('DELETE')  {{-- Simula petición DELETE --}}
</form>
```
HTML solo soporta GET y POST, Laravel simula DELETE/PUT.

---

## 10. COMANDOS ARTISAN EXPLICADOS

### 10.1 SyncDaemon.php - Sincronización en Tiempo Real

**Ubicación:** `app/Console/Commands/SyncDaemon.php`

**¿Qué hace?**  
Ejecuta sincronización cada X segundos automáticamente.

**Uso:**
```bash
php artisan sync:daemon --only-invoices --interval=3
```

**Código Simplificado:**
```php
<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class SyncDaemon extends Command
{
    protected $signature = 'sync:daemon 
                            {--only-invoices : Solo facturas}
                            {--only-stock : Solo stock}
                            {--interval=5 : Segundos entre ciclos}';
    
    protected $description = 'Sincronización en tiempo real';
    
    public function handle()
    {
        $interval = (int) $this->option('interval');
        $ciclo = 1;
        
        $this->info("🔄 Sincronización iniciada (cada {$interval}s)");
        $this->info("Presiona Ctrl+C para detener");
        
        while (true) {
            $this->line("━━━ Ciclo #{$ciclo} - " . now()->format('H:i:s') . " ━━━");
            
            try {
                // 1. Sincronizar a Firebase
                if ($this->option('only-invoices')) {
                    $this->syncInvoices();
                } elseif ($this->option('only-stock')) {
                    $this->syncStock();
                } else {
                    $this->syncAll();
                }
                
                // 2. Sincronizar desde Firebase (inverso)
                $this->syncFromFirebase();
                
                $this->info("✓ Ciclo completado");
                
            } catch (\Exception $e) {
                $this->error("✗ Error: " . $e->getMessage());
            }
            
            $ciclo++;
            sleep($interval);  // Esperar X segundos
        }
    }
    
    private function syncInvoices()
    {
        $this->line("   ▼ Sincronizando facturas...");
        
        // Obtener facturas nuevas/modificadas
        $facturas = DB::table('facturas')
            ->where('updated_at', '>=', now()->subSeconds(10))
            ->get();
        
        foreach ($facturas as $factura) {
            // Enviar a Firebase
            $firebase = app('firebase.database');
            $firebase->getReference('invoices/' . $factura->fac_numero)
                    ->set([
                        'cliente' => $factura->id_cliente,
                        'total' => $factura->fac_total,
                        'fecha' => $factura->fac_fecha,
                        // ...
                    ]);
        }
        
        $this->info("   ✓ {$facturas->count()} facturas sincronizadas");
    }
}
```

**Conceptos:**

**1. Signature (definir comando y opciones)**
```php
protected $signature = 'nombre:comando
                        {argumento : Descripción}
                        {--opcion : Descripción}
                        {--opcion=default : Con valor}';
```

**2. Opciones**
```php
$this->option('nombre-opcion');  // Obtener valor de opción
$this->argument('nombre-arg');    // Obtener valor de argumento
```

**3. Output**
```php
$this->info('Mensaje azul');
$this->error('Mensaje rojo');
$this->warn('Mensaje amarillo');
$this->line('Mensaje normal');
```

### 10.2 SyncProductsToFirebase.php

```php
class SyncProductsToFirebase extends Command
{
    protected $signature = 'sync:products {--bodega=BOD0002}';
    protected $description = 'Sincronizar productos a Firebase';
    
    public function handle()
    {
        $bodega = $this->option('bodega');
        
        $this->info("Sincronizando productos de bodega {$bodega}...");
        
        // 1. Obtener productos con stock
        $productos = DB::table('v_productos_con_stock')
            ->where('id_bodega', $bodega)
            ->where('estado_pro', 'ACT')
            ->get();
        
        // 2. Conectar a Firebase
        $firebase = app('firebase.database');
        $ref = $firebase->getReference('products');
        
        // 3. Construir estructura
        $data = [];
        foreach ($productos as $producto) {
            $data[$producto->id_producto] = [
                'nombre' => $producto->pro_descripcion,
                'codigo_barras' => $producto->pro_codigo_barras,
                'precio' => (float) $producto->pro_precio_venta,
                'stock' => (float) $producto->pb_stock_disponible,
                'imagen' => $producto->pro_imagen ?? '',
                'categoria' => $producto->categoria->cat_descripcion ?? '',
                'updated_at' => now()->toIso8601String(),
            ];
        }
        
        // 4. Enviar a Firebase (sobrescribe todo)
        $ref->set($data);
        
        $this->info("✓ {$productos->count()} productos sincronizados");
        
        return 0;  // Exit code: 0 = éxito
    }
}
```

**Registro del Comando:**

En `app/Console/Kernel.php`:
```php
protected $commands = [
    Commands\SyncDaemon::class,
    Commands\SyncProductsToFirebase::class,
    // ...
];
```

---

Continuaré en el siguiente mensaje con Sincronización, JavaScript, Deployment y Troubleshooting...
