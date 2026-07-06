FROM ubuntu:22.04

RUN apt-get update && \
    apt-get install -y openssh-server sudo cron && \
    mkdir /var/run/sshd

# FIX (CWE-521): strong password replaces 'admin123'
# In a real hardening engagement, disable password auth entirely and use key-only.
RUN useradd -m -s /bin/bash admin && \
    echo "admin:T!m3Stamp_L@b_2026#" | chpasswd && \
    usermod -aG sudo admin

# FIX: SSH hardening — disable root login, disable password auth (key-only),
# set MaxAuthTries, disable empty passwords, and restrict SSH protocol.
# We patch sshd_config directly rather than replacing the file to stay compatible
# with the base image's defaults.
RUN sed -i 's/^#*PermitRootLogin.*/PermitRootLogin no/'            /etc/ssh/sshd_config && \
    sed -i 's/^#*PasswordAuthentication.*/PasswordAuthentication no/' /etc/ssh/sshd_config && \
    sed -i 's/^#*PermitEmptyPasswords.*/PermitEmptyPasswords no/'  /etc/ssh/sshd_config && \
    sed -i 's/^#*MaxAuthTries.*/MaxAuthTries 3/'                   /etc/ssh/sshd_config && \
    sed -i 's/^#*Protocol.*/Protocol 2/'                           /etc/ssh/sshd_config && \
    echo "AllowUsers admin" >> /etc/ssh/sshd_config

# Provide an authorised key placeholder — in a real deployment, replace this with a real public key.
# For the lab re-test: generate a key pair on Kali with ssh-keygen and paste the public key here.
RUN mkdir -p /home/admin/.ssh && chmod 700 /home/admin/.ssh
# Placeholder — replace AAAA... with your actual public key:
# RUN echo "ssh-ed25519 AAAA...your_public_key...== kali@lab" > /home/admin/.ssh/authorized_keys && \
#     chmod 600 /home/admin/.ssh/authorized_keys && chown -R admin:admin /home/admin/.ssh

# The planted flag still exists for post-exploitation phase evidence
RUN echo "FLAG{ccs6324_privesc_demo_2026}" > /root/flag.txt && chmod 600 /root/flag.txt

# FIX (CWE-732): cron script is now root-owned, mode 700 — admin user cannot edit it
COPY healthcheck.sh /opt/healthcheck.sh
RUN chown root:root /opt/healthcheck.sh && \
    chmod 700 /opt/healthcheck.sh && \
    echo "* * * * * root /opt/healthcheck.sh" >> /etc/crontab

EXPOSE 22
CMD ["sh", "-c", "cron && /usr/sbin/sshd -D"]
