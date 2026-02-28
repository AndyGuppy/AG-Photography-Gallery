FROM python:3.11-slim

# Install system dependencies
RUN apt-get update && apt-get install -y \
    gcc \
    postgresql-client \
    && rm -rf /var/lib/apt/lists/*

# Set working directory
WORKDIR /app

# Install common Python packages
RUN pip install --no-cache-dir \
    flask \
    flask-sqlalchemy \
    flask-cors \
    psycopg2-binary \
    requests \
    python-dotenv \
    pytest \
    black \
    pylint

# Expose port 5000
EXPOSE 5000

# Keep container running
CMD ["tail", "-f", "/dev/null"]
