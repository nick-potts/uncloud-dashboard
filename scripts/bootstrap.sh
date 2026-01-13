#!/usr/bin/env bash

set -euo pipefail

# Zenploy Bootstrap Script
# Sets up a new Uncloud cluster on the first machine.
# Installs Docker, Uncloud, and initializes the cluster.

log() {
    echo -e "\033[1;32m$1\033[0m"
}

error() {
    echo -e "\033[1;31mERROR: $1\033[0m" >&2
    exit 1
}

if [ "$EUID" -ne 0 ]; then
    error "Script must run as root"
fi

# Configuration
UNCLOUD_INSTALL_URL="https://raw.githubusercontent.com/psviderski/uncloud/refs/heads/main/scripts/install.sh"
SSH_KEY_PATH="/root/.ssh/uncloud_bootstrap_key"
UNCLOUD_API_IMAGE="${UNCLOUD_API_IMAGE:-ghcr.io/uncloud-dashboard/uncloud-api:latest}"

# API key must be provided
UNCLOUD_API_KEY="${UNCLOUD_API_KEY:-}"
if [ -z "$UNCLOUD_API_KEY" ]; then
    error "UNCLOUD_API_KEY is required"
fi

log "Starting bootstrap..."

# Step 1: Install Uncloud (includes Docker)
log "Step 1/5: Installing Uncloud..."
curl -fsSL "$UNCLOUD_INSTALL_URL" | bash

# Step 2: Install uc CLI
# TODO: The install.sh doesn't install uc CLI yet (there's a TODO in the script)
# For now, we'll download it separately
log "Step 2/5: Installing uc CLI..."
ARCH=$(uname -m)
case $ARCH in
    x86_64)
        FILE_ARCH="amd64"
        ;;
    aarch64)
        FILE_ARCH="arm64"
        ;;
    *)
        error "Unsupported architecture: ${ARCH}"
        ;;
esac

UC_URL="https://github.com/psviderski/uncloud/releases/latest/download/uncloud_linux_${FILE_ARCH}.tar.gz"
TMP_DIR=$(mktemp -d)
trap "rm -rf '$TMP_DIR'" EXIT

curl -fsSL -o "${TMP_DIR}/uncloud.tar.gz" "$UC_URL"
tar -xf "${TMP_DIR}/uncloud.tar.gz" -C "${TMP_DIR}"
install "${TMP_DIR}/uncloud" /usr/local/bin/uc
log "✓ uc CLI installed"

# Step 3: Generate SSH key for localhost access
log "Step 3/5: Setting up SSH for localhost..."
if [ ! -f "$SSH_KEY_PATH" ]; then
    ssh-keygen -t ed25519 -f "$SSH_KEY_PATH" -N "" -q
    log "✓ SSH key generated"
fi

# Add public key to authorized_keys if not already present
PUB_KEY=$(cat "${SSH_KEY_PATH}.pub")
if ! grep -qF "$PUB_KEY" /root/.ssh/authorized_keys 2>/dev/null; then
    mkdir -p /root/.ssh
    echo "$PUB_KEY" >> /root/.ssh/authorized_keys
    chmod 600 /root/.ssh/authorized_keys
    log "✓ SSH configured"
fi

# Ensure SSH is running
if ! systemctl is-active --quiet sshd 2>/dev/null && ! systemctl is-active --quiet ssh 2>/dev/null; then
    log "Starting SSH service..."
    systemctl start sshd 2>/dev/null || systemctl start ssh 2>/dev/null || true
fi

# Step 4: Initialize the cluster
log "Step 4/5: Initializing cluster..."

# Wait for uncloud daemon to be ready
sleep 3

# Initialize cluster via localhost SSH
uc machine init root@localhost -i "$SSH_KEY_PATH"

log "✓ Cluster initialized"

# Step 5: Deploy uncloud-api
log "Step 5/5: Deploying uncloud-api..."

uc run --name uncloud-api \
    -e "UNCLOUD_API_KEY=$UNCLOUD_API_KEY" \
    -v /run/uncloud/uncloud.sock:/run/uncloud/uncloud.sock \
    -p 8080/http \
    "$UNCLOUD_API_IMAGE"

log "✓ uncloud-api deployed"

log ""
log "Bootstrap complete"
