<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Firebase Credentials Path
    |--------------------------------------------------------------------------
    |
    | Ruta al archivo JSON de la cuenta de servicio de Firebase.
    | Descarga este archivo desde la consola de Firebase.
    |
    */
    'credentials_path' => env('FIREBASE_CREDENTIALS_PATH', storage_path('firebase-credentials.json')),

    /*
    |--------------------------------------------------------------------------
    | Firebase Realtime Database URL
    |--------------------------------------------------------------------------
    |
    | URL de tu Firebase Realtime Database.
    |
    */
    'database_url' => env('FIREBASE_DATABASE_URL', 'https://marketgo-48dcf-default-rtdb.firebaseio.com'),

    /*
    |--------------------------------------------------------------------------
    | Firebase Project ID
    |--------------------------------------------------------------------------
    */
    'project_id' => env('FIREBASE_PROJECT_ID', 'marketgo-48dcf'),

    /*
    |--------------------------------------------------------------------------
    | Products Path in Firebase
    |--------------------------------------------------------------------------
    |
    | Ruta donde se guardarán los productos en Firebase Realtime Database.
    |
    */
    'products_path' => env('FIREBASE_PRODUCTS_PATH', '/products'),

    /*
    |--------------------------------------------------------------------------
    | ETL Configuration
    |--------------------------------------------------------------------------
    */

    // ID de la bodega a sincronizar (BOD0002 = BODEGA ECOMERS)
    'sync_bodega_id' => env('SYNC_BODEGA_ID', 'BOD0002'),

    // URL base para las imágenes de productos
    'images_base_url' => env('APP_URL', 'http://localhost:8000') . '/assets/img/productos/',
];
