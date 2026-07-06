FROM ubuntu:22.04

RUN apt-get update && \
    apt-get install -y openssh-server sudo cron && \
    mkdir /var/run/sshd

# Intentional misconfiguration: weak SSH credential (CWE-521 / CWE-1391)
RUN useradd -m -s /bin/bash admin && \
    echo "admin:admin123" | chpasswd && \
    usermod -aG sudo admin

# Planted "secret" for the post-exploitation / data-extraction demo (Phase 4.4)
RUN echo "FLAG{ccs6324_privesc_demo_2026}" > /root/flag.txt && chmod 600 /root/flag.txt

# Planted privilege-escalation vector: root's crontab runs a script that the
# low-privileged 'admin' user can edit (world-writable), classic privesc path (CWE-732).
COPY healthcheck.sh /opt/healthcheck.sh
RUN chmod 777 /opt/healthcheck.sh && \
    echo "* * * * * root /opt/healthcheck.sh" >> /etc/crontab

EXPOSE 22
CMD ["sh", "-c", "cron && /usr/sbin/sshd -D"]
