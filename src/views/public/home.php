<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Gallery CMS</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            text-align: center;
        }
        
        h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            background: linear-gradient(135deg, #a8dadc 0%, #f1c0e8 50%, #cfbaf0 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        p {
            font-size: 1.2rem;
            color: #b8b8d1;
            margin-bottom: 2rem;
            line-height: 1.6;
        }
        
        .status {
            background: rgba(168, 218, 220, 0.1);
            border: 2px solid #a8dadc;
            border-radius: 12px;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .status h2 {
            color: #a8dadc;
            margin-bottom: 1rem;
        }
        
        .status ul {
            list-style: none;
            text-align: left;
            display: inline-block;
        }
        
        .status li {
            padding: 0.5rem 0;
            color: #cfbaf0;
        }
        
        .status li:before {
            content: "✓ ";
            color: #90ee90;
            font-weight: bold;
            margin-right: 0.5rem;
        }
        
        .link {
            display: inline-block;
            margin-top: 2rem;
            padding: 1rem 2rem;
            background: linear-gradient(135deg, #a8dadc 0%, #cfbaf0 100%);
            color: #1a1a2e;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 600;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        
        .link:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(168, 218, 220, 0.3);
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Image Gallery CMS</h1>
        <p>A full-featured content management system for managing your image gallery with automatic enrichment and intelligent processing.</p>
        
        <div class="status">
            <h2>Setup Complete</h2>
            <ul>
                <li>Project structure created</li>
                <li>Database schema ready</li>
                <li>Autoloading configured</li>
                <li>Security headers enabled</li>
            </ul>
        </div>
        
        <a href="/admin/login.php" class="link">Access Admin Panel</a>
        
        <p style="margin-top: 2rem; font-size: 0.9rem; color: #7a7a9d;">
            Run <code style="background: rgba(255,255,255,0.1); padding: 0.2rem 0.5rem; border-radius: 4px;">php setup.php</code> to initialize the database
        </p>
    </div>
</body>
</html>
