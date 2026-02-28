<?php

namespace ImageGalleryCMS\Upload;

/**
 * Upload Handler
 * 
 * Processes file uploads, validates formats, and coordinates processing pipeline.
 */
class UploadHandler
{
    // File size limits in bytes
    private const MAX_IMAGE_SIZE = 50 * 1024 * 1024; // 50MB
    private const MAX_VIDEO_SIZE = 100 * 1024 * 1024; // 100MB
    
    // HD resolution requirements
    private const HD_MIN_WIDTH = 1920;
    private const HD_MIN_HEIGHT = 1080;
    
    // Supported MIME types
    private const SUPPORTED_IMAGE_TYPES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        // RAW formats
        'image/x-nikon-nef',
        'image/x-canon-cr2',
        'image/x-sony-arw',
        'image/x-adobe-dng',
        'image/x-fuji-raf',
        'image/x-olympus-orf',
    ];
    
    private const SUPPORTED_VIDEO_TYPES = [
        'video/mp4',
        'video/quicktime',
        'video/x-msvideo',
        'video/webm',
    ];
    
    // Supported file extensions
    private const SUPPORTED_IMAGE_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp',
        'nef', 'cr2', 'arw', 'dng', 'raf', 'orf'
    ];
    
    private const SUPPORTED_VIDEO_EXTENSIONS = [
        'mp4', 'mov', 'avi', 'webm'
    ];
    
    /**
     * Handle file upload
     * 
     * @param array $file The uploaded file array from $_FILES
     * @param string $commonName The common name for the media
     * @return UploadResult
     */
    public function handleUpload(array $file, string $commonName): UploadResult
    {
        // Validate common name
        if (!$this->validateCommonName($commonName)) {
            return new UploadResult(
                false,
                null,
                'Common name cannot be empty'
            );
        }
        
        // Validate file
        $validation = $this->validateFile($file);
        if (!$validation->isValid) {
            return new UploadResult(
                false,
                null,
                $validation->errorMessage
            );
        }
        
        // Generate unique media ID (UUID v4)
        $mediaId = $this->generateUuid();
        
        // Return success result with metadata
        return new UploadResult(
            true,
            $mediaId,
            null,
            [
                'detected_format' => $validation->detectedFormat,
                'file_size' => $validation->fileSizeBytes,
                'media_type' => $validation->mediaType,
            ]
        );
    }
    
    /**
     * Validate uploaded file
     * 
     * @param array $file The uploaded file array from $_FILES
     * @return ValidationResult
     */
    public function validateFile(array $file): ValidationResult
    {
        // Check if file was uploaded
        if (!isset($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return new ValidationResult(
                false,
                'No file was uploaded or file upload failed'
            );
        }
        
        // Check for upload errors
        if (isset($file['error']) && $file['error'] !== UPLOAD_ERR_OK) {
            return new ValidationResult(
                false,
                $this->getUploadErrorMessage($file['error'])
            );
        }
        
        // Get file size
        $fileSize = $file['size'] ?? filesize($file['tmp_name']);
        
        // Detect MIME type using finfo_file() for security
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        
        if ($mimeType === false) {
            return new ValidationResult(
                false,
                'Could not detect file type'
            );
        }
        
        // Get file extension first for RAW format detection
        $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // RAW formats often return generic MIME types like 'application/octet-stream'
        // So we need to validate by extension for RAW files
        $isRawFormat = in_array($extension, ['nef', 'cr2', 'arw', 'dng', 'raf', 'orf'], true);
        
        // Validate file header (not just extension)
        $isImage = in_array($mimeType, self::SUPPORTED_IMAGE_TYPES, true) || $isRawFormat;
        $isVideo = in_array($mimeType, self::SUPPORTED_VIDEO_TYPES, true);
        
        if (!$isImage && !$isVideo) {
            return new ValidationResult(
                false,
                sprintf(
                    'Unsupported file format: %s (extension: %s). Supported formats: %s',
                    $mimeType,
                    $extension,
                    implode(', ', array_merge(self::SUPPORTED_IMAGE_EXTENSIONS, self::SUPPORTED_VIDEO_EXTENSIONS))
                )
            );
        }
        
        if ($isImage) {
            // For RAW formats, we already validated by extension above
            // For other images, validate extension matches MIME type
            if (!$isRawFormat && !in_array($extension, self::SUPPORTED_IMAGE_EXTENSIONS, true)) {
                return new ValidationResult(
                    false,
                    sprintf(
                        'File extension "%s" does not match detected image type: %s',
                        $extension,
                        $mimeType
                    )
                );
            }
            
            // Validate image file size
            if ($fileSize > self::MAX_IMAGE_SIZE) {
                return new ValidationResult(
                    false,
                    sprintf(
                        'Image file size (%s) exceeds maximum allowed size of %s',
                        $this->formatBytes($fileSize),
                        $this->formatBytes(self::MAX_IMAGE_SIZE)
                    )
                );
            }
            
            return new ValidationResult(
                true,
                null,
                $mimeType,
                $fileSize,
                'image'
            );
        }
        
        if ($isVideo) {
            if (!in_array($extension, self::SUPPORTED_VIDEO_EXTENSIONS, true)) {
                return new ValidationResult(
                    false,
                    sprintf(
                        'File extension "%s" does not match detected video type: %s',
                        $extension,
                        $mimeType
                    )
                );
            }
            
            // Validate video file size
            if ($fileSize > self::MAX_VIDEO_SIZE) {
                return new ValidationResult(
                    false,
                    sprintf(
                        'Video file size (%s) exceeds maximum allowed size of %s',
                        $this->formatBytes($fileSize),
                        $this->formatBytes(self::MAX_VIDEO_SIZE)
                    )
                );
            }
            
            return new ValidationResult(
                true,
                null,
                $mimeType,
                $fileSize,
                'video'
            );
        }
        
        return new ValidationResult(
            false,
            'Unknown error during file validation'
        );
    }
    
    /**
     * Validate common name
     * 
     * @param string $commonName The common name to validate
     * @return bool
     */
    public function validateCommonName(string $commonName): bool
    {
        return !empty(trim($commonName));
    }
    
    /**
     * Generate UUID v4
     * 
     * @return string
     */
    public function generateUuid(): string
    {
        $data = random_bytes(16);
        
        // Set version to 0100
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        // Set bits 6-7 to 10
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }
    
    /**
     * Get human-readable upload error message
     * 
     * @param int $errorCode The PHP upload error code
     * @return string
     */
    private function getUploadErrorMessage(int $errorCode): string
    {
        switch ($errorCode) {
            case UPLOAD_ERR_INI_SIZE:
                return 'File exceeds the maximum upload size configured on the server';
            case UPLOAD_ERR_FORM_SIZE:
                return 'File exceeds the maximum upload size specified in the form';
            case UPLOAD_ERR_PARTIAL:
                return 'File was only partially uploaded';
            case UPLOAD_ERR_NO_FILE:
                return 'No file was uploaded';
            case UPLOAD_ERR_NO_TMP_DIR:
                return 'Missing temporary folder for file upload';
            case UPLOAD_ERR_CANT_WRITE:
                return 'Failed to write file to disk';
            case UPLOAD_ERR_EXTENSION:
                return 'File upload stopped by PHP extension';
            default:
                return 'Unknown upload error occurred';
        }
    }
    
    /**
     * Format bytes to human-readable size
     * 
     * @param int $bytes The number of bytes
     * @return string
     */
    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));
        
        return round($bytes, 2) . ' ' . $units[$pow];
    }
    
    /**
     * Check image resolution and log warning if sub-HD
     * 
     * @param string $imagePath Path to the image file
     * @return array Resolution info with warning if applicable
     */
    public function checkResolution(string $imagePath): array
    {
        $imageInfo = getimagesize($imagePath);
        
        if ($imageInfo === false) {
            return [
                'width' => null,
                'height' => null,
                'is_hd' => false,
                'warning' => 'Could not determine image dimensions'
            ];
        }
        
        $width = $imageInfo[0];
        $height = $imageInfo[1];
        $isHD = ($width >= self::HD_MIN_WIDTH && $height >= self::HD_MIN_HEIGHT);
        
        $result = [
            'width' => $width,
            'height' => $height,
            'is_hd' => $isHD,
            'warning' => null
        ];
        
        if (!$isHD) {
            $result['warning'] = sprintf(
                'Image resolution (%dx%d) is below HD requirements (%dx%d). Original resolution will be preserved.',
                $width,
                $height,
                self::HD_MIN_WIDTH,
                self::HD_MIN_HEIGHT
            );
            
            // Log warning
            if (class_exists('ImageGalleryCMS\\Logging\\ErrorLogger')) {
                \ImageGalleryCMS\Logging\ErrorLogger::log(
                    'upload',
                    $result['warning'],
                    'warning'
                );
            }
        }
        
        return $result;
    }
}
