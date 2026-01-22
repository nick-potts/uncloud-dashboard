#!/usr/bin/env bash

set -euo pipefail

# Usage: UNCLOUD_API_KEY=xxx provision-cluster.sh <ssh_user>@<host> [ssh_key_path]
# Outputs structured log lines for streaming: [category] message
#
# Required environment variables:
#   UNCLOUD_API_KEY - API key for the uncloud-api service

TARGET="${1:?Usage: provision-cluster.sh user@host [ssh_key_path]}"
SSH_KEY="${2:-}"

UNCLOUD_API_KEY="${UNCLOUD_API_KEY:?UNCLOUD_API_KEY environment variable is required}"

SSH_OPTS="-o StrictHostKeyChecking=no -o UserKnownHostsFile=/dev/null -o ConnectTimeout=30 -o BatchMode=yes -o LogLevel=ERROR"
if [[ -n "$SSH_KEY" ]]; then
    SSH_OPTS="$SSH_OPTS -i $SSH_KEY"
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REMOTE_SCRIPT="${SCRIPT_DIR}/provision-cluster-remote.sh"

# Run the remote script on the server in a single SSH session
echo "[connecting] ⏳ Connecting to $TARGET..."
ssh $SSH_OPTS "$TARGET" bash -s -- "$UNCLOUD_API_KEY" < "$REMOTE_SCRIPT"
