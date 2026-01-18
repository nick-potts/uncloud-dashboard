#!/usr/bin/env bash

set -uo pipefail

# Usage: provision-cluster.sh <ssh_user>@<host> [ssh_key_path]
# Outputs structured log lines for streaming: [category] message

TARGET="${1:?Usage: provision-cluster.sh user@host [ssh_key_path]}"
SSH_KEY="${2:-}"

# Current category for structured output (defined early for trap)
CURRENT_CATEGORY="init"

# Error handler for trap
handle_error() {
    local exit_code=$?
    echo "[${CURRENT_CATEGORY}] ❌ Script failed at line $1: $2 (exit code: $exit_code)" >&2
    exit $exit_code
}

trap 'handle_error $LINENO "$BASH_COMMAND"' ERR

INSTALL_BIN_DIR=${INSTALL_BIN_DIR:-/usr/local/bin}
INSTALL_SYSTEMD_DIR=${INSTALL_SYSTEMD_DIR:-/etc/systemd/system}

UNCLOUD_GITHUB_URL="https://github.com/psviderski/uncloud"
UNCLOUD_VERSION=${UNCLOUD_VERSION:-latest}
UNCLOUD_VERSION=${UNCLOUD_VERSION#v}
UNCLOUD_USER="uncloud"
UNCLOUD_DATA_DIR=${UNCLOUD_DATA_DIR:-/var/lib/uncloud}

CORROSION_GITHUB_URL="https://github.com/psviderski/corrosion"
CORROSION_VERSION=${CORROSION_VERSION:-v0.2.2}

DOCKER_DAEMON_CONFIG_FILE=${DOCKER_DAEMON_CONFIG_FILE:-/etc/docker/daemon.json}
DOCKER_DAEMON_CONFIG='{
  "features": {
    "containerd-snapshotter": true
  },
  "live-restore": true
}'

SSH_OPTS="-o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=30 -o BatchMode=yes -o LogLevel=ERROR"
if [[ -n "$SSH_KEY" ]]; then
    SSH_OPTS="$SSH_OPTS -i $SSH_KEY"
fi

# Structured logging functions
log() {
    echo "[${CURRENT_CATEGORY}] ✓ $1"
}

progress() {
    echo "[${CURRENT_CATEGORY}] ⏳ $1"
}

warning() {
    echo "[${CURRENT_CATEGORY}] ⚠️ $1"
}

error() {
    echo "[${CURRENT_CATEGORY}] ❌ $1" >&2
    exit 1
}

output() {
    # For command output lines
    echo "[${CURRENT_CATEGORY}:output] $1"
}

ssh_run() {
    ssh $SSH_OPTS "$TARGET" "$@" 2>&1
}

ssh_run_stream() {
    # Run command and stream output with category prefix
    ssh $SSH_OPTS "$TARGET" "$@" 2>&1 | while IFS= read -r line; do
        output "$line"
    done
    return "${PIPESTATUS[0]}"
}

command_exists_remote() {
    ssh_run "command -v $1" >/dev/null 2>&1
}

# ============================================================================
# VERIFYING
# ============================================================================
verify_system() {
    CURRENT_CATEGORY="verifying"

    progress "Connecting to $TARGET..."
    if ! ssh_run "echo ok" > /dev/null; then
        error "Cannot connect to $TARGET"
    fi
    log "SSH connection established"

    progress "Checking system requirements..."

    local os
    os=$(ssh_run "uname -s")
    if [[ "$os" != "Linux" ]]; then
        error "Uncloud requires Linux. Your system ($os) is not supported."
    fi

    local arch
    arch=$(ssh_run "uname -m")
    if [[ "$arch" != "x86_64" && "$arch" != "aarch64" ]]; then
        error "Uncloud requires amd64 or arm64 architecture. Your system ($arch) is not supported."
    fi

    if ! ssh_run "test -d /run/systemd/system"; then
        error "Cannot find systemd. Uncloud supports only systemd-based Linux systems."
    fi

    local distro
    distro=$(ssh_run "cat /etc/os-release | grep ^ID= | cut -d= -f2 | tr -d '\"'" || echo "unknown")
    log "System verified: $distro ($arch)"
}

