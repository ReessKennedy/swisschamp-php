#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 9 ]]; then
  printf 'Usage: postgres-connect.sh HOST SSH_USER SSH_PORT AUTH PASSWORD IDENTITY_FILE CONTAINER PG_USER PG_DATABASE\n' >&2
  exit 2
fi

host=$1 ssh_user=$2 ssh_port=$3 auth=$4 password=$5 identity_file=$6 container=$7 pg_user=$8 pg_database=$9
source "$(dirname "${BASH_SOURCE[0]}")/../../../Shared/ssh.sh"

quote_remote() {
  local value=${1//\'/\'"\'"\'}
  printf "'%s'" "$value"
}

remote_command='docker exec -it'
for value in "$container" psql -X -U "$pg_user" -d "$pg_database"; do
  remote_command+=" $(quote_remote "$value")"
done

champ_ssh "$host" "$ssh_user" "$ssh_port" "$auth" "$password" "$identity_file" "$remote_command"
