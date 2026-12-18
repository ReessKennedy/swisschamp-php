#!/usr/bin/env bash

champ_ssh() {
  local host=$1 ssh_user=$2 ssh_port=$3 auth=$4 password=$5 identity_file=$6
  shift 6

  local ssh_args=(-tt -p "$ssh_port")
  if [[ "$auth" == "key" && -n "$identity_file" ]]; then
    ssh_args+=(-i "$identity_file" -o IdentitiesOnly=yes)
  fi
  if [[ "$auth" == "password_file" ]]; then
    command -v sshpass >/dev/null 2>&1 || { printf 'password_file auth requires sshpass. Install it, or use auth = "password" for an interactive prompt.\n' >&2; return 1; }
    SSHPASS="$password" sshpass -e ssh "${ssh_args[@]}" -- "$ssh_user@$host" "$@"
  else
    ssh "${ssh_args[@]}" -- "$ssh_user@$host" "$@"
  fi
}
