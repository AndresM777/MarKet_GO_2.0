-- ============================================================================================================
-- STORED PROCEDURES CRUD COMPLETOS - POSTGRESQL
-- ============================================================================================================
-- Descripción: Procedures para operaciones CRUD desde la interfaz Laravel
-- Todos retornan: (success BOOLEAN, message TEXT, data JSONB)
-- ============================================================================================================
-- IMPORTANTE: Ejecutar DESPUÉS de SQL_Final_Limpio.sql
-- ============================================================================================================

-- ============================================================================================================
-- MÓDULO: FACTURAS (VENTAS)
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Crear Factura
-- Descripción: Crea una factura completa con validaciones, cálculos automáticos y descuento de stock
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_crear_factura(
    p_id_cliente VARCHAR DEFAULT NULL,
    p_tipo_factura VARCHAR(2) DEFAULT 'CF',
    p_forma_pago VARCHAR(3) DEFAULT 'EFE',
    p_monto_recibido DECIMAL(10,2) DEFAULT NULL,
    p_cajero VARCHAR(60) DEFAULT NULL,
    p_productos JSONB DEFAULT '[]'::JSONB,
    p_descuento_global DECIMAL(10,2) DEFAULT 0
)
RETURNS TABLE (
    success BOOLEAN,
    message TEXT,
    factura_id VARCHAR,
    total DECIMAL(10,2),
    vuelto DECIMAL(10,2)
) AS $$
DECLARE
    v_id_factura VARCHAR(15);
    v_subtotal DECIMAL(10,2) := 0;
    v_iva DECIMAL(10,2) := 0;
    v_total DECIMAL(10,2) := 0;
    v_vuelto DECIMAL(10,2) := 0;
    v_producto JSONB;
    v_producto_id VARCHAR(7);
    v_cantidad INT;
    v_precio DECIMAL(10,2);
    v_stock_actual INT;
    v_subtotal_linea DECIMAL(10,2);
    v_descuento_cliente DECIMAL(5,2) := 0;
    v_descuento_monto DECIMAL(10,2) := 0;
    v_count INT;
