-- MySQL dump 10.13  Distrib 8.0.45, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: InvorixTech
-- ------------------------------------------------------
-- Server version	8.0.45

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `InvorixTech`
--

/*!40000 DROP DATABASE IF EXISTS `InvorixTech`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `InvorixTech` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `InvorixTech`;

--
-- Table structure for table `asientos`
--

DROP TABLE IF EXISTS `asientos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asientos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `concepto` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_asiento` date NOT NULL,
  `fecha_registro` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `tipo_comprobante` enum('Factura','OC','Recibo','Nómina','Ajuste','Cierre','Apertura') COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_comprobante` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Borrador','Registrado','Contabilizado','Cancelado') COLLATE utf8mb4_unicode_ci DEFAULT 'Borrador',
  `usuario_id` int NOT NULL,
  `observacion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  KEY `idx_fecha` (`fecha_asiento`),
  KEY `idx_estado` (`estado`),
  KEY `idx_usuario` (`usuario_id`),
  CONSTRAINT `asientos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Encabezado de asientos contables';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asientos`
--

LOCK TABLES `asientos` WRITE;
/*!40000 ALTER TABLE `asientos` DISABLE KEYS */;
/*!40000 ALTER TABLE `asientos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `asientos_detalles`
--

DROP TABLE IF EXISTS `asientos_detalles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asientos_detalles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `asiento_id` int NOT NULL,
  `cuenta_id` int NOT NULL,
  `tercero_id` int DEFAULT NULL COMMENT 'FK opcional a terceros',
  `debito` decimal(15,2) DEFAULT '0.00',
  `credito` decimal(15,2) DEFAULT '0.00',
  `descripcion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `centro_costo` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Para análisis de costos',
  PRIMARY KEY (`id`),
  KEY `idx_asiento` (`asiento_id`),
  KEY `idx_cuenta` (`cuenta_id`),
  KEY `idx_tercero` (`tercero_id`),
  CONSTRAINT `asientos_detalles_ibfk_1` FOREIGN KEY (`asiento_id`) REFERENCES `asientos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `asientos_detalles_ibfk_2` FOREIGN KEY (`cuenta_id`) REFERENCES `plan_cuentas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Líneas de débito y crédito de asientos';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `asientos_detalles`
--

LOCK TABLES `asientos_detalles` WRITE;
/*!40000 ALTER TABLE `asientos_detalles` DISABLE KEYS */;
/*!40000 ALTER TABLE `asientos_detalles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `auditoria`
--

DROP TABLE IF EXISTS `auditoria`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `auditoria` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int DEFAULT NULL,
  `tabla` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `registro_id` int DEFAULT NULL,
  `operacion` enum('INSERT','UPDATE','DELETE','LOGIN','LOGOUT') COLLATE utf8mb4_unicode_ci NOT NULL,
  `valores_previos` json DEFAULT NULL,
  `valores_nuevos` json DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `timestamp` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usuario` (`id_usuario`),
  KEY `idx_tabla` (`tabla`),
  KEY `idx_timestamp` (`timestamp`),
  CONSTRAINT `auditoria_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `auditoria`
--

LOCK TABLES `auditoria` WRITE;
/*!40000 ALTER TABLE `auditoria` DISABLE KEYS */;
/*!40000 ALTER TABLE `auditoria` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categorias` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

LOCK TABLES `categorias` WRITE;
/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'Electrónica'),(2,'Ropa'),(3,'Hogar'),(4,'Alimentos'),(5,'Deportes');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `clientes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` text COLLATE utf8mb4_unicode_ci,
  `tipo` enum('Regular','VIP','Mayorista') COLLATE utf8mb4_unicode_ci DEFAULT 'Regular',
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'Activo',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (1,'María López','+1 555-1234','maria@ejemplo.com','Calle 5 #12, Bogotá','VIP','Activo','2026-04-14 03:03:04'),(2,'Carlos Ruiz','+1 555-5678','carlos@ejemplo.com','Av. 8 #34, Medellín','Regular','Activo','2026-04-14 03:03:04'),(3,'Ana García','+1 555-9012','ana@ejemplo.com','Kr. 12 #56, Cali','Mayorista','Activo','2026-04-14 03:03:04'),(4,'Pedro Martínez','+1 555-3456','pedro@ejemplo.com','Cll 20 #78, Barranquilla','Regular','Inactivo','2026-04-14 03:03:04'),(5,'Sofía Torres','+1 555-7890','sofia@ejemplo.com','Cra 15 #9, Bucaramanga','VIP','Activo','2026-04-14 03:03:04'),(6,'Laura Jiménez','555-0201','laura@email.com','Av. Principal 45','Regular','Activo','2026-04-14 05:38:40'),(7,'Diego Salinas','555-0202','diego@email.com','Calle 12 #88','VIP','Activo','2026-04-14 05:38:40'),(8,'Valeria Morales','555-0203','valeria@email.com','Carrera 7 #23','Regular','Activo','2026-04-14 05:38:40'),(9,'Andrés Castillo','555-0204','andres@email.com','Cl 50 #15-30','Mayorista','Activo','2026-04-14 05:38:40'),(10,'Natalia Vargas','555-0205','natalia@email.com','Av. 68 #10-40','VIP','Activo','2026-04-14 05:38:40');
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `compras`
--

DROP TABLE IF EXISTS `compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `compras` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_producto` int DEFAULT NULL,
  `id_proveedor` int DEFAULT NULL,
  `cantidad` int DEFAULT '1',
  `costo_unitario` decimal(10,2) DEFAULT '0.00',
  `total` decimal(10,2) DEFAULT '0.00',
  `estado` enum('Recibida','En tránsito','Cancelada') COLLATE utf8mb4_unicode_ci DEFAULT 'En tránsito',
  `fecha` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `id_producto` (`id_producto`),
  KEY `id_proveedor` (`id_proveedor`),
  CONSTRAINT `compras_ibfk_1` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`),
  CONSTRAINT `compras_ibfk_2` FOREIGN KEY (`id_proveedor`) REFERENCES `proveedores` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `compras`
--

LOCK TABLES `compras` WRITE;
/*!40000 ALTER TABLE `compras` DISABLE KEYS */;
INSERT INTO `compras` VALUES (1,'OC-001',1,1,10,580.00,5800.00,'Recibida','2026-04-05','2026-04-14 03:03:04'),(2,'OC-002',2,2,50,12.50,625.00,'Recibida','2026-04-07','2026-04-14 03:03:04'),(3,'OC-003',3,3,20,35.00,700.00,'En tránsito','2026-04-09','2026-04-14 03:03:04'),(4,'OC-004',4,4,15,120.00,1800.00,'En tránsito','2026-04-10','2026-04-14 03:03:04'),(5,'OC-005',5,5,100,15.00,1500.00,'Recibida','2026-04-11','2026-04-14 03:03:04'),(6,'OC-006',6,6,30,45.00,1350.00,'Cancelada','2026-04-12','2026-04-14 03:03:04');
/*!40000 ALTER TABLE `compras` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `configuracion`
--

DROP TABLE IF EXISTS `configuracion`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `configuracion` (
  `id` int NOT NULL AUTO_INCREMENT,
  `clave` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` longtext COLLATE utf8mb4_unicode_ci,
  `tipo` enum('string','number','boolean','json','password') COLLATE utf8mb4_unicode_ci DEFAULT 'string',
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clave` (`clave`)
) ENGINE=InnoDB AUTO_INCREMENT=80 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `configuracion`
--

LOCK TABLES `configuracion` WRITE;
/*!40000 ALTER TABLE `configuracion` DISABLE KEYS */;
INSERT INTO `configuracion` VALUES (1,'empresa_nombre','InvorixTech S.A.S','string','Nombre oficial de la empresa','2026-06-11 04:13:50'),(2,'empresa_nit','123.456.789-0','string','NIT de la empresa','2026-06-11 04:13:50'),(3,'empresa_email','contacto@invorixtech.com','string','Email de contacto','2026-06-11 04:13:50'),(4,'empresa_telefono','+57 1 2345 6789','string','Teléfono de contacto','2026-06-11 04:13:50'),(5,'empresa_direccion','Bogotá, Colombia','string','Dirección principal','2026-06-11 04:13:50'),(6,'empresa_logo_url','/assets/logo.png','string','URL del logo','2026-06-11 04:13:50'),(7,'moneda_simbolo','$','string','Símbolo de moneda','2026-06-11 04:13:50'),(8,'moneda_codigo','COP','string','Código ISO de moneda','2026-06-11 04:13:50'),(9,'iva_porcentaje','19','number','Porcentaje de IVA','2026-06-11 04:13:50'),(10,'dian_ambiente','1','number','1=Producción, 2=Pruebas','2026-06-11 04:13:50'),(11,'dian_certificado_path','','password','Ruta del certificado digital','2026-06-11 04:13:50'),(12,'dian_pin','','password','PIN del certificado','2026-06-11 04:13:50'),(13,'dian_habilitada','false','boolean','Facturación electrónica habilitada','2026-06-11 04:13:50'),(14,'soporte_email','soporte@invorixtech.com','string','Email de soporte','2026-06-11 04:13:50'),(15,'soporte_telefono','+57 1 6789 0123','string','Teléfono de soporte','2026-06-11 04:13:50'),(46,'dian_url_ws','https://vpfe-hab.dian.gov.co/WcfDianCustomerServices.svc','string','Endpoint SOAP DIAN segun ambiente','2026-06-12 16:16:15'),(47,'dian_software_id','','password','Software ID asignado por DIAN','2026-06-12 16:16:15'),(48,'dian_software_pin','','password','Software PIN asignado por DIAN','2026-06-12 16:16:15'),(49,'dian_test_set_id','','string','Identificador set de pruebas DIAN','2026-06-12 16:16:15'),(50,'dian_envio_sincrono','true','boolean','Usar SendBillSync cuando aplique','2026-06-12 16:16:15'),(52,'stripe_secret_key','','password','Secret key de Stripe','2026-06-12 16:16:15'),(53,'stripe_webhook_secret','','password','Firma del webhook Stripe','2026-06-12 16:16:15'),(54,'pse_endpoint','','string','Endpoint del agregador PSE','2026-06-12 16:16:15'),(55,'pse_api_key','','password','API key del agregador PSE','2026-06-12 16:16:15'),(56,'datafono_terminal_id','','string','Identificador del datafono o terminal','2026-06-12 16:16:15'),(57,'datafono_provider','','string','Proveedor de datafono','2026-06-12 16:16:15'),(58,'whatsapp_token','','password','Token WhatsApp Cloud API','2026-06-12 16:16:15'),(59,'whatsapp_phone_number_id','','string','Phone Number ID de WhatsApp Cloud API','2026-06-12 16:16:15'),(60,'sms_endpoint','','string','Endpoint proveedor SMS','2026-06-12 16:16:15'),(61,'sms_api_key','','password','API key proveedor SMS','2026-06-12 16:16:15'),(62,'mobile_api_enabled','true','boolean','API movil habilitada','2026-06-12 16:16:15');
/*!40000 ALTER TABLE `configuracion` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `crm_contactos`
--

DROP TABLE IF EXISTS `crm_contactos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_contactos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int NOT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `cargo` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `es_principal` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_cliente` (`id_cliente`),
  CONSTRAINT `crm_contactos_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `crm_contactos`
--

LOCK TABLES `crm_contactos` WRITE;
/*!40000 ALTER TABLE `crm_contactos` DISABLE KEYS */;
/*!40000 ALTER TABLE `crm_contactos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `crm_seguimiento`
--

DROP TABLE IF EXISTS `crm_seguimiento`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `crm_seguimiento` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_oportunidad` int NOT NULL,
  `id_usuario` int NOT NULL,
  `tipo` enum('Llamada','Email','Reunión','Mensaje','Nota') COLLATE utf8mb4_unicode_ci DEFAULT 'Nota',
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `fecha_proxima` datetime DEFAULT NULL,
  `estado` enum('Completado','Pendiente','Cancelado') COLLATE utf8mb4_unicode_ci DEFAULT 'Completado',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_oportunidad` (`id_oportunidad`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `crm_seguimiento_ibfk_1` FOREIGN KEY (`id_oportunidad`) REFERENCES `oportunidades` (`id`) ON DELETE CASCADE,
  CONSTRAINT `crm_seguimiento_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `crm_seguimiento`
--

LOCK TABLES `crm_seguimiento` WRITE;
/*!40000 ALTER TABLE `crm_seguimiento` DISABLE KEYS */;
/*!40000 ALTER TABLE `crm_seguimiento` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `declarativas`
--

DROP TABLE IF EXISTS `declarativas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `declarativas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `periodo` enum('Mensual','Trimestral','Semestral','Anual') COLLATE utf8mb4_unicode_ci NOT NULL,
  `mes_inicio` int DEFAULT NULL,
  `mes_fin` int DEFAULT NULL,
  `anio` int NOT NULL,
  `total_ventas` decimal(15,2) DEFAULT NULL,
  `iva_generado` decimal(15,2) DEFAULT NULL,
  `iva_descontable` decimal(15,2) DEFAULT NULL,
  `iva_a_pagar` decimal(15,2) DEFAULT NULL,
  `retenciones_recibidas` decimal(15,2) DEFAULT NULL,
  `total_renta` decimal(15,2) DEFAULT NULL,
  `impuesto_renta` decimal(15,2) DEFAULT NULL,
  `estado` enum('Borrador','Presentada','Revisada','Aprobada') COLLATE utf8mb4_unicode_ci DEFAULT 'Borrador',
  `fecha_presentacion` date DEFAULT NULL,
  `numero_declaracion` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_declarativa` (`periodo`,`anio`,`mes_inicio`,`mes_fin`),
  KEY `idx_estado` (`estado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Declarativas fiscales mensuales/anuales';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `declarativas`
--

LOCK TABLES `declarativas` WRITE;
/*!40000 ALTER TABLE `declarativas` DISABLE KEYS */;
/*!40000 ALTER TABLE `declarativas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `detalle_ventas`
--

DROP TABLE IF EXISTS `detalle_ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_venta` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `id_venta` (`id_venta`),
  KEY `id_producto` (`id_producto`),
  CONSTRAINT `detalle_ventas_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`) ON DELETE CASCADE,
  CONSTRAINT `detalle_ventas_ibfk_2` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_ventas`
--

LOCK TABLES `detalle_ventas` WRITE;
/*!40000 ALTER TABLE `detalle_ventas` DISABLE KEYS */;
INSERT INTO `detalle_ventas` VALUES (1,6,7,1,59.99,59.99),(2,7,7,1,59.99,59.99),(3,8,7,5,59.99,299.95),(4,9,8,2,249.99,499.98),(5,10,1,2,849.99,1699.98),(6,11,7,1,59.99,59.99),(7,12,7,1,59.99,59.99),(8,13,7,1,59.99,59.99),(9,14,6,20,99.99,1999.80),(10,15,33,8,29.99,239.92),(11,16,29,2,44.99,89.98),(12,17,33,1,29.99,29.99),(13,18,32,1,74.99,74.99),(14,18,30,1,35.99,35.99),(15,18,24,1,18.99,18.99),(16,18,22,1,34.99,34.99),(17,18,18,1,15.99,15.99),(18,19,32,1,74.99,74.99),(19,20,32,1,74.99,74.99),(20,20,30,1,35.99,35.99),(21,21,32,1,74.99,74.99),(22,21,19,1,24.99,24.99),(23,22,30,1,35.99,35.99),(24,22,28,1,11.99,11.99),(25,22,24,1,18.99,18.99),(26,23,30,3,35.99,107.97);
/*!40000 ALTER TABLE `detalle_ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `dian_envios`
--

DROP TABLE IF EXISTS `dian_envios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `dian_envios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_factura` int NOT NULL,
  `track_id` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ambiente` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT '2',
  `endpoint` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_xml` longtext COLLATE utf8mb4_unicode_ci,
  `response_xml` longtext COLLATE utf8mb4_unicode_ci,
  `http_status` int DEFAULT NULL,
  `codigo_respuesta` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mensaje_respuesta` text COLLATE utf8mb4_unicode_ci,
  `estado` enum('Pendiente','Enviada','Aceptada','Rechazada','Error') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `duracion_ms` int DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `track_id` (`track_id`),
  KEY `idx_factura` (`id_factura`),
  KEY `idx_estado` (`estado`),
  CONSTRAINT `dian_envios_ibfk_1` FOREIGN KEY (`id_factura`) REFERENCES `facturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dian_envios`
--

LOCK TABLES `dian_envios` WRITE;
/*!40000 ALTER TABLE `dian_envios` DISABLE KEYS */;
/*!40000 ALTER TABLE `dian_envios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facturas`
--

DROP TABLE IF EXISTS `facturas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `numero` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_venta` int DEFAULT NULL,
  `id_cliente` int DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT '0.00',
  `iva` decimal(10,2) DEFAULT '0.00',
  `total` decimal(10,2) DEFAULT '0.00',
  `estado` enum('Pagada','Pendiente','Cancelada') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `fecha` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `numero_electronico` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cuve` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado_dian` enum('Generada','Enviada','Confirmada','Rechazada','Cancelada') COLLATE utf8mb4_unicode_ci DEFAULT 'Generada',
  `xml_bin` longblob,
  `pdf_bin` longblob,
  `id_usuario_autorizo` int DEFAULT NULL,
  `fecha_autorizacion` datetime DEFAULT NULL,
  `motivo_rechazo` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero` (`numero`),
  UNIQUE KEY `numero_electronico` (`numero_electronico`),
  UNIQUE KEY `cuve` (`cuve`),
  KEY `id_venta` (`id_venta`),
  KEY `id_cliente` (`id_cliente`),
  CONSTRAINT `facturas_ibfk_1` FOREIGN KEY (`id_venta`) REFERENCES `ventas` (`id`),
  CONSTRAINT `facturas_ibfk_2` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facturas`
--

LOCK TABLES `facturas` WRITE;
/*!40000 ALTER TABLE `facturas` DISABLE KEYS */;
INSERT INTO `facturas` VALUES (1,'FAC-0318',1,1,110.78,17.72,128.50,'Pagada','2026-04-13','2026-04-14 03:03:04',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(2,'FAC-0317',2,2,36.21,5.79,42.00,'Pagada','2026-04-13','2026-04-14 03:03:04',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(3,'FAC-0316',3,3,272.41,42.59,315.00,'Pagada','2026-04-12','2026-04-14 03:03:04',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(4,'FAC-0315',4,4,77.50,12.40,89.90,'Pagada','2026-04-12','2026-04-14 03:03:04',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(5,'FAC-0314',5,5,181.68,29.07,210.75,'Cancelada','2026-04-11','2026-04-14 03:03:04',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(6,'FAC-0006',6,NULL,59.99,9.60,69.59,'Pagada','2026-04-13','2026-04-14 04:06:23',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(7,'FAC-0007',7,NULL,59.99,9.60,69.59,'Pagada','2026-04-13','2026-04-14 04:39:29',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(8,'FAC-0008',8,NULL,299.95,47.99,347.94,'Pagada','2026-04-14','2026-04-14 05:07:25',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(9,'FAC-0009',9,4,499.98,80.00,579.98,'Pagada','2026-04-14','2026-04-14 05:08:26',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(10,'FAC-0010',10,1,1699.98,272.00,1971.98,'Pagada','2026-04-14','2026-04-14 05:16:40',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(11,'FAC-0011',11,NULL,59.99,9.60,69.59,'Pagada','2026-04-14','2026-04-14 05:23:14',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(12,'FAC-0012',12,4,59.99,9.60,69.59,'Pagada','2026-04-14','2026-04-14 05:26:53',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(13,'FAC-0013',13,2,59.99,9.60,69.59,'Pagada','2026-04-14','2026-04-14 05:28:25',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(14,'FAC-0014',14,3,1999.80,319.97,2319.77,'Pagada','2026-04-14','2026-04-14 05:31:24',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(15,'FAC-0015',15,7,239.92,38.39,278.31,'Pagada','2026-04-14','2026-04-14 05:43:47',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(16,'FAC-0016',16,1,89.98,14.40,104.38,'Pagada','2026-04-17','2026-04-17 13:40:22',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(17,'FAC-0017',17,NULL,29.99,4.80,34.79,'Pagada','2026-04-17','2026-04-17 13:47:52',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(18,'FAC-0018',18,7,180.95,28.95,209.90,'Pagada','2026-04-17','2026-04-17 18:34:11',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(19,'FAC-0019',19,10,74.99,12.00,86.99,'Pagada','2026-04-20','2026-04-20 23:45:12',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(20,'FAC-0020',20,NULL,110.98,17.76,128.74,'Pagada','2026-04-20','2026-04-21 00:14:39',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(21,'FAC-0021',21,10,99.98,16.00,115.98,'Pagada','2026-06-10','2026-06-11 03:33:14',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(22,'FAC-0022',22,NULL,66.97,10.72,77.69,'Pagada','2026-06-11','2026-06-12 03:01:25',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL),(23,'FAC-0023',23,NULL,107.97,17.28,125.25,'Pagada','2026-06-12','2026-06-12 16:21:13',NULL,NULL,'Generada',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `facturas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facturas_dian`
--

DROP TABLE IF EXISTS `facturas_dian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `facturas_dian` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_factura` int NOT NULL,
  `tipo_documento` enum('01','02','03','91','92','94') COLLATE utf8mb4_unicode_ci DEFAULT '01',
  `codigo_receptor` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `numero_ambiente` int DEFAULT '1',
  `numero_resolucion` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `prefijo` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fecha_resolucion` date DEFAULT NULL,
  `fecha_vigencia` date DEFAULT NULL,
  `vr_desde` decimal(18,2) DEFAULT NULL,
  `vr_hasta` decimal(18,2) DEFAULT NULL,
  `proxy_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `id_factura` (`id_factura`),
  CONSTRAINT `facturas_dian_ibfk_1` FOREIGN KEY (`id_factura`) REFERENCES `facturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facturas_dian`
--

LOCK TABLES `facturas_dian` WRITE;
/*!40000 ALTER TABLE `facturas_dian` DISABLE KEYS */;
/*!40000 ALTER TABLE `facturas_dian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historial_saldos`
--

DROP TABLE IF EXISTS `historial_saldos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `historial_saldos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cuenta_id` int NOT NULL,
  `fecha` date NOT NULL,
  `saldo_antes` decimal(15,2) DEFAULT NULL,
  `saldo_despues` decimal(15,2) DEFAULT NULL,
  `tipo_movimiento` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `asiento_id` int DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asiento_id` (`asiento_id`),
  KEY `idx_cuenta_fecha` (`cuenta_id`,`fecha`),
  CONSTRAINT `historial_saldos_ibfk_1` FOREIGN KEY (`cuenta_id`) REFERENCES `plan_cuentas` (`id`),
  CONSTRAINT `historial_saldos_ibfk_2` FOREIGN KEY (`asiento_id`) REFERENCES `asientos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Histórico de cambios en saldos';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historial_saldos`
--

LOCK TABLES `historial_saldos` WRITE;
/*!40000 ALTER TABLE `historial_saldos` DISABLE KEYS */;
/*!40000 ALTER TABLE `historial_saldos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impuestos`
--

DROP TABLE IF EXISTS `impuestos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `impuestos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tipo` enum('IVA','ReteFuente','ReteIVA','Consumo','Arancel','CREE','Otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `porcentaje` decimal(5,2) NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `cuenta_impuesto_id` int DEFAULT NULL COMMENT 'Cuenta donde se registra',
  `cuenta_pago_id` int DEFAULT NULL COMMENT 'Cuenta de pago del impuesto',
  `activo` tinyint(1) DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `nombre` (`nombre`),
  KEY `cuenta_impuesto_id` (`cuenta_impuesto_id`),
  KEY `cuenta_pago_id` (`cuenta_pago_id`),
  KEY `idx_tipo` (`tipo`),
  CONSTRAINT `impuestos_ibfk_1` FOREIGN KEY (`cuenta_impuesto_id`) REFERENCES `plan_cuentas` (`id`),
  CONSTRAINT `impuestos_ibfk_2` FOREIGN KEY (`cuenta_pago_id`) REFERENCES `plan_cuentas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Configuración de impuestos y retenciones';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `impuestos`
--

LOCK TABLES `impuestos` WRITE;
/*!40000 ALTER TABLE `impuestos` DISABLE KEYS */;
INSERT INTO `impuestos` VALUES (1,'IVA 19%','IVA',19.00,'Impuesto al Valor Agregado',NULL,NULL,1),(2,'IVA 5%','IVA',5.00,'IVA reducido',NULL,NULL,1),(3,'Retención en la Fuente 2%','ReteFuente',2.00,'Retención en la fuente - servicios',NULL,NULL,1),(4,'Retención IVA 15%','ReteIVA',15.00,'Retención de IVA',NULL,NULL,1);
/*!40000 ALTER TABLE `impuestos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mobile_dispositivos`
--

DROP TABLE IF EXISTS `mobile_dispositivos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `mobile_dispositivos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `device_token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plataforma` enum('ios','android','web') COLLATE utf8mb4_unicode_ci DEFAULT 'web',
  `activo` tinyint(1) DEFAULT '1',
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `device_token` (`device_token`),
  KEY `idx_usuario` (`id_usuario`),
  CONSTRAINT `mobile_dispositivos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mobile_dispositivos`
--

LOCK TABLES `mobile_dispositivos` WRITE;
/*!40000 ALTER TABLE `mobile_dispositivos` DISABLE KEYS */;
/*!40000 ALTER TABLE `mobile_dispositivos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `movimientos_impuestos`
--

DROP TABLE IF EXISTS `movimientos_impuestos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `movimientos_impuestos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `factura_id` int DEFAULT NULL COMMENT 'FK a facturas',
  `impuesto_id` int NOT NULL,
  `base_gravable` decimal(15,2) NOT NULL,
  `valor_impuesto` decimal(15,2) NOT NULL,
  `fecha_movimiento` date NOT NULL,
  `tipo_movimiento` enum('Compra','Venta','Ajuste') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`),
  KEY `impuesto_id` (`impuesto_id`),
  KEY `idx_fecha` (`fecha_movimiento`),
  KEY `idx_tipo` (`tipo_movimiento`),
  CONSTRAINT `movimientos_impuestos_ibfk_1` FOREIGN KEY (`impuesto_id`) REFERENCES `impuestos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Registro de impuestos por movimiento';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `movimientos_impuestos`
--

LOCK TABLES `movimientos_impuestos` WRITE;
/*!40000 ALTER TABLE `movimientos_impuestos` DISABLE KEYS */;
/*!40000 ALTER TABLE `movimientos_impuestos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificaciones`
--

DROP TABLE IF EXISTS `notificaciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificaciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `titulo` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci,
  `tipo` enum('Alerta','Información','Éxito','Error','Recordatorio') COLLATE utf8mb4_unicode_ci DEFAULT 'Información',
  `url_accion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `leida` tinyint(1) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_usuario` (`id_usuario`),
  CONSTRAINT `notificaciones_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificaciones`
--

LOCK TABLES `notificaciones` WRITE;
/*!40000 ALTER TABLE `notificaciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `notificaciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificaciones_envios`
--

DROP TABLE IF EXISTS `notificaciones_envios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificaciones_envios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `canal` enum('whatsapp','sms','push') COLLATE utf8mb4_unicode_ci NOT NULL,
  `destinatario` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mensaje` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `plantilla` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `estado` enum('Pendiente','ConfiguracionPendiente','Enviado','Error') COLLATE utf8mb4_unicode_ci DEFAULT 'Pendiente',
  `intentos` int DEFAULT '0',
  `respuesta_proveedor` json DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `enviado_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_canal_estado` (`canal`,`estado`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificaciones_envios`
--

LOCK TABLES `notificaciones_envios` WRITE;
/*!40000 ALTER TABLE `notificaciones_envios` DISABLE KEYS */;
/*!40000 ALTER TABLE `notificaciones_envios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `oportunidades`
--

DROP TABLE IF EXISTS `oportunidades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `oportunidades` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_cliente` int NOT NULL,
  `id_usuario` int NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `valor_estimado` decimal(12,2) DEFAULT '0.00',
  `probabilidad` int DEFAULT '50',
  `etapa` enum('Prospecto','Contacto','Propuesta','Negociación','Cierre','Ganada','Perdida') COLLATE utf8mb4_unicode_ci DEFAULT 'Prospecto',
  `fecha_cierre` date DEFAULT NULL,
  `razon_perdida` text COLLATE utf8mb4_unicode_ci,
  `prioridad` enum('Baja','Media','Alta','Crítica') COLLATE utf8mb4_unicode_ci DEFAULT 'Media',
  `estado` enum('Activa','Inactiva','Archivada') COLLATE utf8mb4_unicode_ci DEFAULT 'Activa',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `oportunidades_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`),
  CONSTRAINT `oportunidades_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `oportunidades`
--

LOCK TABLES `oportunidades` WRITE;
/*!40000 ALTER TABLE `oportunidades` DISABLE KEYS */;
/*!40000 ALTER TABLE `oportunidades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pagos_integraciones`
--

DROP TABLE IF EXISTS `pagos_integraciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `pagos_integraciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_factura` int NOT NULL,
  `proveedor` enum('stripe','pse','datafono') COLLATE utf8mb4_unicode_ci NOT NULL,
  `proveedor_id` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `referencia` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `valor` decimal(12,2) NOT NULL,
  `moneda` char(3) COLLATE utf8mb4_unicode_ci DEFAULT 'COP',
  `estado` enum('Creado','ConfiguracionPendiente','Pendiente','Aprobado','Rechazado','Cancelado','Error') COLLATE utf8mb4_unicode_ci DEFAULT 'Creado',
  `checkout_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `referencia` (`referencia`),
  KEY `idx_factura` (`id_factura`),
  KEY `idx_proveedor_estado` (`proveedor`,`estado`),
  CONSTRAINT `pagos_integraciones_ibfk_1` FOREIGN KEY (`id_factura`) REFERENCES `facturas` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pagos_integraciones`
--

LOCK TABLES `pagos_integraciones` WRITE;
/*!40000 ALTER TABLE `pagos_integraciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `pagos_integraciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plan_cuentas`
--

DROP TABLE IF EXISTS `plan_cuentas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `plan_cuentas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT '1000, 1100, 1110, etc',
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `tipo_cuenta` enum('Activo','Pasivo','Patrimonio','Ingreso','Egreso','Costo') COLLATE utf8mb4_unicode_ci NOT NULL,
  `naturaleza` enum('Débito','Crédito') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Débito',
  `nivel` int NOT NULL DEFAULT '0' COMMENT '0=Principal, 1=Grupo, 2=Cuenta, 3=Subcuenta',
  `cuenta_padre_id` int DEFAULT NULL COMMENT 'FK a tabla plan_cuentas para jerarquía',
  `saldo_inicial` decimal(15,2) DEFAULT '0.00',
  `saldo_actual` decimal(15,2) DEFAULT '0.00',
  `es_controlada` tinyint(1) DEFAULT '0' COMMENT 'Requiere tercero',
  `activa` tinyint(1) DEFAULT '1',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `idx_codigo` (`codigo`),
  KEY `idx_tipo` (`tipo_cuenta`),
  KEY `idx_padre` (`cuenta_padre_id`),
  CONSTRAINT `plan_cuentas_ibfk_1` FOREIGN KEY (`cuenta_padre_id`) REFERENCES `plan_cuentas` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Plan de cuentas contables (COG)';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plan_cuentas`
--

LOCK TABLES `plan_cuentas` WRITE;
/*!40000 ALTER TABLE `plan_cuentas` DISABLE KEYS */;
INSERT INTO `plan_cuentas` VALUES (1,'1000','ACTIVO','Activo Total','Activo','Débito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(2,'1100','ACTIVO CORRIENTE',NULL,'Activo','Débito',1,1,0.00,0.00,0,1,'2026-06-12 03:04:45'),(3,'1110','Caja y Bancos',NULL,'Activo','Débito',2,2,0.00,0.00,0,1,'2026-06-12 03:04:45'),(4,'1120','Cuentas por Cobrar',NULL,'Activo','Débito',2,2,0.00,0.00,0,1,'2026-06-12 03:04:45'),(5,'1130','Inventarios',NULL,'Activo','Débito',2,2,0.00,0.00,0,1,'2026-06-12 03:04:45'),(6,'1200','ACTIVO NO CORRIENTE',NULL,'Activo','Débito',1,1,0.00,0.00,0,1,'2026-06-12 03:04:45'),(7,'1210','Propiedad, Planta y Equipo',NULL,'Activo','Débito',2,7,0.00,0.00,0,1,'2026-06-12 03:04:45'),(8,'1220','Depreciación Acumulada',NULL,'Activo','Crédito',2,7,0.00,0.00,0,1,'2026-06-12 03:04:45'),(9,'2000','PASIVO','Pasivo Total','Pasivo','Crédito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(10,'2100','PASIVO CORRIENTE',NULL,'Pasivo','Crédito',1,9,0.00,0.00,0,1,'2026-06-12 03:04:45'),(11,'2110','Cuentas por Pagar',NULL,'Pasivo','Crédito',2,10,0.00,0.00,0,1,'2026-06-12 03:04:45'),(12,'2120','Obligaciones Financieras',NULL,'Pasivo','Crédito',2,10,0.00,0.00,0,1,'2026-06-12 03:04:45'),(13,'2130','Impuestos por Pagar',NULL,'Pasivo','Crédito',2,10,0.00,0.00,0,1,'2026-06-12 03:04:45'),(14,'2200','PASIVO NO CORRIENTE',NULL,'Pasivo','Crédito',1,9,0.00,0.00,0,1,'2026-06-12 03:04:45'),(15,'2210','Deuda a Largo Plazo',NULL,'Pasivo','Crédito',2,14,0.00,0.00,0,1,'2026-06-12 03:04:45'),(16,'3000','PATRIMONIO','Patrimonio Total','Patrimonio','Crédito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(17,'3100','Capital Social',NULL,'Patrimonio','Crédito',1,16,0.00,0.00,0,1,'2026-06-12 03:04:45'),(18,'3200','Ganancias Retenidas',NULL,'Patrimonio','Crédito',1,16,0.00,0.00,0,1,'2026-06-12 03:04:45'),(19,'4000','INGRESOS','Ingresos Operacionales','Ingreso','Crédito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(21,'4200','Ventas de Servicios',NULL,'Ingreso','Crédito',1,21,0.00,0.00,0,1,'2026-06-12 03:04:45'),(22,'4300','Devoluciones en Ventas',NULL,'Ingreso','Débito',1,21,0.00,0.00,0,1,'2026-06-12 03:04:45'),(23,'4900','Otros Ingresos',NULL,'Ingreso','Crédito',1,21,0.00,0.00,0,1,'2026-06-12 03:04:45'),(24,'5000','COSTOS','Costos de Venta','Costo','Débito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(26,'5200','Materias Primas',NULL,'Costo','Débito',1,26,0.00,0.00,0,1,'2026-06-12 03:04:45'),(27,'6000','GASTOS OPERACIONALES','Gastos de Operación','Egreso','Débito',0,NULL,0.00,0.00,0,1,'2026-06-12 03:04:45'),(29,'6200','Servicios',NULL,'Egreso','Débito',1,29,0.00,0.00,0,1,'2026-06-12 03:04:45'),(30,'6300','Impuestos y Contribuciones',NULL,'Egreso','Débito',1,29,0.00,0.00,0,1,'2026-06-12 03:04:45'),(31,'6400','Gastos de Administración',NULL,'Egreso','Débito',1,29,0.00,0.00,0,1,'2026-06-12 03:04:45');
/*!40000 ALTER TABLE `plan_cuentas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `planes`
--

DROP TABLE IF EXISTS `planes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `planes` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `precio_mes` decimal(10,2) DEFAULT '0.00',
  `precio_ano` decimal(10,2) DEFAULT '0.00',
  `orden` int DEFAULT '0',
  `activo` tinyint(1) DEFAULT '1',
  `funcionalidades` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `planes`
--

LOCK TABLES `planes` WRITE;
/*!40000 ALTER TABLE `planes` DISABLE KEYS */;
INSERT INTO `planes` VALUES (1,'Básico','Perfecto para negocios pequeños',29.99,299.90,1,1,'{\"soporte\": \"email\", \"usuarios\": 1, \"facturas_mes\": 50, \"reportes_basicos\": true}','2026-06-11 04:11:26'),(2,'Profesional','Para empresas en crecimiento',79.99,799.90,2,1,'{\"crm\": true, \"soporte\": \"chat\", \"usuarios\": 5, \"facturas_mes\": 500, \"integraciones\": true}','2026-06-11 04:11:26'),(3,'Empresarial','Solución completa y escalable',199.99,1999.90,3,1,'{\"crm\": true, \"soporte\": \"dedicado\", \"api_rest\": true, \"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"integraciones\": true, \"facturacion_electronica\": true}','2026-06-11 04:11:26'),(4,'Prueba Gratis','Acceso completo por 14 días',0.00,0.00,0,1,'{\"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"dias_vigencia\": 14}','2026-06-11 04:11:26'),(5,'Básico','Perfecto para negocios pequeños',29.99,299.90,1,1,'{\"soporte\": \"email\", \"usuarios\": 1, \"facturas_mes\": 50, \"reportes_basicos\": true}','2026-06-12 02:40:38'),(6,'Profesional','Para empresas en crecimiento',79.99,799.90,2,1,'{\"crm\": true, \"soporte\": \"chat\", \"usuarios\": 5, \"facturas_mes\": 500, \"integraciones\": true}','2026-06-12 02:40:38'),(7,'Empresarial','Solución completa y escalable',199.99,1999.90,3,1,'{\"crm\": true, \"soporte\": \"dedicado\", \"api_rest\": true, \"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"integraciones\": true, \"facturacion_electronica\": true}','2026-06-12 02:40:38'),(8,'Prueba Gratis','Acceso completo por 14 días',0.00,0.00,0,1,'{\"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"dias_vigencia\": 14}','2026-06-12 02:40:38'),(9,'Básico','Perfecto para negocios pequeños',29.99,299.90,1,1,'{\"soporte\": \"email\", \"usuarios\": 1, \"facturas_mes\": 50, \"reportes_basicos\": true}','2026-06-12 02:41:41'),(10,'Profesional','Para empresas en crecimiento',79.99,799.90,2,1,'{\"crm\": true, \"soporte\": \"chat\", \"usuarios\": 5, \"facturas_mes\": 500, \"integraciones\": true}','2026-06-12 02:41:41'),(11,'Empresarial','Solución completa y escalable',199.99,1999.90,3,1,'{\"crm\": true, \"soporte\": \"dedicado\", \"api_rest\": true, \"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"integraciones\": true, \"facturacion_electronica\": true}','2026-06-12 02:41:41'),(12,'Prueba Gratis','Acceso completo por 14 días',0.00,0.00,0,1,'{\"usuarios\": \"ilimitados\", \"facturas_mes\": \"ilimitadas\", \"dias_vigencia\": 14}','2026-06-12 02:41:41');
/*!40000 ALTER TABLE `planes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `id_categoria` int DEFAULT NULL,
  `stock` int DEFAULT '0',
  `stock_minimo` int DEFAULT '5',
  `precio_costo` decimal(10,2) DEFAULT '0.00',
  `precio_venta` decimal(10,2) DEFAULT '0.00',
  `activo` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_categoria` (`id_categoria`),
  CONSTRAINT `productos_ibfk_1` FOREIGN KEY (`id_categoria`) REFERENCES `categorias` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'Laptop Dell Inspiron 15',1,10,5,580.00,849.99,1,'2026-04-14 03:03:04','2026-04-14 05:16:40'),(2,'Mouse Inalámbrico Logitech',1,45,5,12.50,24.99,1,'2026-04-14 03:03:04','2026-04-14 03:03:04'),(3,'Teclado Mecánico RGB',1,3,5,35.00,79.99,1,'2026-04-14 03:03:04','2026-04-14 03:03:04'),(4,'Monitor 24\" Full HD',1,8,5,120.00,219.99,1,'2026-04-14 03:03:04','2026-04-14 03:03:04'),(5,'Camiseta Deportiva Nike',2,0,5,15.00,34.99,1,'2026-04-14 03:03:04','2026-04-14 03:03:04'),(6,'Zapatillas Running',5,2,5,45.00,99.99,1,'2026-04-14 03:03:04','2026-04-14 05:31:24'),(7,'Auriculares Sony XB',1,2,5,28.00,59.99,1,'2026-04-14 03:03:04','2026-04-14 05:28:25'),(8,'Silla Ergonómica',3,4,5,110.00,249.99,1,'2026-04-14 03:03:04','2026-04-14 05:08:26'),(9,'USB-C Hub 7 Puertos',1,15,5,18.00,34.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(10,'Webcam Full HD 1080p',1,0,5,35.00,69.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(11,'Impresora Térmica POS',1,4,5,85.00,149.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(12,'Cable HDMI 2.0 2m',1,22,5,4.50,9.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(13,'Disco Duro Externo 1TB',1,6,5,42.00,79.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(14,'Memoria USB 64GB',1,18,5,5.00,12.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(15,'Pantalón Jean Slim Fit',2,20,5,22.00,49.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(16,'Chaqueta Impermeable',2,8,5,45.00,89.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(17,'Medias Deportivas Pack x6',2,30,5,8.00,14.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(18,'Gorra Deportiva Unisex',2,13,5,7.00,15.99,1,'2026-04-14 05:38:40','2026-04-17 18:34:11'),(19,'Polo Manga Corta Algodón',2,2,5,10.00,24.99,1,'2026-04-14 05:38:40','2026-06-11 03:33:14'),(20,'Lámpara LED Escritorio',3,12,5,20.00,39.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(21,'Set Organizador Escritorio',3,6,5,15.00,29.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(22,'Cojín Lumbar para Oficina',3,2,5,18.00,34.99,1,'2026-04-14 05:38:40','2026-04-17 18:34:11'),(23,'Botella Térmica 1L',3,16,5,14.00,28.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(24,'Café Colombiano 500g',4,23,5,9.00,18.99,1,'2026-04-14 05:38:40','2026-06-12 03:01:25'),(25,'Proteína Whey 1kg',4,10,5,28.00,54.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(26,'Barra Energética Pack x12',4,0,5,15.00,24.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(27,'Agua Premium 1L x24 unidades',4,48,5,12.00,22.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(28,'Té Verde Orgánico x20 sobres',4,6,5,6.00,11.99,1,'2026-04-14 05:38:40','2026-06-12 03:01:25'),(29,'Guantes de Boxeo Profesional',5,5,5,22.00,44.99,1,'2026-04-14 05:38:40','2026-04-17 13:40:22'),(30,'Colchoneta Yoga 6mm',5,2,5,18.00,35.99,1,'2026-04-14 05:38:40','2026-06-12 03:01:25'),(31,'Cuerda de Saltar Pro',5,0,5,8.00,16.99,1,'2026-04-14 05:38:40','2026-04-14 05:38:40'),(32,'Mancuernas Ajustables 10kg',5,0,5,38.00,74.99,1,'2026-04-14 05:38:40','2026-06-11 03:33:14'),(33,'Correa de Soporte Lumbar',5,0,5,14.00,29.99,1,'2026-04-14 05:38:40','2026-04-17 13:47:52');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `proveedores` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contacto` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

LOCK TABLES `proveedores` WRITE;
/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
INSERT INTO `proveedores` VALUES (1,'Tech Supplies Co.','John Smith','+1 800-1001','ventas@techsupplies.com','2026-04-14 03:03:04'),(2,'Distribuidora XYZ','Ana Ramírez','+1 800-2002','pedidos@distxyz.com','2026-04-14 03:03:04'),(3,'KeyBit Corp.','Tom Nguyen','+1 800-3003','orders@keybit.com','2026-04-14 03:03:04'),(4,'ScreenZone S.A.','Luis Herrera','+1 800-4004','info@screenzone.com','2026-04-14 03:03:04'),(5,'MegaStock S.A.','Patricia Ríos','+1 800-5005','stock@megastock.com','2026-04-14 03:03:04'),(6,'SportDist. Ltda.','Jorge Pinto','+1 800-6006','deporte@sportdist.com','2026-04-14 03:03:04');
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador'),(2,'Cajero'),(3,'Inventario'),(4,'Auditor'),(5,'Contador');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saldos_cuentas`
--

DROP TABLE IF EXISTS `saldos_cuentas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `saldos_cuentas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `cuenta_id` int NOT NULL,
  `periodo_mes` int NOT NULL COMMENT '1-12',
  `periodo_anio` int NOT NULL,
  `saldo_inicial` decimal(15,2) DEFAULT '0.00',
  `movimiento_debito` decimal(15,2) DEFAULT '0.00',
  `movimiento_credito` decimal(15,2) DEFAULT '0.00',
  `saldo_final` decimal(15,2) DEFAULT '0.00',
  `fecha_actualizacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cuenta_id` (`cuenta_id`),
  UNIQUE KEY `unique_periodo` (`cuenta_id`,`periodo_mes`,`periodo_anio`),
  KEY `idx_periodo` (`periodo_anio`,`periodo_mes`),
  CONSTRAINT `saldos_cuentas_ibfk_1` FOREIGN KEY (`cuenta_id`) REFERENCES `plan_cuentas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Saldos de cuentas por período';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saldos_cuentas`
--

LOCK TABLES `saldos_cuentas` WRITE;
/*!40000 ALTER TABLE `saldos_cuentas` DISABLE KEYS */;
/*!40000 ALTER TABLE `saldos_cuentas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `suscripciones`
--

DROP TABLE IF EXISTS `suscripciones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `suscripciones` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_cliente` int NOT NULL,
  `id_plan` int NOT NULL,
  `fecha_inicio` date NOT NULL,
  `fecha_fin` date DEFAULT NULL,
  `estado` enum('Activa','Vencida','Cancelada','Pendiente') COLLATE utf8mb4_unicode_ci DEFAULT 'Activa',
  `metodo_pago` enum('Tarjeta','PSE','Transferencia','Contado') COLLATE utf8mb4_unicode_ci DEFAULT 'Tarjeta',
  `valor_pagado` decimal(10,2) DEFAULT '0.00',
  `observaciones` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_plan` (`id_plan`),
  CONSTRAINT `suscripciones_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `suscripciones_ibfk_2` FOREIGN KEY (`id_plan`) REFERENCES `planes` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `suscripciones`
--

LOCK TABLES `suscripciones` WRITE;
/*!40000 ALTER TABLE `suscripciones` DISABLE KEYS */;
/*!40000 ALTER TABLE `suscripciones` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `terceros`
--

DROP TABLE IF EXISTS `terceros`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `terceros` (
  `id` int NOT NULL AUTO_INCREMENT,
  `tipo_identificacion` enum('CC','NIT','Pasaporte','Otro') COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_identificacion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `digito_verificacion` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_tercero` enum('Cliente','Proveedor','Empleado','Acreedor','Deudor','Socio') COLLATE utf8mb4_unicode_ci NOT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ciudad` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cuenta_por_cobrar_id` int DEFAULT NULL COMMENT 'FK a plan_cuentas',
  `cuenta_por_pagar_id` int DEFAULT NULL COMMENT 'FK a plan_cuentas',
  `saldo_actual` decimal(15,2) DEFAULT '0.00',
  `activo` tinyint(1) DEFAULT '1',
  `fecha_creacion` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `numero_identificacion` (`numero_identificacion`),
  KEY `cuenta_por_cobrar_id` (`cuenta_por_cobrar_id`),
  KEY `cuenta_por_pagar_id` (`cuenta_por_pagar_id`),
  KEY `idx_nit` (`numero_identificacion`),
  KEY `idx_tipo` (`tipo_tercero`),
  CONSTRAINT `terceros_ibfk_1` FOREIGN KEY (`cuenta_por_cobrar_id`) REFERENCES `plan_cuentas` (`id`),
  CONSTRAINT `terceros_ibfk_2` FOREIGN KEY (`cuenta_por_pagar_id`) REFERENCES `plan_cuentas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Terceros: clientes, proveedores, acreedores';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `terceros`
--

LOCK TABLES `terceros` WRITE;
/*!40000 ALTER TABLE `terceros` DISABLE KEYS */;
/*!40000 ALTER TABLE `terceros` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `username` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'PENDING',
  `id_rol` int DEFAULT '1',
  `estado` enum('Activo','Inactivo') COLLATE utf8mb4_unicode_ci DEFAULT 'Activo',
  `ultimo_acceso` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  KEY `id_rol` (`id_rol`),
  CONSTRAINT `usuarios_ibfk_1` FOREIGN KEY (`id_rol`) REFERENCES `roles` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Admin Principal','admin','admin@InvorixTech.com','$2y$10$Ib2FLp.IKTrEO7rpiTlnTu/ADwmQssmikLPABt5Ffz.p/P.yjfQ8a',1,'Activo','2026-06-12 11:25:32','2026-04-14 03:03:04'),(2,'Laura Jiménez','ljimenez','laura@InvorixTech.com','ljimenez123',2,'Activo',NULL,'2026-04-14 03:03:04'),(3,'Roberto Gómez','rgomez','roberto@InvorixTech.com','$2y$10$cW4DOw36d8d8vaAl02DS/O8Be18oRkqmNwh9rRtyWbepsXk.AZH.u',3,'Activo',NULL,'2026-04-14 03:03:04'),(4,'Carmen Vega','cvega','carmen@InvorixTech.com','$2y$10$sWXe6.eq.9IG7lsvjSKC7OEKN7KOxecIybMp5W1WagTk/Mb4PYb6u',2,'Activo',NULL,'2026-04-14 03:03:04'),(5,'Marcos León','mleon','marcos@InvorixTech.com','$2y$10$U.wJZ07aHtaa.3HwHqfpceHioZcl3RihyQEdkMGr93llEhK7S2.U.',4,'Inactivo',NULL,'2026-04-14 03:03:04'),(6,'Diana Pardo','dpardo','diana@InvorixTech.com','$2y$10$.rNifRmCs9nAsS7y6HppEuYXxB/wa3o8YOqpsxpzi9htcKr4A6KMK',2,'Inactivo',NULL,'2026-04-14 03:03:04'),(7,'Andres','Asolanos','asolanos@invoritech.com','$2y$10$pQL9r8c5yCVVAn1USxwi3.irNuvB0vQ96h0B0yzxIfdp6SIgwZvVa',2,'Activo','2026-06-12 11:10:51','2026-06-11 03:40:24');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `ventas` (
  `id` int NOT NULL AUTO_INCREMENT,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `id_cliente` int DEFAULT NULL,
  `id_usuario` int DEFAULT '1',
  `subtotal` decimal(10,2) DEFAULT '0.00',
  `iva` decimal(10,2) DEFAULT '0.00',
  `total` decimal(10,2) DEFAULT '0.00',
  `metodo_pago` enum('Efectivo','Tarjeta de débito','Tarjeta de crédito','Transferencia','Crédito') COLLATE utf8mb4_unicode_ci DEFAULT 'Efectivo',
  `estado` enum('Completado','Pendiente','Cancelado') COLLATE utf8mb4_unicode_ci DEFAULT 'Completado',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `ventas_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id`),
  CONSTRAINT `ventas_ibfk_2` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

LOCK TABLES `ventas` WRITE;
/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES (1,'ORD-0318',1,1,110.78,17.72,128.50,'Tarjeta de crédito','Completado','2026-04-13 14:15:00'),(2,'ORD-0317',2,1,36.21,5.79,42.00,'Efectivo','Completado','2026-04-13 13:50:00'),(3,'ORD-0316',3,1,272.41,42.59,315.00,'Transferencia','Pendiente','2026-04-12 19:30:00'),(4,'ORD-0315',4,1,77.50,12.40,89.90,'Efectivo','Completado','2026-04-12 16:20:00'),(5,'ORD-0314',5,1,181.68,29.07,210.75,'Crédito','Cancelado','2026-04-11 21:45:00'),(6,'ORD-0006',NULL,1,59.99,9.60,69.59,'Efectivo','Completado','2026-04-14 04:06:23'),(7,'ORD-0007',NULL,1,59.99,9.60,69.59,'Efectivo','Completado','2026-04-14 04:39:29'),(8,'ORD-0008',NULL,1,299.95,47.99,347.94,'Efectivo','Completado','2026-04-14 05:07:25'),(9,'ORD-0009',4,1,499.98,80.00,579.98,'Efectivo','Completado','2026-04-14 05:08:26'),(10,'ORD-0010',1,1,1699.98,272.00,1971.98,'Efectivo','Completado','2026-04-14 05:16:40'),(11,'ORD-0011',NULL,1,59.99,9.60,69.59,'Efectivo','Completado','2026-04-14 05:23:14'),(12,'ORD-0012',4,1,59.99,9.60,69.59,'Efectivo','Completado','2026-04-14 05:26:53'),(13,'ORD-0013',2,1,59.99,9.60,69.59,'Tarjeta de crédito','Completado','2026-04-14 05:28:25'),(14,'ORD-0014',3,1,1999.80,319.97,2319.77,'Efectivo','Completado','2026-04-14 05:31:24'),(15,'ORD-0015',7,1,239.92,38.39,278.31,'Efectivo','Completado','2026-04-14 05:43:47'),(16,'ORD-0016',1,1,89.98,14.40,104.38,'Efectivo','Completado','2026-04-17 13:40:22'),(17,'ORD-0017',NULL,1,29.99,4.80,34.79,'Efectivo','Completado','2026-04-17 13:47:52'),(18,'ORD-0018',7,1,180.95,28.95,209.90,'Efectivo','Completado','2026-04-17 18:34:11'),(19,'ORD-0019',10,1,74.99,12.00,86.99,'Efectivo','Completado','2026-04-20 23:45:12'),(20,'ORD-0020',NULL,1,110.98,17.76,128.74,'Efectivo','Completado','2026-04-21 00:14:39'),(21,'ORD-0021',10,1,99.98,16.00,115.98,'Efectivo','Completado','2026-06-11 03:33:14'),(22,'ORD-0022',NULL,1,66.97,10.72,77.69,'Efectivo','Completado','2026-06-12 03:01:25'),(23,'ORD-0023',NULL,1,107.97,17.28,125.25,'Efectivo','Completado','2026-06-12 16:21:13');
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'InvorixTech'
--

--
-- Dumping routines for database 'InvorixTech'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-12 11:28:02
