<?php

namespace ImageGalleryCMS\Video;

use ImageGalleryCMS\Exif\GpsCoordinates;

/**
 * Video Processor
 * 
 * Validates, processes, and extracts metadata from video uploads using FFmpeg.
 */
class VideoProcessor
{
    private const MAX_DURATION = 60; // seconds
    
    /**
     * Validate video file
     * 
     * @param string $videoPath Path to the video file
     * @return ValidationResult
     */
    public function validateVideo(string $videoPath): ValidationResult
    {
        if (!file_exists($videoPath)) {
            return new ValidationResult(false, 'Video file not found');
        }
        
        // Check if FFmpeg is available
        if (!$this->isFFmpegAvailable()) {
            return new ValidationResult(false, 'FFmpeg is not available on this system');
        }
        
        // Extract metadata to validate
        $metadata = $this->extractMetadata($videoPath);
        
        if ($metadata === null) {
            return new ValidationResult(false, 'Could not extract video metadata');
        }
        
        // Validate duration
        if ($metadata->duration > self::MAX_DURATION) {
            return new ValidationResult(
                false,
                sprintf(
                    'Video duration (%.1f seconds) exceeds maximum allowed duration of %d seconds',
                    $metadata->duration,
                    self::MAX_DURATION
                )
            );
        }
        
        return new ValidationResult(true, null);
    }
    
    /**
     * Extract metadata from video
     * 
     * @param string $videoPath Path to the video file
     * @return VideoMetadata|null
     */
    public function extractMetadata(string $videoPath): ?VideoMetadata
    {
        $ffmpegPath = $this->getFFmpegPath();
        if ($ffmpegPath === null) {
            error_log("VideoProcessor: FFmpeg not found");
            return null;
        }
        
        // Use ffprobe to extract metadata
        // Replace ffmpeg with ffprobe in the path
        if (strpos($ffmpegPath, 'ffmpeg.exe') !== false) {
            $ffprobePath = str_replace('ffmpeg.exe', 'ffprobe.exe', $ffmpegPath);
        } elseif (strpos($ffmpegPath, 'ffmpeg') !== false) {
            $ffprobePath = str_replace('ffmpeg', 'ffprobe', $ffmpegPath);
        } else {
            $ffprobePath = 'ffprobe'; // Fallback
        }
        
        $command = sprintf(
            '%s -v quiet -print_format json -show_format -show_streams %s 2>&1',
            escapeshellarg($ffprobePath),
            escapeshellarg($videoPath)
        );
        
        error_log("VideoProcessor: Running command: $command");
        error_log("VideoProcessor: ffprobe path: $ffprobePath");
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0) {
            error_log("VideoProcessor: ffprobe failed with return code $returnCode");
            error_log("VideoProcessor: Output: " . implode("\n", $output));
            return null;
        }
        
        $json = implode('', $output);
        error_log("VideoProcessor: ffprobe output length: " . strlen($json));
        $data = json_decode($json, true);
        
        if (!$data || !isset($data['format']) || !isset($data['streams'])) {
            error_log("VideoProcessor: Invalid JSON or missing format/streams");
            return null;
        }
        
        $format = $data['format'];
        $videoStream = null;
        
        // Find video stream
        foreach ($data['streams'] as $stream) {
            if ($stream['codec_type'] === 'video') {
                $videoStream = $stream;
                break;
            }
        }
        
        if ($videoStream === null) {
            return null;
        }
        
        // Extract GPS coordinates from metadata if available
        $gps = $this->extractGpsFromMetadata($format);
        
