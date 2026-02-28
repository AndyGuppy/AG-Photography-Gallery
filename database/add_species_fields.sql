-- Add species information fields to the media table
ALTER TABLE media 
ADD COLUMN latin_name VARCHAR(255) DEFAULT NULL AFTER common_name,
ADD COLUMN uk_distribution TEXT DEFAULT NULL,
ADD COLUMN similar_species TEXT DEFAULT NULL,
ADD COLUMN breeding_season VARCHAR(255) DEFAULT NULL,
ADD COLUMN habitat TEXT DEFAULT NULL,
ADD COLUMN species_info_fetched BOOLEAN DEFAULT FALSE,
ADD COLUMN species_info_updated_at TIMESTAMP NULL DEFAULT NULL;

-- Add index for faster lookups
CREATE INDEX idx_species_info_fetched ON media(species_info_fetched);
