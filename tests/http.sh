#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."

php -S 127.0.0.1:8711 -t public public/router.php >/tmp/lan-desk-http.log 2>&1 &
server=$!
trap 'kill "$server" 2>/dev/null || true' EXIT

base=http://127.0.0.1:8711
for attempt in {1..30}; do
  if curl -fsS "$base/api/stations" >/dev/null 2>&1; then break; fi
  sleep 0.2
done

curl -fsS "$base/" | grep -q 'ArenaDesk CRM'
player=$(curl -fsS -H 'Content-Type: application/json' -d "{\"name\":\"HTTP Demo\",\"email\":\"http$(date +%s%N)@example.com\"}" "$base/api/members")
member=$(printf '%s' "$player" | php -r '$v=json_decode(stream_get_contents(STDIN),true); echo $v["id"];')
session=$(curl -fsS -H 'Content-Type: application/json' -d "{\"member_id\":$member,\"station_id\":1}" "$base/api/sessions")
sessionId=$(printf '%s' "$session" | php -r '$v=json_decode(stream_get_contents(STDIN),true); echo $v["id"];')
code=$(curl -s -o /dev/null -w '%{http_code}' -H 'Content-Type: application/json' -d "{\"member_id\":$member,\"station_id\":2}" "$base/api/sessions")
test "$code" = 409
curl -fsS -H 'Content-Type: application/json' -d '{}' "$base/api/sessions/$sessionId/end" |
  php -r '$v=json_decode(stream_get_contents(STDIN),true); if ($v["ended_at"]===null || $v["total_fils"]<=0) exit(1);'
echo 'HTTP checks passed.'
