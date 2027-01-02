#!/usr/bin/env bash
#
# Copyright © Mage-OS. All rights reserved.
# See LICENSE for license details.
#
# Composer version-guard test (PR #43 review).
#
# The Roles packages require the Company core at `~1.1.0` — the minor that
# introduced BaseRolePermissions / ActiveMemberRole. Two properties must hold,
# and both are asserted here so a later loosening of the constraint fails CI.
#
# Why `~1.1.0` (>=1.1.0 <1.2.0) and not `^1.1`:
#   The suite ships every package in lockstep with an explicit `version` field.
#   The previously released core declared `branch-alias: dev-main: 1.x-dev`, so
#   an installed `dev-main` core presents as `1.9999999-dev` and SATISFIES any
#   `^1.y` constraint. That let `composer update 'mage-os/module-b2b-company-*'`
#   bump only the Roles packages while leaving the old core locked at dev-main —
#   DI then fatals on the missing classes. A minor-locked `~1.1.0` excludes that
#   dev-main ceiling, so the partial update is forced to upgrade the core too or
#   fail with an actionable message.
#
# Assertions:
#   1. POSITIVE — the suite's own packages resolve together (Company is 1.1.x).
#   2. NEGATIVE — pairing the new Roles packages with a 1.0.x Company core is
#      REJECTED outright.
#   3. UPGRADE  — starting from a previous-release lock (Company dev-main), a
#      partial `composer update` of only the Roles packages must NOT leave the
#      old core in place: it either upgrades the core or fails resolution.
set -uo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
PACKAGES="${REPO_ROOT}/packages"
MAGEOS_URL="https://repo.mage-os.org/"

[ -d "${PACKAGES}/module-b2b-company-roles" ] || { echo "packages/ not found at ${PACKAGES}"; exit 2; }

fail() { echo "FAIL: $*"; exit 1; }

resolve() { # $1 = project dir → prints plan, returns composer's exit code
    (cd "$1" && composer update --dry-run --no-install --ignore-platform-reqs -n) 2>&1
}

WORK="$(mktemp -d)"; trap 'rm -rf "$WORK"' EXIT

# --- 1. POSITIVE: the suite resolves, Company at 1.1.0 ----------------------
POS="${WORK}/positive"; mkdir -p "$POS"
cat > "${POS}/composer.json" <<JSON
{
    "name": "mageos/b2b-version-guard-positive",
    "minimum-stability": "dev",
    "prefer-stable": true,
    "repositories": {
        "mageos": {"type": "composer", "url": "${MAGEOS_URL}"},
        "b2b": {"type": "path", "url": "${PACKAGES}/*"}
    },
    "require": {
        "mage-os/module-b2b-company-roles": "@dev",
        "mage-os/module-b2b-company-roles-graphql": "@dev"
    }
}
JSON
echo "== Positive: Roles packages resolve against the in-tree Company =="
POS_OUT="$(resolve "${POS}")"; POS_RC=$?
echo "${POS_OUT}" | grep -E 'mage-os/module-b2b-company(-roles)?(-graphql)? ' || true
[ ${POS_RC} -eq 0 ] || { echo "${POS_OUT}"; fail "the suite's own packages did not resolve together"; }
echo "${POS_OUT}" | grep -Eq 'mage-os/module-b2b-company .*1\.1\.' \
    || fail "Company did not resolve to a 1.1.x version (explicit \`version\` field missing?)"
echo "PASS: suite resolves; Company is 1.1.x."

# --- 2. NEGATIVE: new Roles + a 1.0.x core is rejected ----------------------
NEG="${WORK}/negative"; mkdir -p "$NEG"
cat > "${NEG}/composer.json" <<JSON
{
    "name": "mageos/b2b-version-guard-negative",
    "minimum-stability": "dev",
    "prefer-stable": true,
    "repositories": {
        "mageos": {"type": "composer", "url": "${MAGEOS_URL}"},
        "b2b": {"type": "path", "url": "${PACKAGES}/*"},
        "old-core": {"type": "package", "package": {
            "name": "mage-os/module-b2b-company", "version": "1.0.0", "type": "magento2-module"
        }}
    },
    "require": {
        "mage-os/module-b2b-company": "1.0.0",
        "mage-os/module-b2b-company-roles": "@dev"
    }
}
JSON
echo "== Negative: Roles must refuse a 1.0.0 Company core =="
NEG_OUT="$(resolve "${NEG}")"; NEG_RC=$?
if [ ${NEG_RC} -eq 0 ]; then
    echo "${NEG_OUT}"
    fail "Composer accepted the new Roles packages against a 1.0.0 core — the version guard is missing."
