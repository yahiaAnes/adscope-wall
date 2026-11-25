#!/usr/bin/env bash
# Prove the OAuth state round-trip works when the callback lands on the SAME
# host that started the login (the condition production currently violates).
set -uo pipefail

BASE=${1:-http://127.0.0.1:8150}
JAR=$(mktemp)
trap 'rm -f "$JAR"' EXIT

echo "== 1. Start login, keep the session cookie =="
LOC=$(curl -s -c "$JAR" -o /dev/null -w '%{redirect_url}' -H 'Accept: text/html' "$BASE/api/auth/google/redirect")
STATE=$(printf '%s' "$LOC" | python3 -c "import sys,urllib.parse as u; print(u.parse_qs(u.urlparse(sys.stdin.read().strip()).query).get('state',[''])[0])")
echo "   state sent to Google: ${STATE:0:16}..."
echo "   cookies stored: $(grep -c adscopewall "$JAR" 2>/dev/null || echo 0)"

echo "== 2. Callback on the SAME host, sending the cookie back =="
CODE=$(curl -s -b "$JAR" -o /tmp/cb_body -w '%{http_code}' -H 'Accept: text/html' \
  "$BASE/api/auth/google/callback?code=bogus&state=$STATE")
echo "   HTTP $CODE"
echo -n "   page says: "
grep -oE '<h1>[^<]*</h1>' /tmp/cb_body | head -1
echo -n "   is it the 'expired session' page? "
grep -q 'انتهت صلاحية الجلسة' /tmp/cb_body && echo "NO - good, state was found" || echo "yes - state was lost"

echo
echo "== Interpretation =="
echo "   Same host + cookie  -> state found, fails later at Google's token endpoint"
echo "                          (expected here: the code 'bogus' is fake)"
echo "   Different host      -> state lost, shows the 'expired session' page"
rm -f /tmp/cb_body
