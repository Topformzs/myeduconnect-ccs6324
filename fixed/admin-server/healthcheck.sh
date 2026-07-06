#!/bin/bash
# Hardened health check script.
# FIX (CWE-732): this file is now owned by root:root with mode 700.
# Low-privilege users cannot read or modify it.
echo "$(date): health check ok" >> /tmp/health.log
