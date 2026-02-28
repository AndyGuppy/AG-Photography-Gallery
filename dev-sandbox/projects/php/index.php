<?php
/**
 * PHP Example - Database Connection
 * 
 * This demonstrates secure database connection using environment variables
 * NEVER hardcode passwords in your code!
 */

// Get database credentials from environment variables
$host = getenv('MYSQL_HOST') ?: 'mysql';
$database = getenv('MYSQL_DATABASE');
$username = getenv('MYSQL_USER');
$password = getenv('MYSQL_PASSWORD');

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHP Development Sandbox</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #000000;
            color: #e0e0e0;
            padding: 40px;
            line-height: 1.6;
        }
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #1a1a2e;
            border: 2px solid #a8dadc;
            border-radius: 12px;
            padding: 40px;
        }
        h1 {
            color: #a8dadc;
            margin-bottom: 20px;
            font-size: 32px;
        }
        .status {
            background: #16213e;
            border: 1px solid #a8dadc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .success {
            border-color: #4ade80;
            color: #4ade80;
        }
        .error {
            border-color: #e94560;
            color: #e94560;
        }
        code {
            background: #000000;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: 'Courier New', monospace;
        }
        .info {
            margin: 20px 0;
            padding: 15px;
            background: #16213e;
            border-left: 4px solid #a8dadc;
            border-radius: 4px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🐘 PHP Development Sandbox</h1>
        
        <div class="info">
            <strong>PHP Version:</strong> <?php echo phpversion(); ?>
        </div>

        <?php
        try {
            // Attempt database connection
            $dsn = "mysql:host=$host;dbname=$database;charset=utf8mb4";
            $pdo = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);
            
            echo '<div class="status success">';
            echo '<strong>✓ Database Connected Successfully!</strong><br>';
            echo 'Host: ' . htmlspecialchars($host) . '<br>';
            echo 'Database: ' . htmlspecialchars($database) . '<br>';
            echo 'User: ' . htmlspecialchars($username);
            echo '</div>';
            
        } catch (PDOException $e) {
            echo '<div class="status error">';
            echo '<strong>✗ Database Connection Failed</strong><br>';
            echo 'Error: ' . htmlspecialchars($e->getMessage());
            echo '</div>';
        }
        ?>

        <div class="info">
            <h3>Getting Started:</h3>
            <ol>
                <li>Place your PHP files in <code>projects/php/</code></li>
                <li>Access them at <code>http://localhost:8080</code></li>
                <li>Use environment variables for credentials</li>
                <li>Never commit passwords to Git!</li>
            </ol>
        </div>

        <div class="info">
            <h3>Example Database Query:</h3>
            <pre><code>$stmt = $pdo->query("SELECT DATABASE()");
$result = $stmt->fetch();
echo $result['DATABASE()'];</code></pre>
        </div>
    </div>
</body>
</html>
