-- ============================================================
-- SISTEMA DE FACTURACIÓN Y VENTAS PARA TALLER MECÁNICO
-- TALLER EL MECÁNICO - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS facroling_db;
USE facroling_db;

-- ============================================================
-- USUARIOS (Roles: dueño, cajera, mecanico, ayudante)
-- ============================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni VARCHAR(8) UNIQUE NOT NULL,
    celular VARCHAR(15),
    email VARCHAR(100),
    rol ENUM('dueño', 'cajera', 'mecanico', 'ayudante') NOT NULL DEFAULT 'mecanico',
    especialidad VARCHAR(50) DEFAULT 'Todos',
    comision DECIMAL(5,2) DEFAULT 0.00,
    activo TINYINT(1) DEFAULT 1,
    ultimo_acceso DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- CLIENTES
-- ============================================================
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo_documento ENUM('DNI', 'RUC', 'CE') NOT NULL DEFAULT 'DNI',
    numero_documento VARCHAR(15) NOT NULL,
    nombres VARCHAR(100),
    apellidos VARCHAR(100),
    razon_social VARCHAR(200),
    direccion VARCHAR(255),
    direccion_referencia VARCHAR(255),
    celular VARCHAR(15),
    email VARCHAR(100),
    distrito VARCHAR(100),
    provincia VARCHAR(100),
    departamento VARCHAR(100),
    estado_sunat VARCHAR(20),
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY unique_document (tipo_documento, numero_documento)
);

-- ============================================================
-- VEHÍCULOS
-- ============================================================
CREATE TABLE vehicles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    placa VARCHAR(15) NOT NULL,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(50) NOT NULL,
    anio YEAR,
    color VARCHAR(30),
    tipo ENUM('Moto', 'Auto', 'Motokar') NOT NULL DEFAULT 'Moto',
    cilindrada VARCHAR(20),
    num_motor VARCHAR(50),
    num_chasis VARCHAR(50),
    kilometraje INT DEFAULT 0,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    UNIQUE KEY unique_placa (placa)
);

-- ============================================================
-- CATÁLOGO DE SERVICIOS
-- ============================================================
CREATE TABLE services_catalog (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    categoria VARCHAR(50) DEFAULT 'General',
    precio DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- PRODUCTOS (Inventario / Repuestos)
-- ============================================================
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50) UNIQUE,
    codigo_interno VARCHAR(30) UNIQUE NOT NULL,
    nombre VARCHAR(200) NOT NULL,
    descripcion TEXT,
    categoria VARCHAR(50) DEFAULT 'General',
    marca VARCHAR(100),
    precio_compra DECIMAL(10,2) DEFAULT 0.00,
    precio_venta DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    stock INT NOT NULL DEFAULT 0,
    stock_minimo INT NOT NULL DEFAULT 5,
    unidad VARCHAR(20) DEFAULT 'Unidad',
    activo TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- KARDEX (Movimientos de inventario)
-- ============================================================
CREATE TABLE kardex (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    tipo ENUM('ENTRADA', 'SALIDA') NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    stock_anterior INT NOT NULL,
    stock_nuevo INT NOT NULL,
    referencia_tipo VARCHAR(20),
    referencia_id INT,
    observacion TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- ============================================================
-- COTIZACIONES
-- ============================================================
CREATE TABLE quotations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) UNIQUE NOT NULL,
    customer_id INT NOT NULL,
    vehicle_id INT,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    descuento_global DECIMAL(10,2) DEFAULT 0.00,
    tipo_descuento_global ENUM('porcentaje', 'monto') DEFAULT 'monto',
    motivo_descuento_global VARCHAR(255),
    total_servicios DECIMAL(10,2) DEFAULT 0.00,
    total_repuestos DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ahorro_cliente DECIMAL(10,2) DEFAULT 0.00,
    estado ENUM('BORRADOR', 'ENVIADA', 'APROBADA', 'RECHAZADA') NOT NULL DEFAULT 'BORRADOR',
    notas TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- DETALLE DE COTIZACIONES
