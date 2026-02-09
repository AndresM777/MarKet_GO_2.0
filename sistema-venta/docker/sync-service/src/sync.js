require('dotenv').config();
const { Pool } = require('pg');
const schedule = require('node-schedule');
const admin = require('firebase-admin');

// Configuración de PostgreSQL
const pool = new Pool({
    user: process.env.DB_USERNAME || 'postgres',
    host: process.env.DB_HOST || 'localhost',
    database: process.env.DB_DATABASE || 'sistema_ventas',
    password: process.env.DB_PASSWORD || 'password',
    port: process.env.DB_PORT || 5432,
});

// Configuración de Firebase (Placeholder por ahora)
const firebaseConfigured = false;
// if (process.env.FIREBASE_CREDENTIALS) {
//     const serviceAccount = require(process.env.FIREBASE_CREDENTIALS);
//     admin.initializeApp({
//         credential: admin.credential.cert(serviceAccount)
//     });
//     const db = admin.firestore();
//     firebaseConfigured = true;
// }

async function syncProducts() {
    console.log(`[${new Date().toISOString()}] Iniciando proceso de sincronización...`);
    
    try {
        // Obtenemos los productos de la vista v_productos
        // Asegúrate de que esta vista exista y tenga los datos que queremos
        const query = 'SELECT * FROM v_productos LIMIT 5'; 
        const res = await pool.query(query);
        
        console.log(`Encontrados ${res.rows.length} productos en PostgreSQL.`);

        for (const product of res.rows) {
            const firestoreData = {
                id: product.id_producto || product.pro_codigo, // Ajusta según tus columnas reales
                name: product.pro_nombre || 'Sin nombre',
                price: parseFloat(product.pro_precio_venta || 0),
                stock: parseInt(product.stock_actual || 0), // Ajusta campo de stock
                updatedAt: new Date()
            };

            if (firebaseConfigured) {
                // await db.collection('products').doc(firestoreData.id).set(firestoreData);
                // console.log(`Sincronizado: ${firestoreData.id}`);
            } else {
                console.log('[DRY RUN] Se enviaría a Firebase:', JSON.stringify(firestoreData));
            }
        }
        
    } catch (err) {
        console.error('Error durante la sincronización:', err);
    }
    
    console.log(`[${new Date().toISOString()}] Sincronización finalizada.`);
}

// Ejecutar inmediatamente al inicio para probar
syncProducts();

// Programar tarea (ej: cada 5 minutos)
// schedule.scheduleJob('*/5 * * * *', syncProducts);
