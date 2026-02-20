#!/bin/bash

#############################################
# Files Backup Script
# EduManage Ghana School Management System
#############################################

# Configuration
APP_DIR="/var/www/ghschool"
BACKUP_DIR="/var/backups/ghschool/files"
DATE=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="$BACKUP_DIR/ghschool_files_$DATE.tar.gz"
LOG_FILE="/var/log/ghschool/backup.log"
RETENTION_DAYS=30

# Directories to exclude from backup
EXCLUDE_DIRS="--exclude=$APP_DIR/logs --exclude=$APP_DIR/backups --exclude=$APP_DIR/.git --exclude=$APP_DIR/tests"

# Create backup directory if it doesn't exist
mkdir -p $BACKUP_DIR
mkdir -p /var/log/ghschool

# Function to log messages
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a $LOG_FILE
}

log_message "Starting files backup..."

# Perform backup
tar -czf $BACKUP_FILE $EXCLUDE_DIRS $APP_DIR 2>&1

# Check if backup was successful
if [ $? -eq 0 ]; then
    log_message "Files backup completed successfully: $BACKUP_FILE"
    
    # Get file size
    SIZE=$(du -h "$BACKUP_FILE" | cut -f1)
    log_message "Backup size: $SIZE"
    
    # Delete old backups (older than RETENTION_DAYS)
    find $BACKUP_DIR -name "ghschool_files_*.tar.gz" -mtime +$RETENTION_DAYS -delete
    log_message "Old file backups cleaned up (retention: $RETENTION_DAYS days)"
    
    log_message "Files backup process completed successfully"
    exit 0
else
    log_message "ERROR: Files backup failed!"
    exit 1
fi
