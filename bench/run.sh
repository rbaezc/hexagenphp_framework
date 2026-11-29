#!/usr/bin/env bash
# Runs the benchmark: each framework alone, same image, same workers, same CPU limit.
# Frameworks alternate inside every round, and the report shows the median of all rounds.
# Usage: ./run.sh
#        FRAMEWORKS="hexagen laravel" ROUNDS=5 DURATION=60s ./run.sh
set -euo pipefail
cd "$(dirname "$0")"

FRAMEWORKS=${FRAMEWORKS:-"hexagen laravel symfony"}
ENDPOINTS=${ENDPOINTS:-"json db list"}
ROUNDS=${ROUNDS:-3}
DURATION=${DURATION:-30s}
WARMUP=${WARMUP:-10s}
CONNECTIONS=${CONNECTIONS:-64}
THREADS=${THREADS:-2}
export WORKERS=${WORKERS:-4} APP_CPUS=${APP_CPUS:-4} DB_CPUS=${DB_CPUS:-2} LOADER_CPUS=${LOADER_CPUS:-2}

mkdir -p results
STAMP=${STAMP:-$(date -u +%Y-%m-%dT%H%MZ)}
OUT="results/${STAMP}.md"
CSV="results/${STAMP}.csv"

compose() { docker compose "$@"; }
loader() { compose --profile loader run --rm --no-deps loader "$@" 2>/dev/null; }

to_ms() { # wrk prints 812.00us / 1.23ms / 1.02s
    awk -v v="$1" 'BEGIN {
        if (v ~ /us$/) { sub(/us$/, "", v); printf "%.2f", v / 1000 }
        else if (v ~ /ms$/) { sub(/ms$/, "", v); printf "%.2f", v }
        else if (v ~ /s$/)  { sub(/s$/, "", v);  printf "%.2f", v * 1000 }
        else printf "%s", v }'
}

echo "Building images..."
# --no-cache so every run installs the latest release of each framework.
# CACHE=1 reuses the previous images (faster, but the versions may be old).
build_flags="--pull --no-cache"
[ "${CACHE:-0}" = 1 ] && build_flags=""
compose --profile hexagen --profile laravel --profile symfony --profile loader build -q $build_flags
compose up -d --wait db

echo "round,framework,endpoint,requests_per_sec,p50_ms,p99_ms,errors,memory_mib" > "$CSV"