-- ============================================================
CREATE TABLE quotation_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT NOT NULL,
    tipo ENUM('SERVICIO', 'REPUESTO', 'MANUAL') NOT NULL,
    item_id INT,
    descripcion VARCHAR(500) NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_base DECIMAL(10,2) NOT NULL,
    precio_modificado DECIMAL(10,2),
    subtotal DECIMAL(10,2) NOT NULL,
    motivo_modificacion VARCHAR(255),
    modified_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
    FOREIGN KEY (modified_by) REFERENCES users(id)
);

-- ============================================================
-- ÓRDENES DE TRABAJO
-- ============================================================
CREATE TABLE work_orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(20) UNIQUE NOT NULL,
    quotation_id INT,
    customer_id INT NOT NULL,
    vehicle_id INT NOT NULL,
    user_id INT NOT NULL,
    mecanico_id INT,
    ayudante_id INT,
    fecha_ingreso DATETIME NOT NULL,
    fecha_estimada DATE,
    prioridad ENUM('Normal', 'Urgente', 'Alta') DEFAULT 'Normal',
    estado ENUM('PENDIENTE', 'EN_PROCESO', 'FINALIZADO', 'ENTREGADO') NOT NULL DEFAULT 'PENDIENTE',
    progreso INT DEFAULT 0,
    tiempo_empleado VARCHAR(20),
    observaciones TEXT,
    total_servicios DECIMAL(10,2) DEFAULT 0.00,
    total_repuestos DECIMAL(10,2) DEFAULT 0.00,
    subtotal DECIMAL(10,2) DEFAULT 0.00,
    descuento DECIMAL(10,2) DEFAULT 0.00,
    total DECIMAL(10,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id),
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (vehicle_id) REFERENCES vehicles(id),
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (mecanico_id) REFERENCES users(id),
    FOREIGN KEY (ayudante_id) REFERENCES users(id)
);

-- ============================================================
-- DETALLE DE ÓRDENES DE TRABAJO
-- ============================================================
CREATE TABLE work_order_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    work_order_id INT NOT NULL,
    tipo ENUM('SERVICIO', 'REPUESTO', 'MANUAL') NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    cantidad INT NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    completado TINYINT(1) DEFAULT 0,
    progreso INT DEFAULT 0,
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (work_order_id) REFERENCES work_orders(id) ON DELETE CASCADE
);

-- ============================================================
-- CAJA CHICA
-- ============================================================
CREATE TABLE cash_register (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    hora_apertura TIME NOT NULL,
    hora_cierre TIME,
    monto_inicial DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total_ingresos DECIMAL(10,2) DEFAULT 0.00,
    total_egresos DECIMAL(10,2) DEFAULT 0.00,
    saldo_final_teorico DECIMAL(10,2) DEFAULT 0.00,
    saldo_final_real DECIMAL(10,2) DEFAULT 0.00,
    diferencia DECIMAL(10,2) DEFAULT 0.00,
    estado ENUM('ABIERTA', 'CERRADA') NOT NULL DEFAULT 'ABIERTA',
    user_id_apertura INT NOT NULL,
    user_id_cierre INT,
    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id_apertura) REFERENCES users(id),
    FOREIGN KEY (user_id_cierre) REFERENCES users(id)
);

-- ============================================================
-- MOVIMIENTOS DE CAJA
-- ============================================================
CREATE TABLE cash_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cash_register_id INT NOT NULL,
    tipo ENUM('INGRESO', 'EGRESO') NOT NULL,
    descripcion VARCHAR(255) NOT NULL,
    monto DECIMAL(10,2) NOT NULL,
    forma_pago ENUM('EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'YAPE', 'PLIN') DEFAULT 'EFECTIVO',
    referencia_tipo VARCHAR(20),
    referencia_id INT,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cash_register_id) REFERENCES cash_register(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- FACTURACIÓN (Comprobantes electrónicos)
-- ============================================================
CREATE TABLE invoices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    numero VARCHAR(30) UNIQUE NOT NULL,
    tipo ENUM('FACTURA', 'BOLETA') NOT NULL,
    serie VARCHAR(4) NOT NULL,
    correlativo INT NOT NULL,
    customer_id INT NOT NULL,
    work_order_id INT,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    igv DECIMAL(10,2) NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    forma_pago ENUM('EFECTIVO', 'TARJETA', 'TRANSFERENCIA', 'YAPE', 'PLIN', 'CREDITO') NOT NULL DEFAULT 'EFECTIVO',
    monto_recibido DECIMAL(10,2),
    vuelto DECIMAL(10,2),
    estado_sunat ENUM('GENERADO', 'ENVIADO', 'ACEPTADO', 'RECHAZADO') DEFAULT 'GENERADO',
    xml_path VARCHAR(255),
    cdr_path VARCHAR(255),
    codigo_verificacion VARCHAR(100),
    hash_verificacion VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id),
    FOREIGN KEY (work_order_id) REFERENCES work_orders(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- DETALLE DE FACTURAS
-- ============================================================
CREATE TABLE invoice_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_id INT NOT NULL,
    descripcion VARCHAR(500) NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
);

