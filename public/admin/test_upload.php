<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);

echo "<h2>Upload Test Page</h2>";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "<h3>POST Data Received:</h3>";
    echo "<pre>";
    print_r($_POST);
    echo "</pre>";
    
    echo "<h3>FILES Data Received:</h3>";
    echo "<pre>";
    print_r($_FILES);
    echo "</pre>";
    
    if (isset($_FILES['file'])) {
        echo "<h3>File Upload Details:</h3>";
        echo "Name: " . $_FILES['file']['name'] . "<br>";
        echo "Type: " . $_FILES['file']['type'] . "<br>";
        echo "Size: " . $_FILES['file']['size'] . " bytes<br>";
        echo "Temp: " . $_FILES['file']['tmp_name'] . "<br>";
        echo "Error: " . $_FILES['file']['error'] . "<br>";
        
        if ($_FILES['file']['error'] === UPLOAD_ERR_OK) {
            echo "<strong style='color: green;'>✓ File uploaded successfully to temp location!</strong><br>";
        } else {
            echo "<strong style='color: red;'>✗ Upload error code: " . $_FILES['file']['error'] . "</strong><br>";
        }
    } else {
        echo "<strong style='color: red;'>✗ No file data received</strong><br>";
    }
} else {
    // Show upload form
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Upload Test</title>
        <style>
            body { font-family: Arial; padding: 20px; background: #f5f5f5; }
            .form-container { background: white; padding: 30px; border-radius: 10px; max-width: 600px; }
            input[type="text"], input[type="file"] { width: 100%; padding: 10px; margin: 10px 0; }
            button { background: #007bff; color: white; padding: 12px 30px; border: none; border-radius: 5px; cursor: pointer; }
            button:hover { background: #0056b3; }
        </style>
    </head>
    <body>
        <div class="form-container">
            <h2>Simple Upload Test</h2>
            <form method="POST" enctype="multipart/form-data">
                <label>Common Name:</label>
                <input type="text" name="commonName" value="Test Upload" required>
                
                <label>Select File:</label>
                <input type="file" name="file" accept="image/*" required>
                
                <button type="submit">Upload Test</button>
            </form>
        </div>
    </body>
    </html>
    <?php
}
?>
