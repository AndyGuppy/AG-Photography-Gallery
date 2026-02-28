<?php
/**
 * Create Sample Page with Instructions
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/bootstrap.php';

use ImageGalleryCMS\Database\Connection;

try {
    $db = Connection::getInstance();
    echo "Database connected\n\n";
    
    // Check if sample page already exists
    $stmt = $db->prepare("SELECT id FROM pages WHERE slug = 'page-editor-guide'");
    $stmt->execute();
    if ($stmt->fetch()) {
        echo "Sample page already exists. Deleting old version...\n";
        $db->exec("DELETE FROM pages WHERE slug = 'page-editor-guide'");
    }
    
    // Sample page content with instructions
    $content = <<<'HTML'
<h1>📝 Page Editor Guide</h1>

<p>Welcome to the Image Gallery CMS page editor! This guide will help you create beautiful pages with text and images.</p>

<h2>🎨 Using the WYSIWYG Editor</h2>

<p>The editor provides a rich text editing experience similar to Microsoft Word or Google Docs. Here's what you can do:</p>

<h3>Text Formatting</h3>
<ul>
<li><strong>Bold text</strong> - Click the B button or use Ctrl+B</li>
<li><em>Italic text</em> - Click the I button or use Ctrl+I</li>
<li><span style="text-decoration: underline;">Underlined text</span> - Available in the format menu</li>
<li><span style="color: #e03e2d;">Colored text</span> - Use the text color picker</li>
</ul>

<h3>Headings and Structure</h3>
<p>Use the "Blocks" dropdown to select different heading levels:</p>
<ul>
<li><strong>Heading 1</strong> - Main page title (like the one at the top)</li>
<li><strong>Heading 2</strong> - Section headers</li>
<li><strong>Heading 3</strong> - Sub-sections</li>
<li><strong>Paragraph</strong> - Normal text</li>
</ul>

<h2>🖼️ Inserting Images</h2>

<p>One of the most powerful features is the ability to insert images from your media library directly into your pages. Here's how:</p>

<ol>
<li><strong>Click the Image button</strong> in the toolbar (it looks like a picture icon)</li>
<li><strong>Select from Media Library</strong> - A modal will open showing all your uploaded images</li>
<li><strong>Click on any image</strong> to insert it at your cursor position</li>
<li><strong>Resize and position</strong> the image as needed by clicking and dragging</li>
</ol>

<h3>Image Tips</h3>
<ul>
<li>You can insert <strong>multiple images</strong> in a single page</li>
<li>Images can be placed <strong>anywhere</strong> in your content - before text, after text, or between paragraphs</li>
<li>Click on an inserted image to resize it or change its properties</li>
<li>Right-click an image for more options like alignment and spacing</li>
</ul>

<h2>📋 Lists and Organization</h2>

<p>Create organized content with lists:</p>

<h3>Bullet Lists (like this one)</h3>
<ul>
<li>First item</li>
<li>Second item</li>
<li>Third item</li>
</ul>

<h3>Numbered Lists</h3>
<ol>
<li>Step one</li>
<li>Step two</li>
<li>Step three</li>
</ol>

<h2>🔗 Links and Media</h2>

<p>You can also add:</p>
<ul>
<li><strong>Links</strong> - Highlight text and click the link button</li>
<li><strong>Tables</strong> - Use the table menu to insert structured data</li>
<li><strong>Special characters</strong> - Access via the Insert menu</li>
</ul>

<h2>💾 Saving Your Work</h2>

<p>Don't forget to:</p>
<ol>
<li><strong>Fill in the page title</strong> - This appears at the top of the page</li>
<li><strong>Set a unique slug</strong> - This becomes the URL (e.g., "about-us" becomes /about-us)</li>
<li><strong>Choose page type</strong> - Static for regular pages, Dynamic for special functionality</li>
<li><strong>Check "Publish"</strong> - Only published pages are visible to visitors</li>
<li><strong>Click "Save Page"</strong> - Your changes are saved to the database</li>
</ol>

<h2>⚡ Quick Tips</h2>

<div style="background-color: #0f3460; border-left: 4px solid #b8a9c9; padding: 15px; margin: 20px 0;">
<p><strong>💡 Pro Tip:</strong> Use the "Code" button to view and edit the HTML directly if you need more control.</p>
</div>

<div style="background-color: #0f3460; border-left: 4px solid #b8a9c9; padding: 15px; margin: 20px 0;">
<p><strong>⚠️ Important:</strong> The slug must be unique and can only contain lowercase letters, numbers, and hyphens.</p>
</div>

<div style="background-color: #0f3460; border-left: 4px solid #b8a9c9; padding: 15px; margin: 20px 0;">
<p><strong>🎯 Best Practice:</strong> Upload images to the Media Library first, then insert them into pages. This keeps everything organized!</p>
</div>

<h2>🚀 Getting Started</h2>

<p>Ready to create your first page? Here's a simple workflow:</p>

<ol>
<li>Go to <strong>Upload</strong> and add some images to your media library</li>
<li>Return to <strong>Pages</strong> and click "New Page"</li>
<li>Write your content using the editor</li>
<li>Click the image button to insert photos from your library</li>
<li>Format your text with headings, bold, colors, etc.</li>
<li>Preview your work (you can use the preview button)</li>
<li>Save and publish!</li>
</ol>

<h2>📚 Need Help?</h2>

<p>If you need assistance:</p>
<ul>
<li>Check the <strong>Dashboard</strong> for system status</li>
<li>Visit the <strong>Media Library</strong> to manage your images</li>
<li>Use the <strong>Map View</strong> to see geotagged images</li>
<li>Check <strong>Logs</strong> if something isn't working</li>
</ul>

<hr />

<p style="text-align: center; color: #8892b0; font-size: 14px; margin-top: 40px;">
<em>This is a sample page demonstrating the page editor capabilities. Feel free to edit or delete it!</em>
</p>
HTML;
    
    // Insert sample page
    $stmt = $db->prepare("
        INSERT INTO pages (slug, title, content, page_type, is_published, created_at, updated_at)
        VALUES (?, ?, ?, ?, ?, NOW(), NOW())
    ");
    
    $stmt->execute([
        'page-editor-guide',
        'Page Editor Guide',
        $content,
        'static',
        1  // Published
    ]);
    
    echo "✓ Sample page created successfully!\n\n";
    echo "Page Details:\n";
    echo "  Title: Page Editor Guide\n";
    echo "  Slug: page-editor-guide\n";
    echo "  Status: Published\n\n";
    echo "View it at:\n";
    echo "  Admin: http://localhost/AG_Phtography/public/admin/pages.php\n";
    echo "  Edit: http://localhost/AG_Phtography/public/admin/page_edit.php?id=" . $db->lastInsertId() . "\n";
    echo "  Public: http://localhost/AG_Phtography/public/page.php?slug=page-editor-guide\n";
    
} catch (Exception $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
    exit(1);
}
