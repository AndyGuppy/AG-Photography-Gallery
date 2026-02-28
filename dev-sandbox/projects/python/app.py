"""
Python Flask Example - Database Connection

This demonstrates secure database connection using environment variables
NEVER hardcode passwords in your code!
"""

import os
from flask import Flask, render_template_string
import psycopg2

app = Flask(__name__)

# Get database credentials from environment variables
DATABASE_URL = os.getenv('DATABASE_URL')

HTML_TEMPLATE = """
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Python Development Sandbox</title>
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
        pre {
            background: #000000;
            padding: 15px;
            border-radius: 8px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🐍 Python Development Sandbox</h1>
        
        <div class="info">
            <strong>Python Version:</strong> {{ python_version }}
        </div>

        {{ status_html|safe }}

        <div class="info">
            <h3>Getting Started:</h3>
            <ol>
                <li>Place your Python files in <code>projects/python/</code></li>
                <li>Install packages: <code>pip install package_name</code></li>
                <li>Run Flask: <code>flask run --host=0.0.0.0</code></li>
                <li>Use environment variables for credentials</li>
            </ol>
        </div>

        <div class="info">
            <h3>Example Database Query:</h3>
            <pre><code>import os
import psycopg2

DATABASE_URL = os.getenv('DATABASE_URL')
conn = psycopg2.connect(DATABASE_URL)
cursor = conn.cursor()
cursor.execute("SELECT version()")
print(cursor.fetchone())</code></pre>
        </div>
    </div>
</body>
</html>
"""

@app.route('/')
def index():
    import sys
    python_version = sys.version
    
    # Try database connection
    status_html = ""
    try:
        conn = psycopg2.connect(DATABASE_URL)
        cursor = conn.cursor()
        cursor.execute("SELECT version()")
        db_version = cursor.fetchone()[0]
        cursor.close()
        conn.close()
        
        status_html = f"""
        <div class="status success">
            <strong>✓ Database Connected Successfully!</strong><br>
            PostgreSQL Version: {db_version[:50]}...
        </div>
        """
    except Exception as e:
        status_html = f"""
        <div class="status error">
            <strong>✗ Database Connection Failed</strong><br>
            Error: {str(e)}
        </div>
        """
    
    return render_template_string(
        HTML_TEMPLATE,
        python_version=python_version,
        status_html=status_html
    )

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000, debug=True)
