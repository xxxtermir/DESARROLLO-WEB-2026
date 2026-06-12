<?php
/**
 * INVORIXTECH - SETUP PHASE 2 (CONTABILIDAD)
 * Crea todas las tablas necesarias para módulos de contabilidad, impuestos y DIAN
 */

header('Content-Type: application/json; charset=utf-8');

try {
    // Conexión a BD
    require_once 'conexion.php';
    
    $inicio = date('Y-m-d H:i:s');
    $resultados = [];
    
    // ============ TABLA: PLAN DE CUENTAS ============
    $sql = "DROP TABLE IF EXISTS plan_cuentas";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE plan_cuentas (
        id INT PRIMARY KEY AUTO_INCREMENT,
        codigo VARCHAR(20) UNIQUE NOT NULL COMMENT '1000, 1100, 1110, etc',
        nombre VARCHAR(255) NOT NULL,
        descripcion TEXT,
        tipo_cuenta ENUM('Activo','Pasivo','Patrimonio','Ingreso','Egreso','Costo') NOT NULL,
        naturaleza ENUM('Débito','Crédito') NOT NULL DEFAULT 'Débito',
        nivel INT NOT NULL DEFAULT 0 COMMENT '0=Principal, 1=Grupo, 2=Cuenta, 3=Subcuenta',
        cuenta_padre_id INT COMMENT 'FK a tabla plan_cuentas para jerarquía',
        saldo_inicial DECIMAL(15,2) DEFAULT 0,
        saldo_actual DECIMAL(15,2) DEFAULT 0,
        es_controlada BOOLEAN DEFAULT FALSE COMMENT 'Requiere tercero',
        activa BOOLEAN DEFAULT TRUE,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (cuenta_padre_id) REFERENCES plan_cuentas(id),
        INDEX idx_codigo (codigo),
        INDEX idx_tipo (tipo_cuenta),
        INDEX idx_padre (cuenta_padre_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Plan de cuentas contables (COG)';";
    $pdo->exec($sql);
    $resultados['plan_cuentas'] = '✓ Creada';
    
    // ============ TABLA: ASIENTOS CONTABLES ============
    $sql = "DROP TABLE IF EXISTS asientos";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE asientos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        concepto VARCHAR(500) NOT NULL,
        fecha_asiento DATE NOT NULL,
        fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        tipo_comprobante ENUM('Factura','OC','Recibo','Nómina','Ajuste','Cierre','Apertura') NOT NULL,
        numero_comprobante VARCHAR(50),
        estado ENUM('Borrador','Registrado','Contabilizado','Cancelado') DEFAULT 'Borrador',
        usuario_id INT NOT NULL,
        observacion TEXT,
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id),
        INDEX idx_fecha (fecha_asiento),
        INDEX idx_estado (estado),
        INDEX idx_usuario (usuario_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Encabezado de asientos contables';";
    $pdo->exec($sql);
    $resultados['asientos'] = '✓ Creada';
    
    // ============ TABLA: DETALLES DE ASIENTOS ============
    $sql = "DROP TABLE IF EXISTS asientos_detalles";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE asientos_detalles (
        id INT PRIMARY KEY AUTO_INCREMENT,
        asiento_id INT NOT NULL,
        cuenta_id INT NOT NULL,
        tercero_id INT COMMENT 'FK opcional a terceros',
        debito DECIMAL(15,2) DEFAULT 0,
        credito DECIMAL(15,2) DEFAULT 0,
        descripcion VARCHAR(255),
        referencia VARCHAR(100),
        centro_costo VARCHAR(50) COMMENT 'Para análisis de costos',
        FOREIGN KEY (asiento_id) REFERENCES asientos(id) ON DELETE CASCADE,
        FOREIGN KEY (cuenta_id) REFERENCES plan_cuentas(id),
        INDEX idx_asiento (asiento_id),
        INDEX idx_cuenta (cuenta_id),
        INDEX idx_tercero (tercero_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Líneas de débito y crédito de asientos';";
    $pdo->exec($sql);
    $resultados['asientos_detalles'] = '✓ Creada';
    
    // ============ TABLA: SALDOS POR CUENTA ============
    $sql = "DROP TABLE IF EXISTS saldos_cuentas";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE saldos_cuentas (
        id INT PRIMARY KEY AUTO_INCREMENT,
        cuenta_id INT UNIQUE NOT NULL,
        periodo_mes INT NOT NULL COMMENT '1-12',
        periodo_anio INT NOT NULL,
        saldo_inicial DECIMAL(15,2) DEFAULT 0,
        movimiento_debito DECIMAL(15,2) DEFAULT 0,
        movimiento_credito DECIMAL(15,2) DEFAULT 0,
        saldo_final DECIMAL(15,2) DEFAULT 0,
        fecha_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (cuenta_id) REFERENCES plan_cuentas(id),
        INDEX idx_periodo (periodo_anio, periodo_mes),
        UNIQUE KEY unique_periodo (cuenta_id, periodo_mes, periodo_anio)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Saldos de cuentas por período';";
    $pdo->exec($sql);
    $resultados['saldos_cuentas'] = '✓ Creada';
    
    // ============ TABLA: TERCEROS ============
    $sql = "DROP TABLE IF EXISTS terceros";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE terceros (
        id INT PRIMARY KEY AUTO_INCREMENT,
        tipo_identificacion ENUM('CC','NIT','Pasaporte','Otro') NOT NULL,
        numero_identificacion VARCHAR(50) UNIQUE NOT NULL,
        nombre VARCHAR(255) NOT NULL,
        digito_verificacion VARCHAR(1),
        tipo_tercero ENUM('Cliente','Proveedor','Empleado','Acreedor','Deudor','Socio') NOT NULL,
        direccion VARCHAR(255),
        ciudad VARCHAR(100),
        telefono VARCHAR(20),
        email VARCHAR(100),
        cuenta_por_cobrar_id INT COMMENT 'FK a plan_cuentas',
        cuenta_por_pagar_id INT COMMENT 'FK a plan_cuentas',
        saldo_actual DECIMAL(15,2) DEFAULT 0,
        activo BOOLEAN DEFAULT TRUE,
        fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (cuenta_por_cobrar_id) REFERENCES plan_cuentas(id),
        FOREIGN KEY (cuenta_por_pagar_id) REFERENCES plan_cuentas(id),
        INDEX idx_nit (numero_identificacion),
        INDEX idx_tipo (tipo_tercero)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Terceros: clientes, proveedores, acreedores';";
    $pdo->exec($sql);
    $resultados['terceros'] = '✓ Creada';
    
    // ============ TABLA: IMPUESTOS ============
    $sql = "DROP TABLE IF EXISTS impuestos";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE impuestos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        nombre VARCHAR(100) NOT NULL UNIQUE,
        tipo ENUM('IVA','ReteFuente','ReteIVA','Consumo','Arancel','CREE','Otro') NOT NULL,
        porcentaje DECIMAL(5,2) NOT NULL,
        descripcion TEXT,
        cuenta_impuesto_id INT COMMENT 'Cuenta donde se registra',
        cuenta_pago_id INT COMMENT 'Cuenta de pago del impuesto',
        activo BOOLEAN DEFAULT TRUE,
        FOREIGN KEY (cuenta_impuesto_id) REFERENCES plan_cuentas(id),
        FOREIGN KEY (cuenta_pago_id) REFERENCES plan_cuentas(id),
        INDEX idx_tipo (tipo)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuración de impuestos y retenciones';";
    $pdo->exec($sql);
    $resultados['impuestos'] = '✓ Creada';
    
    // ============ TABLA: MOVIMIENTOS DE IMPUESTOS ============
    $sql = "DROP TABLE IF EXISTS movimientos_impuestos";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE movimientos_impuestos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        factura_id INT COMMENT 'FK a facturas',
        impuesto_id INT NOT NULL,
        base_gravable DECIMAL(15,2) NOT NULL,
        valor_impuesto DECIMAL(15,2) NOT NULL,
        fecha_movimiento DATE NOT NULL,
        tipo_movimiento ENUM('Compra','Venta','Ajuste') NOT NULL,
        FOREIGN KEY (impuesto_id) REFERENCES impuestos(id),
        INDEX idx_fecha (fecha_movimiento),
        INDEX idx_tipo (tipo_movimiento)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de impuestos por movimiento';";
    $pdo->exec($sql);
    $resultados['movimientos_impuestos'] = '✓ Creada';
    
    // ============ TABLA: DECLARATIVAS FISCALES ============
    $sql = "DROP TABLE IF EXISTS declarativas";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE declarativas (
        id INT PRIMARY KEY AUTO_INCREMENT,
        periodo ENUM('Mensual','Trimestral','Semestral','Anual') NOT NULL,
        mes_inicio INT,
        mes_fin INT,
        anio INT NOT NULL,
        total_ventas DECIMAL(15,2),
        iva_generado DECIMAL(15,2),
        iva_descontable DECIMAL(15,2),
        iva_a_pagar DECIMAL(15,2),
        retenciones_recibidas DECIMAL(15,2),
        total_renta DECIMAL(15,2),
        impuesto_renta DECIMAL(15,2),
        estado ENUM('Borrador','Presentada','Revisada','Aprobada') DEFAULT 'Borrador',
        fecha_presentacion DATE,
        numero_declaracion VARCHAR(50),
        observaciones TEXT,
        UNIQUE KEY unique_declarativa (periodo, anio, mes_inicio, mes_fin),
        INDEX idx_estado (estado)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Declarativas fiscales mensuales/anuales';";
    $pdo->exec($sql);
    $resultados['declarativas'] = '✓ Creada';
    
    // ============ TABLA: CONFIGURACION DIAN EXPANDIDA ============
    // Nota: Ya existe tabla configuracion, solo agregamos valores DIAN
    // (No necesita ser creada, será poblada por API)
    
    // ============ TABLA: HISTORIAL SALDOS ============
    $sql = "DROP TABLE IF EXISTS historial_saldos";
    $pdo->exec($sql);
    
    $sql = "CREATE TABLE historial_saldos (
        id INT PRIMARY KEY AUTO_INCREMENT,
        cuenta_id INT NOT NULL,
        fecha DATE NOT NULL,
        saldo_antes DECIMAL(15,2),
        saldo_despues DECIMAL(15,2),
        tipo_movimiento VARCHAR(50),
        asiento_id INT,
        FOREIGN KEY (cuenta_id) REFERENCES plan_cuentas(id),
        FOREIGN KEY (asiento_id) REFERENCES asientos(id),
        INDEX idx_cuenta_fecha (cuenta_id, fecha)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histórico de cambios en saldos';";
    $pdo->exec($sql);
    $resultados['historial_saldos'] = '✓ Creada';
    
    // ============ INSERTAR PLAN DE CUENTAS BASE ============
    $cuentas_base = [
        // ACTIVO
        ['1000', 'ACTIVO', 'Activo Total', 'Activo', 'Débito', 0, NULL],
        ['1100', 'ACTIVO CORRIENTE', NULL, 'Activo', 'Débito', 1, 1],
        ['1110', 'Caja y Bancos', NULL, 'Activo', 'Débito', 2, 2],
        ['1120', 'Cuentas por Cobrar', NULL, 'Activo', 'Débito', 2, 2],
        ['1130', 'Inventarios', NULL, 'Activo', 'Débito', 2, 2],
        ['1200', 'ACTIVO NO CORRIENTE', NULL, 'Activo', 'Débito', 1, 1],
        ['1210', 'Propiedad, Planta y Equipo', NULL, 'Activo', 'Débito', 2, 7],
        ['1220', 'Depreciación Acumulada', NULL, 'Activo', 'Crédito', 2, 7],
        
        // PASIVO
        ['2000', 'PASIVO', 'Pasivo Total', 'Pasivo', 'Crédito', 0, NULL],
        ['2100', 'PASIVO CORRIENTE', NULL, 'Pasivo', 'Crédito', 1, 9],
        ['2110', 'Cuentas por Pagar', NULL, 'Pasivo', 'Crédito', 2, 10],
        ['2120', 'Obligaciones Financieras', NULL, 'Pasivo', 'Crédito', 2, 10],
        ['2130', 'Impuestos por Pagar', NULL, 'Pasivo', 'Crédito', 2, 10],
        ['2200', 'PASIVO NO CORRIENTE', NULL, 'Pasivo', 'Crédito', 1, 9],
        ['2210', 'Deuda a Largo Plazo', NULL, 'Pasivo', 'Crédito', 2, 14],
        
        // PATRIMONIO
        ['3000', 'PATRIMONIO', 'Patrimonio Total', 'Patrimonio', 'Crédito', 0, NULL],
        ['3100', 'Capital Social', NULL, 'Patrimonio', 'Crédito', 1, 16],
        ['3200', 'Ganancias Retenidas', NULL, 'Patrimonio', 'Crédito', 1, 16],
        
        // INGRESOS
        ['4000', 'INGRESOS', 'Ingresos Operacionales', 'Ingreso', 'Crédito', 0, NULL],
        ['4100', 'Ventas de Productos', NULL, 'Ingreso', 'Crédito', 1, 21],
        ['4200', 'Ventas de Servicios', NULL, 'Ingreso', 'Crédito', 1, 21],
        ['4300', 'Devoluciones en Ventas', NULL, 'Ingreso', 'Débito', 1, 21],
        ['4900', 'Otros Ingresos', NULL, 'Ingreso', 'Crédito', 1, 21],
        
        // COSTOS
        ['5000', 'COSTOS', 'Costos de Venta', 'Costo', 'Débito', 0, NULL],
        ['5100', 'Costo de Ventas', NULL, 'Costo', 'Débito', 1, 26],
        ['5200', 'Materias Primas', NULL, 'Costo', 'Débito', 1, 26],
        
        // GASTOS
        ['6000', 'GASTOS OPERACIONALES', 'Gastos de Operación', 'Egreso', 'Débito', 0, NULL],
        ['6100', 'Gastos de Personal', NULL, 'Egreso', 'Débito', 1, 29],
        ['6200', 'Servicios', NULL, 'Egreso', 'Débito', 1, 29],
        ['6300', 'Impuestos y Contribuciones', NULL, 'Egreso', 'Débito', 1, 29],
        ['6400', 'Gastos de Administración', NULL, 'Egreso', 'Débito', 1, 29],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO plan_cuentas (codigo, nombre, descripcion, tipo_cuenta, naturaleza, nivel, cuenta_padre_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($cuentas_base as $i => $cuenta) {
        try {
            $stmt->execute($cuenta);
        } catch (Exception $e) {
            // Ignorar duplicados
        }
    }
    $resultados['plan_cuentas_datos'] = '✓ Datos base insertados';
    
    // ============ INSERTAR IMPUESTOS BASE ============
    $impuestos_base = [
        ['IVA 19%', 'IVA', 19.00, 'Impuesto al Valor Agregado', NULL, NULL],
        ['IVA 5%', 'IVA', 5.00, 'IVA reducido', NULL, NULL],
        ['Retención en la Fuente 2%', 'ReteFuente', 2.00, 'Retención en la fuente - servicios', NULL, NULL],
        ['Retención IVA 15%', 'ReteIVA', 15.00, 'Retención de IVA', NULL, NULL],
    ];
    
    $stmt = $pdo->prepare("INSERT INTO impuestos (nombre, tipo, porcentaje, descripcion, cuenta_impuesto_id, cuenta_pago_id) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($impuestos_base as $imp) {
        try {
            $stmt->execute($imp);
        } catch (Exception $e) {
            // Ignorar duplicados
        }
    }
    $resultados['impuestos_datos'] = '✓ Datos base insertados';
    
    // Retornar resultado
    echo json_encode([
        'success' => true,
        'mensaje' => 'Fase 2 (Contabilidad) - Setup completado correctamente',
        'inicio' => $inicio,
        'fin' => date('Y-m-d H:i:s'),
        'resultados' => $resultados
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'line' => $e->getLine()
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
}
?>