BEGIN
    -- Validar que haya productos
    v_count := jsonb_array_length(p_productos);
    IF v_count = 0 THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Debe incluir al menos un producto', NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
        RETURN;
    END IF;
    
    -- Validar tipo de factura
    IF p_tipo_factura NOT IN ('CF', 'CD') THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Tipo de factura inválido. Use CF o CD', NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
        RETURN;
    END IF;
    
    -- Si es factura con datos, validar cliente
    IF p_tipo_factura = 'CD' THEN
        IF p_id_cliente IS NULL THEN
            RETURN QUERY SELECT FALSE, 'ERROR: Debe especificar un cliente para factura con datos', NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
            RETURN;
        END IF;
        
        IF NOT EXISTS (SELECT 1 FROM clientes WHERE id_cliente = p_id_cliente AND estado_cli = 'ACT') THEN
            RETURN QUERY SELECT FALSE, 'ERROR: Cliente no encontrado o inactivo', NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
            RETURN;
        END IF;
        
        -- Obtener descuento del cliente si es afiliado
        SELECT COALESCE(cli_porcentaje_descuento, 0)
        INTO v_descuento_cliente
        FROM clientes
        WHERE id_cliente = p_id_cliente AND cli_afiliado = TRUE;
    END IF;
    
    -- Validar stock de productos
    FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
    LOOP
        v_producto_id := v_producto->>'id';
        v_cantidad := (v_producto->>'cantidad')::INT;
        v_precio := (v_producto->>'precio')::DECIMAL(10,2);
        
        SELECT pro_saldo_final INTO v_stock_actual
        FROM productos WHERE id_producto = v_producto_id AND estado_prod = 'ACT';
        
        IF NOT FOUND THEN
            RETURN QUERY SELECT FALSE, 'ERROR: Producto ' || v_producto_id || ' no encontrado', NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
            RETURN;
        END IF;
        
        IF v_stock_actual < v_cantidad THEN
            RETURN QUERY SELECT FALSE, 
                'ERROR: Stock insuficiente para ' || v_producto_id || '. Disponible: ' || v_stock_actual,
                NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
            RETURN;
        END IF;
    END LOOP;
    
    -- Generar ID de factura
    SELECT 'FAC' || TO_CHAR(CURRENT_DATE, 'YYYYMMDD') || '-' || 
           LPAD((COALESCE(MAX(CAST(SUBSTRING(id_factura FROM 16) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_factura
    FROM facturas
    WHERE id_factura LIKE 'FAC' || TO_CHAR(CURRENT_DATE, 'YYYYMMDD') || '%';
    
    BEGIN
        -- Crear cabecera
        INSERT INTO facturas (
            id_factura, id_cliente, fac_tipo, fac_forma_pago, fac_fecha_hora,
            fac_subtotal, fac_descuento, fac_iva, fac_monto_recibido, fac_cajero, estado_fac
        ) VALUES (
            v_id_factura, p_id_cliente, p_tipo_factura, p_forma_pago, CURRENT_TIMESTAMP,
            0, 0, 0, p_monto_recibido, COALESCE(p_cajero, CURRENT_USER), 'EMI'
        );
        
        -- Crear detalle y descontar stock
        FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
        LOOP
            v_producto_id := v_producto->>'id';
            v_cantidad := (v_producto->>'cantidad')::INT;
            v_precio := (v_producto->>'precio')::DECIMAL(10,2);
            v_subtotal_linea := v_cantidad * v_precio;
            
            INSERT INTO proxfac (id_factura, id_producto, pxf_cantidad, pxf_valor_unitario, pxf_descuento)
            VALUES (v_id_factura, v_producto_id, v_cantidad, v_precio, 0);
            
            UPDATE productos
            SET pro_saldo_final = pro_saldo_final - v_cantidad,
                pro_qty_egresos = pro_qty_egresos + v_cantidad
            WHERE id_producto = v_producto_id;
            
            INSERT INTO kardex (id_producto, kar_tipo_movimiento, kar_documento, kar_cantidad, kar_valor_unitario, kar_observacion, kar_usuario)
            SELECT v_producto_id, 'EGR', v_id_factura, -v_cantidad, v_precio, 
                   'Egreso por factura ' || v_id_factura, COALESCE(p_cajero, CURRENT_USER);
            
            v_subtotal := v_subtotal + v_subtotal_linea;
        END LOOP;
        
        -- Calcular descuentos y totales
        IF v_descuento_cliente > 0 THEN
            v_descuento_monto := v_subtotal * (v_descuento_cliente / 100);
        END IF;
        v_descuento_monto := v_descuento_monto + p_descuento_global;
        v_iva := (v_subtotal - v_descuento_monto) * 0.15;
        v_total := v_subtotal - v_descuento_monto + v_iva;
        
        IF p_monto_recibido IS NOT NULL AND p_monto_recibido > v_total THEN
            v_vuelto := p_monto_recibido - v_total;
        END IF;
        
        -- Actualizar totales
        UPDATE facturas
        SET fac_subtotal = v_subtotal, fac_descuento = v_descuento_monto, fac_iva = v_iva
        WHERE id_factura = v_id_factura;
        
        RETURN QUERY SELECT TRUE, 'Factura creada exitosamente', v_id_factura, v_total, v_vuelto;
        
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM, NULL::VARCHAR, 0::DECIMAL, 0::DECIMAL;
    END;
END;
$$ LANGUAGE plpgsql;

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Anular Factura
-- Descripción: Anula una factura y reversa el stock
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_anular_factura(p_id_factura VARCHAR)
RETURNS TABLE (success BOOLEAN, message TEXT) AS $$
DECLARE
    v_estado VARCHAR(3);
BEGIN
    SELECT estado_fac INTO v_estado FROM facturas WHERE id_factura = p_id_factura FOR UPDATE;
    
    IF NOT FOUND THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Factura no encontrada';
        RETURN;
    END IF;
    
    IF v_estado = 'ANU' THEN
        RETURN QUERY SELECT FALSE, 'ERROR: La factura ya está anulada';
        RETURN;
    END IF;
    
    BEGIN
        -- Reversar stock
        UPDATE productos p
        SET pro_saldo_final = pro_saldo_final + d.pxf_cantidad,
            pro_qty_egresos = pro_qty_egresos - d.pxf_cantidad
        FROM proxfac d
        WHERE p.id_producto = d.id_producto AND d.id_factura = p_id_factura;
        
        -- Registrar en KARDEX
        INSERT INTO kardex (id_producto, kar_tipo_movimiento, kar_documento, kar_cantidad, kar_observacion, kar_usuario)
        SELECT id_producto, 'ING', p_id_factura, pxf_cantidad, 
               'Reversa por anulación de factura ' || p_id_factura, CURRENT_USER
        FROM proxfac WHERE id_factura = p_id_factura;
        
        -- Anular factura
        UPDATE facturas SET estado_fac = 'ANU' WHERE id_factura = p_id_factura;
        
        RETURN QUERY SELECT TRUE, 'Factura anulada exitosamente';
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM;
    END;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- MÓDULO: COMPRAS
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Crear Compra
-- Descripción: Crea una orden de compra (estado ABI para aprobación del jefe)
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_crear_compra(
    p_id_proveedor VARCHAR,
    p_productos JSONB DEFAULT '[]'::JSONB
)
RETURNS TABLE (success BOOLEAN, message TEXT, compra_id VARCHAR) AS $$
DECLARE
    v_id_compra VARCHAR(10);
    v_subtotal DECIMAL(10,2) := 0;
    v_iva DECIMAL(10,2) := 0;
    v_producto JSONB;
    v_producto_id VARCHAR(7);
    v_cantidad INT;
    v_precio DECIMAL(10,2);
    v_count INT;
BEGIN
    -- Validar proveedor
    IF NOT EXISTS (SELECT 1 FROM proveedores WHERE id_proveedor = p_id_proveedor AND estado_prv = 'ACT') THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Proveedor no encontrado o inactivo', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Validar productos
    v_count := jsonb_array_length(p_productos);
    IF v_count = 0 THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Debe incluir al menos un producto', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Generar ID
    SELECT 'OC' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_compra FROM 3) AS INTEGER)), 0) + 1)::TEXT, 5, '0')
    INTO v_id_compra FROM compras;
    
    BEGIN
        -- Crear cabecera
        INSERT INTO compras (id_compra, id_proveedor, oc_fecha_creacion, oc_subtotal, oc_iva, estado_oc)
        VALUES (v_id_compra, p_id_proveedor, CURRENT_TIMESTAMP, 0, 0, 'ABI');
        
        -- Crear detalle
        FOR v_producto IN SELECT * FROM jsonb_array_elements(p_productos)
        LOOP
            v_producto_id := v_producto->>'id';
            v_cantidad := (v_producto->>'cantidad')::INT;
            v_precio := (v_producto->>'precio')::DECIMAL(10,2);
            
            IF NOT EXISTS (SELECT 1 FROM productos WHERE id_producto = v_producto_id) THEN
                RAISE EXCEPTION 'Producto % no encontrado', v_producto_id;
            END IF;
            
            INSERT INTO proxoc (id_compra, id_producto, pxo_cantidad, pxo_valor, estado_pxoc)
            VALUES (v_id_compra, v_producto_id, v_cantidad, v_precio, 'ABI');
            
            v_subtotal := v_subtotal + (v_cantidad * v_precio);
        END LOOP;
        
        -- Calcular IVA y actualizar
        v_iva := v_subtotal * 0.15;
        UPDATE compras SET oc_subtotal = v_subtotal, oc_iva = v_iva WHERE id_compra = v_id_compra;
        
        RETURN QUERY SELECT TRUE, 'Compra creada exitosamente (pendiente de aprobación)', v_id_compra;
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM, NULL::VARCHAR;
    END;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- MÓDULO: CLIENTES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Crear Cliente
