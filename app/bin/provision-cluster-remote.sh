#!/usr/bin/env bash
# This script runs on the remote server - do not execute locally
# It is piped to the server via provision-cluster.sh

set -euo pipefail

UNCLOUD_API_KEY="$1"
INSTALL_BIN_DIR="${INSTALL_BIN_DIR:-/usr/local/bin}"
UNCLOUD_API_IMAGE="${UNCLOUD_API_IMAGE:-ghcr.io/nick-potts/uncloud-dashboard/uncloud-api:latest}"
UNCLOUD_API_CONTAINER="uncloud-api"

CURRENT_CATEGORY="connecting"

# Error handler
handle_error() {
    local exit_code=$?
    echo "[${CURRENT_CATEGORY}] ❌ Failed at line $1: $2 (exit code: $exit_code)" >&2
    exit $exit_code
}
trap 'handle_error $LINENO "$BASH_COMMAND"' ERR

# Logging functions
log() { echo "[${CURRENT_CATEGORY}] ✓ $1"; }
progress() { echo "[${CURRENT_CATEGORY}] ⏳ $1"; }
warning() { echo "[${CURRENT_CATEGORY}] ⚠️ $1"; }
error() { echo "[${CURRENT_CATEGORY}] ❌ $1" >&2; exit 1; }

output() {
    local clean_line
    clean_line=$(echo "$1" | sed 's/\x1b\[[0-9;]*[a-zA-Z]//g' | tr -d '\r')
    if [[ -n "$clean_line" && ! "$clean_line" =~ ^[[:space:]]*$ ]]; then
        echo "[${CURRENT_CATEGORY}:output] $clean_line"
    fi
}

stream_cmd() {
    "$@" 2>&1 | while IFS= read -r line; do output "$line"; done
    return "${PIPESTATUS[0]}"
}

# ============================================================================
# CONNECTING - SSH connection established (implicit by reaching here)
# ============================================================================
log "Connected to server"

# ============================================================================
# VERIFYING - Check system requirements
# ============================================================================
CURRENT_CATEGORY="verifying"
progress "Checking system requirements..."

os=$(uname -s)
arch=$(uname -m)
systemd=$(test -d /run/systemd/system && echo yes || echo no)
distro=$(grep ^ID= /etc/os-release 2>/dev/null | cut -d= -f2 | tr -d '"' || echo unknown)

[[ "$os" == "Linux" ]] || error "Uncloud requires Linux. Your system ($os) is not supported."
[[ "$arch" == "x86_64" || "$arch" == "aarch64" ]] || error "Unsupported architecture: $arch"
[[ "$systemd" == "yes" ]] || error "Cannot find systemd."

log "System verified: $distro ($arch)"

# ============================================================================
# INSTALLING - Install the uc CLI tool
# ============================================================================
CURRENT_CATEGORY="installing"
progress "Installing Uncloud CLI..."
stream_cmd bash -c 'curl -fsS https://get.uncloud.run/install.sh | sh'
log "Uncloud CLI installed"

# ============================================================================
# INITIALIZING - Setup cluster infrastructure
# This is the heavy step: Docker, uncloudd, corrosion, systemd, caddy, DNS
# ============================================================================
CURRENT_CATEGORY="initializing"

bootstrap_key="/root/.ssh/uncloud_bootstrap_key"

progress "Setting up cluster access..."
if [[ ! -f "$bootstrap_key" ]]; then
    ssh-keygen -t ed25519 -f "$bootstrap_key" -N '' -C 'uncloud-bootstrap' > /dev/null
    cat "${bootstrap_key}.pub" >> /root/.ssh/authorized_keys
fi

if "${INSTALL_BIN_DIR}/uc" machine list > /dev/null 2>&1; then
    log "Cluster already initialized"
else
    progress "Initializing cluster infrastructure..."
    stream_cmd "${INSTALL_BIN_DIR}/uc" machine init root@localhost -i "$bootstrap_key"
    log "Cluster initialized"
fi

# ============================================================================
# DEPLOYING - Deploy the uncloud-api service
# ============================================================================
CURRENT_CATEGORY="deploying"

# Remove existing service if present
if "${INSTALL_BIN_DIR}/uc" service inspect "$UNCLOUD_API_CONTAINER" > /dev/null 2>&1; then
    progress "Updating ${UNCLOUD_API_CONTAINER}..."
    stream_cmd "${INSTALL_BIN_DIR}/uc" rm "$UNCLOUD_API_CONTAINER"
else
    progress "Deploying ${UNCLOUD_API_CONTAINER}..."
fi

# Ensure Caddy reverse proxy is deployed for HTTPS routing
if "${INSTALL_BIN_DIR}/uc" service inspect caddy > /dev/null 2>&1; then
    log "Caddy already deployed"
else
    progress "Deploying Caddy reverse proxy..."
    stream_cmd bash -c "yes | ${INSTALL_BIN_DIR}/uc caddy deploy"
    log "Caddy deployed"
fi

stream_cmd "${INSTALL_BIN_DIR}/uc" run \
    --name "$UNCLOUD_API_CONTAINER" \
    --pull always \
    -p 8080/https \
    -e "UNCLOUD_API_KEY=${UNCLOUD_API_KEY}" \
    -v /run/uncloud/uncloud.sock:/run/uncloud/uncloud.sock \
    "$UNCLOUD_API_IMAGE"
log "API service deployed"

# ============================================================================
# READY - Cluster is ready, output the endpoint
# ============================================================================
CURRENT_CATEGORY="ready"
progress "Getting cluster endpoint..."

service_url=$("${INSTALL_BIN_DIR}/uc" service ls | grep "^${UNCLOUD_API_CONTAINER}" | grep -oE 'https://[^ ]+' || true)
if [[ -n "$service_url" ]]; then
    echo "[api_url] ${service_url}"
    log "Cluster ready at ${service_url}"
else
    warning "Could not retrieve endpoint URL"
    log "Cluster provisioned"
fi
