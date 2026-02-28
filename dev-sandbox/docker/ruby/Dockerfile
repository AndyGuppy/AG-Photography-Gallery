FROM ruby:3.2-slim

# Install system dependencies
RUN apt-get update && apt-get install -y \
    build-essential \
    postgresql-client \
    libpq-dev \
    nodejs \
    npm \
    git \
    && rm -rf /var/lib/apt/lists/*

# Install Rails and common gems
RUN gem install rails bundler pg sinatra

# Set working directory
WORKDIR /app

# Expose port 3000
EXPOSE 3000

# Keep container running
CMD ["tail", "-f", "/dev/null"]
