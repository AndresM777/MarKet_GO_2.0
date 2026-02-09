-- ============================================================================================================
-- SCRIPT CORREGIDO: VISTAS PARA MÓDULO DE CONTABILIDAD
-- ============================================================================================================
-- Fecha: 2026-01-20 (CORREGIDO)
-- Descripción: Corrige error de tipos de datos en p_listar_cuentas
-- ============================================================================================================

-- Primero eliminar los procedures existentes
DROP FUNCTION IF EXISTS p_listar_asientos(DATE, DATE, VARCHAR);
DROP FUNCTION IF EXISTS p_detalle_asiento(VARCHAR);
DROP FUNCTION IF EXISTS p_listar_cuentas(VARCHAR, VARCHAR);

-- ============================================================================================================
-- VISTA 1: v_asientos (Cabecera de asientos contables)
-- ============================================================================================================
DROP VIEW IF EXISTS v_asientos CASCADE;
CREATE OR REPLACE VIEW v_asientos AS
SELECT 
    a.id_asiento,
    a.asi_fecha AS fecha,
    a.asi_descripcion AS descripcion,
    a.asi_total_debe AS total_debe,
    a.asi_total_haber AS total_haber,
    a.asi_usuario AS usuario,
    a.estado_asi AS estado,
    CASE 
        WHEN a.estado_asi = 'APR' THEN 'Aprobado'
        WHEN a.estado_asi = 'ABI' THEN 'Abierto'
        WHEN a.estado_asi = 'ANU' THEN 'Anulado'
        ELSE a.estado_asi
    END AS estado_texto,
    (SELECT COUNT(*) FROM ctaxasi WHERE id_asiento = a.id_asiento) AS num_movimientos
FROM asientos a
ORDER BY a.asi_fecha DESC, a.id_asiento DESC;

-- ============================================================================================================
-- VISTA 2: v_asientos_detalle (Detalle de asientos con información de cuenta)
-- ============================================================================================================
DROP VIEW IF EXISTS v_asientos_detalle CASCADE;
CREATE OR REPLACE VIEW v_asientos_detalle AS
SELECT 
    ca.id_asiento,
    ca.id_cuenta,
    c.cue_descripcion AS cuenta_nombre,
    c.id_tipo_cuenta AS tipo_cuenta,
    c.cue_nivel AS nivel,
    ca.cxa_debe AS debe,
    ca.cxa_haber AS haber,
    ca.cxa_descripcion AS descripcion,
    a.asi_fecha AS fecha_asiento,
    a.asi_descripcion AS descripcion_asiento
FROM ctaxasi ca
JOIN cuentas c ON ca.id_cuenta = c.id_cuenta
JOIN asientos a ON ca.id_asiento = a.id_asiento
ORDER BY ca.id_asiento, ca.id_cuenta;

-- ============================================================================================================
-- VISTA 3: v_cuentas (Plan de cuentas con saldos)
-- ============================================================================================================
DROP VIEW IF EXISTS v_cuentas CASCADE;
CREATE OR REPLACE VIEW v_cuentas AS
SELECT 
    c.id_cuenta,
    c.cue_descripcion AS descripcion,
    c.id_tipo_cuenta AS tipo,
    c.cue_nivel AS nivel,
    c.cue_padre AS cuenta_padre,
    c.cue_debe AS total_debe,
    c.cue_haber AS total_haber,
    c.cue_saldo_actual AS saldo_actual,
    c.estado_cue AS estado,
    CASE 
        WHEN c.id_tipo_cuenta = 'ACT' THEN 'Activo'
        WHEN c.id_tipo_cuenta = 'PAS' THEN 'Pasivo'
        WHEN c.id_tipo_cuenta = 'PAT' THEN 'Patrimonio'
        WHEN c.id_tipo_cuenta = 'ING' THEN 'Ingreso'
        WHEN c.id_tipo_cuenta = 'GAS' THEN 'Gasto'
        WHEN c.id_tipo_cuenta = 'DET' THEN 'Detalle'
        ELSE c.id_tipo_cuenta
    END AS tipo_texto,
    CASE 
        WHEN c.cue_saldo_actual > 0 THEN 'positive'
        WHEN c.cue_saldo_actual < 0 THEN 'negative'
        ELSE 'zero'
    END AS saldo_clase
FROM cuentas c
WHERE c.estado_cue = 'ACT'
ORDER BY c.id_cuenta;

-- ============================================================================================================
-- STORED PROCEDURES CORREGIDOS (SIN TIPADO ESTRICTO)
-- ============================================================================================================

-- Procedure para listar asientos - Retorna tabla genérica
CREATE OR REPLACE FUNCTION p_listar_asientos(
    p_fecha_desde DATE DEFAULT NULL,
    p_fecha_hasta DATE DEFAULT NULL,
    p_estado VARCHAR DEFAULT NULL
)
RETURNS SETOF v_asientos AS $$
BEGIN
    RETURN QUERY
    SELECT *
    FROM v_asientos v
    WHERE 
        (p_fecha_desde IS NULL OR v.fecha >= p_fecha_desde)
        AND (p_fecha_hasta IS NULL OR v.fecha <= p_fecha_hasta)
        AND (p_estado IS NULL OR v.estado = p_estado)
    ORDER BY v.fecha DESC, v.id_asiento DESC;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- Procedure para obtener detalle de un asiento
CREATE OR REPLACE FUNCTION p_detalle_asiento(p_id_asiento VARCHAR)
RETURNS SETOF v_asientos_detalle AS $$
BEGIN
    RETURN QUERY
    SELECT *
    FROM v_asientos_detalle v
    WHERE v.id_asiento = p_id_asiento
    ORDER BY v.id_cuenta;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- Procedure para listar cuentas contables - CORREGIDO
CREATE OR REPLACE FUNCTION p_listar_cuentas(
    p_tipo VARCHAR DEFAULT NULL,
    p_buscar VARCHAR DEFAULT ''
)
RETURNS SETOF v_cuentas AS $$
BEGIN
    RETURN QUERY
    SELECT *
    FROM v_cuentas v
    WHERE 
        (p_tipo IS NULL OR v.tipo = p_tipo)
        AND (p_buscar = '' OR p_buscar IS NULL OR v.descripcion ILIKE '%' || p_buscar || '%' OR v.id_cuenta LIKE '%' || p_buscar || '%')
    ORDER BY v.id_cuenta;
END;
$$ LANGUAGE plpgsql SECURITY DEFINER;

-- ============================================================================================================
-- VERIFICACIÓN
-- ============================================================================================================
DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'VISTAS DE CONTABILIDAD CORREGIDAS';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'Vistas creadas:';
    RAISE NOTICE '  - v_asientos';
    RAISE NOTICE '  - v_asientos_detalle';
    RAISE NOTICE '  - v_cuentas';
    RAISE NOTICE '';
    RAISE NOTICE 'Procedures corregidos (usando SETOF):';
    RAISE NOTICE '  - p_listar_asientos(fecha_desde, fecha_hasta, estado)';
    RAISE NOTICE '  - p_detalle_asiento(id_asiento)';
    RAISE NOTICE '  - p_listar_cuentas(tipo, buscar)';
    RAISE NOTICE '============================================================================================================';
END $$;
