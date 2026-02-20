#!/bin/bash

#############################################
# System Monitoring Script
# EduManage Ghana School Management System
#############################################

# Configuration
APP_URL="https://school.yourdomain.gh"
LOG_FILE="/var/log/ghschool/monitor.log"
ALERT_EMAIL="admin@school.yourdomain.gh"

# Function to log messages
log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a $LOG_FILE
}

# Function to send alert
send_alert() {
    SUBJECT="$1"
    MESSAGE="$2"
    echo "$MESSAGE" | mail -s "$SUBJECT" $ALERT_EMAIL
    log_message "Alert sent: $SUBJECT"
}

log_message "Starting system monitoring..."

# 1. Check if website is accessible
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" $APP_URL)
if [ "$HTTP_CODE" != "200" ]; then
    log_message "WARNING: Website returned HTTP $HTTP_CODE"
    send_alert "Website Down" "EduManage Ghana website is not accessible. HTTP Code: $HTTP_CODE"
else
    log_message "Website is accessible (HTTP 200)"
fi

# 2. Check database connectivity
DB_CHECK=$(mysql -u ghschool_user -pYOUR_PASSWORD -e "SELECT 1" ghschool_prod 2>&1)
if [ $? -eq 0 ]; then
    log_message "Database connection OK"
else
    log_message "ERROR: Database connection failed"
    send_alert "Database Connection Failed" "Cannot connect to database: $DB_CHECK"
fi

# 3. Check disk space
DISK_USAGE=$(df -h / | awk 'NR==2 {print $5}' | sed 's/%//')
if [ $DISK_USAGE -gt 85 ]; then
    log_message "WARNING: Disk usage is at $DISK_USAGE%"
    send_alert "High Disk Usage" "Disk usage is at $DISK_USAGE%. Please free up space."
else
    log_message "Disk usage OK ($DISK_USAGE%)"
fi

# 4. Check PHP error log
ERROR_COUNT=$(tail -100 /var/log/ghschool/php-errors.log 2>/dev/null | grep -c "ERROR")
if [ $ERROR_COUNT -gt 10 ]; then
    log_message "WARNING: $ERROR_COUNT errors in last 100 log entries"
    send_alert "High Error Count" "Found $ERROR_COUNT errors in PHP error log. Please investigate."
else
    log_message "Error count OK ($ERROR_COUNT recent errors)"
fi

# 5. Check database size
DB_SIZE=$(mysql -u ghschool_user -pYOUR_PASSWORD -e "SELECT ROUND(SUM(data_length + index_length) / 1024 / 1024, 2) AS 'Size (MB)' FROM information_schema.TABLES WHERE table_schema='ghschool_prod';" | tail -1)
log_message "Database size: ${DB_SIZE}MB"

# 6. Check active sessions
SESSION_COUNT=$(mysql -u ghschool_user -pYOUR_PASSWORD -e "SELECT COUNT(*) FROM information_schema.processlist;" | tail -1)
log_message "Active database connections: $SESSION_COUNT"

# 7. Check backup status
LATEST_BACKUP=$(ls -t /var/backups/ghschool/database/*.sql.gz 2>/dev/null | head -1)
if [ -z "$LATEST_BACKUP" ]; then
    log_message "WARNING: No database backups found"
    send_alert "No Backups Found" "No database backups found. Please check backup system."
else
    BACKUP_AGE=$(($(date +%s) - $(stat -c %Y "$LATEST_BACKUP")))
    BACKUP_AGE_HOURS=$((BACKUP_AGE / 3600))
    
    if [ $BACKUP_AGE_HOURS -gt 48 ]; then
        log_message "WARNING: Last backup is $BACKUP_AGE_HOURS hours old"
        send_alert "Backup Outdated" "Last backup is $BACKUP_AGE_HOURS hours old: $LATEST_BACKUP"
    else
        log_message "Latest backup age: $BACKUP_AGE_HOURS hours"
    fi
fi

log_message "System monitoring completed"
