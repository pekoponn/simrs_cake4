// INI ACTIVITY REVO //

ALTER TABLE registrations
ADD insurance_category VARCHAR(100) NULL AFTER insurance_type,
ADD skdp_no VARCHAR(50) NULL AFTER refferal_no,
ADD reference_type VARCHAR(50) NULL AFTER sep_no,
ADD bpjs_nik VARCHAR(30) NULL AFTER reference_type,
ADD bpjs_name VARCHAR(255) NULL AFTER bpjs_nik,
ADD bpjs_group VARCHAR(100) NULL AFTER bpjs_name,
ADD bpjs_type VARCHAR(100) NULL AFTER bpjs_group,
ADD bpjs_class VARCHAR(50) NULL AFTER bpjs_type,
ADD provider VARCHAR(255) NULL AFTER bpjs_class;
ADD admission_time TIME NULL AFTER registration_date;
ADD doctor_schedule_id INT NULL AFTER doctor_id,
ADD polyclinic_queue_id INT NULL AFTER doctor_schedule_id,
ADD queue_number VARCHAR(50) NULL AFTER polyclinic_queue_id;

ALTER TABLE `registrations`
	CHANGE COLUMN `class_name` `class_name` VARCHAR(255) NULL DEFAULT NULL COMMENT 'nama kelas' COLLATE 'utf8mb4_0900_ai_ci' AFTER `bed_id`;

CREATE TABLE `person_responsibles` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`registration_id` INT NOT NULL DEFAULT '0' COMMENT 'fk ke registration',
	`name` VARCHAR(255) NOT NULL COMMENT 'nama' COLLATE 'utf8mb4_0900_ai_ci',
	`identity_type` VARCHAR(255) NOT NULL COMMENT 'jenis identitas' COLLATE 'utf8mb4_0900_ai_ci',
	`identity_no` VARCHAR(255) NOT NULL COMMENT 'no identitas' COLLATE 'utf8mb4_0900_ai_ci',
	`relation` VARCHAR(50) NOT NULL COMMENT 'hubungan' COLLATE 'utf8mb4_0900_ai_ci',
	`age` INT NOT NULL COMMENT 'umur',
	`job` VARCHAR(100) NOT NULL COMMENT 'pekerjaan' COLLATE 'utf8mb4_0900_ai_ci',
	`address` TEXT NOT NULL COMMENT 'alamat' COLLATE 'utf8mb4_0900_ai_ci',
	`phone` VARCHAR(20) NOT NULL COMMENT 'nomor telepon' COLLATE 'utf8mb4_0900_ai_ci',
	`is_create` INT NOT NULL DEFAULT '0',
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NOT NULL DEFAULT '0',
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NOT NULL DEFAULT '0',
	`deleted` DATETIME NULL DEFAULT NULL,
	`delete_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'utf8mb4_0900_ai_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COMMENT='penanggung jawab pasien'
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=MyISAM
AUTO_INCREMENT=14
;

ALTER TABLE registrations
MODIFY room_id INT NULL,
MODIFY bed_id INT NULL;

ALTER TABLE `registrations`
  ADD COLUMN `referral_type`   VARCHAR(20)  NULL DEFAULT NULL COMMENT 'Intern/Extern/None' AFTER `treatment_type`,
  ADD COLUMN `referral_doctor` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Dokter pengirim'    AFTER `referral_type`,
  ADD COLUMN `referral_origin` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Asal rujuk'         AFTER `referral_doctor`,
  ADD COLUMN `referral_name`   VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nama perujuk'       AFTER `referral_origin`;

  ALTER TABLE `polyclinic_queues`
    ADD COLUMN `status`    VARCHAR(20)  NOT NULL DEFAULT 'waiting'
        COMMENT 'waiting | called | examining | done'
        AFTER `is_active`,
    ADD COLUMN `called_at` DATETIME     NULL DEFAULT NULL
        COMMENT 'Waktu pasien dipanggil'
        AFTER `status`,
    ADD COLUMN `done_at`   DATETIME     NULL DEFAULT NULL
        COMMENT 'Waktu selesai diperiksa'
        AFTER `called_at`;

		ALTER TABLE `beds` 
    MODIFY COLUMN `status` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0=Tersedia, 1=Terisi, 2=Dibersihkan, 3=Maintenance',
    ADD COLUMN `check_in_date` DATE NULL COMMENT 'Tanggal masuk pasien',
    ADD COLUMN `check_out_date` DATE NULL COMMENT 'Tanggal keluar pasien',
    ADD COLUMN `patient_name` VARCHAR(255) NULL COMMENT 'Nama pasien sementara';

-- Tabel riwayat pindah kamar
CREATE TABLE `bed_histories` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `bed_id` INT(11) NOT NULL,
    `room_id` INT(11) NOT NULL,
    `patient_name` VARCHAR(255) NULL,
    `registration_no` VARCHAR(100) NULL,
    `check_in_date` DATE NULL,
    `check_out_date` DATE NULL,
    `status_before` TINYINT(1) NULL,
    `status_after` TINYINT(1) NULL,
    `notes` TEXT NULL,
    `created_by` VARCHAR(100) NULL,
    `created` DATETIME DEFAULT CURRENT_TIMESTAMP,
    `modified` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `bed_id` (`bed_id`),
    KEY `room_id` (`room_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ngubah status bed agar bisa 4 value (tersedia,terisi,dibesikan,Maintenance)
ALTER TABLE beds MODIFY COLUMN status TINYINT(4) NOT NULL DEFAULT 0;

-- Jalankan query ini di HeidiSQL / phpMyAdmin / MySQL CLI
-- untuk menambah kolom notes ke tabel beds

ALTER TABLE `beds`
    ADD COLUMN `notes` TEXT NULL DEFAULT NULL COMMENT 'Catatan perubahan status'
    AFTER `patient_name`;

ALTER TABLE `beds`
    ADD COLUMN `patient_id` INT NULL DEFAULT NULL COMMENT 'FK ke tabel patients' AFTER `patient_name`,
    ADD COLUMN `notes_patient` TEXT NULL DEFAULT NULL COMMENT 'Catatan perubahan status' AFTER `patient_id`,
    MODIFY COLUMN `check_in_date` DATETIME NULL DEFAULT NULL COMMENT 'Tanggal & jam masuk (auto)',
    MODIFY COLUMN `check_out_date` DATETIME NULL DEFAULT NULL COMMENT 'Tanggal & jam keluar (auto)';
ALTER TABLE patients
ADD title VARCHAR(20) NULL AFTER `code`;

ALTER TABLE polyclinic_queues
ADD COLUMN booking_code VARCHAR(100) NULL DEFAULT NULL COMMENT 'Kode booking simulasi Mobile JKN' AFTER source,
ADD COLUMN bpjs_number VARCHAR(50) NULL DEFAULT NULL COMMENT 'No kartu BPJS simulasi Mobile JKN' AFTER booking_code,
ADD COLUMN identity_number VARCHAR(50) NULL DEFAULT NULL COMMENT 'NIK pasien simulasi Mobile JKN' AFTER bpjs_number,
ADD COLUMN visit_date DATE NULL DEFAULT NULL COMMENT 'Tanggal periksa simulasi Mobile JKN' AFTER identity_number,
ADD COLUMN checkin_status VARCHAR(50) NULL DEFAULT 'Belum Check-in' COMMENT 'Status check-in Mobile JKN' AFTER visit_date,
ADD COLUMN checkin_time DATETIME NULL DEFAULT NULL COMMENT 'Waktu check-in Mobile JKN' AFTER checkin_status;


ALTER TABLE polyclinic_queues
ADD COLUMN call_status VARCHAR(50) NULL DEFAULT 'Menunggu' COMMENT 'Status panggilan antrian' AFTER checkin_time,
ADD COLUMN called_time DATETIME NULL DEFAULT NULL COMMENT 'Waktu terakhir nomor dipanggil' AFTER call_status,
ADD COLUMN call_count INT NOT NULL DEFAULT 0 COMMENT 'Jumlah nomor dipanggil ulang' AFTER called_time;

CREATE INDEX idx_polyclinic_queues_call_status ON polyclinic_queues (call_status);
CREATE INDEX idx_polyclinic_queues_called_time ON polyclinic_queues (called_time);

