#!/bin/bash

# Linux/Mac shell script to stop the development sandbox

echo "Stopping Docker containers..."
docker-compose down

if [ $? -eq 0 ]; then
    echo ""
    echo "Containers stopped successfully!"
else
    echo ""
    echo "ERROR: Failed to stop containers!"
    exit 1
fi
