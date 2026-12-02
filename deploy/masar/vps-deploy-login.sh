#!/bin/bash
# Deploy the Masar login enhancement on the VPS (backend device fns + static patch, GATED).
# Safe: backs up, verifies app still serves, auto-reverts backend on failure.
set -u
CB=$(date +%s)
BASE="https://raw.githubusercontent.com/banyan-global/bonyan-hr-staff-registry/main/deploy/masar"
CODEGS="/opt/masar/app/app/Code.gs"
PUB="/opt/masar/public_html"

echo "== download =="
curl -fsSL "$BASE/patch-devices.js?cb=$CB" -o /tmp/patch-devices.js || { echo "ERR dl devices"; exit 1; }
curl -fsSL "$BASE/masar-login-patch.js?cb=$CB" -o /tmp/masar-login-patch.js || { echo "ERR dl login"; exit 1; }
curl -fsSL "$BASE/patch-apphtml-loader.js?cb=$CB" -o /tmp/patch-apphtml-loader.js || { echo "ERR dl loader"; exit 1; }
echo "sizes: $(wc -c </tmp/patch-devices.js) $(wc -c </tmp/masar-login-patch.js) $(wc -c </tmp/patch-apphtml-loader.js)"

echo "== backend device fns =="
node /tmp/patch-devices.js "$CODEGS" apply || { echo "ERR patch-devices"; exit 1; }

echo "== restart + verify =="
systemctl restart masar; sleep 5
ACT=$(systemctl is-active masar)
ROOT=$(curl -s -m 10 -o /dev/null -w '%{http_code}' http://127.0.0.1:3000/ || echo 000)
HELLO=$(curl -s -m 10 -X POST -H 'Content-Type: text/plain' --data '{"action":"rpc","fn":"deviceHello","args":["x"],"ten":""}' http://127.0.0.1:3000/exec | head -c 120)
echo "ACTIVE=$ACT ROOT=$ROOT"
echo "HELLO_RESP=$HELLO"
if [ "$ROOT" != "200" ]; then
  echo "!! app not healthy after backend patch -> REVERTING"
  node /tmp/patch-devices.js "$CODEGS" revert
  systemctl restart masar; sleep 4
  echo "reverted ACTIVE=$(systemctl is-active masar) ROOT=$(curl -s -m10 -o /dev/null -w '%{http_code}' http://127.0.0.1:3000/)"
  exit 2
fi

echo "== static login patch =="
mkdir -p "$PUB/assets"
cp /tmp/masar-login-patch.js "$PUB/assets/masar-login-patch.js"
node /tmp/patch-apphtml-loader.js "$PUB/index.html" apply
[ -f "$PUB/app.html" ] && node /tmp/patch-apphtml-loader.js "$PUB/app.html" apply
echo "asset=$(wc -c <"$PUB/assets/masar-login-patch.js") bytes"
echo "DEPLOY_DONE (gated: add ?mxlogin=1 to test)"
