#!/usr/bin/env bash
# Run on the shared VPS only after joint release approval. Default is read-only.
set +x
set +v
set -euo pipefail
umask 077

help_fail() { printf '%s\n' "$1" >&2; return 1; }

help_check_path() {
    [[ "$1" = /* && "$(realpath -m -- "$1")" = "$1" ]] || help_fail 'Noncanonical or symlinked private path.'
}

help_check_dir() {
    help_check_path "$1" || return 1
    [[ -d "$1" && "$(stat -c '%u:%g:%a' -- "$1")" = "$2:$3:$4" ]] || help_fail 'Unexpected private directory owner or mode.'
}

help_check_absent() {
    [[ ! -e "$1" && ! -L "$1" ]] || help_fail 'Credential destination already exists; refusing rotation.'
}

help_provision_pair() (
    set -euo pipefail
    umask 077
    local token="$1" credential="$2" owner="$3" group="$4"
    local token_tmp='' credential_tmp='' token_linked=0 credential_linked=0 success=0
    help_check_path "$token" || exit 1
    help_check_path "$credential" || exit 1
    help_check_absent "$token" || exit 1
    help_check_absent "$credential" || exit 1
    cleanup() {
        if [[ "$success" = 0 ]]; then
            if [[ "$token_linked" = 1 && "$token" -ef "$token_tmp" ]]; then rm -- "$token"; fi
            if [[ "$credential_linked" = 1 && "$credential" -ef "$credential_tmp" ]]; then rm -- "$credential"; fi
        fi
        if [[ -n "$token_tmp" ]]; then rm -f -- "$token_tmp"; fi
        if [[ -n "$credential_tmp" ]]; then rm -f -- "$credential_tmp"; fi
    }
    trap cleanup EXIT
    trap 'exit 1' HUP INT TERM
    token_tmp=$(mktemp "$(dirname -- "$token")/.help-token.XXXXXXXX") || exit 1
    credential_tmp=$(mktemp "$(dirname -- "$credential")/.help-credential.XXXXXXXX") || exit 1
    openssl rand -hex 32 | tr -d '\n' > "$token_tmp" || exit 1
    if [[ "$(wc -c < "$token_tmp")" != 64 ]] || ! LC_ALL=C grep -Eq '^[0-9a-f]{64}$' "$token_tmp"; then help_fail 'Invalid generated credential.'; exit 1; fi
    local hash
    hash=$(sha256sum -- "$token_tmp") || exit 1
    hash=${hash%% *}
    printf '{"credentials":[{"tokenHash":"%s","publicKey":14,"profile":"shopsbox-owner","permissions":["read-progress","write-help-event"]}]}\n' "$hash" > "$credential_tmp" || exit 1
    chown "$owner:$group" -- "$token_tmp" "$credential_tmp" || exit 1
    chmod 0640 -- "$token_tmp" "$credential_tmp" || exit 1
    # Hard links publish complete files atomically and never replace an existing destination.
    ln -- "$token_tmp" "$token" || exit 1
    token_linked=1
    ln -- "$credential_tmp" "$credential" || exit 1
    credential_linked=1
    [[ "$(stat -c '%u:%g:%a:%s' -- "$token")" = "$owner:$group:640:64" ]] || exit 1
    [[ "$(stat -c '%u:%g:%a' -- "$credential")" = "$owner:$group:640" ]] || exit 1
    cmp -s -- "$token" "$token_tmp" || exit 1
    cmp -s -- "$credential" "$credential_tmp" || exit 1
    success=1
)

help_main() {
    local mode="${1:---check}"
    [[ $# -le 1 && ( "$mode" = --check || "$mode" = --apply ) ]] || help_fail 'Usage: provision-shopsbox-help.sh [--check|--apply]'
    [[ "$(id -u)" = 0 ]] || help_fail 'Run as root on the shared VPS.'
    local shop=/srv/apps/shopsbox/backend/var/private
    local provider=/srv/apps/sitewidget/runtime/private
    local token="$shop/sitewidget-help-token" credential="$provider/help-gateway-credentials.json"
    for command in realpath stat openssl sha256sum mktemp flock; do command -v "$command" >/dev/null || help_fail 'Required server utility unavailable.'; done
    help_check_dir "$shop" 33 33 700
    help_check_path "$provider"
    help_check_absent "$token"
    help_check_absent "$credential"
    if [[ -e "$provider" ]]; then help_check_dir "$provider" 0 33 750; fi
    if [[ "$mode" = --check ]]; then
        printf '%s\n' 'Private paths checked; no files created. Missing provider private directory will be created only during approved apply.'
        return
    fi
    exec 9>/run/lock/sitewidget-help-provision.lock
    flock -n 9 || help_fail 'Another help credential provision is running.'
    if [[ ! -e "$provider" ]]; then
        mkdir -- "$provider"
        chown 0:33 -- "$provider"
        chmod 0750 -- "$provider"
    fi
    help_check_dir "$provider" 0 33 750
    help_provision_pair "$token" "$credential" 0 33
    printf '%s\n' 'Scoped credential pair created and checked; no profile, environment, migration or feature activation performed.'
}

if [[ "${BASH_SOURCE[0]}" = "$0" ]]; then help_main "$@"; fi
