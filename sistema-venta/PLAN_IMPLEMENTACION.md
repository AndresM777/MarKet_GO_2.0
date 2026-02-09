# Plan de Sincronización PostgreSQL → Firebase + E-Commerce

## Arquitectura Objetivo

```mermaid
graph TB
    subgraph "Local - Venta Física"
        A[Sistema Laravel] --> B[(PostgreSQL Principal)]
        B --> C[(PostgreSQL Paralela)]
        B --> D[(MongoDB Analítica)]
    end
    
    subgraph "Docker - Sincronización"
        E[Servicio Sync] --> |Push datos| F
    end
    
    B --> E
    
    subgraph "Nube - Google Firebase"
        F[(Firestore)]
    end
    
    subgraph "E-Commerce Público"
        F --> G[Web E-Commerce]
        G --> H[Clientes]
    end
```

---

## ⚠️ Consideración Importante

Firebase **NO es PostgreSQL**. Firebase ofrece:
- **Firestore**: Base de datos NoSQL documental
- **Realtime Database**: Base de datos NoSQL en tiempo real

Esto significa que necesitamos un **servicio de sincronización** que:
1. Lea los productos de PostgreSQL
2. Transforme los datos al formato Firestore
3. Suba los datos a Firebase

---

## Propuesta de Implementación

### Fase 1: Configurar Firebase (Gratuito para empezar)

1. Crear proyecto en [Firebase Console](https://console.firebase.google.com/)
2. Habilitar Firestore Database
3. Obtener credenciales de servicio (JSON)

### Fase 2: Servicio de Sincronización en Docker

Crearemos un servicio que:
- Se conecta a PostgreSQL local
- Lee productos, categorías, stock
- Sincroniza con Firestore cada X minutos

**Tecnología recomendada**: Node.js + Firebase Admin SDK

```
docker/
├── sync-service/
│   ├── Dockerfile
│   ├── package.json
│   └── sync.js          # Script de sincronización
├── firebase-credentials.json
└── docker-compose.yml
```

### Fase 3: E-Commerce Web

Después de la sincronización, crearemos:
- Frontend tipo Amazon con tu marca
- Conectado a Firestore (tiempo real)
- Carrito de compras, categorías, filtros

**Tecnología recomendada**: Next.js o Vue.js + Firebase

---

## Datos a Sincronizar

| PostgreSQL (Local) | Firestore (Nube) |
|--------------------|------------------|
| productos | products |
| categorias | categories |
| stock por bodega | inventory |
| proveedores | suppliers (opcional) |
| precios | prices |

---

## User Review Required - Decisiones de Arquitectura

> [!IMPORTANT]
> **Preguntas clave para definir la sincronización (Responder al iniciar en la nueva máquina):**
> 
> 1.  **Alcance de Datos**:
>     -   ¿Exactamente qué tablas se sincronizan? (Recomendado: `productos`, `stock_bodegas`, `categorias`, `precios`).
> 
> 2.  **Frecuencia**:
>     -   ¿Tiempo real (apenas cambia en PostgreSQL -> Firebase)?
>     -   ¿O por lotes (ej: cada 5 minutos)? 
>     *Nota: Tiempo real es más complejo de implementar pero mejor para el usuario.*
> 
> 3.  **Flujo de Pedidos (Bidireccional)**:
>     -   Cuando compran en el E-commerce:
>         -   Opción A: El pedido queda solo en Firebase y se revisa en un panel web aparte.
>         -   Opción B: El pedido se inyecta automáticamente en tu PostgreSQL local como una "Nota de Venta" o "Factura". (Requiere que el PC de la oficina tenga internet constante y el servicio Docker corriendo).
> 
> 4.  **Imágenes**:
>     -   ¿Las imágenes están en tu disco duro local? Necesitaremos subirlas a Firebase Storage para que se vean en la web.


---

## Próximos Pasos

Una vez que tengas Firebase configurado:

1. [ ] Crear servicio de sincronización Node.js
2. [ ] Configurar Docker para el servicio sync
3. [ ] Probar sincronización de productos
4. [ ] Crear estructura del e-commerce
5. [ ] Diseñar UI estilo Amazon con tu marca
