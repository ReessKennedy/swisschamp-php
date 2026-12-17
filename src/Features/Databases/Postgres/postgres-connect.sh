#!/usr/bin/env bash
set -euo pipefail

if [[ $# -ne 9 ]]; then
  printf 'Usage: postgres-connect.sh HOST SSH_USER SSH_PORT AUTH PASSWORD IDENTITY_FILE CONTAINER PG_USER PG_DATABASE\n' >&2
  exit 2
fi

host=$1 ssh_user=$2 ssh_port=$3 auth=$4 password=$5 identity_file=$6 container=$7 pg_user=$8 pg_database=$9

quote_remote() {
  local value=${1//\'/\'"\'"\'}
  printf "'%s'" "$value"
}

remote_command='docker exec -it'
for value in "$container" psql -X -U "$pg_user" -d "$pg_database"; do
  remote_command+=" $(quote_remote "$value")"
done

ssh_args=(-tt -p "$ssh_port")
if [[ "$auth" == "key" && -n "$identity_file" ]]; then
  ssh_args+=(-i "$identity_file" -o IdentitiesOnly=yes)
fi
if [[ "$auth" == "password_file" ]]; then
  command -v sshpass >/dev/null 2>&1 || { printf 'password_file auth requires sshpass. Install it, or use auth = "password" for an interactive prompt.\n' >&2; exit 1; }
  SSHPASS="$password" sshpass -e ssh "${ssh_args[@]}" -- "$ssh_user@$host" "$remote_command"
else
  ssh "${ssh_args[@]}" -- "$ssh_user@$host" "$remote_command"
fi
