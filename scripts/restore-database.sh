#!/bin/bash

#############################################
# Database Restore Script
# EduManage Ghana School Management System
#############################################

# Configuration
DB_USER="ghschool_user"
DB_PASS="YOUR_DATABASE_PASSWORD"
DB_NAME="ghschool_prod"
BACKUP_DIR="/var/backups/ghschool/database"
LOG_FILE="/var/log/ghschool/restore.log"

# Function to log messages
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a $LOG_FILE
}

# Check if backup file is provided
if [ -z "$1" ]; then
    echo "Usage: $0 <backup_file>"
    echo "Example: $0 ghschool_backup_20260127_120000.sql.gz"
    echo ""
    echo "Available backups:"
    ls -lh $BACKUP_DIR/ghschool_backup_*.sql.gz 2>/dev/null | tail -10
    exit 1
fi

BACKUP_FILE="$BACKUP_DIR/$1"

# Check if backup file exists
if [ ! -f "$BACKUP_FILE" ]; then
    log_message "ERROR: Backup file not found: $BACKUP_FILE"
    exit 1
fi

# Confirm restore operation
echo "WARNING: This will restore database from: $BACKUP_FILE"
echo "Current database will be overwritten!"
read -p "Are you sure you want to continue? (yes/no): " CONFIRM

if [ "$CONFIRM" != "yes" ]; then
    log_message "Restore operation cancelled by user"
    exit 0
fi

log_message "Starting database restore from: $BACKUP_FILE"

# Check if file is compressed
if [[ $BACKUP_FILE == *.gz ]]; then
    log_message "Decompressing backup file..."
    gunzip -c $BACKUP_FILE | mysql -u$DB_USER -p$DB_PASS $DB_NAME
else
    mysql -u$DB_USER -p$DB_PASS $DB_NAME < $BACKUP_FILE
fi

# Check if restore was successful
if [ $? -eq 0 ]; then
    log_message "Database restored successfully from: $BACKUP_FILE"
    log_message "Please verify the system is working correctly"
    exit 0
else
    log_message "ERROR: Database restore failed!"
    exit 1
fi
