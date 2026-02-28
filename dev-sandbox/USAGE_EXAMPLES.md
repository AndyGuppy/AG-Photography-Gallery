# Usage Examples

## Database Connection Examples

### PHP with MySQL

```php
<?php
// Get credentials from environment
$host = getenv('MYSQL_HOST');
$db = getenv('MYSQL_DATABASE');
$user = getenv('MYSQL_USER');
$pass = getenv('MYSQL_PASSWORD');

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $stmt = $pdo->query("SELECT * FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Error: " . $e->getMessage());
}
?>
```

### Python with PostgreSQL

```python
import os
import psycopg2

# Get credentials from environment
DATABASE_URL = os.getenv('DATABASE_URL')

conn = psycopg2.connect(DATABASE_URL)
cursor = conn.cursor()
cursor.execute("SELECT * FROM users")
users = cursor.fetchall()
cursor.close()
conn.close()
```

### Ruby with PostgreSQL

```ruby
require 'pg'

# Get credentials from environment
DATABASE_URL = ENV['DATABASE_URL']

conn = PG.connect(DATABASE_URL)
result = conn.exec("SELECT * FROM users")
result.each do |row|
  puts row
end
conn.close
```

### Node.js with MySQL

```javascript
const mysql = require('mysql2/promise');

async function getUsers() {
  const connection = await mysql.createConnection({
    host: process.env.MYSQL_HOST,
    user: process.env.MYSQL_USER,
    password: process.env.MYSQL_PASSWORD,
    database: process.env.MYSQL_DATABASE
  });
  
  const [rows] = await connection.execute('SELECT * FROM users');
  await connection.end();
  return rows;
}
```

## API Development Examples

### PHP REST API

```php
<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        echo json_encode(['message' => 'GET request']);
        break;
    case 'POST':
        $data = json_decode(file_get_contents('php://input'), true);
        echo json_encode(['received' => $data]);
        break;
}
?>
```

### Python Flask API

```python
from flask import Flask, jsonify, request
from flask_cors import CORS

app = Flask(__name__)
CORS(app)

@app.route('/api/data', methods=['GET'])
def get_data():
    return jsonify({'message': 'GET request'})

@app.route('/api/data', methods=['POST'])
def post_data():
    data = request.get_json()
    return jsonify({'received': data})

if __name__ == '__main__':
    app.run(host='0.0.0.0', port=5000)
```

### Ruby Sinatra API

```ruby
require 'sinatra'
require 'json'

set :bind, '0.0.0.0'

get '/api/data' do
  content_type :json
  { message: 'GET request' }.to_json
end

post '/api/data' do
  content_type :json
  data = JSON.parse(request.body.read)
  { received: data }.to_json
end
```

## Frontend Integration Examples

### React with API

```javascript
import React, { useState, useEffect } from 'react';

function App() {
  const [data, setData] = useState([]);
  
  useEffect(() => {
    fetch('http://localhost:8080/api/data')
      .then(res => res.json())
      .then(data => setData(data))
      .catch(err => console.error(err));
  }, []);
  
  const handleSubmit = async (formData) => {
    const response = await fetch('http://localhost:8080/api/data', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(formData)
    });
    const result = await response.json();
    console.log(result);
  };
  
  return <div>{/* Your UI */}</div>;
}
```

### Angular with API

```typescript
import { Component, OnInit } from '@angular/core';
import { HttpClient } from '@angular/common/http';

@Component({
  selector: 'app-root',
  template: `<div>{{ data | json }}</div>`
})
export class AppComponent implements OnInit {
  data: any;
  
  constructor(private http: HttpClient) {}
  
  ngOnInit() {
    this.http.get('http://localhost:8080/api/data')
      .subscribe(data => this.data = data);
  }
  
  submitData(formData: any) {
    this.http.post('http://localhost:8080/api/data', formData)
      .subscribe(result => console.log(result));
  }
}
```

## Full-Stack Example

### Backend (PHP)

```php
<?php
// api/users.php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$pdo = new PDO(
    "mysql:host=" . getenv('MYSQL_HOST') . ";dbname=" . getenv('MYSQL_DATABASE'),
    getenv('MYSQL_USER'),
    getenv('MYSQL_PASSWORD')
);

$stmt = $pdo->query("SELECT id, name, email FROM users");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($users);
?>
```

### Frontend (React)

```javascript
import React, { useState, useEffect } from 'react';

function UserList() {
  const [users, setUsers] = useState([]);
  const [loading, setLoading] = useState(true);
  
  useEffect(() => {
    fetch('http://localhost:8080/api/users.php')
      .then(res => res.json())
      .then(data => {
        setUsers(data);
        setLoading(false);
      });
  }, []);
  
  if (loading) return <div>Loading...</div>;
  
  return (
    <ul>
      {users.map(user => (
        <li key={user.id}>
          {user.name} - {user.email}
        </li>
      ))}
    </ul>
  );
}
```

## Testing Examples

### PHP Unit Test

```php
<?php
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase {
    public function testUserCreation() {
        $user = new User('John', 'john@example.com');
        $this->assertEquals('John', $user->getName());
    }
}
?>
```

### Python Test

```python
import pytest

def test_user_creation():
    user = User('John', 'john@example.com')
    assert user.name == 'John'
    assert user.email == 'john@example.com'
```

### Ruby Test

```ruby
require 'minitest/autorun'

class UserTest < Minitest::Test
  def test_user_creation
    user = User.new('John', 'john@example.com')
    assert_equal 'John', user.name
  end
end
```

## Docker Commands Reference

```bash
# View running containers
docker ps

# View all containers
docker ps -a

# View logs
docker-compose logs -f

# Restart specific service
docker-compose restart php

# Execute command in container
docker exec -it dev-php bash

# Stop all services
docker-compose down

# Remove volumes (WARNING: deletes data)
docker-compose down -v

# Rebuild containers
docker-compose up -d --build

# View resource usage
docker stats
```

## Debugging Tips

### Check Container Status
```bash
docker-compose ps
```

### View Container Logs
```bash
docker-compose logs php
docker-compose logs python
docker-compose logs mysql
```

### Test Database Connection
```bash
# MySQL
docker exec -it dev-mysql mysql -u root -p

# PostgreSQL
docker exec -it dev-postgres psql -U dev_user -d dev_database
```

### Check Network Connectivity
```bash
# From PHP container to MySQL
docker exec -it dev-php ping mysql

# From Python container to PostgreSQL
docker exec -it dev-python ping postgres
```
