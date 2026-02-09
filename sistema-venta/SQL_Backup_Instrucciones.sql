-- ============================================================================================================
-- SCRIPT DE BACKUP - BASE DE DATOS COMERCIAL
-- ============================================================================================================
-- Descripción: Script para crear un backup completo de la base de datos
-- Incluye: Estructura + Datos + Procedures + Triggers + Roles
-- ============================================================================================================
-- IMPORTANTE: Ejecutar desde línea de comandos o pgAdmin
-- ============================================================================================================

-- OPCIÓN 1: Backup completo con pg_dump (RECOMENDADO)
-- Ejecutar desde PowerShell o CMD:

-- Backup COMPLETO (estructura + datos + procedures + triggers + roles)
pg_dump -h localhost -U postgres -d comercial -F c -b -v -f "C:\backup_comercial_completo.backup"

-- Backup en formato SQL (más legible)
pg_dump -h localhost -U postgres -d comercial -F p -b -v -f "C:\backup_comercial_completo.sql"

-- Backup SOLO estructura (sin datos)
pg_dump -h localhost -U postgres -d comercial -s -F p -f "C:\backup_comercial_estructura.sql"

-- Backup SOLO datos (sin estructura)
pg_dump -h localhost -U postgres -d comercial -a -F p -f "C:\backup_comercial_datos.sql"

-- ============================================================================================================
-- OPCIÓN 2: Backup desde pgAdmin (GUI)
-- ============================================================================================================
-- 1. Click derecho en la base de datos "comercial"
-- 2. Seleccionar "Backup..."
-- 3. Configurar:
--    - Filename: C:\backup_comercial_completo.backup
--    - Format: Custom
--    - Encoding: UTF8
--    - Role name: postgres
-- 4. En la pestaña "Dump Options #1":
--    ☑ Pre-data
--    ☑ Data
--    ☑ Post-data
--    ☑ Blobs
-- 5. En la pestaña "Dump Options #2":
--    ☑ Use INSERT commands
--    ☑ Include CREATE DATABASE statement
-- 6. Click "Backup"

-- ============================================================================================================
-- OPCIÓN 3: Restaurar desde backup
-- ============================================================================================================

-- Restaurar desde archivo .backup (formato custom)
pg_restore -h localhost -U postgres -d comercial -v "C:\backup_comercial_completo.backup"

-- Restaurar desde archivo .sql
psql -h localhost -U postgres -d comercial -f "C:\backup_comercial_completo.sql"

-- Restaurar creando nueva base de datos
createdb -h localhost -U postgres comercial_restaurada
pg_restore -h localhost -U postgres -d comercial_restaurada -v "C:\backup_comercial_completo.backup"

-- ============================================================================================================
-- SCRIPT ALTERNATIVO: Backup Manual (Solo para compartir con compañeros)
-- ============================================================================================================

-- Este script genera un backup SQL que tus compañeros pueden ejecutar directamente

\echo '============================================================================================================'
\echo 'GENERANDO BACKUP MANUAL DE LA BASE DE DATOS'
\echo '============================================================================================================'

-- Nota: Este es un backup simplificado
-- Para un backup completo, usa pg_dump como se indica arriba

-- ============================================================================================================
-- INSTRUCCIONES PARA TUS COMPAÑEROS
-- ============================================================================================================

/*
PASOS PARA RESTAURAR LA BASE DE DATOS:

1. Instalar PostgreSQL 17 con PostGIS
2. Crear la base de datos:
   CREATE DATABASE comercial;
   
3. Habilitar PostGIS:
   CREATE EXTENSION postgis;
   
4. Ejecutar los scripts en este orden:
   a) SQL_Maestro_Completo.sql (estructura de tablas)
   b) SQL_Correccion_VARCHAR.sql (correcciones)
   c) SQL_Final_Limpio.sql (datos auxiliares, vistas, roles)
   d) SQL_Procedures_CRUD.sql (stored procedures)
   
5. Verificar con:
   SELECT COUNT(*) FROM ciudades;  -- Debe retornar 10
   SELECT COUNT(*) FROM productos; -- Depende de tus datos

CREDENCIALES DE USUARIOS DE PRUEBA:
- Usuario: aux_comercial / Password: 123qwe
- Usuario: jefe_comercial / Password: 123qwe
- Usuario: aux_inventario / Password: 123qwe
- etc.

CONEXIÓN:
- Host: localhost
- Port: 5432
- Database: comercial
- User: postgres
- Password: (la que configuraste en PostgreSQL)
*/

-- ============================================================================================================
-- FIN DEL SCRIPT DE BACKUP
-- ============================================================================================================

DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'INSTRUCCIONES DE BACKUP';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE '';
    RAISE NOTICE 'Para crear un backup completo, ejecuta desde PowerShell:';
    RAISE NOTICE '';
    RAISE NOTICE 'pg_dump -h localhost -U postgres -d comercial -F c -b -v -f "C:\backup_comercial.backup"';
    RAISE NOTICE '';
    RAISE NOTICE 'Para restaurar:';
    RAISE NOTICE '';
    RAISE NOTICE 'pg_restore -h localhost -U postgres -d comercial -v "C:\backup_comercial.backup"';
    RAISE NOTICE '';
    RAISE NOTICE '============================================================================================================';
END $$;
