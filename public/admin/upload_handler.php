<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

require_once __DIR__ . '/../../config/bootstrap.php';
require_once __DIR__ . '/../../src/Auth/admin_auth.php';

use ImageGalleryCMS\Upload\UploadHandler;
use ImageGalleryCMS\Storage\ImageStorage;
use ImageGalleryCMS\Exif\ExifExtractor;
use ImageGalleryCMS\Sharpness\SharpnessAnalyzer;
use ImageGalleryCMS\Sharpness\ImageEnhancer;
use ImageGalleryCMS\Converter\ImageConverter;
use ImageGalleryCMS\Enrichment\WebEnrichmentService;
use ImageGalleryCMS\Database\Connection;
use ImageGalleryCMS\Database\MetadataDatabase;
use ImageGalleryCMS\Database\MediaRecord;
use ImageGalleryCMS\Video\VideoProcessor;

// Require authentication
requireAuth();

// Log warnings for missing extensions
if (!extension_loaded('gd')) {
    error_log("WARNING: GD extension not loaded. Thumbnail generation will be skipped.");
}
if (!extension_loaded('exif')) {
    error_log("WARNING: EXIF extension not loaded. EXIF data extraction may fail.");
}

header('Content-Type: application/json');

try {
    // Validate request
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    if (!isset($_FILES['file']) || !isset($_POST['commonName'])) {
        error_log("Upload validation failed - FILES: " . print_r($_FILES, true) . " POST: " . print_r($_POST, true));
        throw new Exception('Missing required fields');
    }

    $file = $_FILES['file'];
    $commonName = trim($_POST['commonName']);
    
    error_log("Upload started - File: " . $file['name'] . ", Common name: $commonName");

    // Initialize services
    $db = Connection::getInstance();
    $uploadHandler = new UploadHandler();
    $imageStorage = new ImageStorage();
    $exifExtractor = new ExifExtractor();
    $sharpnessAnalyzer = new SharpnessAnalyzer();
    $imageEnhancer = new ImageEnhancer();
    $imageConverter = new ImageConverter();
    $videoProcessor = new VideoProcessor();
    $enrichmentService = new WebEnrichmentService($db);
    $metadataDb = new MetadataDatabase($db);

    // Validate upload
    $validation = $uploadHandler->validateFile($file);
    if (!$validation->isValid) {
        throw new Exception($validation->errorMessage);
    }

    if (!$uploadHandler->validateCommonName($commonName)) {
        throw new Exception('Invalid common name');
    }

    // Generate unique ID
    $mediaId = $uploadHandler->generateUuid();
    $tempPath = $file['tmp_name'];
    $originalFormat = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Determine media type
    $mediaType = $validation->mediaType; // 'image' or 'video'
    
    // Process based on media type
    if ($mediaType === 'video') {
        // Check if FFmpeg is available
        if (!$videoProcessor->isFFmpegAvailable()) {
            throw new Exception('FFmpeg is required for video uploads. Please install FFmpeg and add it to your system PATH. See INSTALL_FFMPEG.md for instructions.');
        }
        
        // Process video
        $videoValidation = $videoProcessor->validateVideo($tempPath);
        if (!$videoValidation->isValid) {
            throw new Exception($videoValidation->errorMessage);
        }
        
        // Extract video metadata
        $videoMetadata = $videoProcessor->extractMetadata($tempPath);
        if (!$videoMetadata) {
            throw new Exception('Could not extract video metadata');
        }
        
        // Generate video thumbnail
        $videoThumbnailPath = $videoProcessor->generateThumbnail($tempPath);
        
        // Store video file
        $filename = $mediaId . '.' . $originalFormat;
        $storedPath = $imageStorage->storeMedia($tempPath, $commonName, $filename);
        
        // Store thumbnail if generated
        $thumbnailPath = null;
        if ($videoThumbnailPath && file_exists($videoThumbnailPath)) {
            $thumbnailFilename = $mediaId . '_thumb.jpg';
            $thumbnailPath = $imageStorage->storeMedia($videoThumbnailPath, $commonName, $thumbnailFilename);
            unlink($videoThumbnailPath);
        } else {
            $thumbnailPath = $storedPath;
        }
        
        // Create media record for video
        $mediaRecord = new MediaRecord(
            $mediaId,
            $commonName,
            'video',
            $originalFormat,
            $storedPath,
            $thumbnailPath,
            $file['size'],
            null,
            null,
            false,
            false,
            new DateTime(),
            $videoMetadata->width,
            $videoMetadata->height,
            $videoMetadata->duration
        );
        
        // Begin transaction
        $metadataDb->beginTransaction();
        
        try {
            // Insert media record
            $metadataDb->insertMedia($mediaRecord);
            
            // Insert GPS data if available
            if ($videoMetadata->gps) {
                $exifData = new \ImageGalleryCMS\Exif\ExifData(
                    null, null, null, null, null, null, null, null, $videoMetadata->gps
                );
                $metadataDb->insertExifData($mediaId, $exifData);
            }
            
            // Enrich with web data
            try {
                $enrichmentData = $enrichmentService->enrichByCommonName($commonName);
                if ($enrichmentData->hasData()) {
                    $metadataDb->insertEnrichmentData($mediaId, $enrichmentData);
                }
            } catch (Exception $e) {
                error_log("Enrichment failed: " . $e->getMessage());
            }
            
            // Commit transaction
            $metadataDb->commit();
            
            // Return success response
            echo json_encode([
                'success' => true,
                'mediaId' => $mediaId,
                'mediaType' => 'video',
                'duration' => $videoMetadata->duration,
                'resolution' => $videoMetadata->width . 'x' . $videoMetadata->height
            ]);
            exit;
            
        } catch (Exception $e) {
            $metadataDb->rollback();
            throw $e;
        }
    }

    // Handle image processing (existing code)
    $processPath = $tempPath;
    $convertedPath = null;
    if (in_array($originalFormat, ['nef', 'cr2', 'arw', 'dng', 'raf', 'orf'])) {
        $converter = new ImageConverter();
        $convertedPath = sys_get_temp_dir() . '/' . $mediaId . '_converted.jpg';
        $conversionResult = $converter->convertToJpeg($tempPath, $convertedPath);
        
        if ($conversionResult->success) {
            $processPath = $convertedPath;
            error_log("RAW file converted successfully: $originalFormat -> JPEG");
        } else {
            error_log("RAW conversion failed: " . ($conversionResult->errorMessage ?? 'Unknown error'));
            // Continue with original file, but log the issue
        }
    }

    // Extract EXIF data
    $exifData = null;
    try {
        $exifData = $exifExtractor->extractFromImage($processPath);
    } catch (Exception $e) {
        error_log("EXIF extraction failed: " . $e->getMessage());
    }

    // Analyze sharpness
    $sharpnessResult = null;
    $sharpenedPath = null;
    if (extension_loaded('gd') || extension_loaded('imagick')) {
        try {
            $sharpnessResult = $sharpnessAnalyzer->analyzeSharpness($processPath);
            
            // Apply sharpening if needed
            if ($sharpnessResult->needsSharpening && extension_loaded('gd')) {
                $strength = $imageEnhancer->determineStrength($sharpnessResult->sharpnessScore);
                $enhancementResult = $imageEnhancer->sharpenImage($processPath, $strength);
                if ($enhancementResult->success) {
                    $sharpenedPath = $enhancementResult->sharpenedPath;
                }
            }
        } catch (Exception $e) {
            error_log("Sharpness analysis failed: " . $e->getMessage());
        }
    } else {
        error_log("Neither GD nor ImageMagick available, skipping sharpness analysis");
    }

    // Store files
    $filename = $mediaId . '.' . ($originalFormat === 'nef' || in_array($originalFormat, ['cr2', 'arw', 'dng', 'raf', 'orf']) ? 'jpg' : $originalFormat);
    error_log("Storing file: $filename in folder for: $commonName");
    error_log("Source path: $processPath, exists: " . (file_exists($processPath) ? 'yes' : 'no'));
    
    $storedPath = $imageStorage->storeMedia($processPath, $commonName, $filename);
    error_log("File stored at: $storedPath");
    
    // Generate thumbnail (skip if GD extension not available)
    $thumbnailPath = null;
    if (extension_loaded('gd')) {
        try {
            // Convert relative path to absolute for thumbnail generation
            $projectRoot = dirname(__DIR__, 2);
            $absoluteStoredPath = $projectRoot . '/' . $storedPath;
            $absoluteThumbnailPath = $imageStorage->generateThumbnail($absoluteStoredPath, 300, 300);
            // Convert back to relative path
            $thumbnailPath = str_replace($projectRoot . '/', '', $absoluteThumbnailPath);
            error_log("Thumbnail created at: $thumbnailPath");
        } catch (Exception $e) {
            error_log("Thumbnail generation failed: " . $e->getMessage());
            // Use original image as fallback
            $thumbnailPath = $storedPath;
        }
    } else {
        error_log("GD extension not loaded, skipping thumbnail generation");
        // Use original image as fallback
        $thumbnailPath = $storedPath;
    }

    // Store sharpened version if created
    $storedSharpenedPath = null;
    if ($sharpenedPath && file_exists($sharpenedPath)) {
        $sharpenedFilename = $mediaId . '_sharpened.jpg';
        $storedSharpenedPath = $imageStorage->storeMedia($sharpenedPath, $commonName, $sharpenedFilename);
    }

    // Get image dimensions
    $projectRoot = dirname(__DIR__, 2);
    $absoluteStoredPath = $projectRoot . '/' . $storedPath;
    
    // Try to get dimensions from the processed/converted image
    $dimensionPath = $absoluteStoredPath;
    if (isset($convertedPath) && file_exists($convertedPath)) {
        $dimensionPath = $convertedPath;
    } elseif ($processPath !== $tempPath && file_exists($processPath)) {
        $dimensionPath = $processPath;
    }
    
    $imageInfo = @getimagesize($dimensionPath);
    $width = $imageInfo[0] ?? null;
    $height = $imageInfo[1] ?? null;

    // Create media record
    $mediaRecord = new MediaRecord(
        $mediaId,
        $commonName,
        'image',
        $originalFormat,
        $storedPath,
        $thumbnailPath,
        $file['size'],
        $storedSharpenedPath,
        null,
        false,
        false,
        new DateTime(),
        $width,
        $height,
        null
    );

    // Begin transaction
    $metadataDb->beginTransaction();

    try {
        // Insert media record
        $metadataDb->insertMedia($mediaRecord);

        // Insert EXIF data if available
        if ($exifData) {
            $metadataDb->insertExifData($mediaId, $exifData);
        }

        // Insert sharpness analysis if available
        if ($sharpnessResult) {
            $metadataDb->insertSharpnessAnalysis(
                $mediaId, 
                $sharpnessResult, 
                $sharpenedPath !== null,
                $sharpenedPath ? $imageEnhancer->determineStrength($sharpnessResult->sharpnessScore) : null
            );
        }

        // Enrich with web data (non-blocking)
        try {
            $enrichmentData = $enrichmentService->enrichByCommonName($commonName);
            if ($enrichmentData->hasData()) {
                $metadataDb->insertEnrichmentData($mediaId, $enrichmentData);
            }
        } catch (Exception $e) {
            error_log("Enrichment failed: " . $e->getMessage());
        }

        // Commit transaction
        $metadataDb->commit();

        // Clean up temp files
        if (isset($convertedPath) && file_exists($convertedPath)) {
            unlink($convertedPath);
        }
        if ($sharpenedPath && file_exists($sharpenedPath) && $sharpenedPath !== $storedSharpenedPath) {
            unlink($sharpenedPath);
        }

        // Return success response
        echo json_encode([
            'success' => true,
            'mediaId' => $mediaId,
            'sharpness' => $sharpnessResult ? [
                'score' => $sharpnessResult->sharpnessScore,
                'quality' => $sharpnessResult->quality,
                'sharpened' => $sharpenedPath !== null
            ] : null
        ]);

    } catch (Exception $e) {
        $metadataDb->rollback();
        throw $e;
    }

} catch (Exception $e) {
    http_response_code(400);
    error_log("Upload error for file " . ($file['name'] ?? 'unknown') . ": " . $e->getMessage());
    error_log("Stack trace: " . $e->getTraceAsString());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
    error_log("Upload error: " . $e->getMessage());
}
