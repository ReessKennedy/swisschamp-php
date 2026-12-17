#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 7 ]]; then
  printf 'Usage: postgres-connect.sh HOST SSH_USER SSH_PORT IDENTITY_FILE CONTAINER PG_USER PG_DATABASE\n' >&2
  exit 2
fi

host=$1 ssh_user=$2 ssh_port=$3 identity_file=$4 container=$5 pg_user=$6 pg_database=$7

quote_remote() {
  local value=${1//\'/\'"\'"\'}
  printf "'%s'" "$value"
}

remote_command='docker exec -it'
for value in "$container" psql -X -U "$pg_user" -d "$pg_database"; do
  remote_command+=" $(quote_remote "$value")"
done

ssh_args=(-tt -p "$ssh_port")
if [[ -n "$identity_file" ]]; then
  ssh_args+=(-i "$identity_file" -o IdentitiesOnly=yes)
fi
ssh "${ssh_args[@]}" -- "$ssh_user@$host" "$remote_command"
