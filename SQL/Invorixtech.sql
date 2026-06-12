-- ================================================================
--  InvorixTech - Script completo de base de datos
--  Motor : MySQL 5.7+ / MariaDB 10+
--  Importar en: phpMyAdmin o MySQL Workbench
-- ================================================================

CREATE DATABASE IF NOT EXISTS `InvorixTech`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `InvorixTech`;

-- -- ROLES ----------------------------------------------------------
CREATE TABLE roles (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

INSERT INTO roles (nombre) VALUES
  ('Administrador'), ('Cajero'), ('Inventario'), ('Auditor');

-- -- USUARIOS -------------------------------------------------------
-- Las contraseñas se generan con PHP/setup.php después de importar
CREATE TABLE usuarios (
  id            INT          AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(200) NOT NULL,
  username      VARCHAR(100) NOT NULL UNIQUE,
  email         VARCHAR(150),
  password_hash VARCHAR(255) NOT NULL DEFAULT 'PENDING',
  id_rol        INT          DEFAULT 1,
  estado        ENUM('Activo','Inactivo') DEFAULT 'Activo',
  ultimo_acceso DATETIME     NULL,
  created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_rol) REFERENCES roles(id)
) ENGINE=InnoDB;

INSERT INTO usuarios (nombre, username, email, id_rol, estado) VALUES
  ('Admin Principal',  'admin',    'admin@InvorixTech.com',    1, 'Activo'),
  ('Laura Jiménez',    'ljimenez', 'laura@InvorixTech.com',    2, 'Activo'),
  ('Roberto Gómez',    'rgomez',   'roberto@InvorixTech.com',  3, 'Activo'),
  ('Carmen Vega',      'cvega',    'carmen@InvorixTech.com',   2, 'Activo'),
  ('Marcos León',      'mleon',    'marcos@InvorixTech.com',   4, 'Activo'),
  ('Diana Pardo',      'dpardo',   'diana@InvorixTech.com',    2, 'Inactivo');