for round in $(seq 1 "$ROUNDS"); do
    for fw in $FRAMEWORKS; do
        echo "== round ${round}/${ROUNDS}: ${fw}"
        compose --profile "$fw" up -d "$fw" 2>/dev/null

        ready=0
        for _ in $(seq 1 60); do
            if loader curl -fs -o /dev/null "http://${fw}:8080/json"; then ready=1; break; fi
            sleep 2
        done
        if [ "$ready" != 1 ]; then
            echo "${fw} did not start:" >&2
            compose --profile "$fw" logs --tail 50 "$fw" >&2
            exit 1
        fi

        if [ "$round" = 1 ]; then
            # Exact versions under test, for the report.
            versions=$(compose --profile "$fw" exec -T "$fw" sh -c \
                'echo "php $(php -r "echo PHP_VERSION;")"; frankenphp version | awk "{print \"frankenphp \" \$2}"; composer show 2>/dev/null' \
                | awk '$1 ~ /^(php|frankenphp|rbaezc\/hexagenphp-framework|rbaezc\/hexagen-app|laravel\/framework|laravel\/octane|symfony\/framework-bundle|symfony\/http-kernel|doctrine\/orm|runtime\/frankenphp-symfony)$/ { printf "%s%s %s", sep, $1, $2; sep = ", " }')
            echo "   versions: ${versions}"
            echo "${fw}|${versions}" >> "results/${STAMP}.versions"
        fi

        for ep in $ENDPOINTS; do
            url="http://${fw}:8080/${ep}"
            if [ "$round" = 1 ]; then
                echo "   sample /${ep}: $(loader curl -fsS "$url" | head -c 100)"
            fi

            loader wrk -t"$THREADS" -c"$CONNECTIONS" -d"$WARMUP" "$url" > /dev/null
            result=$(loader wrk -t"$THREADS" -c"$CONNECTIONS" -d"$DURATION" --latency "$url")

            rps=$(echo "$result" | awk '/^Requests\/sec:/ { printf "%.0f", $2 }')
            p50=$(to_ms "$(echo "$result" | awk '$1 == "50%" { print $2 }')")
            p99=$(to_ms "$(echo "$result" | awk '$1 == "99%" { print $2 }')")
            non2xx=$(echo "$result" | awk '/Non-2xx/ { print $NF }')
            sockerr=$(echo "$result" | awk -F'[ ,]+' '/Socket errors/ { print $4 + $6 + $8 + $10 }')
            errors=$(( ${non2xx:-0} + ${sockerr:-0} ))
            mem=$(docker stats --no-stream --format '{{.MemUsage}}' "hexagen-bench-${fw}-1" \
                  | awk '{ v = $1; if (v ~ /GiB$/) { sub(/GiB$/, "", v); v *= 1024 } else sub(/MiB$/, "", v); printf "%.0f", v }')

            printf '   /%-5s %7s req/s   p50 %7s ms   p99 %7s ms   errors %s   memory %s MiB\n' \
                "$ep" "$rps" "$p50" "$p99" "$errors" "$mem"
            echo "${round},${fw},${ep},${rps},${p50},${p99},${errors},${mem}" >> "$CSV"
        done

        compose --profile "$fw" stop "$fw" > /dev/null 2>&1
        compose --profile "$fw" rm -f "$fw" > /dev/null 2>&1
    done
done

compose down > /dev/null 2>&1

# Median per framework and endpoint (lower median for an even number of rounds).
median_table() {
    tail -n +2 "$CSV" | sort -t, -k2,2 -k3,3 -k4,4n | awk -F, -v rounds="$ROUNDS" '
        { key = $2 "," $3; n[key]++; rps[key, n[key]] = $4; row[key, n[key]] = $0
          err[key] += $7; if (!(key in order)) { order[key] = ++count; keys[count] = key } }
        END {
            for (i = 1; i <= count; i++) {
                key = keys[i]; mid = int((n[key] + 1) / 2)
                split(row[key, mid], f, ",")
                min = rps[key, 1]; max = rps[key, n[key]]
                printf "| %s | /%s | %s | %s–%s | %s | %s | %s | %s |\n", f[2], f[3], f[4], min, max, f[5], f[6], err[key], f[8]
            }
        }'
}

{
    echo "# Benchmark results (${STAMP})"
    echo
    echo "- Host: $(uname -srm), $(getconf _NPROCESSORS_ONLN 2>/dev/null || echo '?') CPUs"
    echo "- Each app: ${APP_CPUS} CPUs, ${WORKERS} FrankenPHP workers. PostgreSQL: ${DB_CPUS} CPUs. wrk: ${LOADER_CPUS} CPUs, ${THREADS} threads, ${CONNECTIONS} connections."
    echo "- ${ROUNDS} rounds of ${DURATION} per endpoint, each after a ${WARMUP} warm-up. Frameworks alternate inside every round."
    echo "- Requests/s, p50 and p99 come from the median round; Range is the lowest and highest requests/s; Errors is the total over all rounds."
    echo
    echo "| Framework | Endpoint | Requests/s | Range | p50 (ms) | p99 (ms) | Errors | Memory (MiB) |"
    echo "|---|---|---:|---:|---:|---:|---:|---:|"
    median_table
    if [ -f "results/${STAMP}.versions" ]; then
        echo
        echo "Versions:"
        echo
        awk -F'|' '{ printf "- **%s**: %s\n", $1, $2 }' "results/${STAMP}.versions"
    fi
} > "$OUT"

echo
cat "$OUT"
