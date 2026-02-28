-- Migration: Add enhanced EXIF and species fields (safe version)
-- This script will skip columns that already exist

-- Add new EXIF fields
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='software') = 0,
    'ALTER TABLE exif_data ADD COLUMN software VARCHAR(100) AFTER camera_model',
    'SELECT "Column software already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='exposure_program') = 0,
    'ALTER TABLE exif_data ADD COLUMN exposure_program VARCHAR(50) AFTER f_number',
    'SELECT "Column exposure_program already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='focal_length_35mm') = 0,
    'ALTER TABLE exif_data ADD COLUMN focal_length_35mm VARCHAR(50) AFTER focal_length',
    'SELECT "Column focal_length_35mm already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='digital_zoom_ratio') = 0,
    'ALTER TABLE exif_data ADD COLUMN digital_zoom_ratio VARCHAR(50) AFTER focal_length_35mm',
    'SELECT "Column digital_zoom_ratio already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='exposure_mode') = 0,
    'ALTER TABLE exif_data ADD COLUMN exposure_mode VARCHAR(50) AFTER digital_zoom_ratio',
    'SELECT "Column exposure_mode already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='white_balance') = 0,
    'ALTER TABLE exif_data ADD COLUMN white_balance VARCHAR(50) AFTER exposure_mode',
    'SELECT "Column white_balance already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='exif_data' AND column_name='focus_mode') = 0,
    'ALTER TABLE exif_data ADD COLUMN focus_mode VARCHAR(50) AFTER white_balance',
    'SELECT "Column focus_mode already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

-- Add new species information fields
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='enrichment_data' AND column_name='latin_name') = 0,
    'ALTER TABLE enrichment_data ADD COLUMN latin_name VARCHAR(255) AFTER description',
    'SELECT "Column latin_name already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='enrichment_data' AND column_name='uk_distribution') = 0,
    'ALTER TABLE enrichment_data ADD COLUMN uk_distribution TEXT AFTER latin_name',
    'SELECT "Column uk_distribution already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='enrichment_data' AND column_name='similar_species') = 0,
    'ALTER TABLE enrichment_data ADD COLUMN similar_species TEXT AFTER uk_distribution',
    'SELECT "Column similar_species already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='enrichment_data' AND column_name='breeding_season') = 0,
    'ALTER TABLE enrichment_data ADD COLUMN breeding_season VARCHAR(255) AFTER similar_species',
    'SELECT "Column breeding_season already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;

SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE table_schema=DATABASE() AND table_name='enrichment_data' AND column_name='habitat') = 0,
    'ALTER TABLE enrichment_data ADD COLUMN habitat TEXT AFTER breeding_season',
    'SELECT "Column habitat already exists"'));
PREPARE stmt FROM @sql;
EXECUTE stmt;
