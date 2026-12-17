-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: asadero_la75_testing
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;

--
-- Table structure for table `categorias`
--

DROP TABLE IF EXISTS `categorias`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorias` (
  `id_categoria` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_categoria`),
  UNIQUE KEY `categorias_nombre_unique` (`nombre`)
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorias`
--

/*!40000 ALTER TABLE `categorias` DISABLE KEYS */;
INSERT INTO `categorias` VALUES (1,'Bebidas Frías','Gaseosas, aguas y jugos',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,'Alimentos','Acompañamientos y alimentos',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,'Combos','Combos promocionales',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,'Pollo Asado','Pollo asado entero y piezas',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,'Insumos','Materias primas y consumo interno',1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `categorias` ENABLE KEYS */;

--
-- Table structure for table `compras`
--

DROP TABLE IF EXISTS `compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `compras` (
  `id_compra` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_proveedor` int(10) unsigned NOT NULL,
  `id_usuario` int(10) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_compra`),
  KEY `compras_fecha_index` (`fecha`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `compras`
--

/*!40000 ALTER TABLE `compras` DISABLE KEYS */;
INSERT INTO `compras` VALUES (1,1,5,'2026-12-07',90000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,1,5,'2026-12-10',90000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,1,5,'2026-12-13',90000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,1,5,'2026-12-04',45000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `compras` ENABLE KEYS */;

--
-- Table structure for table `detalle_compras`
--

DROP TABLE IF EXISTS `detalle_compras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalle_compras` (
  `id_detalle_compra` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_compra` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_detalle_compra`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_compras`
--

/*!40000 ALTER TABLE `detalle_compras` DISABLE KEYS */;
INSERT INTO `detalle_compras` VALUES (1,1,12,5.00,9000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,1,13,3.00,2000.00,6000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,2,12,5.00,9000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,2,13,3.00,2000.00,6000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,3,12,5.00,9000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(6,3,13,3.00,2000.00,6000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(7,4,12,5.00,9000.00,45000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `detalle_compras` ENABLE KEYS */;

--
-- Table structure for table `detalle_ventas`
--

DROP TABLE IF EXISTS `detalle_ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `detalle_ventas` (
  `id_detalle_venta` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_venta` int(10) unsigned NOT NULL,
  `id_producto` int(10) unsigned NOT NULL,
  `cantidad` int(10) unsigned NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_detalle_venta`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_ventas`
--

/*!40000 ALTER TABLE `detalle_ventas` DISABLE KEYS */;
INSERT INTO `detalle_ventas` VALUES (1,1,8,2,28000.00,56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,2,9,3,15000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,3,11,4,32000.00,128000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,4,5,6,4000.00,24000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,5,1,5,6000.00,30000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(6,6,10,2,9000.00,18000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(7,7,8,2,28000.00,56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(8,8,9,3,15000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(9,9,11,4,32000.00,128000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(10,10,5,6,4000.00,24000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(11,11,1,5,6000.00,30000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(12,12,10,2,9000.00,18000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(13,13,8,2,28000.00,56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(14,14,9,3,15000.00,45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `detalle_ventas` ENABLE KEYS */;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_06_17_000001_create_asadero_business_tables',1),(5,'2026_06_17_195619_create_personal_access_tokens_table',1),(6,'2026_12_17_000000_add_fecha_indexes',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `productos` (
  `id_producto` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_categoria` int(10) unsigned NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `descripcion` varchar(200) DEFAULT NULL,
  `stock_actual` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tipo` enum('insumo','venta') NOT NULL DEFAULT 'insumo',
  `unidad_medida` varchar(50) NOT NULL,
  `precio_compra` decimal(10,2) DEFAULT NULL,
  `precio_venta` decimal(10,2) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_producto`)
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,1,'Coca Cola 1.5L','Producto del catálogo del asadero',34.00,'venta','botella',3500.00,6000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,1,'Coca Cola 400ml','Producto del catálogo del asadero',83.00,'venta','botella',1200.00,2500.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,1,'Postobón Manzana 1.5L','Producto del catálogo del asadero',30.00,'venta','botella',3200.00,5500.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,1,'Agua Botella','Producto del catálogo del asadero',53.00,'venta','botella',800.00,2000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,2,'Papa Francesa','Producto del catálogo del asadero',95.00,'venta','porción',1500.00,4000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(6,2,'Arepa','Producto del catálogo del asadero',91.00,'venta','unidad',400.00,1500.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(7,2,'Yuca Frita','Producto del catálogo del asadero',54.00,'venta','porción',1200.00,3500.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(8,4,'Pollo Asado Entero','Producto del catálogo del asadero',23.00,'venta','unidad',12000.00,28000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(9,4,'Medio Pollo','Producto del catálogo del asadero',28.00,'venta','unidad',6000.00,15000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(10,4,'Cuarto de Pollo','Producto del catálogo del asadero',58.00,'venta','unidad',3500.00,9000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(11,3,'Combo 1/4 + Papa + Gaseosa','Producto del catálogo del asadero',12.00,'venta','combo',14000.00,32000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(12,5,'Pollo Crudo','Producto del catálogo del asadero',115.00,'insumo','unidad',9000.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(13,5,'Carbón','Producto del catálogo del asadero',59.00,'insumo','kg',2000.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(14,5,'Aceite','Producto del catálogo del asadero',40.00,'insumo','litro',7000.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(15,5,'Sal','Producto del catálogo del asadero',30.00,'insumo','kg',800.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(16,5,'Salsa BBQ','Producto del catálogo del asadero',21.00,'insumo','litro',5000.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(17,5,'Papas Crudas','Producto del catálogo del asadero',100.00,'insumo','kg',1800.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(18,5,'Yuca Cruda','Producto del catálogo del asadero',80.00,'insumo','kg',1500.00,NULL,1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;

--
-- Table structure for table `proveedores`
--

DROP TABLE IF EXISTS `proveedores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proveedores` (
  `id_proveedor` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `direccion` varchar(200) DEFAULT NULL,
  `correo` varchar(100) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_proveedor`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proveedores`
--

/*!40000 ALTER TABLE `proveedores` DISABLE KEYS */;
INSERT INTO `proveedores` VALUES (1,'Distribuidora El Ávila S.A.S.','3104567890','Calle 12 #15-20','ventas@avicola.example.test',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,'Comercial La Montaña','3201234567','Carrera 8 #20-15','pedidos@montana.example.test',1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,'Insumos El Sabor','3159876543','Avenida 5 #10-30','contacto@elsabor.example.test',1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `proveedores` ENABLE KEYS */;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id_rol` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_rol`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Administrador','Control total del sistema',1,'2026-12-17 07:40:57','2026-12-17 07:40:57'),(2,'Cajero','Encargado de las ventas',1,'2026-12-17 07:40:57','2026-12-17 07:40:57'),(3,'Compras','Encargado del inventario',1,'2026-12-17 07:40:57','2026-12-17 07:40:57');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
/*!40000 ALTER TABLE `users` ENABLE KEYS */;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `correo` varchar(100) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `id_rol` int(10) unsigned NOT NULL,
  `estado` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `usuarios_usuario_unique` (`usuario`),
  UNIQUE KEY `usuarios_correo_unique` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Ana María Rodríguez','ana.rodriguez','ana.rodriguez@example.test','$2y$12$wD0BJQ.j24b3IUAM7bf7i.qinmHtqqdlfanxBGCuP52vknVN4cRUy',1,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,'Luis Fernando Pérez','luis.perez','luis.perez@example.test','$2y$12$wD0BJQ.j24b3IUAM7bf7i.qinmHtqqdlfanxBGCuP52vknVN4cRUy',2,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,'Carlos Alberto Gómez','carlos.gomez','carlos.gomez@example.test','$2y$12$wD0BJQ.j24b3IUAM7bf7i.qinmHtqqdlfanxBGCuP52vknVN4cRUy',3,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,'María Fernanda López','maria.lopez','maria.lopez@example.test','$2y$12$wD0BJQ.j24b3IUAM7bf7i.qinmHtqqdlfanxBGCuP52vknVN4cRUy',2,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,'QA V2','qa_v2','qa_v2@example.test','$2y$12$UPPAnH0BjMr4dwZ1j4gxv.96uRxnk3frRyuxZGXiTuNUfa00rf70a',1,1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;

--
-- Table structure for table `ventas`
--

DROP TABLE IF EXISTS `ventas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ventas` (
  `id_venta` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_usuario` int(10) unsigned NOT NULL,
  `fecha` date NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id_venta`),
  KEY `ventas_fecha_index` (`fecha`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ventas`
--

/*!40000 ALTER TABLE `ventas` DISABLE KEYS */;
INSERT INTO `ventas` VALUES (1,2,'2026-12-16',56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(2,2,'2026-12-15',45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(3,2,'2026-12-14',128000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(4,2,'2026-12-13',24000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(5,2,'2026-12-12',30000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(6,2,'2026-12-11',18000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(7,2,'2026-12-10',56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(8,2,'2026-12-16',45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(9,2,'2026-12-15',128000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(10,2,'2026-12-14',24000.00,0,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(11,2,'2026-12-13',30000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(12,2,'2026-12-12',18000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(13,2,'2026-12-11',56000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58'),(14,2,'2026-12-10',45000.00,1,'2026-12-17 07:40:58','2026-12-17 07:40:58');
/*!40000 ALTER TABLE `ventas` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 21:42:40
