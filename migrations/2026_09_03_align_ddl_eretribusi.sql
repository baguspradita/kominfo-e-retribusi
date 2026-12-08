-- Migration: Align DDL to match eRetribusi source exactly (Fase 2C)
-- Date: 2026-09-03
-- Purpose: Align 6 business tables in basefw_eretribusi_data + pasar/rusunawa in basefw_eretribusi
--          Create 3 missing tables: RETRIBUSI_UMUM, periode_aktif, periode_aktif_user

-- =====================================================================
-- A. ALIGN 6 BUSINESS TABLES IN DB DATA (basefw_eretribusi_data)
-- =====================================================================
USE `basefw_eretribusi_data`;

-- ---------------------------------------------------------------------
-- retribusi_pasar: MODIFY types, DROP PK, ADD UNIQUE INDEX, ADD CHECK
-- Target per §11.2: TAGIHAN DECIMAL(38,0); KIOS_1..PHPTD DECIMAL(25,0);
-- TGL_JATUH_TEMPO DATE; STATUS_PEMBAYARAN TINYINT NOT NULL DEFAULT 0;
-- DROP PRIMARY KEY; ADD UNIQUE INDEX IDX_TEMPAT_USAHA; ADD CHECK
-- ---------------------------------------------------------------------
ALTER TABLE `retribusi_pasar`
  MODIFY `TAGIHAN` DECIMAL(38,0),
  MODIFY `KIOS_1` DECIMAL(25,0),
  MODIFY `LOS` DECIMAL(25,0),
  MODIFY `LEREPAN` DECIMAL(25,0),
  MODIFY `AIR` DECIMAL(25,0),
  MODIFY `SAMPAH` DECIMAL(25,0),
  MODIFY `RESTO` DECIMAL(25,0),
  MODIFY `KIOS_2` DECIMAL(25,0),
  MODIFY `LISTRIK` DECIMAL(25,0),
  MODIFY `MCK` DECIMAL(25,0),
  MODIFY `PELATARAN` DECIMAL(25,0),
  MODIFY `PHPTD` DECIMAL(25,0),
  MODIFY `TGL_JATUH_TEMPO` DATE,
  MODIFY `STATUS_PEMBAYARAN` TINYINT NOT NULL DEFAULT 0;

-- Drop PRIMARY KEY (was on ID_TEMPAT_USAHA)
ALTER TABLE `retribusi_pasar` DROP PRIMARY KEY;

-- Add UNIQUE INDEX on ID_TEMPAT_USAHA (IDX_TEMPAT_USAHA)
ALTER TABLE `retribusi_pasar` ADD UNIQUE INDEX `IDX_TEMPAT_USAHA` (`ID_TEMPAT_USAHA`);

-- Add CHECK constraint
ALTER TABLE `retribusi_pasar` ADD CONSTRAINT `CHK_RETRIBUSI_PASAR_STATUS` CHECK (`STATUS_PEMBAYARAN` IS NOT NULL);

-- ---------------------------------------------------------------------
-- pembayaran_pasar: MODIFY types, DROP PK, ADD CHECK
-- Target: JML_BAYAR DECIMAL(18,2); DENDA DECIMAL(18,2); PEMBAYARAN_KE DECIMAL(18,0);
-- TGL_BAYAR DATE; TGL_REKAM_BAYAR DATE; DROP PK; ADD CHECK (KODETAGIHANBANK IS NOT NULL)
-- ---------------------------------------------------------------------
ALTER TABLE `pembayaran_pasar`
  MODIFY `JML_BAYAR` DECIMAL(18,2),
  MODIFY `DENDA` DECIMAL(18,2),
  MODIFY `PEMBAYARAN_KE` DECIMAL(18,0),
  MODIFY `TGL_BAYAR` DATE,
  MODIFY `TGL_REKAM_BAYAR` DATE;

ALTER TABLE `pembayaran_pasar` DROP PRIMARY KEY;

ALTER TABLE `pembayaran_pasar` ADD CONSTRAINT `CHK_PEMBAYARAN_PASAR_KODE` CHECK (`KODETAGIHANBANK` IS NOT NULL);

-- ---------------------------------------------------------------------
-- retribusi_rusunawa: MODIFY types, DROP PK, ADD 4 CHECK constraints
-- Target: TAGIHANSEWA DECIMAL(18,2); TGL_JATUH_TEMPO DATE;
-- STATUS_PEMBAYARAN VARCHAR(1) NOT NULL DEFAULT '0';
-- DROP PRIMARY KEY; keep IDX_RUSUNAWA unique index;
-- ADD CHECK (TAHUNTAGIHAN IS NOT NULL), CHECK (BULANTAGIHAN IS NOT NULL),
-- CHECK (KODETAGIHANBANK IS NOT NULL), CHECK (STATUS_PEMBAYARAN IS NOT NULL)
-- ---------------------------------------------------------------------
ALTER TABLE `retribusi_rusunawa`
  MODIFY `TAGIHANSEWA` DECIMAL(18,2),
  MODIFY `TGL_JATUH_TEMPO` DATE,
  MODIFY `STATUS_PEMBAYARAN` VARCHAR(1) NOT NULL DEFAULT '0';