CREATE TABLE `medical_records` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`registration_id` INT NOT NULL,
	`status` VARCHAR(50) NULL DEFAULT 'Draft' COLLATE 'utf8mb4_0900_ai_ci',
	`is_create` INT NOT NULL DEFAULT '0',
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NOT NULL DEFAULT '0',
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NOT NULL DEFAULT '0',
	`deleted` DATETIME NULL DEFAULT NULL,
	`delete_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'utf8mb4_0900_ai_ci',
	PRIMARY KEY (`id`) USING BTREE,
	INDEX `idx_medical_records_registration_id` (`registration_id`) USING BTREE
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
;


CREATE TABLE medical_record_prescriptions (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
);


CREATE TABLE medical_record_laboratories (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
);

CREATE TABLE medical_record_radiologies (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
);

CREATE TABLE medical_record_examinations (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',

    note TEXT NULL DEFAULT NULL,

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,

    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE medical_record_surgeries (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',
    note TEXT NULL DEFAULT NULL,

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE medical_record_integrations (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',
    note TEXT NULL DEFAULT NULL,

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE medical_record_icares (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',
    note TEXT NULL DEFAULT NULL,

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE medical_record_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    document_name VARCHAR(255) NULL,
    file_name VARCHAR(255) NULL,
    file_path TEXT NULL,
    file_type VARCHAR(100) NULL,

    note TEXT NULL DEFAULT NULL,

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE medical_record_referrals (
    id INT AUTO_INCREMENT PRIMARY KEY,

    medical_record_id INT NOT NULL,

    referral_no VARCHAR(100) NULL,
    referral_type VARCHAR(100) NULL,

    note TEXT NULL DEFAULT NULL,

    status VARCHAR(50) NULL DEFAULT 'Draft',

    is_create INT NOT NULL DEFAULT 0,
    created DATETIME NULL DEFAULT NULL,

    is_update INT NOT NULL DEFAULT 0,
    modified DATETIME NULL DEFAULT NULL,

    is_delete INT NOT NULL DEFAULT 0,
    deleted DATETIME NULL DEFAULT NULL,

    delete_log TEXT NULL DEFAULT NULL,
    is_active ENUM('Y','N') NOT NULL DEFAULT 'Y',

    INDEX idx_medical_record_id (medical_record_id)
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

ALTER TABLE `patients`
    ADD COLUMN `medical_record_no` VARCHAR(50) NULL AFTER `code`;

ALTER TABLE `rooms`
    ADD COLUMN `tarif_hari`      DECIMAL(15,2) NOT NULL DEFAULT 0.00
        COMMENT 'Tarif per hari (Rp)' AFTER `capacity`,
    ADD COLUMN `tarif_plus_hari` DECIMAL(15,2) NOT NULL DEFAULT 0.00
        COMMENT 'Tarif tambahan per hari (Rp)' AFTER `tarif_hari`;

ALTER TABLE `beds`
    -- Tanggal rencana keluar pasien (diisi saat status → Terisi)
    ADD COLUMN `planned_check_out_date` DATE NULL DEFAULT NULL
        COMMENT 'Rencana tanggal keluar pasien'
        AFTER `check_out_date`,

    -- Jenis penjamin: BPJS / Umum / Asuransi / dll
    ADD COLUMN `payer_type` VARCHAR(30) NULL DEFAULT NULL
        COMMENT 'Jenis penjamin: BPJS, Umum, Asuransi'
        AFTER `planned_check_out_date`,

    -- Batas hari tanggungan BPJS (default 3 hari, bisa diubah per pasien)
    ADD COLUMN `bpjs_limit_days` TINYINT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Batas hari tanggungan BPJS (hari)'
        AFTER `payer_type`;

ALTER TABLE `outpatient_visits`
    ADD COLUMN `queue_id` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke polyclinic_queues jika kunjungan berasal dari antrian'
        AFTER `doctor_id`;

UPDATE `outpatient_visits` ov
INNER JOIN `registrations` r ON r.`id` = ov.`registration_id`
SET ov.`queue_id` = r.`polyclinic_queue_id`
WHERE ov.`queue_id` IS NULL
  AND r.`polyclinic_queue_id` IS NOT NULL;

ALTER TABLE `outpatient_visits`
    ADD UNIQUE KEY `uq_outpatient_visits_registration_id` (`registration_id`),
    ADD KEY `idx_outpatient_visits_queue_id` (`queue_id`),
    ADD KEY `idx_outpatient_visits_patient_visit` (`patient_id`, `visit_date`);

ALTER TABLE `medical_records`
    ADD COLUMN `outpatient_visit_id` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke outpatient_visits sebagai kunjungan rawat jalan'
        AFTER `registration_id`;

UPDATE `medical_records` mr
INNER JOIN `outpatient_visits` ov ON ov.`registration_id` = mr.`registration_id`
SET mr.`outpatient_visit_id` = ov.`id`
WHERE mr.`outpatient_visit_id` IS NULL;

ALTER TABLE `medical_records`
    ADD KEY `idx_medical_records_outpatient_visit_id` (`outpatient_visit_id`);

ALTER TABLE `medical_record_prescriptions`
    ADD COLUMN IF NOT EXISTS `note` TEXT NULL AFTER `status`;

ALTER TABLE `medical_record_laboratories`
    ADD COLUMN IF NOT EXISTS `note` TEXT NULL AFTER `status`;

ALTER TABLE `medical_record_radiologies`
    ADD COLUMN IF NOT EXISTS `note` TEXT NULL AFTER `status`;

ALTER TABLE `medical_record_examinations`
    ADD COLUMN IF NOT EXISTS `payload_json` LONGTEXT NULL AFTER `note`;

ALTER TABLE `outpatient_visits`
    ADD COLUMN `queue_id` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke polyclinic_queues jika kunjungan berasal dari antrian'
        AFTER `doctor_id`;

UPDATE `outpatient_visits` ov
INNER JOIN `registrations` r ON r.`id` = ov.`registration_id`
SET ov.`queue_id` = r.`polyclinic_queue_id`
WHERE ov.`queue_id` IS NULL
  AND r.`polyclinic_queue_id` IS NOT NULL;

ALTER TABLE `outpatient_visits`
    ADD UNIQUE KEY `uq_outpatient_visits_registration_id` (`registration_id`),
    ADD KEY `idx_outpatient_visits_queue_id` (`queue_id`),
    ADD KEY `idx_outpatient_visits_patient_visit` (`patient_id`, `visit_date`);

ALTER TABLE `medical_records`
    ADD COLUMN `outpatient_visit_id` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke outpatient_visits sebagai kunjungan rawat jalan'
        AFTER `registration_id`;

UPDATE `medical_records` mr
INNER JOIN `outpatient_visits` ov ON ov.`registration_id` = mr.`registration_id`
SET mr.`outpatient_visit_id` = ov.`id`
WHERE mr.`outpatient_visit_id` IS NULL;

ALTER TABLE `medical_records`
    ADD KEY `idx_medical_records_outpatient_visit_id` (`outpatient_visit_id`);

ALTER TABLE `medical_record_integrations`
    ADD COLUMN IF NOT EXISTS `noted_at` DATETIME NULL AFTER `medical_record_id`,
    ADD COLUMN IF NOT EXISTS `user_id` INT NULL AFTER `noted_at`,
    ADD COLUMN IF NOT EXISTS `health_worker_name` VARCHAR(255) NULL AFTER `user_id`,
    ADD COLUMN IF NOT EXISTS `profession` VARCHAR(100) NULL AFTER `health_worker_name`,
    ADD COLUMN IF NOT EXISTS `doctor_id` INT NULL AFTER `profession`,
    ADD COLUMN IF NOT EXISTS `doctor_name` VARCHAR(255) NULL AFTER `doctor_id`,
    ADD COLUMN IF NOT EXISTS `soap_sbar` TEXT NULL AFTER `doctor_name`,
    ADD COLUMN IF NOT EXISTS `instruction` TEXT NULL AFTER `soap_sbar`,
    ADD COLUMN IF NOT EXISTS `payload_json` LONGTEXT NULL AFTER `note`;

ALTER TABLE `orders`
    ADD COLUMN `laboratory_note` TEXT NULL AFTER `catatan`;

ALTER TABLE `master_tindakan`
    MODIFY COLUMN `kategori`
        ENUM('Konsultasi', 'Tindakan Medis', 'Administrasi', 'Laboratorium')
        NOT NULL DEFAULT 'Tindakan Medis';

CREATE TABLE IF NOT EXISTS `order_laboratories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT NOT NULL,
    `master_tindakan_id` INT UNSIGNED NULL DEFAULT NULL,
    `code` VARCHAR(50) NULL DEFAULT NULL,
    `examination_name` VARCHAR(255) NOT NULL,
    `price` DECIMAL(14,2) NOT NULL DEFAULT 0,
    `approval_note` VARCHAR(255) NULL DEFAULT NULL,
    `created` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `modified` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_laboratories_order_id` (`order_id`),
    KEY `idx_order_laboratories_master_tindakan_id` (`master_tindakan_id`),
    CONSTRAINT `fk_order_laboratories_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_order_laboratories_master_tindakan`
        FOREIGN KEY (`master_tindakan_id`) REFERENCES `master_tindakan` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE `orders`
    ADD COLUMN `radiology_note` TEXT NULL AFTER `laboratory_note`;

ALTER TABLE `master_tindakan`
    MODIFY COLUMN `kategori`
        ENUM('Konsultasi', 'Tindakan Medis', 'Administrasi', 'Laboratorium', 'Radiologi')
        NOT NULL DEFAULT 'Tindakan Medis';

CREATE TABLE IF NOT EXISTS `order_radiologies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` INT NOT NULL,
    `master_tindakan_id` INT UNSIGNED NULL DEFAULT NULL,
    `code` VARCHAR(50) NULL DEFAULT NULL,
    `examination_name` VARCHAR(255) NOT NULL,
    `price` DECIMAL(14,2) NOT NULL DEFAULT 0,
    `approval_note` VARCHAR(255) NULL DEFAULT NULL,
    `created` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
    `modified` DATETIME NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_order_radiologies_order_id` (`order_id`),
    KEY `idx_order_radiologies_master_tindakan_id` (`master_tindakan_id`),
    CONSTRAINT `fk_order_radiologies_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT `fk_order_radiologies_master_tindakan`
        FOREIGN KEY (`master_tindakan_id`) REFERENCES `master_tindakan` (`id`)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE `master_icd10` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`kode` VARCHAR(10) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`nama` TEXT NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`is_active` TINYINT UNSIGNED NOT NULL DEFAULT '1',
	`created` DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP),
	`modified` DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP) ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (`id`) USING BTREE,
	UNIQUE INDEX `uq_kode` (`kode`) USING BTREE,
	FULLTEXT INDEX `ft_nama` (`nama`)
)
COLLATE='utf8mb4_unicode_ci'
ENGINE=InnoDB
AUTO_INCREMENT=18544
;

CREATE TABLE `master_icd9` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`kode` VARCHAR(10) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`nama` TEXT NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`is_active` TINYINT UNSIGNED NOT NULL DEFAULT '1',
	`created` DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP),
	`modified` DATETIME NOT NULL DEFAULT (CURRENT_TIMESTAMP) ON UPDATE CURRENT_TIMESTAMP,
	PRIMARY KEY (`id`) USING BTREE,
	UNIQUE INDEX `uq_kode` (`kode`) USING BTREE,
	FULLTEXT INDEX `ft_nama` (`nama`)
)
COLLATE='utf8mb4_unicode_ci'
ENGINE=InnoDB
AUTO_INCREMENT=4627
;

alter table `orders`
add column `pesan` text null after `lokasi_depo`;

ALTER TABLE medicines
ADD COLUMN gol VARCHAR(255) NULL AFTER code_ifrs,
ADD COLUMN therapy_class VARCHAR(255) NULL AFTER gol,
ADD COLUMN golongan VARCHAR(255) NULL AFTER therapy_class,
ADD COLUMN pabrik VARCHAR(255) NULL AFTER golongan,
ADD COLUMN sediaan VARCHAR(255) NULL AFTER pabrik,
ADD COLUMN supplier VARCHAR(255) NULL AFTER sediaan,
ADD COLUMN lead_time INT NULL DEFAULT 0 AFTER supplier,
ADD COLUMN depkes_link VARCHAR(100) NULL AFTER lead_time,
ADD COLUMN ppn_status ENUM('Y','N') NOT NULL DEFAULT 'Y' AFTER hna,
ADD COLUMN jenis_harga ENUM('PROSENTASE','MANUAL') NOT NULL DEFAULT 'PROSENTASE' AFTER hna_ppn;

CREATE TABLE `inpatient_entries` (
  `id` INT NOT NULL AUTO_INCREMENT,

  `registration_id` INT NULL,
  `registration_no` VARCHAR(50) NULL,

  `patient_id` INT NULL,
  `patient_name` VARCHAR(255) NULL,
  `patient_rm` VARCHAR(50) NULL,

  `doctor_id` INT NULL,
  `doctor_name` VARCHAR(255) NULL,

  `room_id` INT NULL,
  `room_name` VARCHAR(100) NULL,

  `bed_id` INT NULL,
  `bed_no` VARCHAR(50) NULL,

  `check_in_date` DATETIME NULL,
  `planned_discharge_date` DATE NULL,
  `check_out_date` DATETIME NULL,

  `notes` TEXT NULL,

  `status` VARCHAR(30) NOT NULL DEFAULT 'dirawat',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,

  `created` DATETIME NULL,
  `modified` DATETIME NULL,

  PRIMARY KEY (`id`),
  KEY `idx_inpatient_registration_id` (`registration_id`),
  KEY `idx_inpatient_patient_id` (`patient_id`),
  KEY `idx_inpatient_doctor_id` (`doctor_id`),
  KEY `idx_inpatient_room_id` (`room_id`),
  KEY `idx_inpatient_bed_id` (`bed_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `emergency_entries` (
  `id` INT NOT NULL AUTO_INCREMENT,

  `registration_id` INT NULL,
  `registration_no` VARCHAR(50) NULL,

  `patient_id` INT NULL,
  `patient_rm` VARCHAR(50) NULL,
  `patient_name` VARCHAR(255) NULL,

  `doctor_id` INT NULL,
  `doctor_name` VARCHAR(255) NULL,

  `service_date` DATE NULL,
  `service_time` TIME NULL,

  `chief_complaint` TEXT NULL,
  `triage_category` VARCHAR(50) NULL,
  `triage_notes` TEXT NULL,

  `blood_pressure` VARCHAR(50) NULL,
  `temperature` VARCHAR(50) NULL,
  `pulse` VARCHAR(50) NULL,
  `respiration` VARCHAR(50) NULL,
  `spo2` VARCHAR(50) NULL,

  `diagnosis` TEXT NULL,
  `notes` TEXT NULL,

  `status` VARCHAR(30) NOT NULL DEFAULT 'waiting',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,

  `created` DATETIME NULL,
  `modified` DATETIME NULL,

  PRIMARY KEY (`id`),
  KEY `idx_emergency_registration_id` (`registration_id`),
  KEY `idx_emergency_patient_id` (`patient_id`),
  KEY `idx_emergency_doctor_id` (`doctor_id`),
  KEY `idx_emergency_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE `outpatient_billings` (
    `id`                    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `billing_no`            VARCHAR(30)     NOT NULL COMMENT 'Nomor tagihan, contoh: BILL-20260613-00001',
    `outpatient_visit_id`   INT UNSIGNED    NOT NULL,
    `registration_id`       INT UNSIGNED    NULL,
    `patient_id`            INT UNSIGNED    NOT NULL,
    `doctor_id`             INT UNSIGNED    NULL,

    -- Info kunjungan
    `visit_date`            DATE            NOT NULL,
    `polyclinic_name`       VARCHAR(100)    NULL,
    `insurance_type`        VARCHAR(50)     NULL DEFAULT 'Umum' COMMENT 'Umum, BPJS, Asuransi, dll',
    `insurance_no`          VARCHAR(50)     NULL COMMENT 'No kartu BPJS / asuransi',

    -- Status billing
    `status`                ENUM('draft','waiting_payment','paid','cancelled','void')
                            NOT NULL DEFAULT 'draft',

    -- Rincian biaya
    `total_action`          DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Total biaya tindakan',
    `total_medicine`        DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Total biaya obat/resep',
    `total_lab`             DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Total biaya laboratorium',
    `total_radiology`       DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Total biaya radiologi',
    `total_other`           DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Biaya lain-lain',
    `subtotal`              DECIMAL(15,2)   NOT NULL DEFAULT 0,

    -- Diskon & pembayaran
    `discount_type`         ENUM('nominal','percent') NULL DEFAULT 'nominal',
    `discount_value`        DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `discount_amount`       DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Hasil kalkulasi diskon',
    `grand_total`           DECIMAL(15,2)   NOT NULL DEFAULT 0,

    -- Pembayaran
    `payment_method`        ENUM('tunai','transfer','bpjs','asuransi','piutang','lainnya')
                            NULL DEFAULT 'tunai',
    `paid_amount`           DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Jumlah yang dibayarkan',
    `change_amount`         DECIMAL(15,2)   NOT NULL DEFAULT 0 COMMENT 'Kembalian',
    `paid_at`               DATETIME        NULL,
    `cashier_id`            INT UNSIGNED    NULL COMMENT 'User kasir yang memproses',
    `cashier_name`          VARCHAR(100)    NULL,

    -- Rujukan / Rawat Inap
    `is_referred`           TINYINT(1)      NOT NULL DEFAULT 0,
    `referred_to`           VARCHAR(100)    NULL,
    `is_inpatient`          TINYINT(1)      NOT NULL DEFAULT 0,
    `inpatient_referral_no` VARCHAR(50)     NULL,

    -- Catatan
    `notes`                 TEXT            NULL,
    `void_reason`           VARCHAR(255)    NULL,
    `voided_at`             DATETIME        NULL,
    `voided_by`             INT UNSIGNED    NULL,

    -- Audit
    `is_create`             TINYINT(1)      DEFAULT 1,
    `is_update`             TINYINT(1)      DEFAULT 0,
    `is_delete`             TINYINT(1)      DEFAULT 0,
    `is_active`             CHAR(1)         DEFAULT 'Y',
    `created`               DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `modified`              DATETIME        NULL ON UPDATE CURRENT_TIMESTAMP,
    `created_by`            INT UNSIGNED    NULL,
    `modified_by`           INT UNSIGNED    NULL,

    INDEX `idx_visit`       (`outpatient_visit_id`),
    INDEX `idx_patient`     (`patient_id`),
    INDEX `idx_billing_no`  (`billing_no`),
    INDEX `idx_status`      (`status`),
    INDEX `idx_visit_date`  (`visit_date`),
    UNIQUE KEY `uq_billing_no` (`billing_no`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Tagihan rawat jalan per kunjungan';

CREATE TABLE `outpatient_billing_items` (
    `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `billing_id`        INT UNSIGNED    NOT NULL,
    `item_type`         ENUM('tindakan','obat','laboratorium','radiologi','administrasi','lainnya')
                        NOT NULL DEFAULT 'tindakan',
    `item_code`         VARCHAR(50)     NULL,
    `item_name`         VARCHAR(255)    NOT NULL,
    `quantity`          DECIMAL(10,2)   NOT NULL DEFAULT 1,
    `unit`              VARCHAR(20)     NULL DEFAULT 'kali',
    `unit_price`        DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `total_price`       DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `discount_amount`   DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `final_price`       DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `notes`             VARCHAR(255)    NULL,
    `is_covered`        TINYINT(1)      NOT NULL DEFAULT 0 COMMENT '1=ditanggung asuransi/BPJS',
    `sort_order`        INT             NOT NULL DEFAULT 0,

    `is_delete`         TINYINT(1)      DEFAULT 0,
    `created`           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX `idx_billing` (`billing_id`),
    CONSTRAINT `fk_billing_items_billing`
        FOREIGN KEY (`billing_id`) REFERENCES `outpatient_billings`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Rincian item tagihan rawat jalan';


-- ============================================================
-- 3. Riwayat pembayaran (support cicilan / multi-payment)
-- ============================================================
CREATE TABLE `outpatient_billing_payments` (
    `id`                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `billing_id`        INT UNSIGNED    NOT NULL,
    `payment_no`        VARCHAR(30)     NOT NULL COMMENT 'Nomor transaksi pembayaran',
    `payment_method`    ENUM('tunai','transfer','bpjs','asuransi','debit','kredit','qris','lainnya')
                        NOT NULL DEFAULT 'tunai',
    `bank_name`         VARCHAR(50)     NULL COMMENT 'Nama bank jika transfer/debit/kredit',
    `account_no`        VARCHAR(50)     NULL COMMENT 'No rekening / no kartu (masked)',
    `amount`            DECIMAL(15,2)   NOT NULL DEFAULT 0,
    `verified`          TINYINT(1)      NOT NULL DEFAULT 0,
    `verified_at`       DATETIME        NULL,
    `verified_by`       INT UNSIGNED    NULL,
    `notes`             VARCHAR(255)    NULL,
    `created`           DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `created_by`        INT UNSIGNED    NULL,

    INDEX `idx_billing` (`billing_id`),
    UNIQUE KEY `uq_payment_no` (`payment_no`),
    CONSTRAINT `fk_billing_payments_billing`
        FOREIGN KEY (`billing_id`) REFERENCES `outpatient_billings`(`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Riwayat pembayaran tagihan rawat jalan';


-- ============================================================
-- 4. Tambah kolom di outpatient_visits untuk link ke billing
-- ============================================================
ALTER TABLE `outpatient_visits`
    ADD COLUMN `billing_id`     INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'FK ke outpatient_billings.id'
        AFTER `status`,
    ADD COLUMN `billing_status` VARCHAR(30)  NULL DEFAULT NULL
        COMMENT 'Cache status billing: draft/waiting_payment/paid'
        AFTER `billing_id`,
    ADD INDEX `idx_billing_id` (`billing_id`);
    
    CREATE TABLE master_laboratories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    tariff DECIMAL(15,2) DEFAULT 0,
    category VARCHAR(100) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);

CREATE TABLE order_laboratories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    registration_id INT NULL,
    patient_id INT NULL,
    doctor_id INT NULL,

    lab_code VARCHAR(50) NULL,
    lab_name VARCHAR(150) NOT NULL,
    tariff DECIMAL(15,2) DEFAULT 0,
    approval_note TEXT NULL,
    notes TEXT NULL,

    status VARCHAR(30) DEFAULT 'draft',
    is_active TINYINT(1) DEFAULT 1,
    is_delete TINYINT(1) DEFAULT 0,

    created DATETIME NULL,
    modified DATETIME NULL,

    INDEX idx_order_id (order_id),
    INDEX idx_registration_id (registration_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_doctor_id (doctor_id)
);

CREATE TABLE master_radiologies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL,
    name VARCHAR(150) NOT NULL,
    tariff DECIMAL(15,2) DEFAULT 0,
    category VARCHAR(100) NULL,
    is_active TINYINT(1) DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);

CREATE TABLE order_radiologies (
    id INT AUTO_INCREMENT PRIMARY KEY,

    order_id INT NOT NULL,
    registration_id INT NULL,
    patient_id INT NULL,
    doctor_id INT NULL,

    master_radiology_id INT NULL,

    code VARCHAR(50) NULL,
    examination_name VARCHAR(150) NOT NULL,

    tariff DECIMAL(15,2) DEFAULT 0,
    qty INT DEFAULT 1,
    total DECIMAL(15,2) DEFAULT 0,

    approval_note TEXT NULL,
    notes TEXT NULL,

    status VARCHAR(30) DEFAULT 'draft',

    is_active TINYINT(1) DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);



CREATE TABLE master_penjamins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NULL,
  name VARCHAR(255) NOT NULL,
  type VARCHAR(100) NULL,
  is_active CHAR(1) DEFAULT 'Y',
  created DATETIME NULL,
  modified DATETIME NULL
);

CREATE TABLE master_treatment_packages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NULL,
  name VARCHAR(255) NOT NULL,
  price DECIMAL(15,2) DEFAULT 0,
  is_active CHAR(1) DEFAULT 'Y',
  created DATETIME NULL,
  modified DATETIME NULL
);

CREATE TABLE master_patient_referrers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NULL,
  name VARCHAR(255) NOT NULL,
  type VARCHAR(50) NULL,
  phone VARCHAR(50) NULL,
  address TEXT NULL,
  is_active CHAR(1) DEFAULT 'Y',
  created DATETIME NULL,
  modified DATETIME NULL
);

ALTER TABLE master_patient_referrers
DROP COLUMN phone,
DROP COLUMN type,
DROP COLUMN address;

ALTER TABLE master_patient_referrers
ADD COLUMN referral_origin VARCHAR(255) NULL AFTER name;

ALTER TABLE master_patient_referrers
ADD COLUMN doctor_sender VARCHAR(255) NULL AFTER referral_origin;

CREATE TABLE IF NOT EXISTS `outpatient_cppt_notes` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `outpatient_visit_id` int unsigned NOT NULL,
  `registration_id` int unsigned DEFAULT NULL,
  `patient_id` int unsigned DEFAULT NULL,
  `doctor_id` int unsigned DEFAULT NULL,
  `noted_at` datetime DEFAULT NULL,
  `health_worker_name` varchar(100) DEFAULT NULL,
  `doctor_name` varchar(100) DEFAULT NULL,
  `nurse_name` varchar(100) DEFAULT NULL,
  `assessment_text` text,
  `instruction` text,
  `created_by` varchar(50) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_outpatient_visit_id` (`outpatient_visit_id`),
  KEY `idx_registration_id` (`registration_id`),
  KEY `idx_patient_id` (`patient_id`),
  KEY `idx_doctor_id` (`doctor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE medical_resumes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

    outpatient_visit_id INT UNSIGNED NOT NULL,
    registration_id INT UNSIGNED NULL,
    patient_id INT UNSIGNED NULL,

    doctor1_id INT UNSIGNED NULL,
    doctor2_name VARCHAR(150) NULL,
    doctor3_name VARCHAR(150) NULL,
    doctor4_name VARCHAR(150) NULL,

    consultant1_name VARCHAR(150) NULL,
    consultant2_name VARCHAR(150) NULL,

    summary_history TEXT NULL,
    inpatient_indication TEXT NULL,
    physical_exam TEXT NULL,
    supporting_exam TEXT NULL,
    therapy_during_treatment TEXT NULL,
    consultation_result TEXT NULL,
    admission_diagnosis TEXT NULL,

    lab_unfinished TEXT NULL,
    diet TEXT NULL,
    education_instruction TEXT NULL,
    primary_diagnosis TEXT NULL,
    secondary_diagnosis TEXT NULL,
    medical_action TEXT NULL,

    condition_on_discharge VARCHAR(100) NULL,
    prognosis VARCHAR(100) NULL,
    follow_up_treatment VARCHAR(100) NULL,
    control_date DATE NULL,
    control_note TEXT NULL,
    control_plan TEXT NULL,
    return_reason TEXT NULL,

    print_classic TINYINT(1) NOT NULL DEFAULT 0,
    send_digital_claim TINYINT(1) NOT NULL DEFAULT 0,

    created DATETIME NULL,
    modified DATETIME NULL,

    INDEX idx_outpatient_visit_id (outpatient_visit_id),
    INDEX idx_registration_id (registration_id),
    INDEX idx_patient_id (patient_id)
);

ALTER TABLE outpatient_visits
    ADD COLUMN icd10_items TEXT NULL AFTER diagnosis_desc,
    ADD COLUMN icd9_items TEXT NULL AFTER icd10_items;

CREATE TABLE master_supports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(150) NOT NULL,
    category VARCHAR(100) NULL,
    tariff DECIMAL(12,2) NOT NULL DEFAULT 0,
    unit VARCHAR(50) NULL,
    description TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);

CREATE TABLE order_supports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    registration_id INT NULL,
    patient_id INT NULL,
    doctor_id INT NULL,
    support_code VARCHAR(30) NULL,
    support_name VARCHAR(150) NOT NULL,
    tariff DECIMAL(12,2) NOT NULL DEFAULT 0,
    qty INT NOT NULL DEFAULT 1,
    total DECIMAL(12,2) NOT NULL DEFAULT 0,
    unit VARCHAR(50) NULL,
    approval_note VARCHAR(255) NULL,
    notes TEXT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_delete TINYINT(1) NOT NULL DEFAULT 0,
    created DATETIME NULL,
    modified DATETIME NULL,
    INDEX idx_order_id (order_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_registration_id (registration_id)
);

CREATE TABLE order_surgeries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    registration_id INT NULL,
    patient_id INT NULL,
    doctor_id INT NULL,

    surgery_date DATE NULL,
    surgery_time TIME NULL,
    operator_name VARCHAR(150) NULL,
    surgery_code VARCHAR(30) NULL,
    surgery_name VARCHAR(150) NULL,
    tariff DECIMAL(12,2) NOT NULL DEFAULT 0,
    unit VARCHAR(50) NULL,
    approval_note VARCHAR(255) NULL,
    notes TEXT NULL,

    approved_queue_no VARCHAR(30) NULL,
    approved_date DATE NULL,
    approved_time TIME NULL,
    operating_room VARCHAR(100) NULL,
    approved_operator VARCHAR(150) NULL,
    approved_surgery_name VARCHAR(150) NULL,
    anesthesia_type VARCHAR(100) NULL,
    approved_by VARCHAR(100) NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_delete TINYINT(1) NOT NULL DEFAULT 0,
    created DATETIME NULL,
    modified DATETIME NULL,

    INDEX idx_order_id (order_id),
    INDEX idx_patient_id (patient_id),
    INDEX idx_registration_id (registration_id)
);

CREATE TABLE master_surgery_operators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    doctor_id INT NULL,
    name VARCHAR(150) NOT NULL,
    specialist VARCHAR(100) NULL,
    phone VARCHAR(30) NULL,
    notes TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);

CREATE TABLE master_operation_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL,
    name VARCHAR(200) NOT NULL,
    category VARCHAR(100) NULL,
    tariff DECIMAL(12,2) DEFAULT 0,
    unit VARCHAR(50) NULL,
    description TEXT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created DATETIME NULL,
    modified DATETIME NULL
);

ALTER TABLE order_surgeries
ADD operator_id INT NULL AFTER surgery_time,
ADD operation_type_id INT NULL AFTER operator_name;

ALTER TABLE master_operation_types
ADD jasa_rs DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER tariff,
ADD jasa_dr DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER jasa_rs,
ADD jasa_paramedis DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER jasa_dr;

CREATE TABLE order_mcus (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    registration_id INT NULL,
    patient_id INT NULL,
    doctor_id INT NULL,

    mcu_date DATE NULL,
    mcu_time TIME NULL,
    mcu_type VARCHAR(150) NULL,
    notes TEXT NULL,

    status VARCHAR(30) NOT NULL DEFAULT 'draft',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    is_delete TINYINT(1) NOT NULL DEFAULT 0,
    created DATETIME NULL,
    modified DATETIME NULL,

    INDEX idx_order_id (order_id),
    INDEX idx_registration_id (registration_id),
    INDEX idx_patient_id (patient_id)
);

-- BACKUP dulu
CREATE TABLE medical_records_backup AS SELECT * FROM medical_records;
CREATE TABLE medical_record_documents_backup AS SELECT * FROM medical_record_documents;
CREATE TABLE medical_record_examinations_backup AS SELECT * FROM medical_record_examinations;
CREATE TABLE medical_record_prescriptions_backup AS SELECT * FROM medical_record_prescriptions;
CREATE TABLE medical_record_laboratories_backup AS SELECT * FROM medical_record_laboratories;
CREATE TABLE medical_record_radiologies_backup AS SELECT * FROM medical_record_radiologies;
CREATE TABLE medical_record_integrations_backup AS SELECT * FROM medical_record_integrations;
CREATE TABLE medical_record_icares_backup AS SELECT * FROM medical_record_icares;


-- RENAME TABLE RIWAYAT PASIEN
RENAME TABLE medical_records TO patient_histories;

RENAME TABLE medical_record_documents TO patient_history_documents;
RENAME TABLE medical_record_examinations TO patient_history_examinations;
RENAME TABLE medical_record_prescriptions TO patient_history_prescriptions;
RENAME TABLE medical_record_laboratories TO patient_history_laboratories;
RENAME TABLE medical_record_radiologies TO patient_history_radiologies;
RENAME TABLE medical_record_integrations TO patient_history_integrations;
RENAME TABLE medical_record_icares TO patient_history_icares;


-- RENAME FIELD FOREIGN KEY DETAIL
ALTER TABLE patient_history_documents
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_examinations
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_prescriptions
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_laboratories
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_radiologies
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_integrations
CHANGE medical_record_id patient_history_id INT NOT NULL;

ALTER TABLE patient_history_icares
CHANGE medical_record_id patient_history_id INT NOT NULL;

RENAME TABLE medical_records_backup TO medical_records;

RENAME TABLE medical_record_documents_backup TO medical_record_documents;

RENAME TABLE medical_record_examinations_backup TO medical_record_examinations;

RENAME TABLE medical_record_prescriptions_backup TO medical_record_prescriptions;

RENAME TABLE medical_record_laboratories_backup TO medical_record_laboratories;

RENAME TABLE medical_record_radiologies_backup TO medical_record_radiologies;

RENAME TABLE medical_record_integrations_backup TO medical_record_integrations;

RENAME TABLE medical_record_icares_backup TO medical_record_icares;

ALTER TABLE medical_records
ADD COLUMN patient_id INT NULL AFTER registration_id,
ADD COLUMN outpatient_visit_id INT NULL AFTER patient_id,
ADD COLUMN doctor_id INT NULL AFTER outpatient_visit_id,
ADD COLUMN medical_record_no VARCHAR(50) NULL AFTER doctor_id,
ADD COLUMN service_type VARCHAR(50) NULL AFTER medical_record_no,
ADD COLUMN allergy TEXT NULL AFTER service_type;

ALTER TABLE registrations
ADD doctor_schedule_id INT NULL AFTER doctor_id,
ADD skdp_no VARCHAR(50) NULL AFTER sep_no;

ALTER TABLE registrations
ADD COLUMN room_name VARCHAR(100) NULL AFTER polyclinic_name;

ALTER TABLE medical_record_examinations
ADD COLUMN history_no VARCHAR(30) NULL AFTER patient_history_id;


ALTER TABLE medical_records
DROP COLUMN no_rm;

-- 1. Buat tabel baru untuk data klinis EMR
CREATE TABLE outpatient_visit_emr (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    outpatient_visit_id INT UNSIGNED NOT NULL,

    blood_pressure VARCHAR(20) NULL,
    pulse INT UNSIGNED NULL,
    temperature DECIMAL(4,1) UNSIGNED NULL,
    respiratory_rate INT UNSIGNED NULL,
    oxygen_saturation INT UNSIGNED NULL,
    weight DECIMAL(5,2) UNSIGNED NULL,
    height DECIMAL(5,2) UNSIGNED NULL,
    bmi DECIMAL(5,2) UNSIGNED NULL,

    chief_complaint TEXT NULL,
    illness_history TEXT NULL,
    admission_diagnosis VARCHAR(255) NULL,
    allergy VARCHAR(255) NULL,
    pain_scale INT UNSIGNED NULL,

    diagnosis_primary VARCHAR(100) NULL,
    diagnosis_secondary VARCHAR(255) NULL,
    diagnosis_desc TEXT NULL,
    icd10_items TEXT NULL,
    icd9_items TEXT NULL,

    action_notes TEXT NULL,
    doctor_notes TEXT NULL,
    prescription_notes TEXT NULL,

    follow_up_date DATE NULL,
    referral_to VARCHAR(100) NULL,
    referral_reason TEXT NULL,

    payment_method VARCHAR(30) NULL,
    total_fee DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    paid TINYINT(1) NOT NULL DEFAULT 0,

    created DATETIME NULL,
    modified DATETIME NULL,

    UNIQUE KEY uq_outpatient_visit_emr_visit (outpatient_visit_id),
    CONSTRAINT fk_emr_outpatient_visit
        FOREIGN KEY (outpatient_visit_id) REFERENCES outpatient_visits(id)
        ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Pindahkan data lama dari outpatient_visits ke outpatient_visit_emr
INSERT INTO outpatient_visit_emr (
    outpatient_visit_id, blood_pressure, pulse, temperature, respiratory_rate,
    oxygen_saturation, weight, height, bmi, chief_complaint, illness_history,
    admission_diagnosis, allergy, pain_scale, diagnosis_primary, diagnosis_secondary,
    diagnosis_desc, icd10_items, icd9_items, action_notes, doctor_notes,
    prescription_notes, follow_up_date, referral_to, referral_reason,
    payment_method, total_fee, paid, created, modified
)
SELECT
    id, blood_pressure, pulse, temperature, respiratory_rate,
    oxygen_saturation, weight, height, bmi, chief_complaint, illness_history,
    admission_diagnosis, allergy, pain_scale, diagnosis_primary, diagnosis_secondary,
    diagnosis_desc, icd10_items, icd9_items, action_notes, doctor_notes,
    prescription_notes, follow_up_date, referral_to, referral_reason,
    payment_method, total_fee, paid, created, modified
FROM outpatient_visits;

-- 3. Setelah dicek datanya sudah pindah dengan benar, baru hapus kolom lama dari outpatient_visits
-- ⚠️ JALANKAN INI SETELAH VERIFIKASI DATA AMAN (backup dulu!)
ALTER TABLE outpatient_visits
    DROP COLUMN blood_pressure,
    DROP COLUMN pulse,
    DROP COLUMN temperature,
    DROP COLUMN respiratory_rate,
    DROP COLUMN oxygen_saturation,
    DROP COLUMN weight,
    DROP COLUMN height,
    DROP COLUMN bmi,
    DROP COLUMN chief_complaint,
    DROP COLUMN illness_history,
    DROP COLUMN admission_diagnosis,
    DROP COLUMN allergy,
    DROP COLUMN pain_scale,
    DROP COLUMN diagnosis_primary,
    DROP COLUMN diagnosis_secondary,
    DROP COLUMN diagnosis_desc,
    DROP COLUMN icd10_items,
    DROP COLUMN icd9_items,
    DROP COLUMN action_notes,
    DROP COLUMN doctor_notes,
    DROP COLUMN prescription_notes,
    DROP COLUMN follow_up_date,
    DROP COLUMN referral_to,
    DROP COLUMN referral_reason,
    DROP COLUMN payment_method,
    DROP COLUMN total_fee,
    DROP COLUMN paid;

-- 1. Lepas foreign key yang menahan index unique
ALTER TABLE outpatient_visit_emr DROP FOREIGN KEY fk_emr_outpatient_visit;

-- 2. Sekarang index unique-nya boleh dihapus
ALTER TABLE outpatient_visit_emr DROP INDEX uq_outpatient_visit_emr_visit;

-- 3. Buat index biasa (non-unique) di kolom yang sama
ALTER TABLE outpatient_visit_emr ADD INDEX idx_outpatient_visit_emr_visit (outpatient_visit_id);

ALTER TABLE outpatient_visit_emr
    ADD CONSTRAINT fk_emr_outpatient_visit
    FOREIGN KEY (outpatient_visit_id) REFERENCES outpatient_visits(id)
    ON DELETE CASCADE;
    

ALTER TABLE `patient_histories`
ADD COLUMN `user_id` INT NULL DEFAULT NULL AFTER `registration_id`;

ALTER TABLE medicines ENGINE = InnoDB;
CREATE TABLE `medicine_stocks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `branch_id` INT NOT NULL DEFAULT 1,
    `medicine_id` INT NOT NULL,
    `last_so_date` DATE NULL DEFAULT NULL COMMENT 'Tgl SO terakhir',
    `hasil_so` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `adjustment` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `terima` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `keluar` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `saldo_akhir` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
    `max_stock` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `is_valid` ENUM('Y','N') NOT NULL DEFAULT 'N' COMMENT 'Status validasi stock',
    `created` DATETIME NULL DEFAULT NULL,
    `modified` DATETIME NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uniq_branch_medicine` (`branch_id`, `medicine_id`),
    KEY `fk_medicine_stocks_medicine` (`medicine_id`),
    CONSTRAINT `fk_medicine_stocks_medicine`
        FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci
COMMENT='Informasi stock per obat, relasi ke master medicines';

ALTER TABLE `master_laboratories`
    ADD COLUMN `jasa_rs` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `tariff`,
    ADD COLUMN `jasa_dr` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `jasa_rs`,
    ADD COLUMN `jasa_perawat` DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `jasa_dr`;

UPDATE `master_laboratories` SET `jasa_rs` = `tariff` WHERE `jasa_rs` = 0;

CREATE TABLE `order_pembelians` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `supplier_id` INT UNSIGNED NOT NULL,
  `po_no` VARCHAR(30) NOT NULL,
  `tgl_po` DATE NOT NULL,
  `ref_no` VARCHAR(50) DEFAULT NULL,
  `tgl_kirim` DATE DEFAULT NULL,
  `barang_dikirim_ke` TEXT DEFAULT NULL,
  `kirim_via` VARCHAR(50) DEFAULT NULL,
  `jenis` VARCHAR(50) DEFAULT NULL,
  `total` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `status` VARCHAR(20) NOT NULL DEFAULT 'draft',
  `created` DATETIME DEFAULT NULL,
  `modified` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_order_pembelians_po_no` (`po_no`),
  KEY `idx_order_pembelians_supplier_id` (`supplier_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `order_pembelian_details` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_pembelian_id` INT UNSIGNED NOT NULL,
  `barang_id` INT UNSIGNED DEFAULT NULL,   
  `kode_barang` VARCHAR(30) DEFAULT NULL,  
  `nama_barang` VARCHAR(200) DEFAULT NULL, 
  `qty_rencana` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `qty_po` DECIMAL(12,2) NOT NULL DEFAULT 0,
  `satuan` VARCHAR(20) DEFAULT NULL,
  `harga` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `discount` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `tax` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `total_harga` DECIMAL(18,2) NOT NULL DEFAULT 0,
  `created` DATETIME DEFAULT NULL,
  `modified` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_opd_order_pembelian_id` (`order_pembelian_id`),
  KEY `idx_opd_barang_id` (`barang_id`),
  CONSTRAINT `fk_opd_order_pembelian`
    FOREIGN KEY (`order_pembelian_id`) REFERENCES `order_pembelians` (`id`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE rencana_pembelians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    no_perencanaan VARCHAR(30) NOT NULL,
    tgl_perencanaan DATE NOT NULL,
    no_dokumen VARCHAR(50) DEFAULT NULL,
    status ENUM('draft','diajukan','disetujui','ditolak') NOT NULL DEFAULT 'draft',
    supplier_id INT UNSIGNED DEFAULT NULL,
    nama_supplier VARCHAR(150) DEFAULT NULL,
    diminta_oleh VARCHAR(150) DEFAULT NULL,
    total_qty_permintaan DECIMAL(14,2) NOT NULL DEFAULT 0,
    total_permintaan DECIMAL(14,2) NOT NULL DEFAULT 0,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_no_perencanaan (no_perencanaan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE rencana_pembelian_details (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    rencana_pembelian_id INT UNSIGNED NOT NULL,
    medicine_id INT UNSIGNED DEFAULT NULL,
    kode_barang VARCHAR(50) DEFAULT NULL,
    nama_barang VARCHAR(200) DEFAULT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    satuan VARCHAR(30) DEFAULT NULL,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    total_approv DECIMAL(14,2) NOT NULL DEFAULT 0,
    is_obat ENUM('Y','N') NOT NULL DEFAULT 'Y',
    keterangan VARCHAR(255) DEFAULT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_rencana_pembelian_id (rencana_pembelian_id),
    KEY idx_medicine_id (medicine_id),
    CONSTRAINT fk_rpd_rencana FOREIGN KEY (rencana_pembelian_id)
        REFERENCES rencana_pembelians (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE retur_pembelians (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    retur_no VARCHAR(30) NOT NULL,
    tgl_retur DATE NOT NULL,
    bapb_no VARCHAR(50) DEFAULT NULL,
    no_faktur VARCHAR(50) DEFAULT NULL,
    gudang_depo VARCHAR(100) DEFAULT NULL,
    supplier_id INT UNSIGNED DEFAULT NULL,
    nama_supplier VARCHAR(150) DEFAULT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_retur_no (retur_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE retur_pembelian_details (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    retur_pembelian_id INT UNSIGNED NOT NULL,
    medicine_id INT UNSIGNED DEFAULT NULL,
    kode_barang VARCHAR(50) DEFAULT NULL,
    nama_barang VARCHAR(200) DEFAULT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    unit VARCHAR(30) DEFAULT NULL,
    harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    tax DECIMAL(14,2) NOT NULL DEFAULT 0,
    ppn_rp DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount DECIMAL(14,2) NOT NULL DEFAULT 0,
    total_harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    tgl_kadaluarsa DATE DEFAULT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_retur_pembelian_id (retur_pembelian_id),
    KEY idx_medicine_id (medicine_id),
    CONSTRAINT fk_rpbd_retur FOREIGN KEY (retur_pembelian_id)
        REFERENCES retur_pembelians (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE invoices (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    bapb_no VARCHAR(30) NOT NULL,
    nama_supplier VARCHAR(150) DEFAULT NULL,
    supplier_id INT UNSIGNED DEFAULT NULL,
    tgl_terima DATE NOT NULL,
    no_faktur VARCHAR(50) DEFAULT NULL,
    sj_no VARCHAR(50) DEFAULT NULL,
    tgl_tukar_faktur DATE DEFAULT NULL,
    kurs VARCHAR(10) NOT NULL DEFAULT 'IDR',
    rate DECIMAL(14,4) NOT NULL DEFAULT 1,
    pembayaran ENUM('cash','kredit') NOT NULL DEFAULT 'cash',
    tgl_jatuh_tempo DATE DEFAULT NULL,
    diterima_lokasi_gudang VARCHAR(100) DEFAULT NULL,
    materai ENUM('3000','6000','tanpa') NOT NULL DEFAULT 'tanpa',
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
    discount_rp DECIMAL(14,2) NOT NULL DEFAULT 0,
    ongkos_kirim DECIMAL(14,2) NOT NULL DEFAULT 0,
    total DECIMAL(14,2) NOT NULL DEFAULT 0,
    grand_total DECIMAL(14,2) NOT NULL DEFAULT 0,
    catatan VARCHAR(255) DEFAULT NULL,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bapb_no (bapb_no)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE invoice_details (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    invoice_id INT UNSIGNED NOT NULL,
    medicine_id INT UNSIGNED DEFAULT NULL,
    kode_barang VARCHAR(50) DEFAULT NULL,
    nama_barang VARCHAR(200) DEFAULT NULL,
    qty DECIMAL(14,2) NOT NULL DEFAULT 0,
    satuan VARCHAR(30) DEFAULT NULL,
    harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0,
    discount_rp DECIMAL(14,2) NOT NULL DEFAULT 0,
    tax DECIMAL(14,2) NOT NULL DEFAULT 0,
    total_harga DECIMAL(14,2) NOT NULL DEFAULT 0,
    tgl_kadaluarsa DATE DEFAULT NULL,
    po_no VARCHAR(50) DEFAULT NULL,
    histori VARCHAR(100) DEFAULT NULL,
    nilai_diskon DECIMAL(14,2) NOT NULL DEFAULT 0,
    created DATETIME NOT NULL,
    modified DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_invoice_id (invoice_id),
    KEY idx_medicine_id (medicine_id),
    CONSTRAINT fk_invd_invoice FOREIGN KEY (invoice_id)
        REFERENCES invoices (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `outpatient_initial_medical_assessments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `outpatient_visit_id` int(11) NOT NULL,
  `registration_id` int(11) DEFAULT NULL,
  `patient_id` int(11) DEFAULT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `assessment_no` varchar(50) DEFAULT NULL,
  `assessment_date` date DEFAULT NULL,
  `assessment_time` time DEFAULT NULL,
  `data_dasar` longtext DEFAULT NULL,
  `subjektif` longtext DEFAULT NULL,
  `observasi` longtext DEFAULT NULL,
  `created_by_user_id` int(11) DEFAULT NULL,
  `modified_by_user_id` int(11) DEFAULT NULL,
  `created` datetime DEFAULT NULL,
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_oima_outpatient_visit_id` (`outpatient_visit_id`),
  KEY `idx_oima_registration_id` (`registration_id`),
  KEY `idx_oima_patient_id` (`patient_id`),
  KEY `idx_oima_doctor_id` (`doctor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


ALTER TABLE outpatient_letters
ADD COLUMN notes LONGTEXT NULL AFTER diagnosis,
ADD COLUMN consultation_answer LONGTEXT NULL AFTER notes;

ALTER TABLE `registrations` DROP COLUMN `insurance_category`;

ALTER TABLE doctor_schedules
ADD COLUMN quota_reset_at DATE NULL DEFAULT NULL AFTER quota_used;

CREATE TABLE doctor_schedule_quota_histories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    doctor_schedule_id INT NOT NULL,
    cycle_date DATE NOT NULL COMMENT 'Tanggal praktik pada minggu tsb (mis. Senin 20-07-2026)',
    quota INT NOT NULL DEFAULT 0,
    quota_used INT NOT NULL DEFAULT 0,
    created DATETIME NOT NULL,
    modified DATETIME NULL,
    INDEX idx_schedule_cycle (doctor_schedule_id, cycle_date)
);


ALTER TABLE outpatient_visit_emr
ADD COLUMN action_notes_secondary TEXT NULL AFTER action_notes;

ALTER TABLE `outpatient_visit_emr`
    ADD COLUMN `anatomy_front` VARCHAR(255) NULL AFTER `icd9_items`,
    ADD COLUMN `anatomy_back` VARCHAR(255) NULL AFTER `anatomy_front`;

ALTER TABLE `outpatient_letters`
    ADD COLUMN `anamnesa` TEXT NULL AFTER `examined_at`,
    ADD COLUMN `diagnosis_primary_text` TEXT NULL AFTER `anamnesa`,
    ADD COLUMN `diagnosis_secondary_text` TEXT NULL AFTER `diagnosis_primary_text`,
    ADD COLUMN `action_primary_text` TEXT NULL AFTER `diagnosis_secondary_text`,
    ADD COLUMN `action_secondary_text` TEXT NULL AFTER `action_primary_text`,
    ADD COLUMN `supporting_diagnosis` TEXT NULL AFTER `action_secondary_text`,
    ADD COLUMN `is_autopsy` TINYINT(1) NOT NULL DEFAULT 0 AFTER `supporting_diagnosis`,
    ADD COLUMN `special_actions` TEXT NULL AFTER `is_autopsy`,
    ADD COLUMN `prescription` TEXT NULL AFTER `special_actions`,
    ADD COLUMN `advice_notes` TEXT NULL AFTER `prescription`,
    ADD COLUMN `discharged_by_doctor_id` INT UNSIGNED NULL AFTER `advice_notes`,
    ADD COLUMN `completing_doctor_id` INT UNSIGNED NULL AFTER `discharged_by_doctor_id`,
    ADD COLUMN `patient_or_family_name` VARCHAR(150) NULL AFTER `completing_doctor_id`;

    ALTER TABLE patients
ADD COLUMN title VARCHAR(10) NULL AFTER full_name;

ALTER TABLE registrations
ADD COLUMN admission_time TIME NULL AFTER registration_date;

ALTER TABLE patients
ADD COLUMN allergy TEXT NULL DEFAULT NULL
COMMENT 'Riwayat alergi pasien' AFTER blood_type;

ALTER TABLE registrations ADD COLUMN patient_title VARCHAR(10) NULL AFTER patient_id;

//INI ACTIVITY BITAH//
07/08/2026
CREATE TABLE `branches` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`code` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`name` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_name` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_address` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`business_fields` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_telp` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_fax` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_npwp` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_director` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_director_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_title_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_director_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_title_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_director_3` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_title_3` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`company_director_4` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_title_4` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`warehouse_address` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`warehouse_telp` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`warehouse_fax` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`manifest_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`invoice_code` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`invoice_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`invoice_number_include` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`invoice_evidence_email` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`faktur_pajak_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`berita_acara_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`permit_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_number` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_year` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`norek` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`an` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_name_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_norek_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_an_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_name_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_norek_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_an_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_name_3` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_norek_3` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_an_3` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_name_4` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_norek_4` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_an_4` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_name_5` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_norek_5` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`bank_an_5` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`va_bank_an` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`va_bank_name` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`va_bank_branch` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`va_bank_norek` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`wa_invoice` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`city_invoice` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`email` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`emergency_call` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_perihal` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_description` TEXT NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_info` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`manifest_type` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`manifest_code` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`offer_code` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_1` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_2` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_3` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`sign_4` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`mou_code` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`transporter_id` INT NULL DEFAULT NULL,
	`header` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`footer` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`desc` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`is_create` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`deleted` DATETIME NULL DEFAULT NULL,
	`status` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`is_active` ENUM('Y','N') NULL DEFAULT 'Y' COLLATE 'utf8mb3_general_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='utf8mb3_general_ci'
ENGINE=MyISAM
;
CREATE TABLE `recipient_payers` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`branch_id` INT NOT NULL DEFAULT '0',
	`code` VARCHAR(50) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`name` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`status` INT NULL DEFAULT NULL,
	`position` INT NULL DEFAULT NULL,
	`is_active` ENUM('Y','N') NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`is_create` INT NULL DEFAULT NULL,
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NULL DEFAULT NULL,
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NULL DEFAULT NULL,
	`deleted` DATETIME NULL DEFAULT NULL,
	PRIMARY KEY (`id`) USING BTREE,
	INDEX `NewIndex1` (`name`) USING BTREE
)
COLLATE='latin1_swedish_ci'
ENGINE=MyISAM
;
composer require phpoffice/phpspreadsheet
====================================================================================================================================
06/08/2026
CREATE TABLE `bank_accounts` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`branch_id` INT NOT NULL DEFAULT '0',
	`code` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Kode rekening bank' COLLATE 'latin1_swedish_ci',
	`bank_name` VARCHAR(100) NOT NULL COMMENT 'Nama bank' COLLATE 'latin1_swedish_ci',
	`account_holder` VARCHAR(100) NOT NULL COMMENT 'Nama pemilik rekening' COLLATE 'latin1_swedish_ci',
	`account_number` VARCHAR(50) NOT NULL COMMENT 'Nomor rekening' COLLATE 'latin1_swedish_ci',
	`opening_balance` DECIMAL(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Saldo awal rekening',
	`ending_balance` DECIMAL(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Saldo akhir rekening',
	`description` TEXT NULL DEFAULT NULL COMMENT 'Keterangan tambahan' COLLATE 'latin1_swedish_ci',
	`is_create` INT NULL DEFAULT NULL,
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NULL DEFAULT NULL,
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NULL DEFAULT NULL,
	`deleted` DATETIME NULL DEFAULT NULL,
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'latin1_swedish_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='latin1_swedish_ci'
ENGINE=MyISAM
;
CREATE TABLE `bank_incomes` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`branch_id` INT NOT NULL DEFAULT '0',
	`ubs` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`acc_coa_id` INT NULL DEFAULT '0' COMMENT 'COA',
	`payment_type` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`nominal` DECIMAL(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal Nya',
	`description` TEXT NULL DEFAULT NULL COMMENT 'Keterangan tambahan' COLLATE 'latin1_swedish_ci',
	`file_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`file_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`is_create` INT NULL DEFAULT NULL,
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NULL DEFAULT NULL,
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NULL DEFAULT NULL,
	`deleted` DATETIME NULL DEFAULT NULL,
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'latin1_swedish_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='latin1_swedish_ci'
ENGINE=MyISAM
;
CREATE TABLE `bank_topups` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`branch_id` INT NOT NULL DEFAULT '0',
	`acc_coa_id` INT NULL DEFAULT '0' COMMENT 'COA',
	`acc_coa_to_id` INT NULL DEFAULT '0' COMMENT 'COA Tujuan',
	`ubs` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`payment_type` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`nominal` DECIMAL(18,2) NOT NULL DEFAULT '0.00' COMMENT 'Nominal Nya',
	`description` TEXT NULL DEFAULT NULL COMMENT 'Keterangan tambahan' COLLATE 'latin1_swedish_ci',
	`file_1` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`file_2` VARCHAR(255) NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	`is_create` INT NULL DEFAULT NULL,
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NULL DEFAULT NULL,
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NULL DEFAULT NULL,
	`deleted` DATETIME NULL DEFAULT NULL,
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'latin1_swedish_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'latin1_swedish_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='latin1_swedish_ci'
ENGINE=MyISAM
;

CREATE TABLE IF NOT EXISTS `pra_registrations` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- "NO RESERVASI" di kolom tabel / "No" di form Perjanjian
    `reservation_code` VARCHAR(30) NOT NULL,

    -- ==== Data pasien (masih manual, belum FK ke tabel patients) ====
    `patient_id` INT UNSIGNED NULL COMMENT 'nanti di-FK ke patients.id',
    `medical_record_no` VARCHAR(20) NULL COMMENT 'No. RM',
    `patient_name` VARCHAR(150) NOT NULL,
    `birth_date` DATE NULL,
    `address` VARCHAR(255) NULL,
    `phone_number` VARCHAR(20) NULL,
    `nik` VARCHAR(20) NULL,

    -- ==== Data dokter & pelayanan (masih manual, belum FK ke jadwal dokter) ====
    `doctor_id` INT UNSIGNED NULL COMMENT 'nanti di-FK ke doctors.id / doctor_schedules.id',
    `doctor_name` VARCHAR(150) NOT NULL,
    `poly_name` VARCHAR(100) NOT NULL COMMENT 'Tujuan / Pelayanan',

    -- ==== Jadwal ====
    `appointment_date` DATE NOT NULL COMMENT 'Tanggal',
    `appointment_day` VARCHAR(15) NULL COMMENT 'Hari, disimpan biar gampang ditampilkan',
    `appointment_time` TIME NOT NULL COMMENT 'Jam',
    `patient_queue_number` INT UNSIGNED NULL COMMENT 'Nomor Antri Pasien',

    -- ==== Penjaminan / rujukan ====
    `guarantor` VARCHAR(100) NULL COMMENT 'Penjamin, kosong = tunai',
    `planned_action` VARCHAR(255) NULL COMMENT 'Rencana Tindakan',
    `referral_type` ENUM('rujukan_fktp', 'rujukan_internal', 'kontrol', 'rujukan_antar_rs') NULL,
    `card_number` VARCHAR(30) NULL COMMENT 'No Kartu (BPJS dll)',
    `referral_number` VARCHAR(50) NULL COMMENT 'No Rujukan / Kontrol',

    -- ==== Channel & keterangan ====
    `channel` ENUM('telepon', 'sms', 'website', 'poli_spesialis', 'wa') NOT NULL DEFAULT 'wa' COMMENT 'Melalui',
    `notes` VARCHAR(255) NULL COMMENT 'Keterangan',

    -- ==== Status proses (filter Belum diproses / Sudah diproses / All) ====
    `registration_status` ENUM('belum_diproses', 'sudah_diproses') NOT NULL DEFAULT 'belum_diproses',
    `registered_at` DATETIME NULL COMMENT 'diisi saat tombol Daftarkan ditekan',

    -- ==== Audit ====
    `created` DATETIME NOT NULL,
    `created_by` VARCHAR(100) NULL,
    `modified` DATETIME NULL,
    `modified_by` VARCHAR(100) NULL,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pra_registrations_reservation_code` (`reservation_code`),
    KEY `idx_pra_registrations_appointment_date` (`appointment_date`),
    KEY `idx_pra_registrations_status` (`registration_status`),
    KEY `idx_pra_registrations_patient_name` (`patient_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE `pra_registrations`
    ADD COLUMN `registration_id` INT NULL DEFAULT NULL AFTER `registration_status`;

ALTER TABLE `pra_registrations`
    ADD INDEX `idx_pra_registrations_registration_id` (`registration_id`);

ALTER TABLE `patients`
    ADD COLUMN `insurance_card_no` VARCHAR(30) NULL DEFAULT NULL
    AFTER `identity_number`;

ALTER TABLE pra_registrations
MODIFY COLUMN registration_status ENUM('belum_diproses', 'diteruskan', 'sudah_diproses') 
DEFAULT 'belum_diproses';

ALTER TABLE pra_registrations
MODIFY COLUMN registration_status ENUM('belum_diproses', 'diteruskan', 'sudah_diproses', 'batal')
DEFAULT 'belum_diproses';

CREATE TABLE IF NOT EXISTS `master_tenaga_medis` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kode`       VARCHAR(30)  NOT NULL COMMENT 'Kode pegawai, contoh: PWR0000101, PWT-00025, DRT-028',
    `nama`       VARCHAR(150) NOT NULL COMMENT 'Nama lengkap tenaga kesehatan',
    `status`     VARCHAR(50)  NOT NULL COMMENT 'Jenis/profesi: PERAWAT/SUSTER, BIDAN, UMUM, PENUNJANG MEDIS, ANALYST LABORATORIUM, dst',
    `is_active`  TINYINT(1)   NOT NULL DEFAULT 1,
    `created`    DATETIME     NULL DEFAULT NULL,
    `modified`   DATETIME     NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_master_tenaga_medis_kode` (`kode`),
    KEY `idx_master_tenaga_medis_nama` (`nama`),
    KEY `idx_master_tenaga_medis_status` (`status`),
    KEY `idx_master_tenaga_medis_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Master data tenaga kesehatan untuk pengisian CPPT';

   ALTER TABLE master_tindakan
    ADD COLUMN harga_umum DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER kategori,
    ADD COLUMN harga_bpjs DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER harga_umum,
    ADD COLUMN harga_reimbes DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER harga_bpjs,
    ADD COLUMN jasa_rs DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER harga_reimbes,
    ADD COLUMN komisi_dokter DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER jasa_rs,
    ADD COLUMN jenis_layanan ENUM('tindakan','konsultasi') NOT NULL DEFAULT 'tindakan' AFTER kategori,
    ADD COLUMN share_type ENUM('rs_dr','rs','dr') NOT NULL DEFAULT 'rs_dr' AFTER komisi_dokter,
    ADD COLUMN applies_rawat_jalan TINYINT(1) NOT NULL DEFAULT 1 AFTER share_type,
    ADD COLUMN applies_rawat_inap TINYINT(1) NOT NULL DEFAULT 0 AFTER applies_rawat_jalan,
    ADD COLUMN applies_igd TINYINT(1) NOT NULL DEFAULT 0 AFTER applies_rawat_inap;

ALTER TABLE master_tindakan
    ADD COLUMN persen_dokter_umum DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER harga_umum,
    ADD COLUMN persen_dokter_bpjs DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER harga_bpjs,
    ADD COLUMN persen_dokter_reimbes DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER harga_reimbes;

ALTER TABLE master_tindakan
    DROP COLUMN jasa_rs,
    DROP COLUMN komisi_dokter,
    DROP COLUMN share_type;

ALTER TABLE `master_tindakan`
  DROP COLUMN `jenis_layanan`,
  DROP COLUMN `harga`,
  DROP COLUMN `satuan`;
  
ALTER TABLE doctors
    MODIFY nik_login VARCHAR(50) NULL,
    MODIFY nik VARCHAR(50) NULL,
    MODIFY specialist VARCHAR(255) NULL,
    MODIFY religion VARCHAR(255) NULL,
    MODIFY sip_number VARCHAR(100) NULL,
    MODIFY str_number VARCHAR(100) NULL,
    MODIFY str_issue_date DATE NULL,
    MODIFY str_expiry_date VARCHAR(50) NULL;

SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE doctor_schedules;
TRUNCATE TABLE doctors;
SET FOREIGN_KEY_CHECKS = 1;

INSERT INTO doctors (code, doctor_name, polyclinic_name, is_create, is_update, is_active, created) VALUES
('DOK-0001', 'dr. Sofuan Effendi, Sp.OG', 'Poli Kandungan', 1, 0, 'Y', NOW()),
('DOK-0002', 'Dr Danny Agus W, Sp.OG', 'Poli Kandungan', 1, 0, 'Y', NOW()),
('DOK-0003', 'dr. Dahlia Ningrum, Sp.OG', 'Poli Kandungan', 1, 0, 'Y', NOW()),
('DOK-0004', 'dr. Rizza Maulana Azmi, Sp.OG', 'Poli Kandungan', 1, 0, 'Y', NOW()),
('DOK-0005', 'dr. Bambang Eko Winarno, Sp.OG', 'Poli Kandungan', 1, 0, 'Y', NOW()),
('DOK-0006', 'dr. Agus Salim, Sp.A', 'Poli Anak', 1, 0, 'Y', NOW()),
('DOK-0007', 'dr. Roedi Irawan, Sp.A(K)', 'Poli Anak', 1, 0, 'Y', NOW()),
('DOK-0008', 'dr. Febrina Pradita, Sp.A', 'Poli Anak', 1, 0, 'Y', NOW()),
('DOK-0009', 'dr. M. Vitanata, Sp.PD FINASIM KPTI', 'Poli Penyakit Dalam', 1, 0, 'Y', NOW()),
('DOK-0010', 'dr. Prasetyaning Estu Pratiwi, Sp.PD', 'Poli Penyakit Dalam', 1, 0, 'Y', NOW()),
('DOK-0011', 'dr. Musofa Rusli, Sp.PD', 'Poli Penyakit Dalam', 1, 0, 'Y', NOW()),
('DOK-0012', 'dr. I Wayan Widharse, Sp.B', 'Poli Bedah Umum', 1, 0, 'Y', NOW()),
('DOK-0013', 'dr. Sugeng, Sp.B', 'Poli Bedah Umum', 1, 0, 'Y', NOW()),
('DOK-0014', 'dr. Chairun Nur Prasetya, Sp.B', 'Poli Bedah Umum', 1, 0, 'Y', NOW()),
('DOK-0015', 'dr. Indra Tjahjono, Sp.RM-KFR', 'Poli Rehab Medik', 1, 0, 'Y', NOW()),
('DOK-0016', 'dr. Irma Rizkika Marjianto, Sp.S', 'Poli Saraf', 1, 0, 'Y', NOW()),
('DOK-0017', 'dr. Lefi Mikaningtyas, Sp.S', 'Poli Saraf', 1, 0, 'Y', NOW()),
('DOK-0018', 'dr. Moch Wachid, Sp.THT-KL', 'Poli THT', 1, 0, 'Y', NOW()),
('DOK-0019', 'dr. Samsul Islami, Sp.BU', 'Poli Urologi', 1, 0, 'Y', NOW()),
('DOK-0020', 'dr. Garinda Alma Duta, Sp.P(K), FAPSR, FISR', 'Poli Paru', 1, 0, 'Y', NOW()),
('DOK-0021', 'dr. Sari Mandayani, Sp.P', 'Poli Paru', 1, 0, 'Y', NOW()),
('DOK-0022', 'dr. Triarto Budi Susanto, Sp.OT', 'Poli Orthopedi', 1, 0, 'Y', NOW()),
('DOK-0023', 'drg. Tantri Wismayaning, Sp.KG', 'Poli Gigi Konservasi', 1, 0, 'Y', NOW()),
('DOK-0024', 'drg. Zornya Arwidhyan, Sp.KG', 'Poli Gigi Konservasi', 1, 0, 'Y', NOW()),
('DOK-0025', 'drg. Erlisa Saraswati H., Sp.BM', 'Poli Gigi Bedah Mulut', 1, 0, 'Y', NOW()),
('DOK-0026', 'dr. Febryanti Hartono, Sp.JP', 'Poli Jantung', 1, 0, 'Y', NOW()),
('DOK-0027', 'dr. I Putu Eka Sukayasa, Sp.KJ', 'Poli Jiwa', 1, 0, 'Y', NOW()),
('DOK-0028', 'dr. Meydita Sinantryana W, Sp.KK', 'Poli Kulit Kelamin', 1, 0, 'Y', NOW()),
('DOK-0029', 'dr. Putri Halla Shavira, Sp.DV', 'Poli Kulit Kelamin', 1, 0, 'Y', NOW()),
('DOK-0030', 'dr. Adisti, SpM', 'Poli Mata', 1, 0, 'Y', NOW()),
('DOK-0031', 'dr. Vita Pradiptya, Sp.M', 'Poli Mata', 1, 0, 'Y', NOW());

INSERT INTO doctor_schedules (code, doctor_id, day, start_time, end_time, quota, quota_used, note, is_create, is_active) VALUES
-- dr. Sofuan Effendi (doctor_id 1) - Poli Kandungan
('DS-0001', 1, 'Senin',  '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0002', 1, 'Selasa', '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0003', 1, 'Rabu',   '13:00:00', '14:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0004', 1, 'Kamis',  '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0005', 1, 'Minggu', '10:00:00', '12:00:00', 10, 0, 'On call', 1, 'Y'),

-- Dr Danny Agus W (doctor_id 2)
('DS-0006', 2, 'Rabu',  '15:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0007', 2, 'Sabtu', '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Dahlia Ningrum (doctor_id 3)
('DS-0008', 3, 'Selasa', '14:00:00', '16:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0009', 3, 'Kamis',  '14:00:00', '16:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0010', 3, 'Jumat',  '13:30:00', '15:30:00', 10, 0, NULL, 1, 'Y'),

-- dr. Rizza Maulana Azmi (doctor_id 4)
('DS-0011', 4, 'Selasa', '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0012', 4, 'Jumat',  '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0013', 4, 'Sabtu',  '11:00:00', '14:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Bambang Eko Winarno (doctor_id 5)
('DS-0014', 5, 'Senin', '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0015', 5, 'Rabu',  '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Agus Salim (doctor_id 6) - Poli Anak
('DS-0016', 6, 'Senin',  '19:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0017', 6, 'Selasa', '19:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0018', 6, 'Rabu',   '19:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0019', 6, 'Kamis',  '19:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0020', 6, 'Jumat',  '19:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Roedi Irawan (doctor_id 7)
('DS-0021', 7, 'Senin',  '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0022', 7, 'Selasa', '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0023', 7, 'Rabu',   '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0024', 7, 'Kamis',  '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0025', 7, 'Jumat',  '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0026', 7, 'Sabtu',  '08:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0027', 7, 'Senin',  '18:00:00', '19:00:00', 10, 0, 'Khusus Tumbang', 1, 'Y'),
('DS-0028', 7, 'Selasa', '18:00:00', '19:00:00', 10, 0, 'Khusus Tumbang', 1, 'Y'),

-- dr. Febrina Pradita (doctor_id 8)
('DS-0029', 8, 'Senin',  '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0030', 8, 'Selasa', '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0031', 8, 'Rabu',   '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0032', 8, 'Kamis',  '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0033', 8, 'Jumat',  '10:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. M. Vitanata (doctor_id 9) - Poli Penyakit Dalam
('DS-0034', 9, 'Senin',  '15:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0035', 9, 'Kamis',  '15:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0036', 9, 'Selasa', '18:00:00', '21:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0037', 9, 'Sabtu',  '08:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Prasetyaning Estu Pratiwi (doctor_id 10)
('DS-0038', 10, 'Senin',  '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0039', 10, 'Kamis',  '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0040', 10, 'Selasa', '16:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Musofa Rusli (doctor_id 11)
('DS-0041', 11, 'Rabu',  '16:00:00', '19:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0042', 11, 'Jumat', '16:00:00', '19:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. I Wayan Widharse (doctor_id 12) - Poli Bedah Umum
('DS-0043', 12, 'Senin',  '12:00:00', '13:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0044', 12, 'Kamis',  '12:00:00', '13:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0045', 12, 'Rabu',   '11:00:00', '12:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0046', 12, 'Selasa', '11:00:00', '13:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0047', 12, 'Jumat',  '11:00:00', '13:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Sugeng (doctor_id 13)
('DS-0048', 13, 'Senin', '15:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0049', 13, 'Kamis', '15:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Chairun Nur Prasetya (doctor_id 14)
('DS-0050', 14, 'Selasa', '16:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0051', 14, 'Rabu',   '16:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0052', 14, 'Jumat',  '16:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Indra Tjahjono (doctor_id 15) - Poli Rehab Medik
('DS-0053', 15, 'Senin',  '14:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0054', 15, 'Rabu',   '14:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0055', 15, 'Jumat',  '14:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0056', 15, 'Selasa', '13:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0057', 15, 'Kamis',  '13:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0058', 15, 'Sabtu',  '08:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Irma Rizkika Marjianto (doctor_id 16) - Poli Saraf
('DS-0059', 16, 'Selasa', '15:30:00', '17:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0060', 16, 'Kamis',  '18:30:00', '20:30:00', 10, 0, NULL, 1, 'Y'),

-- dr. Lefi Mikaningtyas (doctor_id 17)
('DS-0061', 17, 'Senin', '08:30:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0062', 17, 'Jumat', '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Moch Wachid (doctor_id 18) - Poli THT
('DS-0063', 18, 'Senin',  '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0064', 18, 'Selasa', '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0065', 18, 'Rabu',   '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0066', 18, 'Kamis',  '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0067', 18, 'Jumat',  '07:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0068', 18, 'Sabtu',  '07:00:00', '09:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0069', 18, 'Selasa', '15:30:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0070', 18, 'Kamis',  '15:30:00', '17:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Samsul Islami (doctor_id 19) - Poli Urologi
('DS-0071', 19, 'Senin', '15:30:00', '16:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0072', 19, 'Rabu',  '15:30:00', '16:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0073', 19, 'Jumat', '15:30:00', '16:30:00', 10, 0, NULL, 1, 'Y'),

-- dr. Garinda Alma Duta (doctor_id 20) - Poli Paru
('DS-0074', 20, 'Selasa', '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0075', 20, 'Kamis',  '18:00:00', '20:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Sari Mandayani (doctor_id 21)
('DS-0076', 21, 'Senin', '14:30:00', '16:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0077', 21, 'Jumat', '13:30:00', '15:30:00', 10, 0, NULL, 1, 'Y'),

-- dr. Triarto Budi Susanto (doctor_id 22) - Poli Orthopedi
('DS-0078', 22, 'Senin', '15:00:00', '16:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0079', 22, 'Jumat', '15:00:00', '16:00:00', 10, 0, NULL, 1, 'Y'),

-- drg. Tantri Wismayaning (doctor_id 23) - Poli Gigi Konservasi
('DS-0080', 23, 'Senin',  '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0081', 23, 'Selasa', '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0082', 23, 'Rabu',   '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0083', 23, 'Kamis',  '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0084', 23, 'Sabtu',  '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0085', 23, 'Senin',  '16:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0086', 23, 'Jumat',  '16:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),

-- drg. Zornya Arwidhyan (doctor_id 24)
('DS-0087', 24, 'Rabu',  '13:00:00', '15:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0088', 24, 'Jumat', '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),

-- drg. Erlisa Saraswati H. (doctor_id 25) - Poli Gigi Bedah Mulut
('DS-0089', 25, 'Kamis', '15:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0090', 25, 'Sabtu', '09:00:00', '11:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. Febryanti Hartono (doctor_id 26) - Poli Jantung
('DS-0091', 26, 'Senin', '15:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0092', 26, 'Kamis', '15:00:00', '17:00:00', 10, 0, NULL, 1, 'Y'),

-- dr. I Putu Eka Sukayasa (doctor_id 27) - Poli Jiwa
('DS-0093', 27, 'Senin',  '15:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0094', 27, 'Selasa', '15:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0095', 27, 'Rabu',   '15:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0096', 27, 'Kamis',  '15:30:00', '18:00:00', 10, 0, NULL, 1, 'Y'),

('DS-0097', 28, 'Senin', '09:00:00', '10:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0098', 28, 'Jumat', '14:30:00', '16:00:00', 10, 0, NULL, 1, 'Y'),

('DS-0099', 29, 'Selasa', '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0100', 29, 'Jumat',  '08:00:00', '10:00:00', 10, 0, NULL, 1, 'Y'),

('DS-0101', 30, 'Senin', '07:00:00', '08:30:00', 10, 0, NULL, 1, 'Y'),
('DS-0102', 30, 'Rabu',  '07:00:00', '08:30:00', 10, 0, NULL, 1, 'Y'),

('DS-0103', 31, 'Senin', '15:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0104', 31, 'Rabu',  '15:00:00', '18:00:00', 10, 0, NULL, 1, 'Y'),
('DS-0105', 31, 'Jumat', '15:00:00', '18:00:00', 10, 0, NULL, 1, 'Y');

ALTER TABLE `pra_registrations`
    ADD COLUMN `polyclinic_queue_id` INT NULL DEFAULT NULL AFTER `registration_status`;

ALTER TABLE polyclinic_queues
    ADD COLUMN patient_id INT NULL AFTER patients_name,
    ADD COLUMN medical_record_no VARCHAR(50) NULL AFTER patient_id,
    ADD COLUMN doctor_id INT NULL AFTER medical_record_no,
    ADD COLUMN doctor_name VARCHAR(255) NULL AFTER doctor_id;

ALTER TABLE doctor_schedules 
ADD COLUMN estimated_minutes INT NULL DEFAULT NULL AFTER quota;

ALTER TABLE `outpatient_billings`
    ADD COLUMN `insurance_partner_name` VARCHAR(100) NULL COMMENT 'Nama Rekanan, cth. BPJS Kesehatan' AFTER `insurance_type`,
    ADD COLUMN `policy_no`              VARCHAR(50)  NULL COMMENT 'No. Polis / No. SEP' AFTER `insurance_partner_name`,
    ADD COLUMN `receipt_no`             VARCHAR(30)  NULL COMMENT 'No. Kwitansi' AFTER `billing_no`,
    ADD COLUMN `admin_fee`              DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Adm Rp' AFTER `total_other`,
    ADD COLUMN `inacbg_amount`          DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Inacbg Rp' AFTER `admin_fee`,
    ADD COLUMN `cbg_code`               VARCHAR(20)  NULL COMMENT 'Kode Briging CBG' AFTER `inacbg_amount`,
    ADD COLUMN `guarantor2_name`        VARCHAR(100) NULL COMMENT 'Nama Rekanan (2)' AFTER `cbg_code`,
    ADD COLUMN `guarantor2_amount`      DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Total dijamin Rekanan (2)' AFTER `guarantor2_name`,
    ADD COLUMN `guarantor3_name`        VARCHAR(100) NULL COMMENT 'Nama Rekanan (3)' AFTER `guarantor2_amount`,
    ADD COLUMN `guarantor3_amount`      DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Total dijamin Rekanan (3)' AFTER `guarantor3_name`,
    ADD COLUMN `uncollectible_amount`   DECIMAL(15,2) NOT NULL DEFAULT 0 COMMENT 'Selisih Tak Tertagih' AFTER `guarantor3_amount`,
    ADD COLUMN `paid_by`                VARCHAR(100) NULL COMMENT 'Dibayar Oleh (nama kasir)' AFTER `cashier_name`,
    ADD COLUMN `ready_to_transfer`      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Sudah siap ditransfer ke rawat inap' AFTER `is_inpatient`;


//28-09-2026

ALTER TABLE outpatient_billings
    ADD COLUMN transfer_card_no VARCHAR(100) NULL AFTER uncollectible_amount,
    ADD COLUMN transfer_bank_auth_no VARCHAR(100) NULL AFTER transfer_card_no,
    ADD COLUMN transfer_card_type VARCHAR(20) NULL AFTER transfer_bank_auth_no,
    ADD COLUMN transfer_admin_percent DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER transfer_card_type,
    ADD COLUMN transfer_bank_dest VARCHAR(100) NULL AFTER transfer_admin_percent;

    ALTER TABLE outpatient_billings
    ADD COLUMN reopen_reason TEXT NULL,
    ADD COLUMN reopened_at DATETIME NULL,
    ADD COLUMN reopened_by INT NULL,
    ADD COLUMN reopen_count INT NOT NULL DEFAULT 0;

    ALTER TABLE `emergency_entries`
    ADD COLUMN `nurse_id` INT NULL AFTER `doctor_name`,
    ADD COLUMN `nurse_name` VARCHAR(255) NULL AFTER `nurse_id`,

    ADD COLUMN `allergy_status` VARCHAR(10) NULL DEFAULT 'tidak' AFTER `chief_complaint`,
    ADD COLUMN `allergy_detail` VARCHAR(255) NULL AFTER `allergy_status`,

    ADD COLUMN `perilaku` VARCHAR(255) NULL AFTER `allergy_detail`,

    ADD COLUMN `gcs_e` TINYINT NULL AFTER `triage_notes`,
    ADD COLUMN `gcs_v` TINYINT NULL AFTER `gcs_e`,
    ADD COLUMN `gcs_m` TINYINT NULL AFTER `gcs_v`,

    ADD COLUMN `pupil_kanan` VARCHAR(20) NULL AFTER `gcs_m`,
    ADD COLUMN `pupil_kiri` VARCHAR(20) NULL AFTER `pupil_kanan`,
    ADD COLUMN `reflex_kanan` VARCHAR(20) NULL AFTER `pupil_kiri`,
    ADD COLUMN `reflex_kiri` VARCHAR(20) NULL AFTER `reflex_kanan`,

    ADD COLUMN `nadi_jenis` VARCHAR(20) NULL DEFAULT 'reguler' AFTER `pulse`,
    ADD COLUMN `akral` VARCHAR(50) NULL AFTER `nadi_jenis`,
    ADD COLUMN `pain_scale` TINYINT NULL DEFAULT 0 AFTER `akral`,

    ADD COLUMN `flacc_wajah` TINYINT NULL DEFAULT 0 AFTER `pain_scale`,
    ADD COLUMN `flacc_kaki` TINYINT NULL DEFAULT 0 AFTER `flacc_wajah`,
    ADD COLUMN `flacc_aktifitas` TINYINT NULL DEFAULT 0 AFTER `flacc_kaki`,
    ADD COLUMN `flacc_menangis` TINYINT NULL DEFAULT 0 AFTER `flacc_aktifitas`,
    ADD COLUMN `flacc_bersuara` TINYINT NULL DEFAULT 0 AFTER `flacc_menangis`,
    ADD COLUMN `flacc_total` TINYINT NULL DEFAULT 0 AFTER `flacc_bersuara`,

    ADD KEY `idx_nurse_id` (`nurse_id`);

    ALTER TABLE `emergency_entries`
    ADD COLUMN `triase_no` VARCHAR(50) NULL AFTER `registration_no`;

    ALTER TABLE `medical_resumes` ADD COLUMN `letter_type` VARCHAR(30) NULL AFTER `return_reason`;

    ALTER TABLE `medical_resumes` MODIFY `outpatient_visit_id` INT NULL;

    CREATE TABLE IF NOT EXISTS `emergency_actions` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` INT UNSIGNED NOT NULL,
    `action_code`     VARCHAR(50)  NULL,
    `action_name`     VARCHAR(255) NOT NULL,
    `action_category` VARCHAR(30)  NOT NULL DEFAULT 'tindakan_medis',
    `quantity`        INT          NOT NULL DEFAULT 1,
    `unit_price`      DECIMAL(15,2) NOT NULL DEFAULT 0,
    `total_price`     DECIMAL(15,2) NOT NULL DEFAULT 0,
    `notes`           TEXT         NULL,
    `created`         DATETIME     NULL,
    `modified`        DATETIME     NULL,
    PRIMARY KEY (`id`),
    KEY `idx_emergency_actions_registration` (`registration_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

// REVO 30-09-2026

CREATE TABLE `outpatient_display_devices` (
	`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`device_code` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`device_name` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`polyclinic_name` VARCHAR(150) NOT NULL COLLATE 'utf8mb4_0900_ai_ci',
	`is_active` CHAR(1) NOT NULL DEFAULT 'Y' COLLATE 'utf8mb4_0900_ai_ci',
	`created` DATETIME NULL DEFAULT NULL,
	`modified` DATETIME NULL DEFAULT NULL,
	PRIMARY KEY (`id`) USING BTREE,
	UNIQUE INDEX `uq_outpatient_display_device_code` (`device_code`) USING BTREE
)
COLLATE='utf8mb4_0900_ai_ci'
ENGINE=InnoDB
AUTO_INCREMENT=3
;

// REVO 02/10/2026

CREATE TABLE IF NOT EXISTS `emergency_actions` (
    `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` INT UNSIGNED NOT NULL,
    `action_code`     VARCHAR(50)  NULL,
    `action_name`     VARCHAR(255) NOT NULL,
    `action_category` VARCHAR(30)  NOT NULL DEFAULT 'tindakan_medis',
    `quantity`        INT          NOT NULL DEFAULT 1,
    `unit_price`      DECIMAL(15,2) NOT NULL DEFAULT 0,
    `total_price`     DECIMAL(15,2) NOT NULL DEFAULT 0,
    `notes`           TEXT         NULL,
    `created`         DATETIME     NULL,
    `modified`        DATETIME     NULL,
    PRIMARY KEY (`id`),
    KEY `idx_emergency_actions_registration` (`registration_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


26/10/13

ALTER TABLE users
	ADD COLUMN telegram_chat_id VARCHAR(255) NULL DEFAULT NULL AFTER radius_id;

ALTER TABLE users
	ADD COLUMN working_hours VARCHAR(255) NULL DEFAULT NULL AFTER zona;

26/11/11

CREATE TABLE `shift_change` (
	`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
	`requester_id` INT UNSIGNED NOT NULL,
	`requested_id` INT UNSIGNED NOT NULL,
	`requester_date` DATE NOT NULL,
	`requested_date` DATE NOT NULL,
	`requester_shift` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`requester_shift_to` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`requested_shift` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`requested_shift_to` VARCHAR(50) NOT NULL COLLATE 'utf8mb4_unicode_ci',
	`reason` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb4_unicode_ci',
	`is_create` INT NOT NULL DEFAULT '0',
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NOT NULL DEFAULT '0',
	`modified` DATETIME NULL DEFAULT NULL,
	`is_delete` INT NOT NULL DEFAULT '0',
	`deleted` DATETIME NULL DEFAULT NULL,
	`delete_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb4_unicode_ci',
	`is_active` ENUM('Y','N') NOT NULL DEFAULT 'Y' COLLATE 'utf8mb4_unicode_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb4_unicode_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='utf8mb4_unicode_ci'
ENGINE=InnoDB
;

ALTER TABLE `shift_change`
ADD COLUMN `is_create` INT NOT NULL DEFAULT 0 AFTER `reason`;

ALTER TABLE `shift_change`
ADD COLUMN `number` VARCHAR(100) NOT NULL AFTER `id`;

RENAME TABLE `shift_change` TO `shift_changes`;

ALTER TABLE `shift_changes`
ADD COLUMN `devision` VARCHAR(100) NULL DEFAULT NULL
AFTER `code`;

ALTER TABLE `shift_changes`
ADD COLUMN `devision_requested` VARCHAR(100) NULL DEFAULT NULL
AFTER `devision`;

26/12/11

ALTER TABLE `shift_changes`
	CHANGE COLUMN `code` `code` VARCHAR(100) NULL DEFAULT NULL COLLATE 'utf8mb4_unicode_ci' AFTER `id`;

ALTER TABLE `shift_changes`
ADD COLUMN `is_approve` INT NULL DEFAULT NULL,
ADD COLUMN `status_approve` VARCHAR(5) NULL DEFAULT NULL,
ADD COLUMN `approved` DATETIME NULL DEFAULT NULL,
ADD COLUMN `is_knowing` INT NULL DEFAULT NULL,
ADD COLUMN `status_knowing` VARCHAR(5) NULL DEFAULT NULL,
ADD COLUMN `knowing` DATETIME NULL DEFAULT NULL;

ALTER TABLE `shift_changes`
ADD COLUMN `desc_approve` TEXT NULL DEFAULT NULL,
ADD COLUMN `desc_knowing` TEXT NULL DEFAULT NULL;

// 2026-11-26

CREATE TABLE `shift_realizations` (
	`id` INT NOT NULL AUTO_INCREMENT,
	`shift_id` INT NOT NULL DEFAULT '0',
    `shift_line_id` INT NOT NULL DEFAULT '0',
	`user_id` INT NOT NULL DEFAULT '0',
	`shift_change_id` INT NOT NULL DEFAULT '0',
	`devision` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`date` DATE NULL DEFAULT NULL COMMENT 'Tanggal',
	`shift` VARCHAR(255) NULL DEFAULT NULL COMMENT 'shift' COLLATE 'utf8mb3_general_ci',
	`time_in` VARCHAR(11) NULL DEFAULT NULL COMMENT 'Jam Masuk' COLLATE 'utf8mb3_general_ci',
	`time_out` VARCHAR(11) NULL DEFAULT NULL COMMENT 'Jam Keluar' COLLATE 'utf8mb3_general_ci',
	`description` VARCHAR(255) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`is_create` INT NOT NULL DEFAULT '0',
	`created` DATETIME NULL DEFAULT NULL,
	`is_update` INT NOT NULL DEFAULT '0',
	`modified` DATETIME NULL DEFAULT NULL,
	`status` VARCHAR(50) NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`is_log` TEXT NULL DEFAULT NULL COLLATE 'utf8mb3_general_ci',
	`is_active` ENUM('Y','N') NULL DEFAULT 'Y' COLLATE 'utf8mb3_general_ci',
	PRIMARY KEY (`id`) USING BTREE
)
COLLATE='utf8mb3_general_ci'
ENGINE=MyISAM
;

ALTER TABLE `shift_histories`
	ADD COLUMN `shift_realization_id` INT NOT NULL DEFAULT '0' AFTER `shift_line_id`;

-- Jalankan di database db_simrs_cake4 (dan nanti di database produksi)

CREATE TABLE IF NOT EXISTS `voice_announcements` (
  `id` int NOT NULL AUTO_INCREMENT,
  `source` varchar(20) NOT NULL COMMENT 'admisi | poli',
  `source_ref_id` int DEFAULT NULL COMMENT 'polyclinic_queues.id (admisi) / outpatient_visits.id (poli)',
  `queue_code` varchar(30) NOT NULL,
  `polyclinic_name` varchar(100) DEFAULT NULL,
  `destination` varchar(100) DEFAULT NULL,
  `message` text NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `repeatable` tinyint(1) NOT NULL DEFAULT '0',
  `repeat_until` datetime DEFAULT NULL,
  `next_play_at` datetime NOT NULL,
  `play_count` int NOT NULL DEFAULT '0',
  `last_played_at` datetime DEFAULT NULL,
  `claimed_at` datetime DEFAULT NULL,
  `claimed_by` varchar(64) DEFAULT NULL,
  `stop_reason` varchar(30) DEFAULT NULL,
  `created` datetime NOT NULL,
  `modified` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_va_active` (`is_active`,`next_play_at`),
  KEY `idx_va_ref` (`source`,`source_ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `voice_call_settings` (
  `id` int NOT NULL AUTO_INCREMENT,
  `gap_seconds` int NOT NULL DEFAULT '3',
  `repeat_minutes` int NOT NULL DEFAULT '3',
  `repeat_interval_seconds` int NOT NULL DEFAULT '60',
  `repeat_admisi` tinyint(1) NOT NULL DEFAULT '0',
  `speech_rate` decimal(3,2) NOT NULL DEFAULT '0.90',
  `modified` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `voice_call_settings` (`id`, `modified`) VALUES (1, NOW())
ON DUPLICATE KEY UPDATE `id` = `id`;

-- Jalankan SEKALI di db_simrs_cake4 (dan di database produksi saat deploy)
-- Mengganti "ulang selama N menit" menjadi "ulang N kali".
ALTER TABLE `voice_call_settings` ADD COLUMN `repeat_count` int NOT NULL DEFAULT '3' AFTER `gap_seconds`;
ALTER TABLE `voice_call_settings` DROP COLUMN `repeat_minutes`;