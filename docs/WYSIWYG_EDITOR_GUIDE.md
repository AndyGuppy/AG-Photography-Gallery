# WYSIWYG Editor Guide

## Overview

The page editor now includes a full-featured WYSIWYG (What You See Is What You Get) editor with the ability to insert images from your media library.

## Features

### Rich Text Editing
- **Text Formatting**: Bold, italic, underline, strikethrough
- **Colors**: Text color and background color
- **Headings**: H1, H2, H3, H4, H5, H6
- **Alignment**: Left, center, right, justify
- **Lists**: Bullet lists and numbered lists
- **Links**: Insert and edit hyperlinks
- **Tables**: Create and format tables
- **Special Characters**: Insert symbols and special characters

### Image Insertion from Media Library
- Click the "Image" button in the toolbar
- A modal opens showing all images from your media library
- Click any image to insert it at your cursor position
- Insert multiple images anywhere in your content
- Images are automatically linked with proper paths
- Alt text and titles are set from the image's common name

### Advanced Features
- **Code View**: Switch to HTML code view for advanced editing
- **Preview**: See how your page will look
- **Undo/Redo**: Full history of changes
- **Paste from Word**: Clean paste from Microsoft Word
- **Image Upload**: Paste images directly into the editor
- **Fullscreen Mode**: Distraction-free editing

## How to Use

### Creating a New Page

1. Go to **Pages** in the admin menu
2. Click **"New Page"**
3. Fill in the page details:
   - **Title**: The page title (displayed at the top)
   - **Slug**: URL-friendly name (e.g., "about-us")
   - **Page Type**: Static or Dynamic
   - **Content**: Use the WYSIWYG editor
   - **Publish**: Check to make the page visible

### Inserting Images

1. **Position your cursor** where you want the image
2. **Click the Image button** in the toolbar (picture icon)
3. **Select "Browse"** or use the file picker
4. **Choose from Media Library** - A modal opens
5. **Click on any image** to insert it
6. **Resize if needed** by clicking and dragging the corners

### Formatting Text

- **Bold**: Select text and click B or press Ctrl+B
- **Italic**: Select text and click I or press Ctrl+I
- **Headings**: Use the "Blocks" dropdown
- **Colors**: Use the text color picker
- **Lists**: Click the bullet or numbered list buttons

### Working with Multiple Images

You can insert as many images as you want:
- Each image can be placed anywhere in the text
- Images can be before, after, or between paragraphs
- Click on an image to resize or reposition it
- Right-click for more options (alignment, spacing, etc.)

## Sample Page

A sample page has been created with detailed instructions:

- **Admin View**: http://localhost/AG_Phtography/public/admin/pages.php
- **Edit Page**: http://localhost/AG_Phtography/public/admin/page_edit.php?id=1
- **Public View**: http://localhost/AG_Phtography/public/page.php?slug=page-editor-guide

This sample page demonstrates:
- Different heading levels
- Text formatting (bold, italic, colors)
- Bullet and numbered lists
- Styled boxes with tips
- Proper content structure

## Technical Details

### Editor: TinyMCE 6
- Industry-standard WYSIWYG editor
- Dark theme to match admin interface
- Fully customizable toolbar
- Extensive plugin support

### Media Library Integration
- Custom file picker callback
- Fetches images via API endpoint
- Modal interface for image selection
- Automatic path resolution

### Files Created/Modified

**Modified:**
- `public/admin/page_edit.php` - Added TinyMCE and media picker

**Created:**
- `public/api/get_media_list.php` - API endpoint for media library
- `create_sample_page.php` - Script to create sample page
- `docs/WYSIWYG_EDITOR_GUIDE.md` - This guide

## Tips and Best Practices

### Content Organization
1. Use headings to structure your content (H1 for title, H2 for sections, H3 for subsections)
2. Keep paragraphs short and readable
3. Use lists for better scanability
4. Add images to break up text and add visual interest

### Image Management
1. Upload images to Media Library first
2. Use descriptive common names for images
3. Images are automatically optimized (thumbnails created)
4. All images in the library are available for insertion

### Page Settings
- **Slug**: Must be unique, lowercase, use hyphens instead of spaces
- **Page Type**: 
  - Static: Regular content pages
  - Dynamic: Pages with special functionality
- **Published**: Only published pages are visible to visitors

### Performance
- Images are served from the uploads directory
- Thumbnails are used where appropriate
- Content is stored as HTML in the database
- No external dependencies (TinyMCE loaded from CDN)

## Troubleshooting

### Editor Not Loading
- Check browser console for errors
- Ensure internet connection (TinyMCE loads from CDN)
- Clear browser cache and reload

### Images Not Showing in Picker
- Verify images exist in Media Library
- Check `public/api/get_media_list.php` is accessible
- Ensure database has media records

### Images Not Displaying on Page
- Check image paths are correct
- Verify uploads folder is accessible
- Check file permissions

### Can't Save Page
- Check browser console for errors
- Verify `save_page.php` exists and is working
- Check database connection

## Future Enhancements

Possible improvements:
- Image editing within the editor (crop, resize, filters)
- Video embedding support
- Custom CSS classes for styling
- Template system for consistent layouts
- Revision history and version control
- Collaborative editing
- SEO metadata fields

## Support

If you encounter issues:
1. Check the browser console (F12) for errors
2. Verify all database tables exist
3. Check Apache error logs
4. Ensure MySQL is running
5. Test with the sample page first
