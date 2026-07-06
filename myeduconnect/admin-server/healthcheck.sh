#!/bin/bash
# Dummy "health check" script run every minute by root via cron.
# Intentionally world-writable - see Dockerfile (CWE-732 / privilege escalation vector).
echo "$(date): health check ok" >> /tmp/health.log
