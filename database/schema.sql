-- Seçili, boş bir veritabanında bir kez çalıştırılır. Zaman damgaları UTC'dir.
CREATE TABLE ilac_partileri (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    ilac_adi VARCHAR(150) NOT NULL,
    parti_no VARCHAR(60) NOT NULL,
    son_kullanma_tarihi DATE NOT NULL,
    kutu_sayisi INT NOT NULL,
    raf_kodu VARCHAR(40) NULL,
    aciklama VARCHAR(1000) NULL,
    depoda TINYINT(1) NOT NULL DEFAULT 0,
    depoya_ayrilma_zamani DATETIME NULL,
    olusturulma_zamani DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncellenme_zamani DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_ilac_parti UNIQUE (ilac_adi, parti_no),
    INDEX ix_parti (parti_no),
    INDEX ix_depo_tarih (depoda, son_kullanma_tarihi, id),
    CONSTRAINT ck_ad CHECK (CHAR_LENGTH(TRIM(ilac_adi)) > 0),
    CONSTRAINT ck_parti CHECK (CHAR_LENGTH(TRIM(parti_no)) > 0),
    CONSTRAINT ck_kutu CHECK (kutu_sayisi > 0),
    CONSTRAINT ck_tarih CHECK (son_kullanma_tarihi >= '1000-01-01'
        AND MONTH(son_kullanma_tarihi) > 0 AND DAY(son_kullanma_tarihi) > 0),
    CONSTRAINT ck_depo CHECK (
        (depoda = 0 AND depoya_ayrilma_zamani IS NULL) OR
        (depoda = 1 AND depoya_ayrilma_zamani IS NOT NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci;
