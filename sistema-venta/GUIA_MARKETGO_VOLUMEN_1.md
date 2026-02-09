# 📚 GUÍA PARA PRINCIPIANTES - MARKETGO

> **Explicación completa del proyecto desde CERO - Sin asumir conocimientos previos**

---

## 📖 TABLA DE CONTENIDOS

1. [¿Qué es MarketGo?](#1-qué-es-marketgo)
2. [Conceptos Básicos que Necesitas Entender](#2-conceptos-básicos-que-necesitas-entender)
3. [Tecnologías Usadas (Explicadas)](#3-tecnologías-usadas-explicadas)
4. [Estructura de Archivos](#4-estructura-de-archivos)
5. [Base de Datos Explicada](#5-base-de-datos-explicada)
6. [Cómo Funciona el Sistema](#6-cómo-funciona-el-sistema)
7. [Cada Archivo Importante Explicado](#7-cada-archivo-importante-explicado)
8. [Cómo Usar el Sistema](#8-cómo-usar-el-sistema)
9. [Errores Comunes y Cómo Solucionarlos](#9-errores-comunes-y-cómo-solucionarlos)

---

## 1. ¿QUÉ ES MARKETGO?

### 1.1 En Palabras Simples

**MarketGo** es un sistema computarizado para administrar una tienda o negocio. 

Imagina que tienes una tienda física. Normalmente necesitarías:
- 📓 Un cuaderno para anotar qué productos tienes
- 📋 Otro para registrar proveedores (de quién compras)
- 💵 Otro para las ventas (facturas)
- 📦 Control de cuántos productos hay en tu bodega

**MarketGo hace todo esto pero en la computadora**, más rápido, más organizado y sin errores de escritura.

### 1.2 ¿Qué Puedes Hacer con MarketGo?

| Función | ¿Qué Hace? | Ejemplo Real |
|---------|-----------|--------------|
| **Gestión de Proveedores** | Guardar información de tus proveedores | "Juan Pérez, Distribuidora ABC, teléfono: 0987654321, dirección en el mapa" |
| **Gestión de Productos** | Registrar qué vendes | "Coca-Cola 2L, precio $2.50, código de barras 7501234567890" |
| **Gestión de Clientes** | Guardar datos de quién te compra | "María López, cédula 1234567890, cliente frecuente con 10% descuento" |
| **Órdenes de Compra** | Pedir mercadería a proveedores | "Comprar 100 Coca-Colas a Distribuidora ABC por $200" |
| **Facturación (POS)** | Vender y entregar tickets | "Venta a María: 2 Coca-Colas = $5, pago en efectivo, recibió $10, cambio $5" |
| **Control de Inventario** | Saber cuántos productos te quedan | "Coca-Cola 2L: Quedan 45 en bodega principal, 20 en bodega secundaria" |
| **Sincronización Móvil** | Vender desde celular/tablet | Tu app móvil se actualiza automáticamente con precios y productos |

### 1.3 ¿Por Qué es Especial?

**MarketGo NO es solo un programa de tienda normal.** Tiene características avanzadas:

✅ **Multi-Bodega**: Puedes tener varias bodegas y controlar el stock de cada una  
✅ **Geo-localización GPS**: Puedes ver en un mapa dónde están tus proveedores y clientes  
✅ **Sincronización con App Móvil**: Tu app de celular se actualiza en tiempo real (usando Firebase)  
✅ **Análisis de Datos**: Guarda datos en MongoDB para hacer reportes y estadísticas avanzadas  
✅ **Contabilidad Automática**: Cada venta genera automáticamente un asiento contable  

---

## 2. CONCEPTOS BÁSICOS QUE NECESITAS ENTENDER

Antes de continuar, vamos a explicar algunos términos que usarás todo el tiempo:

### 2.1 ¿Qué es una Base de Datos?

**Definición Simple:**  
Es como un Excel gigante donde guardas información organizada en tablas.

**Ejemplo:**
```
Tabla: proveedores
┌──────────────┬─────────────────┬──────────────┬──────────────┐
│ id_proveedor │ prv_nombre      │ prv_telefono │ prv_email    │
├──────────────┼─────────────────┼──────────────┼──────────────┤
│ PRV0001      │ DISTRIBUIDORA A │ 098765432   │ dist@mail.com│
│ PRV0002      │ SUPERMERCADOS B │ 097654321   │ super@mail.com│
└──────────────┴─────────────────┴──────────────┴──────────────┘
```

**En MarketGo usamos PostgreSQL** como base de datos (es como Excel pero más potente).

### 2.2 ¿Qué es un Servidor?

**Definición:**  
Es una computadora (o programa) que "sirve" (ofrece) información a otras computadoras.

**En MarketGo:**
- Cuando abres tu navegador y pones `http://localhost:8080`
- El **servidor PHP** (que corre con `php -S 0.0.0.0:8080`) escucha en el puerto 8080
- Te "sirve" (muestra) las páginas del sistema

### 2.3 ¿Qué es una API?

**Definición Simple:**  
Una API es como un "menú de restaurante" de funciones que otros programas pueden usar.

**Ejemplo en MarketGo:**
```
GET /api/productos/proveedor/PRV0001
```
Esto significa: "Dame todos los productos del proveedor PRV0001"

La API responde con datos en formato JSON (texto estructurado):
```json
[
  {"id_producto": "PROD0001", "nombre": "Coca-Cola 2L", "precio": 2.50},
  {"id_producto": "PROD0002", "nombre": "Pepsi 2L", "precio": 2.30}
]
```

### 2.4 ¿Qué es Laravel?

**Definición:**  
Laravel es un **framework** (plantilla/estructura) para hacer sitios web en PHP más fácilmente.

**Analogía:**  
- Hacer un sitio web desde cero = Construir una casa ladrillo por ladrillo
- Usar Laravel = Usar bloques prefabricados (paredes, puertas ya hechas)

**Laravel te da:**
- ✅ Sistema de login ya hecho
- ✅ Conexión a base de datos simplificada
- ✅ Rutas organizadas (`/proveedores`, `/productos`)
- ✅ Plantillas HTML (Blade)

### 2.5 ¿Qué es MVC?

**MVC = Modelo-Vista-Controlador**

Es una forma de organizar el código en 3 partes:

| Parte | ¿Qué es? | Ejemplo en MarketGo |
|-------|----------|---------------------|
| **Modelo (M)** | Representa los datos | `Proveedor.php` - representa la tabla `proveedores` |
| **Vista (V)** | Lo que VE el usuario (HTML) | `proveedores/create.blade.php` - formulario para crear proveedor |
| **Controlador (C)** | Lógica de negocio, conecta M y V | `ProveedorController.php` - recibe el formulario, valida, guarda en BD |

**Flujo Completo:**
```
1. Usuario abre /proveedores/create
2. Navegador pide página al servidor
3. Laravel llama a ProveedorController@create
4. Controller prepara datos (ciudades para el dropdown)
5. Controller retorna Vista (create.blade.php)
6. Usuario ve el formulario HTML y lo llena
7. Usuario envía formulario (POST /proveedores)
8. Controller recibe datos, valida
9. Controller usa Modelo Proveedor para guardar en BD
10. Redirige a /proveedores con mensaje "Guardado exitosamente"
```

### 2.6 ¿Qué es un Stored Procedure?

**Definición:**  
Es como una "función" guardada EN la base de datos (no en PHP).

**¿Por qué usarlos?**
- Son MÁS RÁPIDOS (la BD es más eficiente)
- Más SEGUROS (la lógica está en la BD, no en código PHP que puede cambiar)

**Ejemplo:**
```sql
-- Esto es un stored procedure
CREATE OR REPLACE FUNCTION sp_crear_factura(
    p_cliente VARCHAR,
    p_productos JSON,
    p_total NUMERIC
) RETURNS INTEGER AS $$
BEGIN
    -- Aquí va la lógica compleja:
    -- 1. Insertar factura
    -- 2. Insertar detalle de productos
    -- 3. Descontar del stock
    -- 4. Generar asiento contable
    -- 5. Generar entrega
    RETURN factura_id;
END;
$$ LANGUAGE plpgsql;
```

En MarketGo, las operaciones críticas (facturar, anular, recibir compras) usan stored procedures.

### 2.7 ¿Qué es Firebase?

**Definición:**  
Firebase es un servicio de Google que funciona como una "base de datos en la nube" que se actualiza en tiempo real.

**Caso de uso en MarketGo:**
- Tu app móvil Flutter se conecta a Firebase
- Cuando cambias un producto en la web, Firebase se actualiza automáticamente
- La app móvil ve el cambio AL INSTANTE (sin refrescar)

**Analogía:**
- Base de datos normal = Buzón de correo (tienes que ir a revisar)
- Firebase = WhatsApp (te llegan los mensajes al instante)

### 2.8 ¿Qué es MongoDB?

**Definición:**  
Es una base de datos NO-SQL (no usa tablas como PostgreSQL).

**En MarketGo se usa para:**
- Análisis de datos (Business Intelligence)
- Guardar históricos
- Los datos se copian de PostgreSQL a MongoDB para hacer reportes sin afectar el sistema principal

---

## 3. TECNOLOGÍAS USADAS (EXPLICADAS)

### 3.1 Backend (Lo que NO ves, pero hace el trabajo)

#### PHP 8.2
**¿Qué es?**  
Lenguaje de programación para hacer sitios web dinámicos.

**¿Por qué PHP?**  
- Fácil de aprender
- Laravel está hecho en PHP
- Funciona en casi cualquier servidor

**Dónde está en MarketGo:**  
Todo el código en carpeta `app/` está en PHP.

#### Laravel 12
**¿Qué es?**  
Framework (estructura) para hacer aplicaciones web en PHP.

**Lo que Laravel nos da en MarketGo:**
- ✅ Rutas (`routes/web.php`)
- ✅ Controladores (`app/Http/Controllers/`)
- ✅ Modelos (`app/Models/`)
- ✅ Vistas (`resources/views/`)
- ✅ Comandos personalizados (`app/Console/Commands/`)
- ✅ Migraciones de BD (`database/migrations/`)

#### PostgreSQL 16
**¿Qué es?**  
Sistema de base de datos (donde se guardan TODOS los datos).

**Características:**
- Open source (gratis)
- Más potente que MySQL
- Soporta PostGIS (para GPS)

**En MarketGo:**
- Base de datos: `comercial`
- Usuario: `postgres`
- Contraseña: `1234`
- Puerto: `5432`

#### PostGIS
**¿Qué es?**  
Extensión de PostgreSQL para manejar coordenadas GPS.

**En MarketGo:**
- Guardamos ubicación de proveedores: `prv_ubicacion_gps`
- Guardamos ubicación de clientes: `cli_ubicacion_gps`
- Tipo de dato: `GEOGRAPHY(POINT)` - guarda latitud y longitud
- Podemos buscar "proveedores cercanos a 5km"

#### Composer
**¿Qué es?**  
Gestor de paquetes PHP (como npm para Node.js).

**Qué hace:**  
Descarga e instala librerías (código de otros programadores).

**En MarketGo usamos:**
- `laravel/framework` - Laravel
- `kreait/firebase-php` - Conectar con Firebase  
- `mongodb/laravel-mongodb` - Conectar con MongoDB
- `barryvdh/laravel-dompdf` - Generar PDFs

**Archivo:** `composer.json`

### 3.2 Frontend (Lo que SÍ ves en el navegador)

#### Blade
**¿Qué es?**  
Motor de plantillas de Laravel para generar HTML.

**Sintaxis:**
```blade
{{-- Esto es un comentario --}}
{{ $variable }}  {{-- Imprime variable escapada (segura) --}}
@if($condicion)
    <p>Es verdadero</p>
@endif

@foreach($proveedores as $proveedor)
    <li>{{ $proveedor->prv_nombre }}</li>
@endforeach
```

**Ventajas:**
- Más fácil que PHP puro
- Previene ataques XSS automáticamente
- Reutilización de código con layouts

**En MarketGo:**  
Todos los archivos `.blade.php` en `resources/views/`

#### Bootstrap 5.3
**¿Qué es?**  
Framework CSS (estilos) para hacer páginas web bonitas y responsivas.

**¿Qué significa "responsivo"?**  
Se adapta automáticamente al tamaño de la pantalla (celular, tablet, computadora).

**Clases que verás mucho:**
```html
<!-- Contenedor -->
<div class="container">
  
  <!-- Fila con columnas -->
  <div class="row">
    <!-- Columna de 12 espacios en celular, 6 en tablet/desktop -->
    <div class="col-12 col-md-6">
      Contenido
    </div>
  </div>
  
  <!-- Botones -->
  <button class="btn btn-primary">Guardar</button>
  <button class="btn btn-danger">Eliminar</button>
  
  <!-- Formularios -->
  <input type="text" class="form-control" placeholder="Nombre">
  
  <!-- Alertas -->
  <div class="alert alert-success">¡Guardado!</div>
</div>
```

#### Bootstrap Icons
**¿Qué es?**  
Iconos (símbolos) para usar en la interfaz.

**Uso:**
```html
<i class="bi bi-person"></i>  <!-- Icono de persona -->
<i class="bi bi-trash"></i>   <!-- Icono de basurero -->
<i class="bi bi-check-circle"></i>  <!-- Check ✓ -->
```

**En MarketGo:**  
Se usa en botones, menús, formularios para que sea más visual.

#### JavaScript ES6
**¿Qué es?**  
Lenguaje de programación que corre EN EL NAVEGADOR.

**¿Para qué?**  
- Validar formularios en tiempo real
- Hacer peticiones sin recargar página (AJAX)
- Cálculos dinámicos (total de factura)

**Ejemplo en MarketGo:**
```javascript
// Validación de RUC en tiempo real
document.getElementById('prv_ruc').addEventListener('input', function() {
    const valor = this.value;
    if (valor.length === 13 && valor.endsWith('001')) {
        // RUC válido: mostrar check verde
        mostrarMensaje('¡RUC válido!', 'success');
    } else {
        // RUC inválido: mostrar error rojo
        mostrarMensaje('Faltan ' + (13 - valor.length) + ' dígitos', 'danger');
    }
});
```

#### Leaflet.js
**¿Qué es?**  
Librería JavaScript para mostrar mapas interactivos.

**En MarketGo:**
- Formulario de proveedores: click en mapa para guardar ubicación GPS
- Formulario de clientes: lo mismo

**Cómo funciona:**
```javascript
// Crear mapa centrado en Quito
const map = L.map('map').setView([-0.1807, -78.4678], 13);

// Agregar tiles (imágenes del mapa) de OpenStreetMap
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

// Al hacer click, guardar coordenadas
map.on('click', function(e) {
    const lat = e.latlng.lat;
    const lng = e.latlng.lng;
    document.getElementById('latitud').value = lat;
    document.getElementById('longitud').value = lng;
});
```

### 3.3 Bases de Datos y Servicios

#### Firebase Realtime Database
**¿Qué es?**  
Base de datos en la nube de Google que se sincroniza en tiempo real.

**Estructura:**
```json
{
  "products": {
    "PROD0001": {
      "nombre": "Coca-Cola 2L",
      "precio": 2.50,
      "stock": 100
    },
    "PROD0002": {
      "nombre": "Pepsi 2L",
      "precio": 2.30,
      "stock": 50
    }
  },
  "clients": { ... },
  "invoices": { ... }
}
```

**Flujo:**
1. Sistema web (Laravel) actualiza PostgreSQL
2. Comando `SyncDaemon` detecta cambio
3. Actualiza Firebase
4. App móvil Flutter recibe actualización AL INSTANTE

#### MongoDB
**¿Qué es?**  
Base de datos NO-SQL (no usa tablas, usa "documentos JSON").

**¿Por qué MongoDB además de PostgreSQL?**  
- PostgreSQL = Base de datos OPERACIONAL (usa el sistema día a día)
- MongoDB = Base de datos ANALÍTICA (reportes, estadísticas, no afecta el sistema principal)

**Ejemplo de documento:**
```json
{
  "_id": "PRV0001",
  "nombre": "DISTRIBUIDORA ABC",
  "ruc": "1234567890001",
  "productos_vendidos_mes": 150,
  "total_facturado": 5000.50
}
```

#### GitHub (Imágenes)
**¿Qué es?**  
Plataforma para guardar código, pero MarketGo la usa para guardar IMÁGENES de productos.

**¿Por qué?**  
- Gratis
- Confiable
- No ocupa espacio en tu servidor

**Flujo:**
1. Usuario sube imagen de producto
2. Laravel guarda imagen en carpeta `imagenes_repo/`
3. Hace commit y push a GitHub
4. Guarda URL en BD: `https://raw.githubusercontent.com/.../imagen.jpg`
5. App móvil descarga imagen desde GitHub

---

## 4. ESTRUCTURA DE ARCHIVOS

Vamos a ver **qué hace cada carpeta y archivo importante**:

```
sistema-venta/
│
├── app/                          # CÓDIGO PHP PRINCIPAL
│   ├── Console/
│   │   └── Commands/             # Comandos personalizados (php artisan XXX)
│   │       ├── SyncDaemon.php    # Sincronización en tiempo real
│   │       ├── SyncProductsToFirebase.php
│   │       └── ...
│   │
│   ├── Http/
│   │   ├── Controllers/          # CONTROLADORES (cerebros del sistema)
│   │   │   ├── ProveedorController.php   # Gestión de proveedores
│   │   │   ├── ProductoController.php    # Gestión de productos
│   │   │   ├── ClienteController.php     # Gestión de clientes
│   │   │   ├── FacturaController.php     # Punto de venta
│   │   │   └── ...
│   │   │
│   │   └── Middleware/           # Filtros de seguridad (solo admin, etc.)
│   │
│   └── Models/                   # MODELOS (representan tablas de BD)
│       ├── Proveedor.php
│       ├── Productos.php
│       ├── Cliente.php
│       ├── Proxbod.php          # Stock por bodega
│       └── ...
│
├── config/                       # Archivos de configuración
│   ├── database.php             # Conexión a PostgreSQL, MongoDB
│   ├── mail.php                 # Configuración de email
│   └── ...
│
├── database/
│   └── migrations/              # MIGRACIONES (crear tablas automáticamente)
│       ├── 2026_01_04_205112_create_proveedores_table.php
│       └── ...
│
├── public/                      # Archivos públicos (accesibles desde navegador)
│   ├── index.php               # Punto de entrada (NO TOCAR)
│   ├── css/                    # Estilos CSS
│   ├── js/                     # JavaScript
│   └── images/                 # Imágenes locales
│
├── resources/
│   └── views/                  # VISTAS (HTML con Blade)
│       ├── layouts/
│       │   └── app.blade.php   # Plantilla base (header, footer, menú)
│       │
│       ├── proveedores/
│       │   ├── index.blade.php          # Lista de proveedores
│       │   ├── create.blade.php         # Formulario nuevo
│       │   ├── edit.blade.php           # Formulario editar
│       │   └── show.blade.php           # Ver detalle
│       │
│       ├── productos/
│       ├── clientes/
│       ├── facturas/
│       └── ...
│
├── routes/
│   └── web.php                 # RUTAS (mapa del sitio)
│
├── storage/
│   ├── firebase-credentials.json  # Credenciales de Firebase
│   └── logs/                      # Logs de errores
│
├── .env                        # VARIABLES DE ENTORNO (contraseñas, configuración)
├── composer.json               # Dependencias PHP
├── artisan                     # CLI de Laravel
│
└── SQL_*.sql                   # Scripts SQL (stored procedures, vistas)
```

---

## 5. BASE DE DATOS EXPLICADA

### 5.1 ¿Qué es una Tabla?

Una tabla es como una hoja de Excel con filas y columnas:

**Tabla: proveedores**

| id_proveedor | prv_nombre | prv_ruc | prv_telefono | prv_email |
|--------------|------------|---------|--------------|-----------|
| PRV0001 | DISTRIBUIDORA ABC | 1234567890001 | 098765432 | dist@mail.com |
| PRV0002 | SUPERMERCADOS XYZ | 9876543210001 | 097654321 | super@mail.com |

- **Fila** = Un proveedor específico
- **Columna** = Un dato del proveedor (nombre, RUC, etc.)

### 5.2 Tablas Principales de MarketGo

#### 📦 Tabla: `proveedores`

**Propósito:**  
Guardar información de quién te vende productos.

**Columnas:**

| Columna | Tipo | Descripción | Ejemplo |
|---------|------|-------------|---------|
| `id_proveedor` | VARCHAR(20) | Código único | PRV0001, PRV0002... |
| `prv_nombre` | VARCHAR(60) | Razón social | DISTRIBUIDORA ABC S.A. |
| `prv_ruc` | VARCHAR(13) | RUC (debe terminar en 001) | 1234567890001 |
| `prv_telefono` | VARCHAR(9) | Teléfono fijo (9 dígitos) | 023456789 |
| `prv_celular` | VARCHAR(10) | Celular (10 dígitos) | 0987654321 |
| `prv_email` | VARCHAR(60) | Correo electrónico | proveedor@mail.com |
| `prv_direccion` | VARCHAR(60) | Dirección física | Av. América y Colón |
| `id_ciudad` | INT | Ciudad (FK a `ciudades`) | 1 = Quito, 2 = Guayaquil... |
| `prv_ubicacion_gps` | GEOGRAPHY(POINT) | Coordenadas GPS | POINT(-78.4678 -0.1807) |
| `estado_prv` | VARCHAR(3) | Activo o Inactivo | ACT, INA |

**Reglas de Negocio:**
- RUC es ÚNICO (no puede repetirse)
- RUC DEBE tener exactamente 13 dígitos
- RUC DEBE terminar en "001"
- Teléfono: 9 dígitos
- Celular: 10 dígitos

#### 📱 Tabla: `productos`

**Propósito:**  
Catálogo de productos que vendes.

**Columnas:**

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_producto` | VARCHAR(20) | Código | PROD0001, PROD0002... |
| `pro_descripcion` | VARCHAR(60) | Nombre del producto | Coca-Cola 2 Litros |
| `pro_codigo_barras` | VARCHAR(13) | Código EAN-13 | 7501234567890 |
| `id_categoria` | INT | Categoría (Bebidas, Snacks, etc.) |
| `pro_imagen` | VARCHAR(255) | URL de imagen en GitHub |
| `pro_precio_compra` | NUMERIC(10,2) | Precio al que tú compras | 1.80 |
| `pro_precio_venta` | NUMERIC(10,2) | Precio al que vendes | 2.50 |
| `pro_unidad_compra` | VARCHAR(20) | Unidad de compra | CAJA (24 unidades) |
| `pro_unidad_venta` | VARCHAR(20) | Unidad de venta | UNIDAD |
| `pro_stock_minimo` | NUMERIC(10,2) | Stock mínimo (alerta) | 10 |
| `pro_stock_maximo` | NUMERIC(10,2) | Stock máximo | 500 |
| `pro_fecha_vencimiento` | DATE | Fecha de vencimiento | 2027-12-31 |
| `pro_margen_utilidad` | NUMERIC(5,2) | % de ganancia | 38.89% |
| `estado_pro` | VARCHAR(3) | ACT / INA |

**Cálculo de Margen:**
```
Margen = ((Precio Venta - Precio Compra) / Precio Compra) * 100
Margen = ((2.50 - 1.80) / 1.80) * 100 = 38.89%
```

#### 📊 Tabla: `proxbod` (Stock por Bodega)

**Propósito:**  
Controlar cuántos productos hay en cada bodega.

**¿Por qué esta tabla?**  
Porque un mismo producto puede estar en VARIAS bodegas:
- Bodega Principal: 100 Coca-Colas
- Bodega Secundaria: 50 Coca-Colas
- **TOTAL**: 150 Coca-Colas

**Columnas:**

| Columna | Tipo | Descripción |
|---------|------|-------------|
| `id_producto` | VARCHAR(20) | Producto (FK) |
| `id_bodega` | VARCHAR(20) | Bodega (FK) |
| `pb_stock_actual` | NUMERIC(10,2) | Stock real físico |
| `pb_stock_bloqueado` | NUMERIC(10,2) | Stock en facturas pendientes |
| `pb_stock_disponible` | NUMERIC(10,2) | Stock que puedes vender |

**Llave Primaria:**  
Combinación de `id_producto` + `id_bodega` (no puede repetirse).

**Fórmula:**
```
Stock Disponible = Stock Actual - Stock Bloqueado

Ejemplo:
Stock Actual: 100
Stock Bloqueado: 20 (hay 20 unidades en facturas por entregar)
Stock Disponible: 80 (solo puedes vender 80)
```

#### 👤 Tabla: `clientes`

Similar a `proveedores` pero para tus compradores:
- RUC (13 dígitos) o Cédula (10 dígitos)
- Ubicación GPS
- **Programa de afiliación**: `cli_afiliado` (S/N), `cli_descuento_afiliado` (%)

#### 🛒 Tabla: `compras` (Órdenes de Compra)

Cuando pides mercadería a un proveedor:

| Columna | Descripción |
|---------|-------------|
| `com_numero` | Número de orden (1, 2, 3...) |
| `id_proveedor` | A quién le compras |
| `com_fecha` | Fecha de la orden |
| `com_estado` | PEN (pendiente), APR (aprobada), ANU (anulada) |
| `com_total` | Total de la orden |

**Relación:**  
Una compra tiene MUCHOS `detalle_compras` (líneas de productos).

#### 💰 Tabla: `facturas`

Cuando le vendes a un cliente:

| Columna | Descripción |
|---------|-------------|
| `fac_numero` | Número de factura (1, 2, 3...) |
| `id_cliente` | A quién le vendes |
| `fac_fecha` | Fecha-hora de venta |
| `fac_subtotal` | Subtotal (sin IVA) |
| `fac_iva` | IVA (15%) |
| `fac_total` | Total a pagar |
| `fac_forma_pago` | EFE, TRA, FPE |
| `fac_tipo` | FF (física), FE (electrónica/app) |
| `cajero` | Quién facturó (ECOMMERCE si es app) |
| `fac_estado` | ACT, ANU |

**Relación:**  
Una factura tiene MUCHOS `detalle_facturas` (productos vendidos).

#### 📥 Tabla: `recepciones`

Cuando recibes mercadería de una orden de compra:

- Una orden aprobada genera automáticamente una recepción
- Al **confirmar** la recepción, se aumenta el stock

#### 📤 Tabla: `entregas`

Cuando entregas productos de una factura:

- Una factura genera automáticamente una entrega
- Se descuenta el stock automáticamente

---

## 6. CÓMO FUNCIONA EL SISTEMA

### 6.1 Flujo Completo: Crear un Proveedor

Vamos a seguir paso a paso qué pasa cuando creas un proveedor:

**PASO 1: Usuario abre navegador**
```
http://localhost:8080/proveedores/create
```

**PASO 2: Navegador hace petición HTTP GET**
```
GET /proveedores/create
```

**PASO 3: Laravel busca en las rutas**
```php
// Archivo: routes/web.php
Route::resource('proveedores', ProveedorController::class);
```
Esto crea automáticamente rutas como:
- GET `/proveedores/create` → `ProveedorController@create`

**PASO 4: Se ejecuta el controlador**
```php
// Archivo: app/Http/Controllers/ProveedorController.php
public function create()
{
    // 1. Obtener todas las ciudades de la BD
    $ciudades = Ciudad::orderBy('ciu_descripcion')->get();
    
    // 2. Retornar vista con datos
    return view('proveedores.create', compact('ciudades'));
}
```

**PASO 5: Laravel carga la vista**
```blade
{{-- Archivo: resources/views/proveedores/create.blade.php --}}
@extends('layouts.app')

@section('content')
<form method="POST" action="{{ route('proveedores.store') }}">
    @csrf
    
    <input type="text" name="prv_nombre" required>
    <input type="text" name="prv_ruc" required>
    
    <select name="id_ciudad" required>
        @foreach($ciudades as $ciudad)
            <option value="{{ $ciudad->id_ciudad }}">
                {{ $ciudad->ciu_descripcion }}
            </option>
        @endforeach
    </select>
    
    <button type="submit">Guardar</button>
</form>
@endsection
```

**PASO 6: Usuario llena formulario y hace click en "Guardar"**

**PASO 7: Navegador envía datos**
```
POST /proveedores
Content-Type: application/x-www-form-urlencoded

prv_nombre=DISTRIBUIDORA+ABC
prv_ruc=1234567890001
prv_telefono=023456789
prv_celular=0987654321
prv_email=dist@mail.com
id_ciudad=1
lat=-0.1807
lng=-78.4678
```

**PASO 8: Controlador recibe y valida**
```php
public function store(Request $request)
{
    // VALIDACIÓN
    $validated = $request->validate([
        'prv_nombre' => 'required|string|max:60',
        'prv_ruc' => ['required', 'string', 'size:13', 'unique:proveedores,prv_ruc', 'regex:/^[0-9]{10}001$/'],
        'prv_telefono' => 'required|string|size:9|regex:/^[0-9]{9}$/',
        // ... más validaciones
    ], [
        'prv_ruc.regex' => 'El RUC debe contener 13 dígitos y terminar en 001.',
        // ... mensajes personalizados
    ]);
    
    // GENERAR CÓDIGO AUTOMÁTICO
    $ultimoProveedor = DB::table('proveedores')
        ->orderByRaw("CAST(SUBSTRING(id_proveedor FROM '[0-9]+') AS INTEGER) DESC")
        ->first();
    
    $nuevoNumero = $ultimoProveedor 
        ? ((int) filter_var($ultimoProveedor->id_proveedor, FILTER_SANITIZE_NUMBER_INT)) + 1
        : 1;
    
    $nuevocodigo = 'PRV' . str_pad($nuevoNumero, 4, '0', STR_PAD_LEFT);
    // Resultado: PRV0001, PRV0002, PRV0003...
    
    // GUARDAR EN BASE DE DATOS
    DB::beginTransaction();
    try {
        Proveedor::create([
            'id_proveedor' => $nuevoCodigo,
            'prv_nombre' => strtoupper($validated['prv_nombre']),
            'prv_ruc' => $validated['prv_ruc'],
            // ... más campos
        ]);
        
        // GUARDAR GPS
        if ($request->filled('latitud') && $request->filled('longitud')) {
            Proveedor::setUbicacionGPS(
                $nuevoCodigo,
                $validated['latitud'],
                $validated['longitud']
            );
        }
        
        DB::commit();
        
        // REDIRIGIR CON MENSAJE
        return redirect()->route('proveedores.index')
            ->with('success', 'Proveedor creado exitosamente');
            
    } catch (\\Exception $e) {
        DB::rollBack();
        return back()->withErrors(['error' => 'Error al guardar']);
    }
}
```

**PASO 9: Se guarda en PostgreSQL**
```sql
INSERT INTO proveedores (
    id_proveedor,
    prv_nombre,
    prv_ruc,
    prv_telefono,
    prv_celular,
    prv_email,
    id_ciudad,
    prv_ubicacion_gps,
    estado_prv
) VALUES (
    'PRV0001',
    'DISTRIBUIDORA ABC',
    '1234567890001',
    '023456789',
    '0987654321',
    'dist@mail.com',
    1,
    ST_GeogFromText('POINT(-78.4678 -0.1807)'),
    'ACT'
);
```

**PASO 10: Sincronización (SyncDaemon)**
```php
// El comando SyncDaemon corre en segundo plano cada 3 segundos
// Detecta que hay un nuevo proveedor
// Lo sincroniza a MongoDB y Firebase
```

**PASO 11: Usuario ve mensaje de éxito**
```
✅ Proveedor creado exitosamente
```

### 6.2 Flujo: Facturar (Punto de Venta)

**1. Usuario abre POS:**
```
GET /facturas/create
```

**2. FacturaController carga:**
- Productos disponibles
- Clientes frecuentes
- Bodegas

**3. Usuario busca cliente por cédula:**
```javascript
// JavaScript busca con AJAX
fetch(`/clientes/buscar-por-cedula?cedula=${cedula}`)
    .then(response => response.json())
    .then(cliente => {
        // Llenar datos automáticamente
        document.getElementById('nombre').value = cliente.cli_nombre;
        // ...
    });
```

**4. Usuario busca productos:**
- Por código de barras
- Por nombre

**5. Usuario agrega productos a lista:**
```javascript
productos.push({
    id_producto: 'PROD0001',
    nombre: 'Coca-Cola 2L',
    cantidad: 2,
    precio: 2.50,
    subtotal: 5.00
});

calcularTotales();
```

**6. Usuario hace click en "Facturar":**
```javascript
// Envía datos al servidor
fetch('/facturas', {
    method: 'POST',
    body: JSON.stringify({
        id_cliente: 'CLI0001',
        productos: productos,
        forma_pago: 'EFE',
        efectivo_recibido: 10.00
    })
});
```

**7. FacturaController ejecuta stored procedure:**
```php
$resultado = DB::select("SELECT sp_crear_factura(?, ?, ?, ?, ?) as factura_id", [
    $id_cliente,
    $productos_json,
    $forma_pago,
    $cajero,
    $total
]);
```

**8. Stored Procedure hace TODO esto:**
```sql
-- 1. Insertar en tabla facturas
INSERT INTO facturas (...) VALUES (...);

-- 2. Insertar detalle (cada producto)
INSERT INTO detalle_facturas (...) VALUES (...);

-- 3. Descontar stock
UPDATE proxbod 
SET pb_stock_actual = pb_stock_actual - cantidad
WHERE id_producto = ... AND id_bodega = ...;

-- 4. Registrar en kardex (movimiento)
INSERT INTO kardex (...) VALUES (...);

-- 5. Generar entrega
INSERT INTO entregas (...) VALUES (...);

-- 6. Generar asiento contable
INSERT INTO asientos_contables (...) VALUES (...);
INSERT INTO detalle_asientos (...) VALUES (...);

RETURN factura_id;
```

**9. Se retorna factura_id:**
```json
{"factura_id": 1, "success": true}
```

**10. Usuario ve ticket o PDF**

---

## 7. CADA ARCHIVO IMPORTANTE EXPLICADO

### 7.1 `.env` - Variables de Entorno

Este archivo guarda **configuración sensible** (contraseñas, etc.):

```ini
# ¿Qué ambiente? local (desarrollo) / production (producción)
APP_ENV=local

# ¿Mostrar errores? true (desarrollo) / false (producción)
APP_DEBUG=true

# URL base del sitio
APP_URL=http://localhost:8000

# === BASE DE DATOS ===
DB_CONNECTION=pgsql           # Tipo: PostgreSQL
DB_HOST=127.0.0.1             # IP del servidor (127.0.0.1 = esta PC)
DB_PORT=5432                  # Puerto (5432 = default PostgreSQL)
DB_DATABASE=comercial         # Nombre de la BD
DB_USERNAME=postgres          # Usuario
DB_PASSWORD=1234              # Contraseña

# === FIREBASE ===
FIREBASE_DATABASE_URL=https://marketgo-48dcf-default-rtdb.firebaseio.com
FIREBASE_PROJECT_ID=marketgo-48dcf
SYNC_BODEGA_ID=BOD0002        # Qué bodega sincronizar

# === MONGODB ===
MONGO_DB_HOST=172.22.53.3     # IP de la PC con MongoDB
MONGO_DB_PORT=27017
MONGO_DB_DATABASE=marketgto

# === EMAIL ===
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=rodrigolucano2004@gmail.com
MAIL_PASSWORD=xxrylwhjpgqkmrqc    # Contraseña de aplicación
MAIL_FROM_NAME="MarketGo Facturación"
```

**IMPORTANTE:**
- Este archivo NO se sube a GitHub (está en `.gitignore`)
- Cada PC tiene su propio `.env`
- Nunca compartas contraseñas

### 7.2 `routes/web.php` - Mapa del Sitio

Define qué URL lleva a qué controlador:

```php
<?php

use App\\Http\\Controllers\\ProveedorController;
use App\\Http\\Controllers\\ProductoController;
// ...

// ====== RUTA RAÍZ ======
Route::get('/', function () {
    return redirect()->route('login');  // Redirige a login
});

// ====== LOGIN ======
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

// ====== RUTAS PROTEGIDAS (solo usuarios autenticados) ======
Route::middleware('auth')->group(function () {
    
    // Dashboard (página principal después de login)
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
    
    // CRUD de Proveedores (7 rutas automáticas)
    Route::resource('proveedores', ProveedorController::class);
    // Esto crea:
    // GET    /proveedores          → index()   (lista)
    // GET    /proveedores/create   → create()  (formulario nuevo)
    // POST   /proveedores          → store()   (guardar)
    // GET    /proveedores/{id}     → show()    (ver)
    // GET    /proveedores/{id}/edit → edit()   (formulario editar)
    // PUT    /proveedores/{id}     → update()  (actualizar)
    // DELETE /proveedores/{id}     → destroy() (eliminar)
    
    // CRUD de Productos
    Route::resource('productos', ProductoController::class);
    
    // API para obtener productos de un proveedor
    Route::get('/api/productos/proveedor/{id}', [ProductoController::class, 'porProveedor']);
    
    // CRUD de Clientes con rutas especiales
    Route::get('/clientes/buscar-por-cedula', [ClienteController::class, 'buscarPorCedula']);
    Route::resource('clientes', ClienteController::class);
    
    // Facturas (POS)
    Route::get('/facturas', [FacturaController::class, 'index']);
    Route::get('/facturas/create', [FacturaController::class, 'create']);  // POS
    Route::post('/facturas', [FacturaController::class, 'store']);
    Route::post('/facturas/{id}/anular', [FacturaController::class, 'anular']);
    Route::get('/facturas/{id}/pdf', [FacturaController::class, 'descargarPDF']);
    Route::get('/facturas/{id}/ticket', [FacturaController::class, 'imprimirTicket']);
    
    // ... más rutas
});
```

**Explicación Nombres:**
- `{id}` = Parámetro variable (ej: `/proveedores/PRV0001`)
- `->name('login')` = Nombre de ruta para usar en vistas: `route('login')`

### 7.3 `app/Models/Proveedor.php` - Modelo

Representa la tabla `proveedores`:

```php
<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Model;

class Proveedor extends Model
{
    // ===== CONFIGURACIÓN =====
    protected $table = 'proveedores';           // Nombre de la tabla
    protected $primaryKey = 'id_proveedor';     // Llave primaria
    public $incrementing = false;                // PK no es auto-increment
    protected $keyType = 'string';               // PK es texto, no número
    public $timestamps = false;                  // No usar created_at/updated_at
    
    // ===== CAMPOS QUE SE PUEDEN LLENAR MASIVAMENTE =====
    protected $fillable = [
        'id_proveedor',
        'prv_nombre',
        'prv_ruc',
        'prv_telefono',
        'prv_celular',
        'prv_email',
        'prv_direccion',
        'id_ciudad',
        'estado_prv'
    ];
    
    // ===== RELACIONES =====
    
    // Un proveedor PERTENECE A una ciudad
    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }
    
    // Un proveedor TIENE MUCHAS compras
    public function compras()
    {
        return $this->hasMany(Compra::class, 'id_proveedor', 'id_proveedor');
    }
    
    // Un proveedor PUEDE TENER MUCHOS productos (relación muchos a muchos)
    public function productos()
    {
        return $this->belongsToMany(
            Productos::class,
            'proveedor_producto',  // Tabla pivote
            'id_proveedor',
            'id_producto'
        );
    }
    
    // ===== SCOPES (consultas reutilizables) =====
    
    // Solo proveedores activos
    public function scopeActivos($query)
    {
        return $query->where('estado_prv', 'ACT');
    }
    
    // ===== MÉTODOS PERSONALIZADOS =====
    
    // Obtener coordenadas GPS
    public function getCoordenadasAttribute()
    {
        if (!$this->prv_ubicacion_gps) {
            return null;
        }
        
        // Convertir GEOGRAPHY a array [lat, lon]
        $result = DB::select("
            SELECT 
                ST_Y(prv_ubicacion_gps::geometry) as lat,
                ST_X(prv_ubicacion_gps::geometry) as lon
            FROM proveedores
            WHERE id_proveedor = ?
        ", [$this->id_proveedor]);
        
        return $result ? [
            'lat' => $result[0]->lat,
            'lon' => $result[0]->lon
        ] : null;
    }
    
    // Guardar ubicación GPS
    public static function setUbicacionGPS($id, $lat, $lon)
    {
        DB::statement("
            UPDATE proveedores
            SET prv_ubicacion_gps = ST_GeogFromText('POINT(? ?)')
            WHERE id_proveedor = ?
        ", [$lon, $lat, $id]);  // Nota: lon primero, lat segundo (estándar PostGIS)
    }
    
    // Buscar proveedores cercanos (radio en km)
    public static function getCercanos($lat, $lon, $radioKm)
    {
        return self::whereNotNull('prv_ubicacion_gps')
            ->whereRaw("
                ST_DWithin(
                    prv_ubicacion_gps,
                    ST_GeogFromText('POINT(? ?)'),
                    ?
                )
            ", [$lon, $lat, $radioKm * 1000])  // Convertir km a metros
            ->get();
    }
}
```

**Uso en controlador:**
```php
// Obtener todos los proveedores activos
$proveedores = Proveedor::activos()->get();

// Obtener proveedor con su ciudad
$proveedor = Proveedor::with('ciudad')->find('PRV0001');
echo $proveedor->ciudad->ciu_descripcion;  // "QUITO"

// Crear proveedor
Proveedor::create([
    'id_proveedor' => 'PRV0001',
    'prv_nombre' => 'DISTRIBUIDORA ABC',
    // ...
]);

// Buscar cercanos
$cercanos = Proveedor::getCercanos(-0.1807, -78.4678, 5);  // 5km de radio
```

---

**Continúa en siguiente mensaje...**
