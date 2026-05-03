-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: localhost    Database: peluqueria_db
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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
-- Table structure for table `citas`
--

DROP TABLE IF EXISTS `citas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `citas` (
  `id_cita` int(11) NOT NULL AUTO_INCREMENT,
  `id_cliente` int(11) DEFAULT NULL,
  `id_empleado` int(11) DEFAULT NULL,
  `id_servicio` int(11) DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora` time DEFAULT NULL,
  `estado` enum('pendiente','confirmada','cancelada','eliminada') NOT NULL DEFAULT 'pendiente',
  PRIMARY KEY (`id_cita`),
  KEY `id_cliente` (`id_cliente`),
  KEY `id_empleado` (`id_empleado`),
  KEY `id_servicio` (`id_servicio`),
  CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`id_cliente`) REFERENCES `clientes` (`id_cliente`),
  CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id_empleado`),
  CONSTRAINT `citas_ibfk_3` FOREIGN KEY (`id_servicio`) REFERENCES `servicios` (`id_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `citas`
--

LOCK TABLES `citas` WRITE;
/*!40000 ALTER TABLE `citas` DISABLE KEYS */;
INSERT INTO `citas` VALUES (4,5,5,6,'2026-03-24','10:00:00','confirmada'),(5,6,3,1,'2026-03-17','11:30:00','confirmada'),(7,8,3,7,'2026-03-17','10:00:00','confirmada'),(8,6,2,6,'2026-03-16','10:00:00','cancelada'),(9,9,2,7,'2026-04-13','10:00:00','cancelada'),(10,10,5,5,'2026-04-13','10:00:00','confirmada'),(11,12,3,4,'2026-04-13','10:45:00','confirmada'),(12,4,2,2,'2026-04-13','10:00:00','confirmada'),(13,4,5,4,'2026-04-14','12:00:00','confirmada'),(14,13,2,5,'2026-04-13','10:30:00','confirmada'),(15,14,2,6,'2026-04-13','11:00:00','confirmada'),(16,13,2,5,'2026-04-27','10:00:00','confirmada'),(17,4,4,8,'2026-04-28','10:00:00','pendiente'),(18,9,2,5,'2026-05-04','10:15:00','confirmada'),(19,4,2,2,'2026-05-04','13:30:00','pendiente');
/*!40000 ALTER TABLE `citas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clientes`
--

DROP TABLE IF EXISTS `clientes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clientes` (
  `id_cliente` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `id_usuario` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_cliente`),
  UNIQUE KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `fk_clientes_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clientes`
--

LOCK TABLES `clientes` WRITE;
/*!40000 ALTER TABLE `clientes` DISABLE KEYS */;
INSERT INTO `clientes` VALUES (2,'Maria','1234','mareia@gmas',NULL),(3,'Mauricio','222222','correo@gmail.com',6),(4,'Marga Perez1','123456','marga@gmail.com',5),(5,'maria del mar','','',NULL),(6,'carlos mario','','',NULL),(7,'socorro','4322323','',NULL),(8,'francisco','22222','',NULL),(9,'Franco Mora','8702343234','franco2@gmail.comm',9),(10,'Carlos Mario','123456','carlos@gmail.com',7),(12,'Sofia Perez','32222222','Sofiap@gmail.com',8),(13,'Carmen Soto','64567893','carmens@gmail.com',NULL),(14,'Carlos Herrera','6543484','carlosherrera@gmail.com',NULL);
/*!40000 ALTER TABLE `clientes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `empleados`
--

DROP TABLE IF EXISTS `empleados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `empleados` (
  `id_empleado` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `especialidad` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_empleado`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `empleados`
--

LOCK TABLES `empleados` WRITE;
/*!40000 ALTER TABLE `empleados` DISABLE KEYS */;
INSERT INTO `empleados` VALUES (1,'Marcos tovar','Barbería','611356211',1),(2,'Erika Pineda','Tinte','1234',1),(3,'Felipe Londoño','Barbería','62345432',1),(4,'Maira Lozano','Uñas','123221233',1),(5,'Niyireth Rodriguez','Corte','65434563',1);
/*!40000 ALTER TABLE `empleados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `horarios_empleados`
--

DROP TABLE IF EXISTS `horarios_empleados`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `horarios_empleados` (
  `id_horario` int(11) NOT NULL AUTO_INCREMENT,
  `id_empleado` int(11) NOT NULL,
  `dia_semana` enum('lunes','martes','miercoles','jueves','viernes','sabado','domingo') NOT NULL,
  `hora_inicio` time NOT NULL,
  `hora_fin` time NOT NULL,
  `activo` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id_horario`),
  KEY `id_empleado` (`id_empleado`),
  CONSTRAINT `horarios_empleados_ibfk_1` FOREIGN KEY (`id_empleado`) REFERENCES `empleados` (`id_empleado`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `horarios_empleados`
--

LOCK TABLES `horarios_empleados` WRITE;
/*!40000 ALTER TABLE `horarios_empleados` DISABLE KEYS */;
INSERT INTO `horarios_empleados` VALUES (1,2,'lunes','10:00:00','14:00:00',1),(2,2,'lunes','16:00:00','20:00:00',1),(3,2,'martes','10:00:00','14:00:00',1),(4,2,'martes','16:00:00','20:00:00',1),(5,2,'miercoles','10:00:00','14:00:00',1),(6,2,'miercoles','16:00:00','20:00:00',1),(7,2,'jueves','10:00:00','14:00:00',1),(8,2,'jueves','16:00:00','20:00:00',1),(9,2,'viernes','10:00:00','14:00:00',1),(10,2,'viernes','16:00:00','20:00:00',1),(11,2,'sabado','09:00:00','15:00:00',1),(12,5,'lunes','10:00:00','14:00:00',1),(13,5,'lunes','16:00:00','20:00:00',1),(14,5,'martes','10:00:00','14:00:00',1),(15,5,'martes','16:00:00','20:00:00',1),(16,5,'miercoles','10:00:00','14:00:00',1),(17,5,'miercoles','16:00:00','20:00:00',1),(18,5,'jueves','10:00:00','14:00:00',1),(19,5,'jueves','16:00:00','20:00:00',1),(20,5,'viernes','10:00:00','14:00:00',1),(21,5,'viernes','16:00:00','20:00:00',1),(22,5,'sabado','09:00:00','15:00:00',1),(23,1,'lunes','10:00:00','14:00:00',1),(24,1,'lunes','16:00:00','20:00:00',1),(25,1,'martes','10:00:00','14:00:00',1),(26,1,'martes','16:00:00','20:00:00',1),(27,1,'miercoles','10:00:00','14:00:00',1),(28,1,'miercoles','16:00:00','20:00:00',1),(29,1,'jueves','10:00:00','14:00:00',1),(30,1,'jueves','16:00:00','20:00:00',1),(31,1,'viernes','10:00:00','14:00:00',1),(32,1,'viernes','16:00:00','20:00:00',1),(33,1,'sabado','09:00:00','15:00:00',1),(34,3,'lunes','10:00:00','14:00:00',1),(35,3,'lunes','16:00:00','20:00:00',1),(36,3,'martes','10:00:00','14:00:00',1),(37,3,'martes','16:00:00','20:00:00',1),(38,3,'miercoles','10:00:00','14:00:00',1),(39,3,'miercoles','16:00:00','20:00:00',1),(40,3,'jueves','10:00:00','14:00:00',1),(41,3,'jueves','16:00:00','20:00:00',1),(42,3,'viernes','10:00:00','14:00:00',1),(43,3,'viernes','16:00:00','20:00:00',1),(44,3,'sabado','09:00:00','15:00:00',1),(45,4,'lunes','10:00:00','14:00:00',1),(46,4,'lunes','16:00:00','20:00:00',1),(47,4,'martes','10:00:00','14:00:00',1),(48,4,'martes','16:00:00','20:00:00',1),(49,4,'miercoles','10:00:00','14:00:00',1),(50,4,'miercoles','16:00:00','20:00:00',1),(51,4,'jueves','10:00:00','14:00:00',1),(52,4,'jueves','16:00:00','20:00:00',1),(53,4,'viernes','10:00:00','14:00:00',1),(54,4,'viernes','16:00:00','20:00:00',1),(55,4,'sabado','09:00:00','15:00:00',1);
/*!40000 ALTER TABLE `horarios_empleados` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `servicios`
--

DROP TABLE IF EXISTS `servicios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `servicios` (
  `id_servicio` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `duracion` int(11) DEFAULT NULL,
  `precio` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id_servicio`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `servicios`
--

LOCK TABLES `servicios` WRITE;
/*!40000 ALTER TABLE `servicios` DISABLE KEYS */;
INSERT INTO `servicios` VALUES (1,'Corte Caballero - Degradado','Corde degradado hombre',45,15.00),(2,'Tintes','Aplicacion de tinte',30,25.00),(3,'Manicura Semipermanente','Corte, limpieza y esmalte semipermanente.',30,19.00),(4,'Corte pelo largo','Corte de cabello largo',30,22.00),(5,'Corte Clásico - Hombre','Corte de cabello clásico para hombre',30,11.00),(6,'Mechas Pelo Largo','Mechas pelo largo',90,60.00),(7,'Corte Uñas','Corte de Uñas',15,7.00),(8,'Corte Niño','Corte para menores de 12 años',30,14.00);
/*!40000 ALTER TABLE `servicios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `usuarios` (
  `id_usuario` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `rol` enum('admin','cliente') DEFAULT 'cliente',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'Administrador','admin@peluqueria.com','$2y$10$NdZVU2LgueVo7p3Sr23H2O38DKMNN1tnfD5JHiYQaMJQohLeYMTy.','admin','2026-03-08 16:01:30'),(5,'Marga Perez1','marga@gmail.com','$2y$10$pZkfbgI46xFczL.HTS34JeETF8Fx2yaWohfeWRUvCBjhVerDqtJoC','cliente','2026-04-11 21:08:27'),(6,'Mauricio','correo@gmail.com','$2y$10$8VNsDJO4AcAg0p9UZfXrsOIXhcfKCyAu0glMamEH3npS/PQlmZYVO','cliente','2026-04-12 19:01:29'),(7,'Carlos Mario','carlos@gmail.com','$2y$10$1eIQmlbCYu0Jj3BXSkVmkuPo90uJHYTsGfE7WC90xUDujwYJrCKlO','cliente','2026-04-12 19:04:55'),(8,'Sofia Perez','Sofiap@gmail.com','$2y$10$uBKWBZLajGp3wdn/qBkU6.D1PnTWRLNW7HvPBe8Ps.rR1FoSwZmnW','cliente','2026-04-24 20:33:57'),(9,'Franco Mora','franco2@gmail.comm','$2y$10$zRDe27pZewUM7boiiulJB..DqQW9/98KpLe1VkK4drPkKggXpyKbu','cliente','2026-04-26 20:08:12');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-03 18:01:06
