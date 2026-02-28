# React Projects

Place your React applications in this directory.

## Create a New React App

```bash
# Enter the Node container
docker exec -it dev-node bash

# Navigate to React directory
cd /app/react

# Create new React app
npx create-react-app my-app

# Navigate into your app
cd my-app

# Start development server
npm start
```

Your React app will be available at: http://localhost:3001

## Environment Variables

Create a `.env` file in your React app root:

```bash
# .env (DO NOT COMMIT!)
REACT_APP_API_URL=http://localhost:8080/api
REACT_APP_API_KEY=your_api_key_here
```

Access in your code:
```javascript
const apiUrl = process.env.REACT_APP_API_URL;
```

## Security Note

- Never commit `.env` files
- Use `.env.example` for templates
- All React env vars must start with `REACT_APP_`
- Environment variables are embedded at build time

## Example Component

```javascript
import React, { useState, useEffect } from 'react';

function App() {
  const [data, setData] = useState(null);
  
  useEffect(() => {
    fetch(process.env.REACT_APP_API_URL)
      .then(res => res.json())
      .then(data => setData(data));
  }, []);
  
  return (
    <div className="App">
      <h1>React Development Sandbox</h1>
      {data && <pre>{JSON.stringify(data, null, 2)}</pre>}
    </div>
  );
}

export default App;
```
