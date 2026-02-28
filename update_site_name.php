<?php
/**
 * Update Site Name and Add Logo
 */

echo "Updating site name to 'AG Photography' and adding logo...\n\n";

// Files to update
$files = [
    'public/index.php',
    'public/gallery.php',
    'public/map.php',
    'public/media.php',
    'public/page.php',
    'public/admin/index.php',
    'public/admin/upload.php',
    'public/admin/media.php',
    'public/admin/map.php',
    'public/admin/pages.php',
    'public/admin/page_edit.php',
    'public/admin/edit.php',
    'public/admin/adjust_image.php',
    'public/admin/logs.php',
    'public/admin/login.php'
];

$updated = 0;
$errors = 0;

foreach ($files as $file) {
    if (!file_exists($file)) {
        echo "⚠ Skipping $file (not found)\n";
        continue;
    }
    
    $content = file_get_contents($file);
    $original = $content;
    
    // Replace site names
    $content = str_replace('Image Gallery CMS', 'AG Photography', $content);
    $content = str_replace('Image Gallery', 'AG Photography', $content);
    $content = str_replace('📸 Image Gallery', 'AG Photography', $content);
    $content = str_replace('📸 AG Photography', 'AG Photography', $content);
    
    // Add logo to header h1 tags (for pages without it)
    if (strpos($file, 'admin') !== false) {
        // Admin pages
        $content = preg_replace(
            '/<h1>AG Photography<\/h1>/',
            '<a href="index.php" class="header-brand"><img src="../images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>',
            $content
        );
    } else {
        // Public pages
        $content = preg_replace(
            '/<h1>AG Photography<\/h1>/',
            '<a href="index.php" class="header-brand"><img src="images/logo.svg" alt="AG Photography" class="header-logo"><h1>AG Photography</h1></a>',
            $content
        );
    }
    
    if ($content !== $original) {
        file_put_contents($file, $content);
        echo "✓ Updated $file\n";
        $updated++;
    } else {
        echo "- No changes needed for $file\n";
    }
}

echo "\n✓ Update complete!\n";
echo "  Files updated: $updated\n";
echo "  Errors: $errors\n";
