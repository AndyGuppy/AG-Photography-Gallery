FROM node:20-slim

# Install system dependencies
RUN apt-get update && apt-get install -y \
    git \
    && rm -rf /var/lib/apt/lists/*

# Install global packages
RUN npm install -g \
    @angular/cli \
    create-react-app \
    typescript \
    ts-node \
    nodemon \
    eslint \
    prettier

# Set working directory
WORKDIR /app

# Expose ports for React and Angular
EXPOSE 3000 4200

# Keep container running
CMD ["tail", "-f", "/dev/null"]
