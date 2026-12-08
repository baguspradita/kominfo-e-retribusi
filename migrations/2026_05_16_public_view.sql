CREATE TABLE IF NOT EXISTS `tamu` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `kunjungan` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;