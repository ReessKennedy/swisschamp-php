#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 6 ]]; then
  printf 'Usage: server-connect.sh HOST SSH_USER SSH_PORT AUTH PASSWORD IDENTITY_FILE\n' >&2
  exit 2
fi

source "$(dirname "${BASH_SOURCE[0]}")/../../../Shared/ssh.sh"
champ_ssh "$1" "$2" "$3" "$4" "$5" "$6"
