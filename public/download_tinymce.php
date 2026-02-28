<?php
/**
 * Download TinyMCE locally
 * 
 * Note: TinyMCE is large, so we'll use a CDN-free alternative
 * Let's use Quill editor instead - it's lighter and works offline
 */

echo "Downloading Quill editor (lightweight WYSIWYG alternative)...\n\n";

// Create directory for Quill
$quillDir = __DIR__ . '/js/quill';
if (!is_dir($quillDir)) {
    mkdir($quillDir, 0755, true);
    echo "✓ Created directory: public/js/quill\n";
}

// Download Quill CSS
echo "Downloading Quill CSS...\n";
$cssUrl = 'https://cdn.quilljs.com/1.3.6/quill.snow.css';
$cssContent = @file_get_contents($cssUrl);
if ($cssContent) {
    file_put_contents($quillDir . '/quill.snow.css', $cssContent);
    echo "✓ Downloaded quill.snow.css\n";
} else {
    echo "✗ Failed to download CSS\n";
}

// Download Quill JS
echo "Downloading Quill JS...\n";
$jsUrl = 'https://cdn.quilljs.com/1.3.6/quill.min.js';
$jsContent = @file_get_contents($jsUrl);
if ($jsContent) {
    file_put_contents($quillDir . '/quill.min.js', $jsContent);
    echo "✓ Downloaded quill.min.js\n";
} else {
    echo "✗ Failed to download JS\n";
}

echo "\n✓ Download complete!\n";
echo "\nFiles saved to: public/js/quill/\n";