-- Descripción: Registra un nuevo cliente con validación de RUC/Cédula
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_crear_cliente(
    p_nombre VARCHAR(60),
    p_ruc_ced VARCHAR(13),
    p_sexo VARCHAR(1) DEFAULT NULL,
    p_fecha_nacimiento DATE DEFAULT NULL,
    p_telefono VARCHAR(10) DEFAULT NULL,
    p_celular VARCHAR(10) DEFAULT NULL,
    p_email VARCHAR(60) DEFAULT NULL,
    p_direccion VARCHAR(100) DEFAULT NULL,
    p_id_ciudad VARCHAR(3) DEFAULT NULL,
    p_afiliado BOOLEAN DEFAULT FALSE,
    p_porcentaje_descuento DECIMAL(5,2) DEFAULT 0
)
RETURNS TABLE (success BOOLEAN, message TEXT, cliente_id VARCHAR) AS $$
DECLARE
    v_id_cliente VARCHAR(7);
    v_longitud INT;
BEGIN
    -- Validar RUC/Cédula
    v_longitud := LENGTH(p_ruc_ced);
    IF v_longitud NOT IN (10, 13) THEN
        RETURN QUERY SELECT FALSE, 'ERROR: RUC/Cédula debe tener 10 o 13 dígitos', NULL::VARCHAR;
        RETURN;
    END IF;
    
    IF v_longitud = 13 AND RIGHT(p_ruc_ced, 3) != '001' THEN
        RETURN QUERY SELECT FALSE, 'ERROR: RUC debe terminar en 001', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Verificar duplicados
    IF EXISTS (SELECT 1 FROM clientes WHERE cli_ruc_ced = p_ruc_ced) THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Ya existe un cliente con ese RUC/Cédula', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Generar ID
    SELECT 'CLI' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_cliente FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_cliente FROM clientes;
    
    BEGIN
        INSERT INTO clientes (
            id_cliente, cli_nombre, cli_ruc_ced, cli_sexo, cli_fecha_nacimiento,
            cli_telefono, cli_celular, cli_email, cli_direccion, id_ciudad,
            cli_afiliado, cli_porcentaje_descuento, fecha_registro, estado_cli
        ) VALUES (
            v_id_cliente, UPPER(p_nombre), p_ruc_ced, p_sexo, p_fecha_nacimiento,
            p_telefono, p_celular, p_email, p_direccion, p_id_ciudad,
            p_afiliado, p_porcentaje_descuento, CURRENT_TIMESTAMP, 'ACT'
        );
        
        RETURN QUERY SELECT TRUE, 'Cliente creado exitosamente', v_id_cliente;
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM, NULL::VARCHAR;
    END;