# ============================================================================
# INSTALLING
# ============================================================================
install_docker() {
    CURRENT_CATEGORY="installing"

    progress "Checking for Docker..."
    if command_exists_remote dockerd; then
        log "Docker is already installed"

        local driver_status
        driver_status=$(ssh_run "docker info -f '{{ .DriverStatus }}'" 2>/dev/null || echo "")
        if [[ "$driver_status" == *"io.containerd.snapshotter"* ]]; then
            log "Containerd image store is enabled"
        else
            warning "Docker installed without containerd image store (recommended for Uncloud)"
        fi
        return
    fi

    progress "Installing Docker..."
    ssh_run_stream 'curl -fsSL https://get.docker.com | sh'

    progress "Configuring Docker daemon..."
    ssh_run "mkdir -p $(dirname ${DOCKER_DAEMON_CONFIG_FILE})"
    ssh_run "cat > ${DOCKER_DAEMON_CONFIG_FILE}" <<< "$DOCKER_DAEMON_CONFIG"
    ssh_run "systemctl restart docker"

    log "Docker installed and configured"
}

create_uncloud_user() {
    CURRENT_CATEGORY="installing"

    progress "Creating uncloud user..."
    if ssh_run "id ${UNCLOUD_USER}" &> /dev/null; then
        log "User '${UNCLOUD_USER}' already exists"
    else
        ssh_run "useradd --system --home-dir /nonexistent --shell /usr/sbin/nologin --user-group ${UNCLOUD_USER}"
        log "User '${UNCLOUD_USER}' created"
    fi
}

install_uncloud_binaries() {
    CURRENT_CATEGORY="installing"

    progress "Checking for uncloudd..."
    if ssh_run "test -f ${INSTALL_BIN_DIR}/uncloudd"; then
        log "uncloudd binary already installed"
        return
    fi

    local arch
    arch=$(ssh_run "uname -m")
    local file_arch
    case $arch in
        x86_64) file_arch="amd64" ;;
        aarch64) file_arch="arm64" ;;
        *) error "Unsupported architecture: ${arch}" ;;
    esac

    local uncloudd_url
    local uninstall_url
    if [ "${UNCLOUD_VERSION}" == "latest" ]; then
        uncloudd_url="${UNCLOUD_GITHUB_URL}/releases/latest/download/uncloudd_linux_${file_arch}.tar.gz"
        uninstall_url="https://raw.githubusercontent.com/psviderski/uncloud/refs/heads/main/scripts/uninstall.sh"
    else
        uncloudd_url="${UNCLOUD_GITHUB_URL}/releases/download/v${UNCLOUD_VERSION}/uncloudd_linux_${file_arch}.tar.gz"
        uninstall_url="https://raw.githubusercontent.com/psviderski/uncloud/refs/tags/v${UNCLOUD_VERSION}/scripts/uninstall.sh"
    fi

    progress "Downloading uncloudd from ${uncloudd_url}..."
    ssh_run "curl -fsSL '${uncloudd_url}' | tar -xzf - -C /tmp && install /tmp/uncloudd ${INSTALL_BIN_DIR}/uncloudd"
    log "uncloudd binary installed"

    progress "Downloading uninstall script..."
    ssh_run "curl -fsSL -o /tmp/uninstall.sh '${uninstall_url}' && install /tmp/uninstall.sh ${INSTALL_BIN_DIR}/uncloud-uninstall"
    log "uncloud-uninstall script installed"
}

install_uncloud_systemd() {
    CURRENT_CATEGORY="installing"

    progress "Creating uncloud systemd service..."
    ssh_run "cat > ${INSTALL_SYSTEMD_DIR}/uncloud.service" << EOF
[Unit]
Description=Uncloud machine daemon
After=network-online.target
Wants=network-online.target

[Service]
Type=notify
ExecStart=${INSTALL_BIN_DIR}/uncloudd
TimeoutStartSec=15
Restart=always
RestartSec=2

NoNewPrivileges=true
ProtectSystem=full
ProtectControlGroups=true
ProtectHome=read-only
ProtectKernelTunables=true
PrivateTmp=true
RestrictAddressFamilies=AF_INET AF_INET6 AF_UNIX AF_NETLINK
RestrictNamespaces=true

[Install]
WantedBy=multi-user.target
EOF

    ssh_run "systemctl daemon-reload && systemctl enable uncloud.service"
    log "uncloud.service created and enabled"
}

