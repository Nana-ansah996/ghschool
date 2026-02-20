#!/bin/bash

#############################################
# Database Backup Script
# EduManage Ghana School Management System
#############################################

# Configuration
DB_USER="ghschool_user"
DB_PASS="YOUR_DATABASE_PASSWORD"
DB_NAME="ghschool_prod"
BACKUP_DIR="/var/backups/ghschool/database"
DATE=$(date +"%Y%m%d_%H%M%S")
BACKUP_FILE="$BACKUP_DIR/ghschool_backup_$DATE.sql"
LOG_FILE="/var/log/ghschool/backup.log"
RETENTION_DAYS=30

# Create backup directory if it doesn't exist
mkdir -p $BACKUP_DIR
mkdir -p /var/log/ghschool

# Function to log messages
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a $LOG_FILE
}

log_message "Starting database backup..."

# Perform backup
mysqldump -u$DB_USER -p$DB_PASS $DB_NAME > $BACKUP_FILE 2>&1

# Check if backup was successful
if [ $? -eq 0 ]; then
    log_message "Backup completed successfully: $BACKUP_FILE"
    
    # Compress backup
    gzip $BACKUP_FILE
    log_message "Backup compressed: $BACKUP_FILE.gz"
    
    # Get file size
    SIZE=$(du -h "$BACKUP_FILE.gz" | cut -f1)
    log_message "Backup size: $SIZE"
    
    # Delete old backups (older than RETENTION_DAYS)
    find $BACKUP_DIR -name "ghschool_backup_*.sql.gz" -mtime +$RETENTION_DAYS -delete
    log_message "Old backups cleaned up (retention: $RETENTION_DAYS days)"
    
    log_message "Backup process completed successfully"
    exit 0
else
    log_message "ERROR: Backup failed!"
    exit 1
fi
