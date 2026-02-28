<?php

namespace ImageGalleryCMS\Storage;

/**
 * Image Storage
 * 
 * Organizes and manages file system storage for media files.
 */
class ImageStorage
{
    // Base storage path
    private const BASE_PATH = 'uploads/media';
    
    // File permissions
    private const FILE_PERMISSION = 0644;
    private const DIR_PERMISSION = 0755;
    
    private string $basePath;
    
    /**
     * Constructor
     * 
     * @param string|null $basePath Optional custom base path (for testing)
     */
    public function __construct(?string $basePath = null)
    {
        if ($basePath === null) {
            // Use absolute path relative to project root
            // Go up from src/Storage/ to project root, then to uploads/media
            $projectRoot = dirname(__DIR__, 2);
            $this->basePath = $projectRoot . '/' . self::BASE_PATH;
        } else {
            $this->basePath = $basePath;
        }
    }
    
    /**
     * Store media file in organized folder structure
     * 
     * @param string $sourcePath Path to the source file
     * @param string $commonName Common name for organizing files
     * @param string $filename Unique filename to use
     * @return string The relative path where the file was stored (relative to project root)
     */
    public function storeMedia(string $sourcePath, string $commonName, string $filename): string
    {
        // Sanitize common name for folder
        $folderName = $this->sanitizeFolderName($commonName);
        
        // Build folder path (absolute)
        $folderPath = $this->basePath . '/' . $folderName;
        
        // Ensure folder exists
        $this->ensureFolderExists($folderPath);
        
        // Build full file path (absolute)
        $destinationPath = $folderPath . '/' . $filename;
        
        // Copy file to destination
        if (!copy($sourcePath, $destinationPath)) {
            throw new \RuntimeException(
                sprintf('Failed to copy file from %s to %s', $sourcePath, $destinationPath)
            );
        }
        
        // Set file permissions
        chmod($destinationPath, self::FILE_PERMISSION);
        
        // Return relative path for database storage
        return self::BASE_PATH . '/' . $folderName . '/' . $filename;
    }
    
    /**
     * Delete media file
     * 
     * @param string $mediaPath Path to the media file
     * @return bool True if deleted successfully
     */
    public function deleteMedia(string $mediaPath): bool
    {
        if (!file_exists($mediaPath)) {
            return false;
        }
        
        return unlink($mediaPath);
    }
    
    /**
     * Generate thumbnail for media file
     * 
     * @param string $mediaPath Path to the media file
     * @param int $maxWidth Maximum width for thumbnail
     * @param int $maxHeight Maximum height for thumbnail
     * @return string Path to the generated thumbnail
     */
    public function generateThumbnail(string $mediaPath, int $maxWidth, int $maxHeight): string
    {
        // Get image info
        $imageInfo = getimagesize($mediaPath);
        if ($imageInfo === false) {
            throw new \RuntimeException('Failed to read image information');
        }
        
        list($originalWidth, $originalHeight, $imageType) = $imageInfo;
        
        // Calculate thumbnail dimensions maintaining aspect ratio
        $ratio = min($maxWidth / $originalWidth, $maxHeight / $originalHeight);
        $thumbnailWidth = (int)($originalWidth * $ratio);
        $thumbnailHeight = (int)($originalHeight * $ratio);
        
        // Create source image resource
        $sourceImage = $this->createImageResource($mediaPath, $imageType);
        if ($sourceImage === false) {
            throw new \RuntimeException('Failed to create image resource');
        }
        
        // Create thumbnail image
        $thumbnailImage = imagecreatetruecolor($thumbnailWidth, $thumbnailHeight);
        
        // Preserve transparency for PNG and GIF
        if ($imageType === IMAGETYPE_PNG || $imageType === IMAGETYPE_GIF) {
            imagealphablending($thumbnailImage, false);
            imagesavealpha($thumbnailImage, true);
            $transparent = imagecolorallocatealpha($thumbnailImage, 0, 0, 0, 127);
            imagefilledrectangle($thumbnailImage, 0, 0, $thumbnailWidth, $thumbnailHeight, $transparent);
        }
        
        // Resize image
        imagecopyresampled(
            $thumbnailImage,
            $sourceImage,
            0, 0, 0, 0,
            $thumbnailWidth,
            $thumbnailHeight,
            $originalWidth,
            $originalHeight
        );
        
        // Generate thumbnail path
        $pathInfo = pathinfo($mediaPath);
        $thumbnailPath = $pathInfo['dirname'] . '/' . $pathInfo['filename'] . '_thumb.' . $pathInfo['extension'];
        
        // Save thumbnail
        $this->saveImageResource($thumbnailImage, $thumbnailPath, $imageType);
        
        // Clean up
        imagedestroy($sourceImage);
        imagedestroy($thumbnailImage);
        
        // Set file permissions
        chmod($thumbnailPath, self::FILE_PERMISSION);
        
        return $thumbnailPath;
    }

    
    /**
     * Generate unique filename using UUID and timestamp
     * 
     * @param string $extension File extension
     * @return string Unique filename
     */
    public function generateUniqueFilename(string $extension): string
    {
        // Generate UUID v4
        $uuid = $this->generateUuid();
        
        // Add timestamp for additional uniqueness
        $timestamp = time();
        
        // Combine UUID and timestamp
        return sprintf('%s_%d.%s', $uuid, $timestamp, $extension);
    }
    
