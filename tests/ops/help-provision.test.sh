#!/usr/bin/env bash
set -euo pipefail
source "$(dirname -- "$0")/../../tools/provision-shopsbox-help.sh"
fixture=$(mktemp -d)
trap 'rm -rf -- "$fixture"' EXIT
mkdir "$fixture/shop" "$fixture/provider"
uid=$(id -u); gid=$(id -g)
help_provision_pair "$fixture/shop/token" "$fixture/provider/credential.json" "$uid" "$gid"
[[ "$(wc -c < "$fixture/shop/token")" = 64 ]]
hash=$(sha256sum "$fixture/shop/token");hash=${hash%% *}
grep -Fq '"tokenHash":"'"$hash"'"' "$fixture/provider/credential.json"
grep -Fq '"publicKey":14,"profile":"shopsbox-owner","permissions":["read-progress","write-help-event"]' "$fixture/provider/credential.json"
before=$(sha256sum "$fixture/shop/token" "$fixture/provider/credential.json")
if (set -e;help_provision_pair "$fixture/shop/token" "$fixture/provider/credential.json" "$uid" "$gid") 2>/dev/null;then exit 1;fi
[[ "$before" = "$(sha256sum "$fixture/shop/token" "$fixture/provider/credential.json")" ]]
ln -s "$fixture/shop/token" "$fixture/shop/alias"
if (set -e;help_check_path "$fixture/shop/alias") 2>/dev/null;then exit 1;fi
[[ "$(find "$fixture" -name '.help-*' | wc -l)" = 0 ]]
mkdir "$fixture/failed-shop" "$fixture/failed-provider"
ln() { if [[ "${*: -1}" = "$fixture/failed-provider/credential.json" ]]; then return 1; fi; command ln "$@"; }
if (set -e;help_provision_pair "$fixture/failed-shop/token" "$fixture/failed-provider/credential.json" "$uid" "$gid") 2>/dev/null;then exit 1;fi
unset -f ln
[[ ! -e "$fixture/failed-shop/token" && ! -e "$fixture/failed-provider/credential.json" ]]
[[ "$(find "$fixture" -name '.help-*' | wc -l)" = 0 ]]
printf '%s\n' 'PASS: private credential pair, exact-byte digest, permissions, no-clobber, symlink rejection and temporary-file cleanup.'