        return new VideoMetadata(
            (float)($format['duration'] ?? 0),
            (int)($videoStream['width'] ?? 0),
            (int)($videoStream['height'] ?? 0),
            $videoStream['codec_name'] ?? 'unknown',
            $this->calculateFrameRate($videoStream),
            (int)($format['bit_rate'] ?? 0),
            $gps
        );
    }
    
    /**
     * Generate thumbnail from video
     * 
     * @param string $videoPath Path to the video file
     * @param float $timestamp Timestamp in seconds (default: 25% of duration)
     * @return string|null Path to generated thumbnail or null on failure
     */
    public function generateThumbnail(string $videoPath, float $timestamp = null): ?string
    {
        $ffmpegPath = $this->getFFmpegPath();
        if ($ffmpegPath === null) {
            return null;
        }
        
        // If no timestamp provided, use 25% of video duration
        if ($timestamp === null) {
            $metadata = $this->extractMetadata($videoPath);
            if ($metadata === null) {
                return null;
            }
            $timestamp = $metadata->duration * 0.25;
        }
        
        // Generate thumbnail path
        $thumbnailPath = preg_replace('/\.[^.]+$/', '_thumb.jpg', $videoPath);
        
        // Use ffmpeg to extract frame
        $command = sprintf(
            '%s -i %s -ss %.2f -vframes 1 -q:v 2 %s 2>&1',
            escapeshellarg($ffmpegPath),
            escapeshellarg($videoPath),
            $timestamp,
            escapeshellarg($thumbnailPath)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0 || !file_exists($thumbnailPath)) {
            return null;
        }
        
        return $thumbnailPath;
    }
    
    /**
     * Optimize video for web playback
     * 
     * @param string $videoPath Path to the source video
     * @param string $outputPath Path for the optimized video
     * @return OptimizationResult
     */
    public function optimizeForWeb(string $videoPath, string $outputPath): OptimizationResult
    {
        $ffmpegPath = $this->getFFmpegPath();
        if ($ffmpegPath === null) {
            return new OptimizationResult(false, null, 'FFmpeg is not available');
        }
        
        // Optimize using H.264 codec, AAC audio, MP4 container
        // Target bitrate: 2Mbps for HD videos
        $command = sprintf(
            '%s -i %s -c:v libx264 -preset medium -crf 23 -c:a aac -b:a 128k -movflags +faststart %s 2>&1',
            escapeshellarg($ffmpegPath),
            escapeshellarg($videoPath),
            escapeshellarg($outputPath)
        );
        
        exec($command, $output, $returnCode);
        
        if ($returnCode !== 0 || !file_exists($outputPath)) {
            return new OptimizationResult(
                false,
                null,
                'Video optimization failed: ' . implode("\n", $output)
            );
        }
        
        return new OptimizationResult(true, $outputPath, null);
    }
    
    /**
     * Get FFmpeg executable path
     * 
     * @return string|null
     */
    private function getFFmpegPath(): ?string
    {
        // Try common locations
        $paths = [
            'ffmpeg', // In PATH
            'C:\\ffmpeg\\bin\\ffmpeg.exe',
            'C:\\Program Files\\ffmpeg\\bin\\ffmpeg.exe',
        ];
        
        // Check WinGet installation location
        $wingetPath = getenv('LOCALAPPDATA') . '\\Microsoft\\WinGet\\Packages';
        if (is_dir($wingetPath)) {
            $ffmpegDirs = glob($wingetPath . '\\Gyan.FFmpeg*');
            if (!empty($ffmpegDirs)) {
                foreach ($ffmpegDirs as $dir) {
                    $binPath = $dir . '\\ffmpeg-*-full_build\\bin\\ffmpeg.exe';
                    $matches = glob($binPath);
                    if (!empty($matches)) {
                        $paths[] = $matches[0];
                    }
                }
            }
        }
        
        // Test each path
        foreach ($paths as $path) {
            exec(escapeshellarg($path) . ' -version 2>&1', $output, $returnCode);
            if ($returnCode === 0) {
                return $path;
            }
        }
        
        return null;
    }
    
    /**
     * Check if FFmpeg is available
     * 
     * @return bool
     */
    public function isFFmpegAvailable(): bool
    {
        return $this->getFFmpegPath() !== null;
    }
    
    /**
     * Calculate frame rate from stream data
     * 
     * @param array $stream Video stream data
     * @return float
     */
    private function calculateFrameRate(array $stream): float
    {
        if (isset($stream['r_frame_rate'])) {
            $parts = explode('/', $stream['r_frame_rate']);
            if (count($parts) === 2 && $parts[1] > 0) {
                return (float)$parts[0] / (float)$parts[1];
            }
        }
        
        if (isset($stream['avg_frame_rate'])) {
            $parts = explode('/', $stream['avg_frame_rate']);
            if (count($parts) === 2 && $parts[1] > 0) {
                return (float)$parts[0] / (float)$parts[1];
            }
        }
        
        return 0.0;
    }
    
    /**
     * Extract GPS coordinates from video metadata
     * 
     * @param array $format Format metadata
     * @return GpsCoordinates|null
     */
    private function extractGpsFromMetadata(array $format): ?GpsCoordinates
    {
        if (!isset($format['tags'])) {
            return null;
        }
        
        $tags = $format['tags'];
        
        // Check for location tags (common in mobile videos)
        $lat = null;
        $lon = null;
        
        // Try different tag formats
        if (isset($tags['location'])) {
            // Parse location string (e.g., "+37.7749-122.4194/")
            if (preg_match('/([+-]?\d+\.?\d*)([+-]?\d+\.?\d*)/', $tags['location'], $matches)) {
                $lat = (float)$matches[1];
                $lon = (float)$matches[2];
            }
        } elseif (isset($tags['com.apple.quicktime.location.ISO6709'])) {
            // Parse ISO 6709 format
            if (preg_match('/([+-]\d+\.?\d*)([+-]\d+\.?\d*)/', $tags['com.apple.quicktime.location.ISO6709'], $matches)) {
                $lat = (float)$matches[1];
                $lon = (float)$matches[2];
            }
        }
        
        if ($lat !== null && $lon !== null) {
            return new GpsCoordinates($lat, $lon);
        }
        
        return null;
    }
}