    /**
     * Sanitize common name to create valid folder name
     * 
     * @param string $commonName The common name to sanitize
     * @return string Sanitized folder name
     */
    private function sanitizeFolderName(string $commonName): string
    {
        // Convert to lowercase
        $sanitized = strtolower($commonName);
        
        // Replace spaces with hyphens
        $sanitized = preg_replace('/\s+/', '-', $sanitized);
        
        // Remove special characters (keep only alphanumeric, hyphens, and underscores)
        $sanitized = preg_replace('/[^a-z0-9\-_]/', '', $sanitized);
        
        // Remove multiple consecutive hyphens
        $sanitized = preg_replace('/-+/', '-', $sanitized);
        
        // Trim hyphens from start and end
        $sanitized = trim($sanitized, '-');
        
        // If empty after sanitization, use a default
        if (empty($sanitized)) {
            $sanitized = 'unnamed';
        }
        
        return $sanitized;
    }
    
    /**
     * Ensure folder exists with proper permissions
     * 
     * @param string $folderPath Path to the folder
     * @throws \RuntimeException If folder creation fails
     */
    private function ensureFolderExists(string $folderPath): void
    {
        if (is_dir($folderPath)) {
            return;
        }
        
        // Create folder recursively
        if (!mkdir($folderPath, self::DIR_PERMISSION, true)) {
            throw new \RuntimeException(
                sprintf('Failed to create folder: %s', $folderPath)
            );
        }
        
        // Ensure permissions are set correctly
        chmod($folderPath, self::DIR_PERMISSION);
    }
    
    /**
     * Generate UUID v4
     * 
     * @return string UUID v4
     */
    private function generateUuid(): string
    {
        $data = random_bytes(16);
        
        // Set version to 0100
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
    
    /**
     * Create image resource from file
     * 
     * @param string $path Path to image file
     * @param int $imageType Image type constant
     * @return resource|false Image resource or false on failure
     */
    private function createImageResource(string $path, int $imageType)
    {
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                return imagecreatefromjpeg($path);
            case IMAGETYPE_PNG:
                return imagecreatefrompng($path);
            case IMAGETYPE_GIF:
                return imagecreatefromgif($path);
            case IMAGETYPE_WEBP:
                return imagecreatefromwebp($path);
            default:
                return false;
        }
    }
    
    /**
     * Save image resource to file
     * 
     * @param resource $image Image resource
     * @param string $path Destination path
     * @param int $imageType Image type constant
     * @return bool Success status
     */
    private function saveImageResource($image, string $path, int $imageType): bool
    {
        switch ($imageType) {
            case IMAGETYPE_JPEG:
                return imagejpeg($image, $path, 90);
            case IMAGETYPE_PNG:
                return imagepng($image, $path);
            case IMAGETYPE_GIF:
                return imagegif($image, $path);
            case IMAGETYPE_WEBP:
                return imagewebp($image, $path, 90);
            default:
                return false;
        }
    }
    
    /**
     * Get base path
     * 
     * @return string Base storage path
     */
    public function getBasePath(): string
    {
        return $this->basePath;
    }
}