-- -- CATEGORIAS -----------------------------------------------------
CREATE TABLE categorias (
  id     INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

INSERT INTO categorias (nombre) VALUES
  ('Electrónica'), ('Ropa'), ('Hogar'), ('Alimentos'), ('Deportes');

-- -- PRODUCTOS ------------------------------------------------------
CREATE TABLE productos (
  id            INT           AUTO_INCREMENT PRIMARY KEY,
  nombre        VARCHAR(200)  NOT NULL,
  id_categoria  INT,
  stock         INT           DEFAULT 0,
  stock_minimo  INT           DEFAULT 5,
  precio_costo  DECIMAL(10,2) DEFAULT 0.00,
  precio_venta  DECIMAL(10,2) DEFAULT 0.00,
  activo        TINYINT(1)    DEFAULT 1,
  created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
  updated_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (id_categoria) REFERENCES categorias(id)
) ENGINE=InnoDB;

INSERT INTO productos (nombre, id_categoria, stock, stock_minimo, precio_costo, precio_venta) VALUES
  ('Laptop Dell Inspiron 15',     1, 12,  5, 580.00, 849.99),
  ('Mouse Inalámbrico Logitech',  1, 45,  5,  12.50,  24.99),
  ('Teclado Mecánico RGB',        1,  3,  5,  35.00,  79.99),
  ('Monitor 24" Full HD',         1,  8,  5, 120.00, 219.99),
  ('Camiseta Deportiva Nike',     2,  0,  5,  15.00,  34.99),
  ('Zapatillas Running',          5, 22,  5,  45.00,  99.99),
  ('Auriculares Sony XB',         1,  2,  5,  28.00,  59.99),
  ('Silla Ergonómica',            3,  6,  5, 110.00, 249.99);

-- -- CLIENTES -------------------------------------------------------
CREATE TABLE clientes (
  id         INT          AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(200) NOT NULL,
  telefono   VARCHAR(50),
  email      VARCHAR(150),
  direccion  TEXT,
  tipo       ENUM('Regular','VIP','Mayorista') DEFAULT 'Regular',
  estado     ENUM('Activo','Inactivo')         DEFAULT 'Activo',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO clientes (nombre, telefono, email, direccion, tipo, estado) VALUES
  ('María López',    '+1 555-1234', 'maria@ejemplo.com',  'Calle 5 #12, Bogotá',      'VIP',       'Activo'),
  ('Carlos Ruiz',    '+1 555-5678', 'carlos@ejemplo.com', 'Av. 8 #34, Medellín',      'Regular',   'Activo'),
  ('Ana García',     '+1 555-9012', 'ana@ejemplo.com',    'Kr. 12 #56, Cali',         'Mayorista', 'Activo'),
  ('Pedro Martínez', '+1 555-3456', 'pedro@ejemplo.com',  'Cll 20 #78, Barranquilla', 'Regular',   'Inactivo'),
  ('Sofía Torres',   '+1 555-7890', 'sofia@ejemplo.com',  'Cra 15 #9, Bucaramanga',   'VIP',       'Activo');

-- -- PROVEEDORES ----------------------------------------------------
CREATE TABLE proveedores (
  id         INT          AUTO_INCREMENT PRIMARY KEY,
  nombre     VARCHAR(200) NOT NULL,
  contacto   VARCHAR(200),
  telefono   VARCHAR(50),
  email      VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO proveedores (nombre, contacto, telefono, email) VALUES
  ('Tech Supplies Co.',  'John Smith',    '+1 800-1001', 'ventas@techsupplies.com'),
  ('Distribuidora XYZ',  'Ana Ramírez',   '+1 800-2002', 'pedidos@distxyz.com'),
  ('KeyBit Corp.',       'Tom Nguyen',    '+1 800-3003', 'orders@keybit.com'),
  ('ScreenZone S.A.',    'Luis Herrera',  '+1 800-4004', 'info@screenzone.com'),
  ('MegaStock S.A.',     'Patricia Ríos', '+1 800-5005', 'stock@megastock.com'),
  ('SportDist. Ltda.',   'Jorge Pinto',   '+1 800-6006', 'deporte@sportdist.com');

-- -- VENTAS ---------------------------------------------------------
CREATE TABLE ventas (
  id          INT           AUTO_INCREMENT PRIMARY KEY,
  codigo      VARCHAR(20)   UNIQUE,
  id_cliente  INT,
  id_usuario  INT           DEFAULT 1,
  subtotal    DECIMAL(10,2) DEFAULT 0.00,
  iva         DECIMAL(10,2) DEFAULT 0.00,
  total       DECIMAL(10,2) DEFAULT 0.00,
  metodo_pago ENUM('Efectivo','Tarjeta de débito','Tarjeta de crédito','Transferencia','Crédito') DEFAULT 'Efectivo',
  estado      ENUM('Completado','Pendiente','Cancelado') DEFAULT 'Completado',
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_cliente) REFERENCES clientes(id),
  FOREIGN KEY (id_usuario) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- -- DETALLE VENTAS -------------------------------------------------
CREATE TABLE detalle_ventas (
  id              INT           AUTO_INCREMENT PRIMARY KEY,
  id_venta        INT           NOT NULL,
  id_producto     INT           NOT NULL,
  cantidad        INT           NOT NULL,
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (id_venta)    REFERENCES ventas(id)    ON DELETE CASCADE,
  FOREIGN KEY (id_producto) REFERENCES productos(id)
) ENGINE=InnoDB;

INSERT INTO ventas (codigo, id_cliente, id_usuario, subtotal, iva, total, metodo_pago, estado, created_at) VALUES
  ('ORD-0318', 1, 1, 110.78, 17.72, 128.50, 'Tarjeta de crédito', 'Completado', '2026-04-13 09:15:00'),
  ('ORD-0317', 2, 1,  36.21,  5.79,  42.00, 'Efectivo',           'Completado', '2026-04-13 08:50:00'),
  ('ORD-0316', 3, 1, 272.41, 42.59, 315.00, 'Transferencia',      'Pendiente',  '2026-04-12 14:30:00'),
  ('ORD-0315', 4, 1,  77.50, 12.40,  89.90, 'Efectivo',           'Completado', '2026-04-12 11:20:00'),
  ('ORD-0314', 5, 1, 181.68, 29.07, 210.75, 'Crédito',            'Cancelado',  '2026-04-11 16:45:00');

-- -- FACTURAS -------------------------------------------------------
CREATE TABLE facturas (
  id         INT           AUTO_INCREMENT PRIMARY KEY,
  numero     VARCHAR(20)   UNIQUE,
  id_venta   INT,
  id_cliente INT,
  subtotal   DECIMAL(10,2) DEFAULT 0.00,
  iva        DECIMAL(10,2) DEFAULT 0.00,
  total      DECIMAL(10,2) DEFAULT 0.00,
  estado     ENUM('Pagada','Pendiente','Cancelada') DEFAULT 'Pendiente',
  fecha      DATE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_venta)   REFERENCES ventas(id),
  FOREIGN KEY (id_cliente) REFERENCES clientes(id)
) ENGINE=InnoDB;

INSERT INTO facturas (numero, id_venta, id_cliente, subtotal, iva, total, estado, fecha) VALUES
  ('FAC-0318', 1, 1, 110.78, 17.72, 128.50, 'Pagada',    '2026-04-13'),
  ('FAC-0317', 2, 2,  36.21,  5.79,  42.00, 'Pagada',    '2026-04-13'),
  ('FAC-0316', 3, 3, 272.41, 42.59, 315.00, 'Pendiente', '2026-04-12'),
  ('FAC-0315', 4, 4,  77.50, 12.40,  89.90, 'Pagada',    '2026-04-12'),
  ('FAC-0314', 5, 5, 181.68, 29.07, 210.75, 'Cancelada', '2026-04-11');

-- -- COMPRAS --------------------------------------------------------
CREATE TABLE compras (
  id             INT           AUTO_INCREMENT PRIMARY KEY,
  codigo         VARCHAR(20)   UNIQUE,
  id_producto    INT,
  id_proveedor   INT,
  cantidad       INT           DEFAULT 1,
  costo_unitario DECIMAL(10,2) DEFAULT 0.00,
  total          DECIMAL(10,2) DEFAULT 0.00,
  estado         ENUM('Recibida','En tránsito','Cancelada') DEFAULT 'En tránsito',
  fecha          DATE,
  created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_producto)  REFERENCES productos(id),
  FOREIGN KEY (id_proveedor) REFERENCES proveedores(id)
) ENGINE=InnoDB;

INSERT INTO compras (codigo, id_producto, id_proveedor, cantidad, costo_unitario, total, estado, fecha) VALUES
  ('OC-001', 1, 1,  10, 580.00, 5800.00, 'Recibida',    '2026-04-05'),
  ('OC-002', 2, 2,  50,  12.50,  625.00, 'Recibida',    '2026-04-07'),
  ('OC-003', 3, 3,  20,  35.00,  700.00, 'En tránsito', '2026-04-09'),
  ('OC-004', 4, 4,  15, 120.00, 1800.00, 'En tránsito', '2026-04-10'),
  ('OC-005', 5, 5, 100,  15.00, 1500.00, 'Recibida',    '2026-04-11'),
  ('OC-006', 6, 6,  30,  45.00, 1350.00, 'Cancelada',   '2026-04-12');

-- -- FIN DEL SCRIPT -------------------------------------------------