fi
echo "${NEG_OUT}" | grep -Eq 'mage-os/module-b2b-company .*(~1\.1|\^1\.1|does not match)' \
    || { echo "${NEG_OUT}"; fail "resolution failed, but not on the Company version constraint (unexpected reason)"; }
echo "PASS: incompatible 1.0.0 core rejected on the version constraint."

# --- 3. UPGRADE: a previous-release lock must not survive a partial Roles update -
# Synthesize the previously released suite: no explicit version, the shipped
# `dev-main: 1.x-dev` alias, loose inter-package constraints.
OLD="${WORK}/old-packages"
mkdir -p "${OLD}/company" "${OLD}/roles" "${OLD}/rolesgql"
cat > "${OLD}/company/composer.json"  <<'J'
{"name":"mage-os/module-b2b-company","type":"magento2-module","extra":{"branch-alias":{"dev-main":"1.x-dev"}}}
J
cat > "${OLD}/roles/composer.json"    <<'J'
{"name":"mage-os/module-b2b-company-roles","type":"magento2-module","require":{"mage-os/module-b2b-company":"*"},"extra":{"branch-alias":{"dev-main":"1.x-dev"}}}
J
cat > "${OLD}/rolesgql/composer.json" <<'J'
{"name":"mage-os/module-b2b-company-roles-graphql","type":"magento2-module","require":{"mage-os/module-b2b-company":"*","mage-os/module-b2b-company-roles":"*"},"extra":{"branch-alias":{"dev-main":"1.x-dev"}}}
J

UPG="${WORK}/upgrade"; mkdir -p "$UPG"
write_project() { # $1 = path-repo glob for the b2b packages
cat > "${UPG}/composer.json" <<JSON
{
    "name": "mageos/b2b-version-guard-upgrade",
    "minimum-stability": "dev",
    "prefer-stable": true,
    "repositories": {
        "mageos": {"type": "composer", "url": "${MAGEOS_URL}"},
        "b2b": {"type": "path", "url": "$1", "options": {"symlink": false}}
    },
    "require": {
        "mage-os/module-b2b-company": "@dev",
        "mage-os/module-b2b-company-roles": "@dev",
        "mage-os/module-b2b-company-roles-graphql": "@dev"
    }
}
JSON
}

echo "== Upgrade: previous-release lock (Company dev-main) + partial Roles update =="
write_project "${OLD}/*"
(cd "${UPG}" && composer update --no-install --ignore-platform-reqs -n) >/dev/null 2>&1 \
    || fail "could not build the previous-release lock fixture"
LOCKED="$(php -r '$l=json_decode(file_get_contents($argv[1]),true);foreach($l["packages"]as$p){if($p["name"]==="mage-os/module-b2b-company")echo $p["version"];}' "${UPG}/composer.lock")"
[ "${LOCKED}" = "dev-main" ] || fail "fixture did not lock the core at dev-main (got '${LOCKED}')"

# Now point at the in-tree (new) packages and update ONLY the Roles packages.
write_project "${PACKAGES}/*"
UPG_OUT="$(cd "${UPG}" && composer update \
    'mage-os/module-b2b-company-roles' 'mage-os/module-b2b-company-roles-graphql' \
    --dry-run --no-install --ignore-platform-reqs -n 2>&1)"; UPG_RC=$?
echo "${UPG_OUT}" | grep -iE 'company|problem|does not match|argument for the update' | head -12

if [ ${UPG_RC} -ne 0 ]; then
    echo "${UPG_OUT}" | grep -Eq 'mage-os/module-b2b-company .*(~1\.1|does not match|fixed to)' \
        || { echo "${UPG_OUT}"; fail "partial update failed, but not on the Company version constraint"; }
    echo "PASS: partial Roles update refuses the stale dev-main core (forces a full upgrade)."
elif echo "${UPG_OUT}" | grep -Eqi 'Upgrading mage-os/module-b2b-company \(|Updating mage-os/module-b2b-company \('; then
    echo "PASS: partial Roles update pulled the core up to a compatible 1.1.x."
else
    echo "${UPG_OUT}"
    fail "partial Roles update left the old dev-main core in place (the upgrade hole is open)."
fi

echo "All Composer version-guard assertions passed."
