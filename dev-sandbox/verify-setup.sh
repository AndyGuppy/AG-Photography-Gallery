#!/bin/bash

# Setup verification script for Linux/Mac

echo "========================================"
echo "  Development Sandbox Setup Checker"
echo "========================================"
echo ""

# Check Docker
echo "[1/5] Checking Docker..."
if command -v docker &> /dev/null; then
    echo "  ✓ Docker is installed"
    docker --version
else
    echo "  ✗ Docker is NOT installed"
    echo "  Please install Docker from https://www.docker.com/"
    exit 1
fi
echo ""

# Check Docker is running
echo "[2/5] Checking if Docker is running..."
if docker ps &> /dev/null; then
    echo "  ✓ Docker is running"
else
    echo "  ✗ Docker is NOT running"
    echo "  Please start Docker"
    exit 1
fi
echo ""

# Check .env file
echo "[3/5] Checking .env file..."
if [ -f .env ]; then
    echo "  ✓ .env file exists"
else
    echo "  ✗ .env file NOT found"
    echo "  Please copy .env.example to .env"
    echo "  Run: cp .env.example .env"
    exit 1
fi
echo ""

# Check ports
echo "[4/5] Checking if ports are available..."
if lsof -Pi :8080 -sTCP:LISTEN -t >/dev/null 2>&1; then
    echo "  ⚠ Port 8080 is in use"
else
    echo "  ✓ Port 8080 is available"
fi

if lsof -Pi :3306 -sTCP:LISTEN -t >/dev/null 2>&1; then
    echo "  ⚠ Port 3306 is in use"
else
    echo "  ✓ Port 3306 is available"
fi
echo ""

# Check directory structure
echo "[5/5] Checking directory structure..."
if [ -d docker ]; then
    echo "  ✓ docker/ directory exists"
else
    echo "  ✗ docker/ directory missing"
    exit 1
fi

if [ -d projects ]; then
    echo "  ✓ projects/ directory exists"
else
    echo "  ✗ projects/ directory missing"
    exit 1
fi
echo ""

echo "========================================"
echo "  ✓ Setup verification complete!"
echo "========================================"
echo ""
echo "You're ready to start the sandbox."
echo "Run: ./start.sh"
echo ""
