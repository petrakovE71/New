#!/bin/bash

# News Aggregator - Quick Setup Script
# This script helps to quickly setup the project

set -e

echo "=================================="
echo "News Aggregator - Quick Setup"
echo "=================================="
echo ""

# Colors
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

# Check PHP version
echo -n "Checking PHP version... "
PHP_VERSION=$(php -r 'echo PHP_VERSION;')
PHP_MAJOR=$(php -r 'echo PHP_MAJOR_VERSION;')

if [ "$PHP_MAJOR" -ge 8 ]; then
    echo -e "${GREEN}OK${NC} (PHP $PHP_VERSION)"
else
    echo -e "${RED}FAIL${NC}"
    echo "PHP 8.0 or higher is required. Current version: $PHP_VERSION"
    exit 1
fi

# Check Composer
echo -n "Checking Composer... "
if command -v composer &> /dev/null; then
    echo -e "${GREEN}OK${NC}"
else
    echo -e "${RED}FAIL${NC}"
    echo "Composer is not installed. Please install it from https://getcomposer.org/"
    exit 1
fi

# Check MySQL
echo -n "Checking MySQL... "
if command -v mysql &> /dev/null; then
    echo -e "${GREEN}OK${NC}"
else
    echo -e "${YELLOW}WARNING${NC}"
    echo "MySQL client not found. Make sure MySQL server is installed."
fi

# Check Memcached
echo -n "Checking Memcached... "
if command -v memcached &> /dev/null; then
    echo -e "${GREEN}OK${NC}"
else
    echo -e "${YELLOW}WARNING${NC}"
    echo "Memcached not found. Caching will be disabled."
fi

echo ""
echo "=================================="
echo "Installing dependencies..."
echo "=================================="

# Install Composer dependencies
composer install --no-dev --optimize-autoloader

echo ""
echo "=================================="
echo "Setting up environment..."
echo "=================================="

# Copy .env.example to .env if not exists
if [ ! -f .env ]; then
    cp .env.example .env
    echo -e "${GREEN}Created .env file${NC}"
    echo -e "${YELLOW}Please edit .env file with your database credentials${NC}"
else
    echo ".env file already exists"
fi

echo ""
echo "=================================="
echo "Setting up permissions..."
echo "=================================="

# Set permissions
chmod -R 755 .
chmod -R 775 logs
chmod +x cron/fetch_news.php
chmod +x setup.sh

echo -e "${GREEN}Permissions set${NC}"

echo ""
echo "=================================="
echo "Database Setup"
echo "=================================="

read -p "Do you want to setup the database now? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    read -p "MySQL Host [localhost]: " DB_HOST
    DB_HOST=${DB_HOST:-localhost}

    read -p "MySQL User [root]: " DB_USER
    DB_USER=${DB_USER:-root}

    read -sp "MySQL Password: " DB_PASS
    echo

    read -p "Database Name [news_aggregator]: " DB_NAME
    DB_NAME=${DB_NAME:-news_aggregator}

    echo ""
    echo "Creating database..."

    mysql -h "$DB_HOST" -u "$DB_USER" -p"$DB_PASS" <<EOF
CREATE DATABASE IF NOT EXISTS $DB_NAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE $DB_NAME;
SOURCE sql/schema.sql;
EOF

    if [ $? -eq 0 ]; then
        echo -e "${GREEN}Database created successfully${NC}"

        # Update .env file
        sed -i.bak "s/DB_HOST=.*/DB_HOST=$DB_HOST/" .env
        sed -i.bak "s/DB_USER=.*/DB_USER=$DB_USER/" .env
        sed -i.bak "s/DB_PASS=.*/DB_PASS=$DB_PASS/" .env
        sed -i.bak "s/DB_NAME=.*/DB_NAME=$DB_NAME/" .env
        rm .env.bak

        echo -e "${GREEN}.env file updated${NC}"
    else
        echo -e "${RED}Database creation failed${NC}"
    fi
fi

echo ""
echo "=================================="
echo "First RSS Fetch"
echo "=================================="

read -p "Do you want to fetch news from RSS now? (y/n) " -n 1 -r
echo
if [[ $REPLY =~ ^[Yy]$ ]]; then
    php cron/fetch_news.php
fi

echo ""
echo "=================================="
echo "Setup Complete!"
echo "=================================="
echo ""
echo "Next steps:"
echo "1. Configure your web server (Apache/Nginx)"
echo "   - See apache-vhost.conf.example or nginx-vhost.conf.example"
echo ""
echo "2. Add cron job for automatic updates:"
echo "   */15 * * * * /usr/bin/php $(pwd)/cron/fetch_news.php"
echo ""
echo "3. Access your site:"
echo "   - Public: http://your-domain/"
echo "   - Admin:  http://your-domain/admin"
echo ""
echo -e "${GREEN}Happy news aggregating!${NC}"