END;
$$ LANGUAGE plpgsql;

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Actualizar Cliente
-- Descripción: Actualiza datos de un cliente existente
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_actualizar_cliente(
    p_id_cliente VARCHAR,
    p_nombre VARCHAR(60),
    p_sexo VARCHAR(1),
    p_fecha_nacimiento DATE,
    p_telefono VARCHAR(10),
    p_celular VARCHAR(10),
    p_email VARCHAR(60),
    p_direccion VARCHAR(100),
    p_id_ciudad VARCHAR(3),
    p_afiliado BOOLEAN,
    p_porcentaje_descuento DECIMAL(5,2)
)
RETURNS TABLE (success BOOLEAN, message TEXT) AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM clientes WHERE id_cliente = p_id_cliente) THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Cliente no encontrado';
        RETURN;
    END IF;
    
    BEGIN
        UPDATE clientes SET
            cli_nombre = COALESCE(p_nombre, cli_nombre),
            cli_sexo = COALESCE(p_sexo, cli_sexo),
            cli_fecha_nacimiento = COALESCE(p_fecha_nacimiento, cli_fecha_nacimiento),
            cli_telefono = COALESCE(p_telefono, cli_telefono),
            cli_celular = COALESCE(p_celular, cli_celular),
            cli_email = COALESCE(p_email, cli_email),
            cli_direccion = COALESCE(p_direccion, cli_direccion),
            id_ciudad = COALESCE(p_id_ciudad, id_ciudad),
            cli_afiliado = COALESCE(p_afiliado, cli_afiliado),
            cli_porcentaje_descuento = COALESCE(p_porcentaje_descuento, cli_porcentaje_descuento)
        WHERE id_cliente = p_id_cliente;
        
        RETURN QUERY SELECT TRUE, 'Cliente actualizado exitosamente';
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM;
    END;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- MÓDULO: PRODUCTOS
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Crear Producto
-- Descripción: Registra un nuevo producto
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_crear_producto(
    p_descripcion VARCHAR(60),
    p_codigo_barras VARCHAR(13) DEFAULT NULL,
    p_id_categoria VARCHAR(3) DEFAULT NULL,
    p_id_proveedor VARCHAR(7) DEFAULT NULL,
    p_um_compra VARCHAR(3) DEFAULT 'UNI',
    p_um_venta VARCHAR(3) DEFAULT 'UNI',
    p_valor_compra DECIMAL(10,2) DEFAULT 0,
    p_precio_venta DECIMAL(10,2) DEFAULT 0,
    p_stock_minimo INT DEFAULT 0,
    p_stock_maximo INT DEFAULT 0,
    p_fecha_vencimiento DATE DEFAULT NULL
)
RETURNS TABLE (success BOOLEAN, message TEXT, producto_id VARCHAR) AS $$
DECLARE
    v_id_producto VARCHAR(7);
