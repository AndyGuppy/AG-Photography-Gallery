# Ruby Sinatra Example - Database Connection
#
# This demonstrates secure database connection using environment variables
# NEVER hardcode passwords in your code!

require 'sinatra'
require 'pg'

# Get database credentials from environment variables
DATABASE_URL = ENV['DATABASE_URL']

set :bind, '0.0.0.0'
set :port, 3000

get '/' do
  ruby_version = RUBY_VERSION
  
  # Try database connection
  status_html = begin
    conn = PG.connect(DATABASE_URL)
    result = conn.exec("SELECT version()")
    db_version = result[0]['version'][0..50]
    conn.close
    
    %{
      <div class="status success">
        <strong>✓ Database Connected Successfully!</strong><br>
        PostgreSQL Version: #{db_version}...
      </div>
    }
  rescue => e
    %{
      <div class="status error">
        <strong>✗ Database Connection Failed</strong><br>
        Error: #{e.message}
      </div>
    }
  end

  erb :index, locals: { ruby_version: ruby_version, status_html: status_html }
end

__END__

@@index
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ruby Development Sandbox</title>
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
        <h1>💎 Ruby Development Sandbox</h1>
        
        <div class="info">
            <strong>Ruby Version:</strong> <%= ruby_version %>
        </div>

        <%= status_html %>

        <div class="info">
            <h3>Getting Started:</h3>
            <ol>
                <li>Place your Ruby files in <code>projects/ruby/</code></li>
                <li>Install gems: <code>bundle install</code></li>
                <li>Run Sinatra: <code>ruby app.rb</code></li>
                <li>Run Rails: <code>rails server -b 0.0.0.0</code></li>
            </ol>
        </div>

        <div class="info">
            <h3>Example Database Query:</h3>
            <pre><code>require 'pg'

DATABASE_URL = ENV['DATABASE_URL']
conn = PG.connect(DATABASE_URL)
result = conn.exec("SELECT version()")
puts result[0]['version']
conn.close</code></pre>
        </div>
    </div>
</body>
</html>