-- ============================================================
-- HISTORIAL DE CAMBIOS DE PRECIO (Auditoría)
-- ============================================================
CREATE TABLE price_change_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quotation_id INT,
    user_id INT NOT NULL,
    tipo_item ENUM('SERVICIO', 'REPUESTO') NOT NULL,
    item_id INT,
    descripcion VARCHAR(200) NOT NULL,
    precio_anterior DECIMAL(10,2) NOT NULL,
    precio_nuevo DECIMAL(10,2) NOT NULL,
    motivo VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quotation_id) REFERENCES quotations(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ============================================================
-- CONFIGURACIÓN DEL SISTEMA
-- ============================================================
CREATE TABLE system_config (
    id INT AUTO_INCREMENT PRIMARY KEY,
    config_key VARCHAR(100) UNIQUE NOT NULL,
    config_value TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ============================================================
-- INSERTAR CONFIGURACIÓN POR DEFECTO
-- ============================================================
INSERT INTO system_config (config_key, config_value) VALUES
('taller_nombre', 'Taller El Mecánico'),
('taller_ruc', '12345678901'),
('taller_direccion', 'Av. Principal 123 - Lima'),
('taller_telefono', '987654321'),
('taller_correo', 'taller@mecanico.com'),
('taller_logo', ''),
('igv', '18'),
('descuento_maximo_cajera', '15'),
('descuento_maximo_dueño', '100'),
('moneda', 'S/'),
('moneda_nombre', 'SOLES'),
('sunat_certificado', ''),
('sunat_password', ''),
('sunat_ambiente', 'PRUEBAS'),
('sunat_usuario', ''),
('sunat_clave', ''),
('notificacion_whatsapp', '1'),
('notificacion_correo', '1'),
('alerta_stock_bajo', '1'),
('reporte_diario_dueno', '1'),
('impresora_modelo', 'EPSON TM-T88V'),
('impresora_puerto', 'USB'),
('impresora_ancho', '80mm'),
('impresora_auto', '1');

-- ============================================================
-- INSERTAR USUARIO POR DEFECTO (dueño)
-- ============================================================
INSERT INTO users (username, password, nombre, apellidos, dni, celular, email, rol, activo) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'Principal', '12345678', '987654321', 'admin@taller.com', 'dueño', 1);

-- ============================================================
-- INSERTAR SERVICIOS POR DEFECTO
-- ============================================================
INSERT INTO services_catalog (codigo, nombre, categoria, precio) VALUES
('SER-001', 'Afinamiento General', 'Mecánica', 120.00),
('SER-002', 'Bajada de Motor', 'Mecánica', 250.00),
('SER-003', 'Cambio de Aceite', 'Mantenimiento', 80.00),
('SER-004', 'Cambio de Cadena', 'Mecánica', 65.00),
('SER-005', 'Regulación de Válvulas', 'Mecánica', 90.00),
('SER-006', 'Reparación de Motor', 'Mecánica', 350.00),
('SER-007', 'Mantenimiento Preventivo', 'Mantenimiento', 150.00),
('SER-008', 'Cambio de Bujías', 'Mantenimiento', 45.00),
('SER-009', 'Limpieza de Inyectores', 'Mecánica', 85.00),
('SER-010', 'Alineación y Balanceo', 'Suspensión', 60.00);

-- Password for admin is 'password'