BEGIN
    -- Validar duplicados por descripción
    IF EXISTS (SELECT 1 FROM productos WHERE UPPER(pro_descripcion) = UPPER(p_descripcion) AND estado_prod = 'ACT') THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Ya existe un producto con esa descripción', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Validar código de barras único
    IF p_codigo_barras IS NOT NULL THEN
        IF EXISTS (SELECT 1 FROM productos WHERE pro_codigo_barras = p_codigo_barras) THEN
            RETURN QUERY SELECT FALSE, 'ERROR: Ya existe un producto con ese código de barras', NULL::VARCHAR;
            RETURN;
        END IF;
    END IF;
    
    -- Generar ID
    SELECT 'PRO' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_producto FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_producto FROM productos;
    
    BEGIN
        INSERT INTO productos (
            id_producto, pro_descripcion, pro_codigo_barras, id_categoria, id_proveedor,
            pro_um_compra, pro_um_venta, pro_valor_compra, pro_precio_venta,
            pro_stock_minimo, pro_stock_maximo, pro_fecha_creacion, pro_fecha_vencimiento,
            pro_saldo_inicial, pro_saldo_final, estado_prod
        ) VALUES (
            v_id_producto, UPPER(p_descripcion), p_codigo_barras, p_id_categoria, p_id_proveedor,
            p_um_compra, p_um_venta, p_valor_compra, p_precio_venta,
            p_stock_minimo, p_stock_maximo, CURRENT_TIMESTAMP, p_fecha_vencimiento,
            0, 0, 'ACT'
        );
        
        RETURN QUERY SELECT TRUE, 'Producto creado exitosamente', v_id_producto;
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM, NULL::VARCHAR;
    END;
END;
$$ LANGUAGE plpgsql;

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Actualizar Producto
-- Descripción: Actualiza datos de un producto existente
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_actualizar_producto(
    p_id_producto VARCHAR,
    p_descripcion VARCHAR(60) DEFAULT NULL,
    p_precio_venta DECIMAL(10,2) DEFAULT NULL,
    p_stock_minimo INT DEFAULT NULL,
    p_stock_maximo INT DEFAULT NULL,
    p_en_oferta BOOLEAN DEFAULT NULL,
    p_porcentaje_oferta DECIMAL(5,2) DEFAULT NULL
)
RETURNS TABLE (success BOOLEAN, message TEXT) AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM productos WHERE id_producto = p_id_producto) THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Producto no encontrado';
        RETURN;
    END IF;
    
    BEGIN
        UPDATE productos SET
            pro_descripcion = COALESCE(p_descripcion, pro_descripcion),
            pro_precio_venta = COALESCE(p_precio_venta, pro_precio_venta),
            pro_stock_minimo = COALESCE(p_stock_minimo, pro_stock_minimo),
            pro_stock_maximo = COALESCE(p_stock_maximo, pro_stock_maximo),
            pro_en_oferta = COALESCE(p_en_oferta, pro_en_oferta),
            pro_porcentaje_oferta = COALESCE(p_porcentaje_oferta, pro_porcentaje_oferta)
        WHERE id_producto = p_id_producto;
        
        RETURN QUERY SELECT TRUE, 'Producto actualizado exitosamente';
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM;
    END;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- MÓDULO: PROVEEDORES