ALTER TABLE `retribusi_rusunawa` DROP PRIMARY KEY;

ALTER TABLE `retribusi_rusunawa` ADD CONSTRAINT `CHK_RETRIBUSI_RUSUNAWA_TAHUN` CHECK (`TAHUNTAGIHAN` IS NOT NULL);
ALTER TABLE `retribusi_rusunawa` ADD CONSTRAINT `CHK_RETRIBUSI_RUSUNAWA_BULAN` CHECK (`BULANTAGIHAN` IS NOT NULL);
ALTER TABLE `retribusi_rusunawa` ADD CONSTRAINT `CHK_RETRIBUSI_RUSUNAWA_KODE` CHECK (`KODETAGIHANBANK` IS NOT NULL);
ALTER TABLE `retribusi_rusunawa` ADD CONSTRAINT `CHK_RETRIBUSI_RUSUNAWA_STATUS` CHECK (`STATUS_PEMBAYARAN` IS NOT NULL);

-- ---------------------------------------------------------------------
-- pembayaran_rusunawa: MODIFY types, DROP PK, ADD CHECK
-- Target: JML_BAYAR DECIMAL(18,2); DENDA DECIMAL(18,2); PEMBAYARAN_KE DECIMAL(18,0);
-- TGL_BAYAR DATE; TGL_REKAM_BAYAR DATE; DROP PK; ADD CHECK (KODETAGIHANBANK IS NOT NULL)
-- ---------------------------------------------------------------------
ALTER TABLE `pembayaran_rusunawa`
  MODIFY `JML_BAYAR` DECIMAL(18,2),
  MODIFY `DENDA` DECIMAL(18,2),
  MODIFY `PEMBAYARAN_KE` DECIMAL(18,0),
  MODIFY `TGL_BAYAR` DATE,
  MODIFY `TGL_REKAM_BAYAR` DATE;

ALTER TABLE `pembayaran_rusunawa` DROP PRIMARY KEY;

ALTER TABLE `pembayaran_rusunawa` ADD CONSTRAINT `CHK_PEMBAYARAN_RUSUNAWA_KODE` CHECK (`KODETAGIHANBANK` IS NOT NULL);

-- ---------------------------------------------------------------------
-- retribusi_sampah: MODIFY types, DROP PK, ADD 11 CHECK constraints
-- Target: RETRIBUSI DECIMAL(18,2); JML_DIBAYAR DECIMAL(18,2);
-- TGL_BAYAR TIMESTAMP NULL; TGL_INPUT TIMESTAMP NULL; TGL_JATUH_TEMPO DATE;
-- DROP PRIMARY KEY; ADD 11 CHECK (A..I, BULAN, TAHUN IS NOT NULL)
-- ---------------------------------------------------------------------
ALTER TABLE `retribusi_sampah`
  MODIFY `RETRIBUSI` DECIMAL(18,2),
  MODIFY `JML_DIBAYAR` DECIMAL(18,2),
  MODIFY `TGL_BAYAR` TIMESTAMP NULL,
  MODIFY `TGL_INPUT` TIMESTAMP NULL,
  MODIFY `TGL_JATUH_TEMPO` DATE;

