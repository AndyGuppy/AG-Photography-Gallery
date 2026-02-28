# Angular Projects

Place your Angular applications in this directory.

## Create a New Angular App

```bash
# Enter the Node container
docker exec -it dev-node bash

# Navigate to Angular directory
cd /app/angular

# Create new Angular app
ng new my-app

# Navigate into your app
cd my-app

# Start development server
ng serve --host 0.0.0.0
```

Your Angular app will be available at: http://localhost:4200

## Environment Variables

Edit `src/environments/environment.ts`:

```typescript
export const environment = {
  production: false,
  apiUrl: 'http://localhost:8080/api'
};
```

## Security Note

- Never commit sensitive data in environment files
- Use environment.prod.ts for production
- Keep API keys in backend, not frontend

## Example Service

```typescript
import { Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { environment } from '../environments/environment';

@Injectable({
  providedIn: 'root'
})
export class DataService {
  constructor(private http: HttpClient) {}
  
  getData() {
    return this.http.get(`${environment.apiUrl}/data`);
  }
}
```