-- ============================================================================================================

-- ------------------------------------------------------------------------------------------------------------
-- PROCEDURE: Crear Proveedor
-- Descripción: Registra un nuevo proveedor con validación de RUC
-- ------------------------------------------------------------------------------------------------------------
CREATE OR REPLACE FUNCTION p_crear_proveedor(
    p_nombre VARCHAR(60),
    p_ruc VARCHAR(13),
    p_telefono VARCHAR(10) DEFAULT NULL,
    p_celular VARCHAR(10) DEFAULT NULL,
    p_email VARCHAR(60) DEFAULT NULL,
    p_direccion VARCHAR(100) DEFAULT NULL,
    p_id_ciudad VARCHAR(3) DEFAULT NULL,
    p_id_asesor VARCHAR(7) DEFAULT NULL
)
RETURNS TABLE (success BOOLEAN, message TEXT, proveedor_id VARCHAR) AS $$
DECLARE
    v_id_proveedor VARCHAR(7);
BEGIN
    -- Validar RUC
    IF LENGTH(p_ruc) != 13 OR RIGHT(p_ruc, 3) != '001' THEN
        RETURN QUERY SELECT FALSE, 'ERROR: RUC debe tener 13 dígitos y terminar en 001', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Verificar duplicados
    IF EXISTS (SELECT 1 FROM proveedores WHERE prv_ruc = p_ruc) THEN
        RETURN QUERY SELECT FALSE, 'ERROR: Ya existe un proveedor con ese RUC', NULL::VARCHAR;
        RETURN;
    END IF;
    
    -- Generar ID
    SELECT 'PRV' || LPAD((COALESCE(MAX(CAST(SUBSTRING(id_proveedor FROM 4) AS INTEGER)), 0) + 1)::TEXT, 4, '0')
    INTO v_id_proveedor FROM proveedores;
    
    BEGIN
        INSERT INTO proveedores (
            id_proveedor, prv_nombre, prv_ruc, prv_telefono, prv_celular,
            prv_email, prv_direccion, id_ciudad, id_asesor,
            fecha_registro, estado_prv
        ) VALUES (
            v_id_proveedor, UPPER(p_nombre), p_ruc, p_telefono, p_celular,
            p_email, p_direccion, p_id_ciudad, p_id_asesor,
            CURRENT_TIMESTAMP, 'ACT'
        );
        
        RETURN QUERY SELECT TRUE, 'Proveedor creado exitosamente', v_id_proveedor;
    EXCEPTION
        WHEN OTHERS THEN
            RETURN QUERY SELECT FALSE, 'ERROR: ' || SQLERRM, NULL::VARCHAR;
    END;
END;
$$ LANGUAGE plpgsql;

-- ============================================================================================================
-- FINALIZACIÓN
-- ============================================================================================================

DO $$
BEGIN
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'STORED PROCEDURES CRUD CREADOS EXITOSAMENTE';
    RAISE NOTICE '============================================================================================================';
    RAISE NOTICE 'Procedures creados:';
    RAISE NOTICE '  FACTURAS:';
    RAISE NOTICE '    - p_crear_factura(...)';
    RAISE NOTICE '    - p_anular_factura(id)';
    RAISE NOTICE '  COMPRAS:';
    RAISE NOTICE '    - p_crear_compra(...)';
    RAISE NOTICE '  CLIENTES:';
    RAISE NOTICE '    - p_crear_cliente(...)';
    RAISE NOTICE '    - p_actualizar_cliente(...)';
    RAISE NOTICE '  PRODUCTOS:';
    RAISE NOTICE '    - p_crear_producto(...)';
    RAISE NOTICE '    - p_actualizar_producto(...)';
    RAISE NOTICE '  PROVEEDORES:';
    RAISE NOTICE '    - p_crear_proveedor(...)';
    RAISE NOTICE '';
    RAISE NOTICE 'Uso desde Laravel:';
    RAISE NOTICE '  DB::select("SELECT * FROM p_crear_factura(...)")';
    RAISE NOTICE '============================================================================================================';
END $$;