ALTER TABLE `retribusi_sampah` DROP PRIMARY KEY;

ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_A` CHECK (`A` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_B` CHECK (`B` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_C` CHECK (`C` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_D` CHECK (`D` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_E` CHECK (`E` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_F` CHECK (`F` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_G` CHECK (`G` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_H` CHECK (`H` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_I` CHECK (`I` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_BULAN` CHECK (`BULAN` IS NOT NULL);
ALTER TABLE `retribusi_sampah` ADD CONSTRAINT `CHK_RETRIBUSI_SAMPAH_TAHUN` CHECK (`TAHUN` IS NOT NULL);

-- ---------------------------------------------------------------------
-- pembayaran_sampah: ADD INVOICE_ID, MODIFY types, DROP PK, ADD CHECK
-- Target: ADD INVOICE_ID VARCHAR(255) AFTER JNS_BAYAR;
-- MODIFY JML_BAYAR DECIMAL(18,2); DENDA DECIMAL(18,2); PEMBAYARAN_KE DECIMAL(18,0);
-- TGL_BAYAR DATE; TGL_REKAM_BAYAR DATE;
-- TAHUNTAGIHAN VARCHAR(4) NULL; BULANTAGIHAN VARCHAR(2) NULL;
-- DROP PK; ADD CHECK (KODETAGIHANBANK IS NOT NULL)
-- ---------------------------------------------------------------------
ALTER TABLE `pembayaran_sampah`
  ADD COLUMN `INVOICE_ID` VARCHAR(255) AFTER `JNS_BAYAR`,
  MODIFY `JML_BAYAR` DECIMAL(18,2),
  MODIFY `DENDA` DECIMAL(18,2),
  MODIFY `PEMBAYARAN_KE` DECIMAL(18,0),
  MODIFY `TGL_BAYAR` DATE,
  MODIFY `TGL_REKAM_BAYAR` DATE,
  MODIFY `TAHUNTAGIHAN` VARCHAR(4) NULL,
  MODIFY `BULANTAGIHAN` VARCHAR(2) NULL;

ALTER TABLE `pembayaran_sampah` DROP PRIMARY KEY;

ALTER TABLE `pembayaran_sampah` ADD CONSTRAINT `CHK_PEMBAYARAN_SAMPAH_KODE` CHECK (`KODETAGIHANBANK` IS NOT NULL);

-- =====================================================================
-- B. ALIGN pasar & rusunawa IN DB FW (basefw_eretribusi) per §11.1
-- =====================================================================
USE `basefw_eretribusi`;

-- ---------------------------------------------------------------------
-- pasar: MODIFY id_pasar BIGINT (remove AUTO_INCREMENT), DROP PK,
-- MODIFY kodepasar VARCHAR(255), CONVERT TO utf8mb4
-- Target: id_pasar BIGINT, kodepasar VARCHAR(255), pasar VARCHAR(255),
-- alamat VARCHAR(255), ENGINE InnoDB DEFAULT CHARSET utf8mb4, NO PK/index
-- ---------------------------------------------------------------------
ALTER TABLE `pasar`
  MODIFY `id_pasar` BIGINT,
  MODIFY `kodepasar` VARCHAR(255) CHARACTER SET utf8mb4,
  MODIFY `pasar` VARCHAR(255) CHARACTER SET utf8mb4,
  MODIFY `alamat` VARCHAR(255) CHARACTER SET utf8mb4;

ALTER TABLE `pasar` DROP PRIMARY KEY;

ALTER TABLE `pasar` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- ---------------------------------------------------------------------
-- rusunawa: MODIFY id_rusunawa BIGINT (remove AUTO_INCREMENT), DROP PK,
-- MODIFY koderusun VARCHAR(255), CONVERT TO utf8mb4
-- Target: id_rusunawa BIGINT, koderusun VARCHAR(255), rusunawa VARCHAR(255),
-- alamat VARCHAR(255), ENGINE InnoDB DEFAULT CHARSET utf8mb4, NO PK/index
-- ---------------------------------------------------------------------
ALTER TABLE `rusunawa`
  MODIFY `id_rusunawa` BIGINT,
  MODIFY `koderusun` VARCHAR(255) CHARACTER SET utf8mb4,
  MODIFY `rusunawa` VARCHAR(255) CHARACTER SET utf8mb4,
  MODIFY `alamat` VARCHAR(255) CHARACTER SET utf8mb4;

ALTER TABLE `rusunawa` DROP PRIMARY KEY;

ALTER TABLE `rusunawa` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;

-- =====================================================================
-- C. CREATE 3 MISSING TABLES IN DB DATA (basefw_eretribusi_data) per §11.3
-- =====================================================================
USE `basefw_eretribusi_data`;

-- ---------------------------------------------------------------------
-- RETRIBUSI_UMUM (from RetribusiImport.php)
-- Struktur dari kode PHP (§11.3 panduan), perlu verifikasi DB produksi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `RETRIBUSI_UMUM` (
  `NAMA` VARCHAR(255),
  `TEMPAT` VARCHAR(255),
  `KODETAGIHANBANK` VARCHAR(255),
  `TAHUNTAGIHAN` VARCHAR(4),
  `BULANTAGIHAN` VARCHAR(2),
  `TAGIHAN` DECIMAL(18,2),
  `STATUS_PEMBAYARAN` TINYINT NOT NULL DEFAULT 0,
  `TGL_JATUH_TEMPO` DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- periode_aktif (from class.database.php:1074)
-- Struktur dari kode PHP (§11.3 panduan), perlu verifikasi DB produksi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periode_aktif` (
  `kode` VARCHAR(20),
  `tahun` VARCHAR(4),
  `aktif` TINYINT NOT NULL DEFAULT 0,
  `tgl_mulai` DATE,
  `tgl_selesai` DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- periode_aktif_user (from class.database.php:1064)
-- Struktur dari kode PHP (§11.3 panduan), perlu verifikasi DB produksi
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `periode_aktif_user` (
  `kode` VARCHAR(20),
  `tahun` VARCHAR(4),
  `user_id` VARCHAR(255),
  `aktif` TINYINT NOT NULL DEFAULT 0,
  `tgl_mulai` DATE,
  `tgl_selesai` DATE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;