install_corrosion() {
    CURRENT_CATEGORY="installing"

    progress "Checking for uncloud-corrosion..."
    if ssh_run "test -f ${INSTALL_BIN_DIR}/uncloud-corrosion"; then
        log "uncloud-corrosion binary already installed"
        return
    fi

    local arch
    arch=$(ssh_run "uname -m")

    local corrosion_url
    if [ "${CORROSION_VERSION}" == "latest" ]; then
        corrosion_url="${CORROSION_GITHUB_URL}/releases/latest/download/corrosion-${arch}-unknown-linux-gnu.tar.gz"
    else
        corrosion_url="${CORROSION_GITHUB_URL}/releases/download/${CORROSION_VERSION}/corrosion-${arch}-unknown-linux-gnu.tar.gz"
    fi

    progress "Downloading uncloud-corrosion from ${corrosion_url}..."
    ssh_run "curl -fsSL '${corrosion_url}' | tar -xzf - -C /tmp && install /tmp/corrosion ${INSTALL_BIN_DIR}/uncloud-corrosion"
    log "uncloud-corrosion binary installed"
}

install_corrosion_systemd() {
    CURRENT_CATEGORY="installing"

    progress "Creating uncloud-corrosion systemd service..."
    ssh_run "cat > ${INSTALL_SYSTEMD_DIR}/uncloud-corrosion.service" << EOF
[Unit]
Description=Uncloud gossip-based distributed store
PartOf=uncloud.service

[Service]
Type=simple
ExecStart=${INSTALL_BIN_DIR}/uncloud-corrosion agent -c ${UNCLOUD_DATA_DIR}/corrosion/config.toml
ExecReload=${INSTALL_BIN_DIR}/uncloud-corrosion reload -c ${UNCLOUD_DATA_DIR}/corrosion/config.toml
Restart=always
RestartSec=2
User=${UNCLOUD_USER}
Group=${UNCLOUD_USER}

ProtectSystem=full
PrivateTmp=true
NoNewPrivileges=true
ProtectHome=true
ProtectControlGroups=true
ProtectKernelTunables=true
RestrictAddressFamilies=AF_INET AF_INET6 AF_UNIX
EOF

    ssh_run "systemctl daemon-reload"
    log "uncloud-corrosion.service created"
}

install_uc_cli() {
    CURRENT_CATEGORY="installing"

    progress "Checking for uc CLI..."
    if command_exists_remote uc; then
        log "uc CLI already installed"
        return
    fi

    local arch
    arch=$(ssh_run "uname -m")
    local file_arch
    case $arch in
        x86_64) file_arch="amd64" ;;
        aarch64) file_arch="arm64" ;;
        *) error "Unsupported architecture: ${arch}" ;;
    esac

    local uc_url="${UNCLOUD_GITHUB_URL}/releases/latest/download/uc-linux-${file_arch}"

    progress "Downloading uc CLI..."
    ssh_run "curl -fsSL -o ${INSTALL_BIN_DIR}/uc '${uc_url}' && chmod +x ${INSTALL_BIN_DIR}/uc"
    log "uc CLI installed"
}

# ============================================================================
# BOOTING
# ============================================================================
start_uncloud() {
    CURRENT_CATEGORY="booting"

    progress "Starting uncloud.service..."
    ssh_run "systemctl restart uncloud.service"
    log "Uncloud daemon started"
}

setup_bootstrap_ssh_key() {
    CURRENT_CATEGORY="booting"

    local bootstrap_key="/root/.ssh/uncloud_bootstrap_key"

    progress "Setting up bootstrap SSH key..."
    if ssh_run "test -f ${bootstrap_key}"; then
        log "Bootstrap SSH key already exists"
    else
        ssh_run "ssh-keygen -t ed25519 -f ${bootstrap_key} -N '' -C 'uncloud-bootstrap'"
        ssh_run "cat ${bootstrap_key}.pub >> /root/.ssh/authorized_keys"
        log "Bootstrap SSH key created"
    fi
}

init_cluster() {
    CURRENT_CATEGORY="booting"

    progress "Checking if cluster is already initialized..."
    if ssh_run "uc machine list" > /dev/null 2>&1; then
        log "Cluster already initialized"
        return
    fi

    local bootstrap_key="/root/.ssh/uncloud_bootstrap_key"

    progress "Initializing uncloud cluster..."
    ssh_run_stream "uc machine init root@localhost -i ${bootstrap_key}"
    log "Cluster initialized"
}

# ============================================================================
# MAIN
# ============================================================================

CURRENT_CATEGORY="init"
progress "Provisioning uncloud cluster on $TARGET..."

verify_system
install_docker
create_uncloud_user
install_uncloud_binaries
install_uncloud_systemd
install_corrosion
install_corrosion_systemd
install_uc_cli
start_uncloud
setup_bootstrap_ssh_key
init_cluster

CURRENT_CATEGORY="done"
log "Uncloud cluster provisioned successfully! 🎉"