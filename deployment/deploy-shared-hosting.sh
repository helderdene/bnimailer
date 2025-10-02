#!/bin/bash

#######################################
# Deployment Script for Shared Hosting
# Purpose: Deploy Laravel Email App to shared hosting without Redis/Horizon
# Created: 2025-09-28
#######################################

# Configuration - UPDATE THESE FOR YOUR HOSTING
SSH_USER="your_username"
SSH_HOST="your_host.com"
SSH_PORT="22"
REMOTE_APP_DIR="/home/username/laravel_app"
REMOTE_PUBLIC_DIR="/home/username/public_html"
LOCAL_DIR="."

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m'

echo -e "${GREEN}Starting deployment to shared hosting...${NC}"

# Function to execute remote commands
remote_exec() {
    ssh -p $SSH_PORT $SSH_USER@$SSH_HOST "$1"
}

# Step 1: Put application in maintenance mode
echo -e "${YELLOW}Enabling maintenance mode...${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan down --message='Maintenance in progress' --retry=60"

# Step 2: Upload files (excluding vendor and node_modules)
echo -e "${YELLOW}Uploading application files...${NC}"
rsync -avz --delete \
    --exclude '.git' \
    --exclude 'node_modules' \
    --exclude 'vendor' \
    --exclude 'storage/app/public/*' \
    --exclude 'storage/framework/cache/*' \
    --exclude 'storage/framework/sessions/*' \
    --exclude 'storage/framework/views/*' \
    --exclude 'storage/logs/*' \
    --exclude '.env' \
    --exclude '.env.local' \
    --exclude '.env.testing' \
    --exclude 'tests' \
    --exclude 'phpunit.xml' \
    --exclude '.gitignore' \
    --exclude 'horizon.log' \
    -e "ssh -p $SSH_PORT" \
    $LOCAL_DIR/ $SSH_USER@$SSH_HOST:$REMOTE_APP_DIR/

# Step 3: Upload public files separately
echo -e "${YELLOW}Uploading public assets...${NC}"
rsync -avz --delete \
    --exclude 'index.php' \
    --exclude '.htaccess' \
    --exclude 'storage' \
    -e "ssh -p $SSH_PORT" \
    $LOCAL_DIR/public/ $SSH_USER@$SSH_HOST:$REMOTE_PUBLIC_DIR/

# Step 4: Install composer dependencies (if composer is available)
echo -e "${YELLOW}Installing dependencies...${NC}"
remote_exec "cd $REMOTE_APP_DIR && if command -v composer &> /dev/null; then composer install --no-dev --optimize-autoloader --no-interaction; else echo 'Composer not available'; fi"

# Step 5: Run database migrations
echo -e "${YELLOW}Running migrations...${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan migrate --force"

# Step 6: Clear and optimize caches
echo -e "${YELLOW}Optimizing application...${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan cache:clear"
remote_exec "cd $REMOTE_APP_DIR && php artisan config:cache"
remote_exec "cd $REMOTE_APP_DIR && php artisan route:cache"
remote_exec "cd $REMOTE_APP_DIR && php artisan view:cache"

# Step 7: Set correct permissions
echo -e "${YELLOW}Setting permissions...${NC}"
remote_exec "chmod -R 755 $REMOTE_APP_DIR/storage"
remote_exec "chmod -R 755 $REMOTE_APP_DIR/bootstrap/cache"

# Step 8: Create symbolic link for storage (if not exists)
echo -e "${YELLOW}Checking storage link...${NC}"
remote_exec "cd $REMOTE_PUBLIC_DIR && if [ ! -L storage ]; then ln -s $REMOTE_APP_DIR/storage/app/public storage; fi"

# Step 9: Check queue status
echo -e "${YELLOW}Checking queue health...${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan queue:monitor"

# Step 10: Disable maintenance mode
echo -e "${YELLOW}Disabling maintenance mode...${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan up"

echo -e "${GREEN}Deployment complete!${NC}"

# Optional: Show queue status
echo -e "${YELLOW}Current queue status:${NC}"
remote_exec "cd $REMOTE_APP_DIR && php artisan queue:monitor --json"