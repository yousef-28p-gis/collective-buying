#!/usr/bin/env bash

set -Eeuo pipefail

BASE_URL="${1:-}"
REQUESTS="${2:-100}"
CONCURRENCY="${3:-5}"

if [[ -z "$BASE_URL" ]]; then
    echo "Usage: $0 https://staging.example.com 100 5"
    exit 2
fi

if ! [[ "$REQUESTS" =~ ^[0-9]+$ ]] || (( REQUESTS < 1 || REQUESTS > 1000 )); then
    echo "Requests must be between 1 and 1000."
    exit 2
fi

if ! [[ "$CONCURRENCY" =~ ^[0-9]+$ ]] || (( CONCURRENCY < 1 || CONCURRENCY > 10 )); then
    echo "Concurrency must be between 1 and 10."
    exit 2
fi

if [[ "$BASE_URL" != https://* && "$BASE_URL" != http://localhost* && "$BASE_URL" != http://127.0.0.1* ]]; then
    echo "HTTPS is required for non-local targets."
    exit 3
fi

HOST="$(printf '%s' "$BASE_URL" | sed -E 's#^https?://([^/:]+).*#\1#')"

if [[ "$HOST" != "localhost" && "$HOST" != "127.0.0.1" ]]; then
    if [[ ! "$HOST" =~ (staging|stage|test|testing|dev) ]]; then
        echo "Blocked: target hostname must clearly identify a test or staging environment."
        exit 3
    fi
fi

if ! command -v curl >/dev/null 2>&1; then
    echo "curl is required."
    exit 4
fi

TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT

echo "Target: $BASE_URL"
echo "Requests: $REQUESTS"
echo "Concurrency: $CONCURRENCY"
echo "GET requests only."

export BASE_URL TMP_DIR

seq 1 "$REQUESTS" | xargs -P "$CONCURRENCY" -I '{}' \
    bash -c '
        curl -sS -L \
            --max-time 20 \
            -o /dev/null \
            -w "%{http_code} %{time_total}\n" \
            "$BASE_URL" \
            > "$TMP_DIR/result-{}" \
            2> "$TMP_DIR/error-{}" || echo "000 20" > "$TMP_DIR/result-{}"
    '

cat "$TMP_DIR"/result-* > "$TMP_DIR/all-results"

TOTAL="$(wc -l < "$TMP_DIR/all-results")"

SUCCESS="$(awk '$1 >= 200 && $1 < 400 {n++} END {print n+0}' "$TMP_DIR/all-results")"

FAILED="$((TOTAL - SUCCESS))"

AVG="$(awk '{sum += $2} END {if (NR) printf "%.4f", sum/NR; else print "0"}' "$TMP_DIR/all-results")"

P95="$(sort -nk2 "$TMP_DIR/all-results" | awk -v n="$TOTAL" 'NR == int(n*0.95+0.999) {print $2}')"

echo "========== HTTP LOAD TEST =========="
echo "Total: $TOTAL"
echo "Successful: $SUCCESS"
echo "Failed: $FAILED"
echo "Average seconds: $AVG"
echo "P95 seconds: ${P95:-0}"

REPORT="/var/www/collective-buying/storage/app/performance/http-load-$(date +%Y%m%d-%H%M%S).txt"

mkdir -p "$(dirname "$REPORT")"

{
    echo "Target: $BASE_URL"
    echo "Total: $TOTAL"
    echo "Successful: $SUCCESS"
    echo "Failed: $FAILED"
    echo "Average seconds: $AVG"
    echo "P95 seconds: ${P95:-0}"
    echo "Created: $(date -Is)"
} > "$REPORT"

echo "Report: $REPORT"

if (( FAILED > 0 )); then
    exit 1
fi

echo "HTTP SMOKE LOAD TEST PASSED."
