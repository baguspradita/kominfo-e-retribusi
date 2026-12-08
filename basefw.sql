-- MySQL dump 10.13  Distrib 8.0.30, for Win64 (x86_64)
--
-- Host: localhost    Database: basefw_eretribusi
-- ------------------------------------------------------
-- Server version	8.0.30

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
-- Current Database: `basefw_eretribusi`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `basefw_eretribusi` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `basefw_eretribusi`;

--
-- Table structure for table `actions`
--

DROP TABLE IF EXISTS `actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `actions` (
  `module_id` varchar(80) NOT NULL DEFAULT '',
  `action_id` varchar(255) NOT NULL DEFAULT '',
  `option` varchar(80) DEFAULT NULL,
  `action` varchar(80) DEFAULT NULL,
  `description` mediumtext,
  `log` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`module_id`,`action_id`),
  KEY `module_id` (`module_id`) USING BTREE,
  KEY `action_id` (`action_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `actions`
--

LOCK TABLES `actions` WRITE;
/*!40000 ALTER TABLE `actions` DISABLE KEYS */;
INSERT INTO `actions` VALUES ('code-module','action_delete','action','delete','Nonaktif: hapus action dari CodeModule',1),('code-module','action_edit','action','edit','Edit data action',1),('code-module','action_list','action','list','Menampilkan list action',0),('code-module','insert_action','insert','action','Insert data action',1),('code-module','insert_module','insert','module','Insert data module',1),('code-module','module_delete','module','delete','Nonaktif: hapus module dari CodeModule',1),('code-module','module_edit','module','edit','Edit data module',1),('code-module','module_list','module','list','Menampilkan code module',0),('crud-generator','crud_list','crud','list','CRUD list',0),('crud-generator','generator_generate','generator','generate','Generate file modul CRUD',1),('crud-generator','generator_getModul','generator','getModul','Ambil daftar modul untuk generator',0),('crud-generator','generator_getTable','generator','getTable','Ambil daftar tabel untuk generator',0),('dashboard','dashboard_view','dashboard','view','Tampilan dashboard default',1),('log-activity','log_list','log','list','Lihat log sesi user',0),('log-activity','session_list','session','list','Lihat log aktifitas user',0),('login-lock','lock_clearExpired','lock','clearExpired','Bersihkan log lock login expired',1),('login-lock','lock_list','lock','list','Daftar status lock login',0),('login-lock','lock_reset','lock','reset','Reset lock login user',1),('post','post_comments','post','comments','Daftar komentar post',0),('post','post_comment_delete','post','comment_delete','Hapus komentar',1),('post','post_comment_update','post','comment_update','Update status komentar',1),('post','post_delete','post','delete','Hapus post',1),('post','post_get','post','get','Ambil detail post',0),('post','post_list','post','list','Daftar post',0),('post','post_save','post','save','Simpan post',1),('post','post_settings','post','settings','Ambil setting post',0),('post','post_settings_save','post','settings_save','Simpan setting post',1),('sample-module','sample_edit','sample','edit','Contoh edit SampleModule',1),('sample-module','sample_list','sample','list','Contoh aksi SampleModule',0),('sample-upload','sampleupload_config','sampleupload','config','Ambil konfigurasi upload sample',0),('sample-upload','sampleupload_delete','sampleupload','delete','Hapus file upload sample',1),('sample-upload','sampleupload_list','sampleupload','list','Daftar file upload sample',0),('sample-upload','sampleupload_upload','sampleupload','upload','Upload file sample',1),('sample-window','sample_list','sample','list','Contoh aksi SampleWindow',0),('setting','admin_add','admin','add','Tambah data',1),('setting','admin_delete','admin','delete','Hapus data',1),('setting','admin_list','admin','list','Daftar data',0),('setting','admin_listPrint','admin','listPrint','Daftar data untuk print',0),('setting','admin_pdf','admin','pdf','Export PDF',0),('setting','admin_update','admin','update','Update data',1),('settings-aplikasi','settings_add','settings','add','Tambah settings aplikasi',1),('settings-aplikasi','settings_get','settings','get','Ambil pengaturan aplikasi',1),('settings-aplikasi','settings_list','settings','list','Daftar settings aplikasi',1),('settings-aplikasi','settings_listPrint','settings','listPrint','Daftar settings aplikasi untuk export',1),('settings-aplikasi','settings_save','settings','save','Simpan pengaturan aplikasi',1),('settings-aplikasi','settings_update','settings','update','Update settings aplikasi',1),('user-info','userinfo_checkPassword','userinfo','checkPassword','Cek policy password user login',0),('user-info','userinfo_getDataUser','userinfo','getDataUser','Tampilkan data user login',0),('user-info','userinfo_savePassword','userinfo','savePassword','Update password user login',1),('user-info','userinfo_saveProfile','userinfo','saveProfile','Simpan profil user login',1),('userinfo','userinfo_checkPassword','userinfo','checkPassword','Cek policy password user login',0),('userinfo','userinfo_getDataUser','userinfo','getDataUser','Tampilkan data user',0),('userinfo','userinfo_savePassword','userinfo','savePassword','Update password user',1),('userinfo','userinfo_saveProfile','userinfo','saveProfile','Simpan profil user login',1),('usermanagement','group_add','group','add','Tambah group',1),('usermanagement','group_delete','group','delete','Hapus group',1),('usermanagement','group_edit','group','edit','Edit group',1),('usermanagement','group_list','group','list','List group',0),('usermanagement','user_add','user','add','Tambah user',1),('usermanagement','user_addExisting','user','addExisting','Tambah user existing ke grup',1),('usermanagement','user_available','user','available','List user yang belum masuk grup',0),('usermanagement','user_checkPassword','user','checkPassword','Cek policy password user',0),('usermanagement','user_delete','user','delete','Hapus user',1),('usermanagement','user_edit','user','edit','Edit user',1),('usermanagement','user_list','user','list','List user',0),('usermanagement','user_password','user','password','Update password user',1),('usermanagement','user_unitList','user','unitList','List unit kerja untuk user management',0),('userotoritas','group_add','group','add','Tambah group otoritas',1),('userotoritas','group_addUser','group','addUser','Tambah user pada group',1),('userotoritas','group_del','group','del','Hapus group otoritas',1),('userotoritas','group_delUser','group','delUser','Hapus user dari group',1),('userotoritas','group_edit','group','edit','Edit group otoritas',1),('userotoritas','group_list','group','list','List group otoritas',0),('userotoritas','group_listUser','group','listUser','List user group',0),('userotoritas','group_listUserAll','group','listUserAll','List semua user',0),('userotoritas','userotoritas_del','userotoritas','del','Hapus otoritas user',1),('userotoritas','userotoritas_list','userotoritas','list','List otoritas user',0),('userotoritas','userotoritas_listUserGroup','userotoritas','listUserGroup','List user group',0),('userotoritas','userotoritas_save','userotoritas','save','Simpan otoritas user',1);
/*!40000 ALTER TABLE `actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `group_has_actions`
--

DROP TABLE IF EXISTS `group_has_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `group_has_actions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` varchar(100) DEFAULT NULL,
  `module_id` varchar(100) DEFAULT NULL,
  `action_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`) USING BTREE,
  KEY `action_id` (`action_id`) USING BTREE,
  KEY `module_id` (`module_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=181 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `group_has_actions`
--

LOCK TABLES `group_has_actions` WRITE;
/*!40000 ALTER TABLE `group_has_actions` DISABLE KEYS */;
INSERT INTO `group_has_actions` VALUES (79,'admin','post','post_comments'),(80,'admin','post','post_comment_delete'),(81,'admin','post','post_comment_update'),(82,'admin','post','post_delete'),(83,'admin','post','post_get'),(84,'admin','post','post_list'),(85,'admin','post','post_save'),(86,'admin','post','post_settings'),(87,'admin','post','post_settings_save'),(88,'admin','code-module','action_delete'),(89,'admin','code-module','action_edit'),(90,'admin','code-module','action_list'),(91,'admin','code-module','insert_action'),(92,'admin','code-module','insert_module'),(93,'admin','code-module','module_delete'),(94,'admin','code-module','module_edit'),(95,'admin','code-module','module_list'),(96,'admin','crud-generator','crud_list'),(97,'admin','crud-generator','generator_generate'),(98,'admin','crud-generator','generator_getModul'),(99,'admin','crud-generator','generator_getTable'),(100,'admin','sample-module','sample_edit'),(101,'admin','sample-module','sample_list'),(102,'admin','sample-window','sample_list'),(103,'admin','setting','admin_add'),(104,'admin','setting','admin_delete'),(105,'admin','setting','admin_list'),(106,'admin','setting','admin_listPrint'),(107,'admin','setting','admin_pdf'),(108,'admin','setting','admin_update'),(109,'admin','log-activity','log_list'),(110,'admin','log-activity','session_list'),(111,'admin','settings-aplikasi','settings_add'),(112,'admin','settings-aplikasi','settings_get'),(113,'admin','settings-aplikasi','settings_list'),(114,'admin','settings-aplikasi','settings_listPrint'),(115,'admin','settings-aplikasi','settings_save'),(116,'admin','settings-aplikasi','settings_update'),(117,'admin','userinfo','userinfo_getDataUser'),(118,'admin','userinfo','userinfo_savePassword'),(119,'admin','usermanagement','group_add'),(120,'admin','usermanagement','group_delete'),(121,'admin','usermanagement','group_edit'),(122,'admin','usermanagement','group_list'),(123,'admin','usermanagement','user_add'),(124,'admin','usermanagement','user_addExisting'),(125,'admin','usermanagement','user_available'),(126,'admin','usermanagement','user_delete'),(127,'admin','usermanagement','user_edit'),(128,'admin','usermanagement','user_list'),(129,'admin','userotoritas','group_add'),(130,'admin','userotoritas','group_addUser'),(131,'admin','userotoritas','group_del'),(132,'admin','userotoritas','group_delUser'),(133,'admin','userotoritas','group_edit'),(134,'admin','userotoritas','group_list'),(135,'admin','userotoritas','group_listUser'),(136,'admin','userotoritas','group_listUserAll'),(137,'admin','userotoritas','userotoritas_del'),(138,'admin','userotoritas','userotoritas_list'),(139,'admin','userotoritas','userotoritas_listUserGroup'),(140,'admin','userotoritas','userotoritas_save'),(141,'admin','dashboard','dashboard_view'),(142,'admin','usermanagement','user_unitList'),(149,'admin','usermanagement','user_password'),(150,'admin','usermanagement','user_checkPassword'),(151,'admin','login-lock','lock_list'),(152,'admin','login-lock','lock_reset'),(153,'admin','login-lock','lock_clearExpired'),(166,'admin','userinfo','userinfo_saveProfile'),(167,'admin','userinfo','userinfo_checkPassword'),(168,'admin','userinfo','userinfo_savePassword'),(169,'admin','userinfo','userinfo_getDataUser'),(170,'admin','user-info','userinfo_getDataUser'),(171,'admin','user-info','userinfo_saveProfile'),(172,'admin','user-info','userinfo_savePassword'),(173,'admin','user-info','userinfo_checkPassword'),(174,'admin','sample-upload','sampleupload_config'),(175,'admin','sample-upload','sampleupload_delete'),(176,'admin','sample-upload','sampleupload_list'),(177,'admin','sample-upload','sampleupload_upload');
/*!40000 ALTER TABLE `group_has_actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `group_has_modules`
--

DROP TABLE IF EXISTS `group_has_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `group_has_modules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` varchar(100) DEFAULT NULL,
  `module_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `group_id` (`group_id`) USING BTREE,
  KEY `module_id` (`module_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `group_has_modules`
--

LOCK TABLES `group_has_modules` WRITE;
/*!40000 ALTER TABLE `group_has_modules` DISABLE KEYS */;
INSERT INTO `group_has_modules` VALUES (15,'admin','post'),(16,'admin','code-module'),(17,'admin','crud-generator'),(18,'admin','sample-module'),(19,'admin','sample-window'),(20,'admin','setting'),(21,'admin','log-activity'),(22,'admin','settings-aplikasi'),(23,'admin','userinfo'),(24,'admin','usermanagement'),(25,'admin','userotoritas'),(26,'admin','dashboard'),(28,'admin','login-lock'),(31,'admin','user-info'),(32,'admin','sample-upload');
/*!40000 ALTER TABLE `group_has_modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `group_has_users`
--

DROP TABLE IF EXISTS `group_has_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `group_has_users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `group_id` varchar(50) DEFAULT NULL,
  `user_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_user_unique` (`group_id`,`user_id`) USING BTREE,
  KEY `group_id` (`group_id`) USING BTREE,
  KEY `user_id` (`user_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `group_has_users`
--

LOCK TABLES `group_has_users` WRITE;
/*!40000 ALTER TABLE `group_has_users` DISABLE KEYS */;
INSERT INTO `group_has_users` VALUES (1,'admin','admin'),(2,'admin','ythnono');
/*!40000 ALTER TABLE `group_has_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `groups`
--

DROP TABLE IF EXISTS `groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `groups` (
  `group_id` varchar(50) DEFAULT NULL,
  `id` int NOT NULL AUTO_INCREMENT,
  `description` varchar(150) DEFAULT NULL,
  `active` tinyint(1) DEFAULT NULL,
  `isi_footer` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `group_id` (`group_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groups`
--

LOCK TABLES `groups` WRITE;
/*!40000 ALTER TABLE `groups` DISABLE KEYS */;
INSERT INTO `groups` VALUES ('admin',1,'Administrator',1,''),('operator',3,'Operator',1,NULL);
/*!40000 ALTER TABLE `groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kunjungan`
--

DROP TABLE IF EXISTS `kunjungan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `kunjungan` (
  `id` int NOT NULL AUTO_INCREMENT,
  `id_tamu` int DEFAULT NULL,
  `opd` varchar(50) DEFAULT NULL,
  `kepentingan` varchar(155) DEFAULT NULL,
  `Catatan` text,
  `tgl_input` datetime DEFAULT CURRENT_TIMESTAMP,
  `grup` int DEFAULT '0',
  `rombongan` int DEFAULT '1',
  `ip_address` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `kunjungan_id_tamu_idx` (`id_tamu`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kunjungan`
--

LOCK TABLES `kunjungan` WRITE;
/*!40000 ALTER TABLE `kunjungan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kunjungan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_activity`
--

DROP TABLE IF EXISTS `log_activity`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_activity` (
  `session_id` varchar(255) NOT NULL,
  `user_id` varchar(32) NOT NULL,
  `username` varchar(255) NOT NULL,
  `date` datetime DEFAULT NULL,
  `remote_addr` varchar(100) DEFAULT NULL,
  `client_addr` varchar(100) DEFAULT NULL,
  `module` varchar(255) DEFAULT NULL,
  `action` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `data` mediumtext,
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `log_activity_ix_session_id` (`session_id`(32)) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_activity`
--

LOCK TABLES `log_activity` WRITE;
/*!40000 ALTER TABLE `log_activity` DISABLE KEYS */;
INSERT INTO `log_activity` VALUES ('38ca86716157422307d18d1fafec79c4','admin','admin','2026-05-14 19:50:03','::1','::1','usermanagement','user_edit','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"edit\",\"data\":[{\"name\":\"flag\",\"value\":\"edit\"},{\"name\":\"uid\",\"value\":\"1\"},{\"name\":\"group_id\",\"value\":\"admin\"},{\"name\":\"user_terdaftar\",\"value\":\"\"},{\"name\":\"username\",\"value\":\"admin\"},{\"name\":\"nama\",\"value\":\"Administrator\"},{\"name\":\"email\",\"value\":\"admin@example.local\"},{\"name\":\"password\",\"value\":\"admin16\"},{\"name\":\"active\",\"value\":\"1\"},{\"name\":\"level_id\",\"value\":\"1\"},{\"name\":\"isadmin\",\"value\":\"1\"}],\"_\":\"1778762973796\"}'),('161a208b05f1b496f0d7614e391c8551','admin','admin','2026-05-14 19:51:08','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"math\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"\",\"captcha_secret_key\":\"\",\"_\":\"1778763034017\"}'),('2d2e7923fa489159e97b1b70527140de','admin','admin','2026-05-14 20:02:02','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"text\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"\",\"captcha_secret_key\":\"\",\"_\":\"1778763647108\"}'),('42553d5933314f9565cd4664fad2cb47','admin','admin','2026-05-18 10:06:31','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"math\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"\",\"captcha_secret_key\":\"\",\"_\":\"1779073501757\"}'),('42553d5933314f9565cd4664fad2cb47','admin','admin','2026-05-18 10:06:53','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"recaptcha\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"__KEEP_EXISTING__\",\"captcha_secret_key\":\"__KEEP_EXISTING__\",\"_\":\"1779073501759\"}'),('42553d5933314f9565cd4664fad2cb47','admin','admin','2026-05-18 10:07:05','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"text\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"\",\"captcha_secret_key\":\"\",\"_\":\"1779073501760\"}'),('codex1423294781','admin','admin','2026-05-18 10:58:04','::1','::1','code-module','module_edit','','[]'),('codex1423294781','admin','admin','2026-05-18 10:58:04','::1','::1','code-module','action_edit','','[]'),('codex1105050053','admin','admin','2026-05-18 10:59:10','::1','::1','code-module','module_edit','','[]'),('codex1105050053','admin','admin','2026-05-18 10:59:11','::1','::1','code-module','action_edit','','[]'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:08:05','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"fa fa-newspaper-o\",\"icon\":\"books\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077101867\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:08:33','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"fa fa-newspaper-o\",\"icon\":\"book\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077289252\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:08:58','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"fa fa-newspaper\",\"icon\":\"book\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077315985\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:09:38','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"newspaper\",\"icon\":\"book\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077341394\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:10:05','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"fa-pdf\",\"icon\":\"book\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077381319\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 11:22:41','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"post\",\"module\":\"Post\",\"name\":\"Post \\/ Berita\",\"description\":\"Manajemen post, berita, dan komentar public\",\"menu\":\"020;Konten\\/\",\"iconcls\":\"file\",\"icon\":\"book\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779077409059\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 12:21:19','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779078163644\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 12:22:14','::1','::1','settings-aplikasi','settings_save','','{\"Module\":\"settingsAplikasi\",\"option\":\"settings\",\"action\":\"save\",\"captcha_provider\":\"math\",\"captcha_enabled\":\"1\",\"captcha_site_key\":\"\",\"captcha_secret_key\":\"\",\"_\":\"1779078163650\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 12:31:25','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779078163662\"}'),('codex572926817','admin','admin','2026-05-18 12:53:20','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 12:59:24','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779083962354\"}'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin','admin','2026-05-18 13:01:14','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779083962378\"}'),('codex1638802507','admin','admin','2026-05-18 13:14:39','::1','::1','crud-generator','generator_generate','','[]'),('codex1606274417','admin','admin','2026-05-18 19:22:59','::1','::1','settings-aplikasi','settings_update','','[]'),('codex978535833','admin','admin','2026-05-18 19:30:23','::1','::1','settings-aplikasi','settings_update','','[]'),('codex829987084','admin','admin','2026-05-18 19:37:31','::1','::1','settings-aplikasi','settings_add','','[]'),('4d57f971495fdb65c84ad387990a6976','admin','admin','2026-05-18 21:45:22','::1','::1','code-module','insert_module','','{\"Module\":\"CodeModule\",\"option\":\"insert\",\"action\":\"module\",\"data\":{\"module_id\":\"setting\",\"module\":\"Setting\",\"name\":\"Setting\",\"description\":\"Setting\",\"menu\":\"025;Developer\\/\",\"icon\":\"code\",\"iconcls\":\"angle-double-right\",\"active\":\"true\",\"onmenu\":\"true\"},\"_\":\"1779115112951\"}'),('4d57f971495fdb65c84ad387990a6976','admin','admin','2026-05-18 21:45:50','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\"},\"_\":\"1779115112956\"}'),('4d57f971495fdb65c84ad387990a6976','admin','admin','2026-05-18 21:46:17','::1','::1','userotoritas','userotoritas_save','','{\"Module\":\"UserOtoritas\",\"option\":\"userotoritas\",\"action\":\"save\",\"mode\":\"group\",\"mode_id\":\"admin\"}'),('4d57f971495fdb65c84ad387990a6976','admin','admin','2026-05-18 22:16:20','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\"},\"_\":\"1779115554219\"}'),('4d57f971495fdb65c84ad387990a6976','admin','admin','2026-05-18 22:21:15','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\"},\"_\":\"1779117383166\"}'),('codex89151289','admin','admin','2026-05-19 10:08:52','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"codex-unit-test\",\"tabel\":\"codex_unit_test\",\"public_read\":\"0\",\"export_data\":\"0\",\"unit_scope\":\"1\"}}'),('74a805a879f04c7267d2d710bad45dba','admin','admin','2026-05-19 15:28:06','::1','::1','settings-aplikasi','settings_update','','[]'),('696dec0433814da239b63dbd07b6c133','admin','admin','2026-05-19 15:28:26','::1','::1','settings-aplikasi','settings_update','','[]'),('696dec0433814da239b63dbd07b6c133','admin','admin','2026-05-19 15:28:41','::1','::1','settings-aplikasi','settings_update','','[]'),('da3e83d9bd09e57d4214f867898fe879','admin','admin','2026-05-19 15:29:04','::1','::1','settings-aplikasi','settings_update','','[]'),('72002a101388fd7b83c9303bf4aa88ac','admin','admin','2026-05-19 15:29:44','::1','::1','settings-aplikasi','settings_update','','[]'),('codex1134418683','admin','admin','2026-05-19 15:35:33','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"admin\",\"password\":\"123\"}}'),('codex1329931496','admin','admin','2026-05-19 22:40:27','::1','::1','usermanagement','group_delete','','{\"Module\":\"UserManagement\",\"option\":\"group\",\"action\":\"delete\",\"data\":{\"group_id\":\"admin\",\"id\":\"1\"}}'),('codex262919491','admin','admin','2026-05-19 22:48:57','::1','::1','usermanagement','group_add','','{\"Module\":\"UserManagement\",\"option\":\"group\",\"action\":\"add\",\"data\":{\"group_id\":\"codex_tmp\",\"description\":\"Codex Temporary\",\"active\":\"1\",\"isi_footer\":\"\"}}'),('codex1786140251','admin','admin','2026-05-19 22:49:40','::1','::1','usermanagement','group_edit','','{\"Module\":\"UserManagement\",\"option\":\"group\",\"action\":\"edit\",\"data\":{\"id\":\"2\",\"group_id\":\"codex_tmp\",\"description\":\"Codex Temporary Edited\",\"active\":\"1\",\"isi_footer\":\"\"}}'),('codex1786140251','admin','admin','2026-05-19 22:49:40','::1','::1','usermanagement','group_delete','','{\"Module\":\"UserManagement\",\"option\":\"group\",\"action\":\"delete\",\"data\":{\"id\":\"2\",\"group_id\":\"codex_tmp\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:56','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"123\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:56','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"12345\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:56','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"admin\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:57','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"password\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:57','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"qwerty\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:57','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"1q2w3e4r\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:57','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"p@ssw0rd\"}}'),('codex2074143902','admin','admin','2026-05-19 22:58:57','::1','::1','usermanagement','user_password','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"password\",\"data\":{\"user_id\":\"codex_dummy\",\"password\":\"pass\"}}'),('codex171428078','admin','admin','2026-05-19 23:24:34','::1','::1','login-lock','lock_reset','','{\"Module\":\"LoginLock\",\"option\":\"lock\",\"action\":\"reset\",\"data\":{\"username\":\"codex_lock_test\",\"http_client_ip\":\"\",\"http_x_forwarded_for\":\"\",\"remote_addr\":\"127.0.0.1\",\"http_user_agent\":\"Codex Lock Test\"}}'),('codex1866447333','admin','admin','2026-05-19 23:25:01','::1','::1','login-lock','lock_reset','','{\"Module\":\"LoginLock\",\"option\":\"lock\",\"action\":\"reset\",\"data\":{\"username\":\"codex_lock_test\",\"http_client_ip\":\"\",\"http_x_forwarded_for\":\"\",\"remote_addr\":\"127.0.0.1\",\"http_user_agent\":\"Codex Lock Test\"}}'),('codex521419778','admin','admin','2026-05-19 23:26:14','::1','::1','login-lock','lock_reset','','{\"Module\":\"LoginLock\",\"option\":\"lock\",\"action\":\"reset\",\"data\":{\"username\":\"codex_lock_test\",\"http_client_ip\":\"\",\"http_x_forwarded_for\":\"\",\"remote_addr\":\"127.0.0.1\",\"http_user_agent\":\"Codex Lock Test\"}}'),('3a96908bd2df931e9b6770d5f0547880','admin','admin','2026-05-19 23:34:01','::1','::1','usermanagement','group_add','','{\"Module\":\"UserManagement\",\"option\":\"group\",\"action\":\"add\",\"data\":{\"id\":\"\",\"group_id\":\"operator\",\"description\":\"Operator\",\"active\":\"1\",\"isi_footer\":\"\"},\"_\":\"1779208297100\"}'),('3a96908bd2df931e9b6770d5f0547880','admin','admin','2026-05-19 23:35:13','::1','::1','usermanagement','user_add','','{\"Module\":\"UserManagement\",\"option\":\"user\",\"action\":\"add\",\"data\":[{\"name\":\"flag\",\"value\":\"add\"},{\"name\":\"uid\",\"value\":\"\"},{\"name\":\"group_id\",\"value\":\"admin\"},{\"name\":\"user_terdaftar\",\"value\":\"\"},{\"name\":\"username\",\"value\":\"ythnono\"},{\"name\":\"nama\",\"value\":\"Nono\"},{\"name\":\"email\",\"value\":\"ythnono@gmail.com\"},{\"name\":\"password\",\"value\":\"No2gant3ng!!\"},{\"name\":\"active\",\"value\":\"1\"},{\"name\":\"level_id\",\"value\":\"\"},{\"name\":\"id_unit_kerja\",\"value\":\"1\"},{\"name\":\"isadmin\",\"value\":\"1\"}],\"_\":\"1779208297151\"}'),('codex620379689','admin','admin','2026-05-19 23:41:27','::1','::1','login-lock','lock_reset','','{\"Module\":\"LoginLock\",\"option\":\"lock\",\"action\":\"reset\",\"data\":{\"http_client_ip\":\"\",\"http_x_forwarded_for\":\"\",\"remote_addr\":\"127.0.0.1\",\"http_user_agent\":\"Codex IP Lock Test\"}}'),('codex1457433762','admin','admin','2026-05-19 23:55:13','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"codex-crud-id-test\",\"tabel\":\"codex_crud_id_test\"}}'),('codex1457433762','admin','admin','2026-05-19 23:55:14','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"codex-crud-manual-test\",\"tabel\":\"codex_crud_manual_test\"}}'),('bc93f9cc1da245765dc387983c2f0d3a','admin','admin','2026-05-19 23:58:50','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779209875838\"}'),('bc93f9cc1da245765dc387983c2f0d3a','admin','admin','2026-05-20 00:03:21','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779209933323\"}'),('bc93f9cc1da245765dc387983c2f0d3a','admin','admin','2026-05-20 00:13:11','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779210204025\"}'),('bc93f9cc1da245765dc387983c2f0d3a','admin','admin','2026-05-20 00:13:39','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779210204029\"}'),('091e78a6921d9cd6eea391331e35d4f4','ythnono','ythnono','2026-05-20 09:35:10','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244509803\"}'),('091e78a6921d9cd6eea391331e35d4f4','ythnono','ythnono','2026-05-20 09:35:31','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244509806\"}'),('091e78a6921d9cd6eea391331e35d4f4','ythnono','ythnono','2026-05-20 09:36:07','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244509813\"}'),('091e78a6921d9cd6eea391331e35d4f4','ythnono','ythnono','2026-05-20 09:36:30','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244589784\"}'),('6db7bc2f951d8834fb8c5c5275b7891c','admin','admin','2026-05-20 09:36:44','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244604618\"}'),('6db7bc2f951d8834fb8c5c5275b7891c','admin','admin','2026-05-20 09:39:49','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"setting\",\"action_id\":\"admin_listPrint\",\"option\":\"admin\",\"action\":\"listPrint\",\"description\":\"Daftar data untuk print\",\"log\":\"true\"},\"_\":\"1779244604632\"}'),('6db7bc2f951d8834fb8c5c5275b7891c','admin','admin','2026-05-20 09:39:56','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"setting\",\"action_id\":\"admin_list\",\"option\":\"admin\",\"action\":\"list\",\"description\":\"Daftar data\",\"log\":\"true\"},\"_\":\"1779244604633\"}'),('6db7bc2f951d8834fb8c5c5275b7891c','admin','admin','2026-05-20 09:40:02','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"setting\",\"action_id\":\"admin_pdf\",\"option\":\"admin\",\"action\":\"pdf\",\"description\":\"Export PDF\",\"log\":\"true\"},\"_\":\"1779244604634\"}'),('6db7bc2f951d8834fb8c5c5275b7891c','admin','admin','2026-05-20 09:41:00','::1','::1','setting','admin_list','','[]'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:41:28','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779244888294\"}'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:41:45','::1','::1','setting','admin_list','','[]'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:43:05','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"settings-aplikasi\",\"action_id\":\"settings_get\",\"option\":\"settings\",\"action\":\"get\",\"description\":\"Ambil pengaturan aplikasi\",\"log\":\"true\"},\"_\":\"1779244888305\"}'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:43:10','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"settings-aplikasi\",\"action_id\":\"settings_list\",\"option\":\"settings\",\"action\":\"list\",\"description\":\"Daftar settings aplikasi\",\"log\":\"true\"},\"_\":\"1779244888306\"}'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:43:16','::1','::1','code-module','action_edit','','{\"Module\":\"CodeModule\",\"option\":\"action\",\"action\":\"edit\",\"data\":{\"module_id\":\"settings-aplikasi\",\"action_id\":\"settings_listPrint\",\"option\":\"settings\",\"action\":\"listPrint\",\"description\":\"Daftar settings aplikasi untuk export\",\"log\":\"true\"},\"_\":\"1779244888307\"}'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:43:32','::1','::1','code-module','module_edit','','{\"Module\":\"CodeModule\",\"option\":\"module\",\"action\":\"edit\",\"data\":{\"module_id\":\"setting\",\"module\":\"Setting\",\"name\":\"Setting\",\"description\":\"Setting\",\"menu\":\"025;Developer\\/\",\"iconcls\":\"angle-double-right\",\"icon\":\"code\",\"active\":\"true\",\"onmenu\":\"true\",\"onview\":\"tabpanel\"},\"_\":\"1779244888312\"}'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:44:09','::1','::1','setting','admin_list','','[]'),('84cf9dc12b7a001a3ba18878a53f43ca','admin','admin','2026-05-20 09:44:14','::1','::1','setting','admin_list','','[]'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:45:01','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779367500743\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:45:16','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779367500747\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:45:18','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779367518717\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:48:06','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779367518722\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:48:09','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779367689151\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:55:30','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779367689156\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 19:55:39','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779368139287\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 20:14:42','::1','::1','crud-generator','generator_generate','','{\"Module\":\"CrudGenerator\",\"option\":\"generator\",\"action\":\"generate\",\"data\":{\"modul\":\"setting\",\"tabel\":\"settings\",\"public_read\":\"0\",\"export_data\":\"1\",\"unit_scope\":\"0\"},\"_\":\"1779368139298\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 20:14:46','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779369285583\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 20:15:01','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779369285586\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 20:23:19','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779369798949\"}'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono','ythnono','2026-05-21 20:23:47','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779369798954\"}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:07:41','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779376061090\"}'),('codex192884513','admin','admin','2026-05-21 22:17:24','::1','::1','user-info','userinfo_saveProfile','','{\"Module\":\"userinfo\",\"option\":\"userinfo\",\"action\":\"saveProfile\",\"data\":[{\"name\":\"nama\",\"value\":\"Administrator\"},{\"name\":\"email\",\"value\":\"admin@example.local\"}]}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:18:28','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779376708181\"}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:18:48','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779376727234\"}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:23:48','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779377027782\"}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:25:50','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779377149258\"}'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono','ythnono','2026-05-21 22:26:42','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779377201675\"}'),('codex1293699845','admin','admin','2026-05-21 22:33:43','::1','::1','user-info','userinfo_saveProfile','','{\"Module\":\"userinfo\",\"option\":\"userinfo\",\"action\":\"saveProfile\",\"data\":[{\"name\":\"nama\",\"value\":\"Administrator\"},{\"name\":\"email\",\"value\":\"admin@example.local\"},{\"name\":\"nohp\",\"value\":\"\"}]}'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:04:25','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779411864518\"}'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:04:40','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779411864520\"}'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:06:08','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779411968044\"}'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:06:37','::1','::1','settings-aplikasi','settings_list','','[]'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:07:32','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779412052178\"}'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:33:24','::1','::1','settings-aplikasi','settings_list','','[]'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:40:33','::1','::1','settings-aplikasi','settings_list','','[]'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:40:48','::1','::1','settings-aplikasi','settings_update','','[]'),('d3e52f3b7e15954e4133c144991b9e2b','admin','admin','2026-05-22 08:40:49','::1','::1','settings-aplikasi','settings_list','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:41:24','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779414083940\"}'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:41:36','::1','::1','settings-aplikasi','settings_list','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:41:47','::1','::1','settings-aplikasi','settings_update','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:41:47','::1','::1','settings-aplikasi','settings_list','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:41:54','::1','::1','settings-aplikasi','settings_list','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 08:59:58','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779415198236\"}'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 09:00:04','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779415204619\"}'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 09:02:50','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779415369499\"}'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 09:03:27','::1','::1','settings-aplikasi','settings_list','','[]'),('2dcf3c9ce7434df45a55d7db770f00bf','admin','admin','2026-05-22 09:12:24','::1','::1','settings-aplikasi','settings_list','','[]'),('c5e3384e3fbe148d75c0aa8990af278e','admin','admin','2026-05-22 11:02:08','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779422527814\"}'),('c5e3384e3fbe148d75c0aa8990af278e','admin','admin','2026-05-22 11:03:13','::1','::1','settings-aplikasi','settings_list','','[]'),('c5e3384e3fbe148d75c0aa8990af278e','admin','admin','2026-05-22 11:03:55','::1','::1','settings-aplikasi','settings_update','','[]'),('c5e3384e3fbe148d75c0aa8990af278e','admin','admin','2026-05-22 11:03:55','::1','::1','settings-aplikasi','settings_list','','[]'),('c5e3384e3fbe148d75c0aa8990af278e','admin','admin','2026-05-22 11:03:59','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779422639239\"}'),('2194e5801e5c03371958f810c3b84e61','admin','admin','2026-05-22 11:04:21','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779422661350\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:14:12','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779678851190\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:15:04','::1','::1','settings-aplikasi','settings_list','','[]'),('codex284490489','admin','admin','2026-05-25 10:25:28','::1','::1','settings-aplikasi','settings_get','','[]'),('codex284490489','admin','admin','2026-05-25 10:25:28','::1','::1','settings-aplikasi','settings_save','','[]'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:26:13','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779679572992\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:26:16','::1','::1','settings-aplikasi','settings_get','','[]'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:28:18','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779679698069\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:33:49','::1','::1','settings-aplikasi','settings_get','','[]'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:43:20','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680599423\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:43:22','::1','::1','settings-aplikasi','settings_get','','[]'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:43:26','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680605856\"}'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:43:29','::1','::1','settings-aplikasi','settings_get','','[]'),('c64fc049567d6a605fc051dc6c92bd59','admin','admin','2026-05-25 10:43:37','::1','::1','settings-aplikasi','settings_get','','[]'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:45:38','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680738255\"}'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:45:43','::1','::1','settings-aplikasi','settings_get','','[]'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:45:50','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680749883\"}'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:45:52','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680752567\"}'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:45:55','::1','::1','settings-aplikasi','settings_get','','[]'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:49:32','::1','::1','dashboard','dashboard_view','','{\"Module\":\"Dashboard\",\"option\":\"dashboard\",\"action\":\"view\",\"_\":\"1779680972273\"}'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:49:36','::1','::1','settings-aplikasi','settings_get','','[]'),('dc9d17d116e3f62d942ead5f351c809f','admin','admin','2026-05-25 10:53:43','::1','::1','settings-aplikasi','settings_get','','[]'),('codex2128176859','admin','admin','2026-05-25 14:52:05','::1','::1','sample-upload','sampleupload_upload','','[]'),('codex2128176859','admin','admin','2026-05-25 14:52:06','::1','::1','sample-upload','sampleupload_delete','','[]');
/*!40000 ALTER TABLE `log_activity` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_login_failed`
--

DROP TABLE IF EXISTS `log_login_failed`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_login_failed` (
  `id` int NOT NULL AUTO_INCREMENT,
  `datetime` datetime DEFAULT NULL,
  `username` text,
  `password` text,
  `http_client_ip` text,
  `http_x_forwarded_for` text,
  `remote_addr` text,
  `http_user_agent` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_login_failed`
--

LOCK TABLES `log_login_failed` WRITE;
/*!40000 ALTER TABLE `log_login_failed` DISABLE KEYS */;
INSERT INTO `log_login_failed` VALUES (2,'2026-05-16 10:39:48','admin','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(3,'2026-05-16 10:48:20','admin','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(4,'2026-05-19 15:17:28','admin.jdih','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(5,'2026-05-19 15:17:35','admin','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(21,'2026-05-19 23:35:38','ythnono','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(22,'2026-05-19 23:35:49','ythnono','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(23,'2026-05-19 23:35:57','ythnono','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(30,'2026-05-22 08:41:08','operator','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36'),(31,'2026-05-22 11:01:54','operator','[hidden]','','','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36');
/*!40000 ALTER TABLE `log_login_failed` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modules`
--

DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `modules` (
  `module_id` varchar(80) NOT NULL,
  `module` varchar(45) DEFAULT NULL COMMENT 'Mjd nama folder, file php&js, class php&js',
  `name` varchar(45) DEFAULT NULL,
  `description` mediumtext NOT NULL,
  `menu` varchar(255) NOT NULL,
  `iconcls` varchar(45) DEFAULT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `active` int NOT NULL DEFAULT '1',
  `onmenu` int DEFAULT '1',
  `onview` varchar(50) NOT NULL DEFAULT 'tabpanel',
  PRIMARY KEY (`module_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modules`
--

LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES ('code-module','CodeModule','Code Module','Mengelola Modules dan Actions','025;Developer/','angle-double-right','code',1,1,'tabpanel'),('crud-generator','CrudGenerator','Crud Generator','CRUD generator','025;Developer/','angle-double-right','code',1,1,'tabpanel'),('dashboard','Dashboard','Dashboard','Dashboard default base framework','base','fa fa-home',NULL,1,1,'tabpanel'),('log-activity','LogActivity','Log Aktivitas','Log/history akses user','030;Administrator/','angle-double-right','user',1,1,'tabpanel'),('login-lock','LoginLock','Login Lock','Manajemen lock login akibat salah password berulang','030;Administrator/','angle-double-right','lock',1,1,'tabpanel'),('post','Post','Post / Berita','Manajemen post, berita, dan komentar public','020;Konten/','file','book',1,1,'tabpanel'),('sample-module','SampleModule','Sample Module','Contoh modul','025;Developer/','angle-double-right','user-secret',1,1,'tabpanel'),('sample-upload','SampleUpload','Sample Upload','Contoh module upload file dengan validasi Settings Aplikasi','025;Developer/','upload','upload',1,1,'tabpanel'),('sample-window','SampleWindow','Sample Window','Contoh window modal','025;Developer/','angle-double-right','user-secret',1,0,'tabpanel'),('setting','Setting','Setting','Setting','025;Developer/','angle-double-right','code',1,1,'tabpanel'),('settings-aplikasi','settingsAplikasi','Settings Aplikasi','Pengaturan aplikasi berbasis database','030;Administrator/','angle-double-right','user',1,1,'tabpanel'),('user-info','UserInfo','User Info','Pengaturan user login','031;User/','user','user',1,0,'tabpanel'),('userinfo','UserInfo','Informasi User','Pengolahan data user login','030;Administrator/','angle-double-right','user',1,0,'window'),('usermanagement','UserManagement','User Management','Pengolahan data user','030;Administrator/','angle-double-right','user',1,1,'tabpanel'),('userotoritas','UserOtoritas','User Otoritas','Pengolahan otoritas user','030;Administrator/','angle-double-right','user',1,1,'tabpanel');
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `post_comments`
--

DROP TABLE IF EXISTS `post_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_comments` (
  `id` int NOT NULL AUTO_INCREMENT,
  `post_id` int NOT NULL,
  `author_name` varchar(120) NOT NULL,
  `author_email` varchar(160) DEFAULT NULL,
  `body` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending',
  `ip_address` varchar(64) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `post_comments_post_idx` (`post_id`),
  KEY `post_comments_status_idx` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `post_comments`
--

LOCK TABLES `post_comments` WRITE;
/*!40000 ALTER TABLE `post_comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `post_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `posts` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `content` mediumtext NOT NULL,
  `excerpt` text,
  `status` varchar(20) NOT NULL DEFAULT 'draft',
  `allow_comments` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` datetime DEFAULT NULL,
  `created_by` varchar(100) DEFAULT NULL,
  `updated_by` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `posts_slug_unique` (`slug`),
  KEY `posts_status_idx` (`status`),
  KEY `posts_published_at_idx` (`published_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` VALUES (1,'Selamat Datang di BASEFW','selamat-datang-di-basefw','Ini adalah contoh post pertama. Konten ini dikelola dari modul Post di area admin dan ditampilkan di halaman publik.','Ini adalah contoh post pertama. Konten ini dikelola dari modul Post di area admin dan ditampilkan di halaman publik.','published',1,'2026-05-16 11:37:46','system','system','2026-05-16 11:37:46','2026-05-16 11:37:46');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reff_unit_kerja`
--

DROP TABLE IF EXISTS `reff_unit_kerja`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reff_unit_kerja` (
  `id_unit_kerja` int NOT NULL AUTO_INCREMENT,
  `tahun_sotk` int DEFAULT NULL,
  `kode_unit_kerja` varchar(25) DEFAULT NULL,
  `unit_kerja` varchar(255) DEFAULT NULL,
  `nama_unit_kerja_lengkap` varchar(255) DEFAULT NULL,
  `nama_unit_kerja_pendek` varchar(255) DEFAULT NULL,
  `id_eselon` int DEFAULT NULL,
  `level_unit_kerja` int DEFAULT '0',
  `nomor_unit_kerja` int DEFAULT NULL,
  `kode_unit_kerja_parent` varchar(25) DEFAULT NULL,
  `aktif` int DEFAULT NULL,
  `caption_kepala_unit_kerja` varchar(255) DEFAULT NULL,
  `id_jenis_jabatan` int DEFAULT '1',
  `nama_kepala` varchar(255) DEFAULT NULL,
  `alamat` text,
  `singkatan` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_unit_kerja`),
  UNIQUE KEY `reff_unique_uker` (`tahun_sotk`,`kode_unit_kerja`),
  KEY `reff_unit_kerja_idx1` (`kode_unit_kerja`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reff_unit_kerja`
--

LOCK TABLES `reff_unit_kerja` WRITE;
/*!40000 ALTER TABLE `reff_unit_kerja` DISABLE KEYS */;
INSERT INTO `reff_unit_kerja` VALUES (1,2026,'BASE','Base Unit',NULL,NULL,NULL,0,NULL,NULL,1,NULL,1,NULL,NULL,NULL);
/*!40000 ALTER TABLE `reff_unit_kerja` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `session_id` varchar(128) NOT NULL DEFAULT '' COMMENT 'a session : randomly generated id',
  `user_id` varchar(32) NOT NULL COMMENT 'user signed in',
  `id_unit_kerja` int DEFAULT NULL,
  `kode_unit_kerja` varchar(100) DEFAULT NULL,
  `group_id` int unsigned DEFAULT NULL COMMENT 'Group the member signed in under',
  `data` mediumtext,
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` varchar(150) DEFAULT NULL,
  `time_login` datetime DEFAULT NULL,
  `time_updated` datetime DEFAULT NULL,
  `time_logout` datetime DEFAULT NULL,
  `logout_status` varchar(50) DEFAULT NULL,
  `username` varchar(32) NOT NULL,
  PRIMARY KEY (`session_id`,`user_id`,`username`),
  KEY `user_id` (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('091e78a6921d9cd6eea391331e35d4f4','ythnono',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-20 09:32:55','2026-05-20 09:36:29','2026-05-20 09:36:32','logout','ythnono'),('161a208b05f1b496f0d7614e391c8551','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-14 19:50:33','2026-05-14 19:51:08','2026-05-14 19:51:11','logout','admin'),('2194e5801e5c03371958f810c3b84e61','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-22 11:04:21','2026-05-22 11:04:21','2026-05-22 12:34:21',NULL,'admin'),('2d2e7923fa489159e97b1b70527140de','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-14 20:00:46','2026-05-14 20:02:02','2026-05-14 20:02:10','logout','admin'),('2dcf3c9ce7434df45a55d7db770f00bf','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-22 08:41:23','2026-05-22 09:12:39','2026-05-22 10:42:39',NULL,'admin'),('2fecd6b4dd61d48a6cdda1085b4f1493','admin',NULL,NULL,NULL,NULL,'127.0.0.1','CLI captcha login test','2026-05-14 19:59:08','2026-05-14 19:59:08','2026-05-14 21:29:08',NULL,'admin'),('38ca86716157422307d18d1fafec79c4','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-14 19:49:33','2026-05-14 19:50:25','2026-05-14 19:50:28','logout','admin'),('3a96908bd2df931e9b6770d5f0547880','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 23:27:57','2026-05-19 23:35:15','2026-05-19 23:35:22','logout','admin'),('3c605bc4f1a5e039e15f0b462642bcfd','ythnono',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-21 19:45:00','2026-05-21 20:23:47','2026-05-21 21:53:47',NULL,'ythnono'),('42553d5933314f9565cd4664fad2cb47','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-18 10:05:00','2026-05-18 10:36:05','2026-05-18 10:36:09','logout','admin'),('4d57f971495fdb65c84ad387990a6976','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-18 18:41:49','2026-05-18 22:21:23','2026-05-18 23:51:23',NULL,'admin'),('50cf082d545ed910db071bc68561be02','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 22:32:42','2026-05-19 23:27:33','2026-05-19 23:27:42','logout','admin'),('57c2f0a39f047f1b54a0d2667195ce47','admin',NULL,NULL,NULL,NULL,'127.0.0.1','CLI login test','2026-05-14 19:48:17','2026-05-14 19:48:17','2026-05-14 21:18:17',NULL,'admin'),('67fc1c5e9eb60192a43821c78eaf6223','ythnono',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-21 22:07:40','2026-05-21 22:26:47','2026-05-21 23:56:47',NULL,'ythnono'),('696dec0433814da239b63dbd07b6c133','admin',0,'',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 15:28:15','2026-05-19 15:28:41','2026-05-19 15:28:44','logout','admin'),('6db7bc2f951d8834fb8c5c5275b7891c','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-20 09:36:44','2026-05-20 09:41:07','2026-05-20 09:41:15','logout','admin'),('72002a101388fd7b83c9303bf4aa88ac','admin',0,'',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 15:29:15','2026-05-19 15:36:01','2026-05-19 17:06:01',NULL,'admin'),('748422509d98692eb9735b95aaac6b59','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-16 10:39:53','2026-05-16 10:39:53','2026-05-16 10:40:13','logout','admin'),('74a805a879f04c7267d2d710bad45dba','admin',0,'',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 15:17:40','2026-05-19 15:28:06','2026-05-19 15:28:10','logout','admin'),('84cf9dc12b7a001a3ba18878a53f43ca','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-20 09:41:27','2026-05-20 09:44:14','2026-05-20 11:14:14',NULL,'admin'),('9c4d84a3f95b6597ea66cf93d4dfef59','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-18 10:36:21','2026-05-18 13:08:30','2026-05-18 14:38:30',NULL,'admin'),('a4008d9eed15cff355eca776716c0ba4','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 09:36:17','2026-05-19 11:00:27','2026-05-19 12:30:27',NULL,'admin'),('a4d0ec589be4f7caff091e82c9d712f6','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 05:30:26','2026-05-19 05:49:18','2026-05-19 07:19:18',NULL,'admin'),('af861c56153e1bb5aa93836f7aa71bdb','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-16 10:40:41','2026-05-16 10:40:48','2026-05-16 10:47:57','logout','admin'),('bc93f9cc1da245765dc387983c2f0d3a','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 23:36:34','2026-05-20 00:20:54','2026-05-20 01:50:54',NULL,'admin'),('c5e3384e3fbe148d75c0aa8990af278e','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-22 11:02:07','2026-05-22 11:03:59','2026-05-22 11:04:04','logout','admin'),('c64fc049567d6a605fc051dc6c92bd59','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-25 10:14:10','2026-05-25 10:43:37','2026-05-25 10:45:28','logout','admin'),('cc6a39de5931c7dd6d3241b13e617229','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-14 20:02:23','2026-05-14 20:20:14','2026-05-14 21:50:14',NULL,'admin'),('d3e52f3b7e15954e4133c144991b9e2b','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-22 08:04:24','2026-05-22 08:40:49','2026-05-22 08:40:52','logout','admin'),('da3e83d9bd09e57d4214f867898fe879','admin',0,'',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-19 15:28:53','2026-05-19 15:29:04','2026-05-19 15:29:08','logout','admin'),('dc9d17d116e3f62d942ead5f351c809f','admin',1,'BASE',NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-25 10:45:37','2026-05-25 10:53:53','2026-05-25 12:23:53',NULL,'admin'),('e439531340f482728076c51f42ca2a6f','admin',NULL,NULL,NULL,NULL,'::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/148.0.0.0 Safari/537.36','2026-05-16 10:48:31','2026-05-16 12:04:29','2026-05-16 13:34:29',NULL,'admin');
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `nama_setting` varchar(100) NOT NULL,
  `nilai_setting` text,
  `keterangan` text,
  `Tanggal_Input` datetime DEFAULT NULL,
  `Tanggal_Updata` datetime DEFAULT NULL,
  PRIMARY KEY (`nama_setting`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('allowed_file_types','pdf,doc,docx,xls,xlsx,png,jpg,jpeg','Tipe file upload','2026-05-14 19:47:18','2026-05-25 10:25:28'),('allowed_photo_types','jpg,jpeg,png','Tipe foto upload','2026-05-14 19:47:18','2026-05-25 10:25:28'),('app_env','local','Environment aplikasi','2026-05-14 19:47:18','2026-05-25 10:25:28'),('app_name','BASEFW','Nama aplikasi','2026-05-14 19:47:18','2026-05-25 10:25:28'),('app_title','BASE FW','Judul aplikasi','2026-05-14 19:47:18','2026-05-25 10:25:28'),('app_version','1.0.0','Versi aplikasi','2026-05-14 19:47:18','2026-05-25 10:25:28'),('captcha_enabled','1','Aktif/nonaktif captcha login','2026-05-14 19:47:18','2026-05-25 10:25:28'),('captcha_provider','math','Provider captcha','2026-05-14 19:47:18','2026-05-25 10:25:28'),('captcha_secret_key','','Secret key captcha','2026-05-14 19:47:18','2026-05-25 10:25:28'),('captcha_site_key','','Site key captcha','2026-05-14 19:47:18','2026-05-25 10:25:28'),('developer_mode_enabled','1','Aktifkan mode developer',NULL,'2026-05-25 10:25:28'),('login_lock_minutes','15','Durasi tunggu dalam menit setelah salah password melebihi batas','2026-05-19 23:17:35','2026-05-25 10:25:28'),('login_max_failed_attempts','3','Maksimal salah input password sebelum login dikunci sementara','2026-05-19 23:17:35','2026-05-25 10:25:28'),('max_file_size','2048','Ukuran upload KB','2026-05-14 19:47:18','2026-05-25 10:25:28'),('post_comments_enabled','1','Aktifkan komentar public untuk post','2026-05-16 11:36:24','2026-05-25 10:25:28'),('public_front_enabled','1','Aktifkan halaman depan publik',NULL,'2026-05-25 10:25:28'),('session_idle_timeout_minutes','90','Durasi idle session dalam menit sebelum pengguna otomatis logout','2026-05-20 00:16:59','2026-05-25 10:25:28'),('user_unit_enabled','1','Aktifkan pembatasan data berdasarkan unit user','2026-05-19 10:05:54','2026-05-25 10:25:28'),('user_unit_field','id_unit_kerja','Nama kolom default untuk unit scope pada tabel data','2026-05-19 10:05:54','2026-05-25 10:25:28');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tamu`
--

DROP TABLE IF EXISTS `tamu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tamu` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) DEFAULT NULL,
  `no_hp` varchar(36) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `instansi` varchar(100) DEFAULT NULL,
  `tgl_input` datetime DEFAULT CURRENT_TIMESTAMP,
  `tgl_edit` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `keterangan_asal` text,
  `path_ktp` varchar(255) DEFAULT NULL,
  `path_wajah` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tamu_no_hp_idx` (`no_hp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tamu`
--

LOCK TABLES `tamu` WRITE;
/*!40000 ALTER TABLE `tamu` DISABLE KEYS */;
/*!40000 ALTER TABLE `tamu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tm_export`
--

DROP TABLE IF EXISTS `tm_export`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tm_export` (
  `id_export` int NOT NULL AUTO_INCREMENT,
  `session` varchar(128) NOT NULL COMMENT 'session id',
  `json_data` text NOT NULL COMMENT 'json string',
  PRIMARY KEY (`id_export`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tm_export`
--

LOCK TABLES `tm_export` WRITE;
/*!40000 ALTER TABLE `tm_export` DISABLE KEYS */;
/*!40000 ALTER TABLE `tm_export` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_has_actions`
--

DROP TABLE IF EXISTS `user_has_actions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_has_actions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` varchar(32) NOT NULL,
  `module_id` varchar(100) DEFAULT NULL,
  `action_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_has_actions`
--

LOCK TABLES `user_has_actions` WRITE;
/*!40000 ALTER TABLE `user_has_actions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_has_actions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_has_modules`
--

DROP TABLE IF EXISTS `user_has_modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_has_modules` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` varchar(32) NOT NULL,
  `module_id` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_has_modules`
--

LOCK TABLES `user_has_modules` WRITE;
/*!40000 ALTER TABLE `user_has_modules` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_has_modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_has_unit`
--

DROP TABLE IF EXISTS `user_has_unit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_has_unit` (
  `user_id` varchar(50) NOT NULL,
  `id_unit_kerja` int NOT NULL,
  `kode_unit_kerja` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_has_unit`
--

LOCK TABLES `user_has_unit` WRITE;
/*!40000 ALTER TABLE `user_has_unit` DISABLE KEYS */;
INSERT INTO `user_has_unit` VALUES ('admin',1,'BASE'),('ythnono',1,'BASE');
/*!40000 ALTER TABLE `user_has_unit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` varchar(32) NOT NULL,
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(32) NOT NULL,
  `password` varchar(200) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  `nohp` varchar(16) DEFAULT NULL,
  `level_id` int DEFAULT NULL,
  `level_name` varchar(255) DEFAULT NULL,
  `wallPaper` varchar(45) DEFAULT 'Desk',
  `theme` varchar(45) DEFAULT 'blue',
  `wpStretch` tinyint(1) DEFAULT NULL,
  `active` tinyint(1) DEFAULT NULL,
  `param01` varchar(255) DEFAULT NULL,
  `param02` varchar(255) DEFAULT NULL,
  `param03` varchar(255) DEFAULT NULL,
  `param04` varchar(255) DEFAULT NULL,
  `param05` varchar(255) DEFAULT NULL,
  `param06` varchar(255) DEFAULT NULL,
  `param07` varchar(255) DEFAULT NULL,
  `param08` varchar(255) DEFAULT NULL,
  `param09` varchar(255) DEFAULT NULL,
  `param10` varchar(255) DEFAULT NULL,
  `isadmin` int NOT NULL DEFAULT '0',
  `method` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`) USING BTREE,
  UNIQUE KEY `username` (`username`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES ('admin',1,'admin','$2y$10$f4pyn/rVnpVuk/x8OCk7wevttTwVy0QWdjsSSc5P6ZlN0CLi9Ql4y','Administrator','admin@example.local',NULL,1,'Administrator','Desk','blue',1,1,NULL,NULL,NULL,NULL,NULL,'21232f297a57',NULL,NULL,NULL,NULL,1,'local'),('ythnono',2,'ythnono','$2y$10$zF/KqjVc.eq9IEwWYBFcXOAAYTGU8bunCg2GNsSAot.MP5Gz.oDVW','Nono','ythnono@gmail.com',NULL,NULL,NULL,'Desk','blue',NULL,1,NULL,NULL,NULL,NULL,NULL,'9609668b27df',NULL,NULL,NULL,NULL,1,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-05-25 14:53:52
