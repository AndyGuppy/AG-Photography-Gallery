-- Migration: Add enhanced EXIF and species fields
-- Run this on existing databases to add new columns

-- Add new EXIF fields (check if they exist first)
ALTER TABLE exif_data 
ADD COLUMN software VARCHAR(100) AFTER camera_model;

ALTER TABLE exif_data 
ADD COLUMN exposure_program VARCHAR(50) AFTER f_number;

ALTER TABLE exif_data 
ADD COLUMN focal_length_35mm VARCHAR(50) AFTER focal_length;

ALTER TABLE exif_data 
ADD COLUMN digital_zoom_ratio VARCHAR(50) AFTER focal_length_35mm;

ALTER TABLE exif_data 
ADD COLUMN exposure_mode VARCHAR(50) AFTER digital_zoom_ratio;

ALTER TABLE exif_data 
ADD COLUMN white_balance VARCHAR(50) AFTER exposure_mode;

ALTER TABLE exif_data 
ADD COLUMN focus_mode VARCHAR(50) AFTER white_balance;

-- Add new species information fields
ALTER TABLE enrichment_data
ADD COLUMN latin_name VARCHAR(255) AFTER description;

ALTER TABLE enrichment_data
ADD COLUMN uk_distribution TEXT AFTER latin_name;

ALTER TABLE enrichment_data
ADD COLUMN similar_species TEXT AFTER uk_distribution;

ALTER TABLE enrichment_data
ADD COLUMN breeding_season VARCHAR(255) AFTER similar_species;

ALTER TABLE enrichment_data
ADD COLUMN habitat TEXT AFTER breeding_season;
