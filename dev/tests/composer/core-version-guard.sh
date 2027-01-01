#!/usr/bin/env bash
#
# Copyright © Mage-OS. All rights reserved.
# See LICENSE for license details.
#
# Composer version-guard test (PR #43 review).
#
# The Roles packages require the Company core at `^1.1` — the minor that
# introduced BaseRolePermissions / ActiveMemberRole. Because the packages are
# consumed as path repositories (in the store and in CI), an explicit `version`
# field on each package is what makes that constraint resolvable and enforceable
# regardless of git checkout state (a detached PR merge ref would otherwise be
# guessed as `dev-<sha>`, which no `^1.x` constraint matches).
#
# This asserts two things, so a later loosening of the constraint fails CI:
#   1. POSITIVE — the suite's own packages resolve together (Company is 1.1.0,
#      which satisfies the Roles packages' `^1.1`).
#   2. NEGATIVE — pairing the new Roles packages with a 1.0.x Company core is
#      REJECTED, so a partial upgrade can never silently leave the old core in
#      place (DI would then fatal on the missing classes).
set -uo pipefail

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/../../.." && pwd)"
PACKAGES="${REPO_ROOT}/packages"
MAGEOS_URL="https://repo.mage-os.org/"

[ -d "${PACKAGES}/module-b2b-company-roles" ] || { echo "packages/ not found at ${PACKAGES}"; exit 2; }

fail() { echo "FAIL: $*"; exit 1; }

resolve() { # $1 = project dir → prints plan, returns composer's exit code
    (cd "$1" && composer update --dry-run --no-install --ignore-platform-reqs -n) 2>&1
}

# --- 1. POSITIVE: the suite resolves, Company at 1.1.0 ----------------------
POS="$(mktemp -d)"; trap 'rm -rf "$POS" "${NEG:-}"' EXIT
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
NEG="$(mktemp -d)"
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
echo "${NEG_OUT}" | grep -Eq 'mage-os/module-b2b-company .*(\^1\.1|does not match)' \
    || { echo "${NEG_OUT}"; fail "resolution failed, but not on the Company ^1.1 constraint (unexpected reason)"; }
echo "PASS: incompatible 1.0.0 core rejected on the ^1.1 constraint."

echo "All Composer version-guard assertions passed."
