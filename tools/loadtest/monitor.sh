#!/usr/bin/env bash
# Server-side sampler for the exam load test. Run it on the server (PuTTY)
# from the folder that holds the app's .env, next to the load test:
#
#   bash tools/loadtest/monitor.sh 10 > monitor.csv
#
# Stop with Ctrl+C. One CSV row per sample. A source that cannot be read
# leaves its column empty; the script never stops because of one. The
# password of Redis is read from the environment or .env and is only handed
# to the container, never written to the CSV or to the command line.
#
# Columns: waktu, load1, app_cpu_pct, app_mem_mb, queue_cpu_pct,
#   redis_used_mb, redis_clients, mysql_threads_connected,
#   mysql_threads_running, fpm_total, fpm_running, queue_len
#
# fpm_running counts php-fpm children in state R or D at the moment of the
# sample: close to fpm_total means the pool is saturated.

INTERVAL="${1:-10}"
APP="${APP_CONTAINER:-simulasicbt-app}"
QUEUE="${QUEUE_CONTAINER:-simulasicbt-queue}"
REDIS="${REDIS_CONTAINER:-simulasicbt-redis}"
ENV_FILE="${ENV_FILE:-.env}"

REDIS_PASS="${REDIS_PASSWORD:-}"
if [ -z "$REDIS_PASS" ] && [ -f "$ENV_FILE" ]; then
    REDIS_PASS="$(grep -E '^REDIS_PASSWORD=' "$ENV_FILE" | head -1 | cut -d= -f2- | tr -d '"' | tr -d "'")"
fi
[ "$REDIS_PASS" = "null" ] && REDIS_PASS=""

redis() {
    if [ -n "$REDIS_PASS" ]; then
        docker exec -e "REDISCLI_AUTH=$REDIS_PASS" "$REDIS" redis-cli "$@" 2>/dev/null
    else
        docker exec "$REDIS" redis-cli "$@" 2>/dev/null
    fi
}

# "123.4MiB" / "1.2GiB" -> MB as a number
to_mb() {
    awk '{ v=$1; if (v ~ /GiB$/) { sub(/GiB$/, "", v); printf "%.0f", v*1024 } else if (v ~ /MiB$/) { sub(/MiB$/, "", v); printf "%.0f", v } else if (v ~ /kB$/) { sub(/kB$/, "", v); printf "%.0f", v/1024 } }'
}

PHP_MYSQL='$e=[];foreach(file(".env",FILE_IGNORE_NEW_LINES|FILE_SKIP_EMPTY_LINES) as $l){if($l[0]!="#"&&strpos($l,"=")){[$k,$v]=explode("=",$l,2);$e[$k]=trim($v," \"\x27");}} $p=new PDO("mysql:host=".$e["DB_HOST"].";port=".($e["DB_PORT"]??3306).";dbname=".$e["DB_DATABASE"],$e["DB_USERNAME"],$e["DB_PASSWORD"]);foreach($p->query("SHOW GLOBAL STATUS") as $r){if($r[0]=="Threads_connected"||$r[0]=="Threads_running"){echo $r[0],"=",$r[1],"\n";}}'

FPM_COUNT='total=0; run=0; for d in /proc/[0-9]*; do if tr "\0" " " < "$d/cmdline" 2>/dev/null | grep -q "php-fpm: pool"; then total=$((total+1)); s=$(awk "{print \$3}" "$d/stat" 2>/dev/null); case "$s" in R|D) run=$((run+1));; esac; fi; done; echo "$total $run"'

echo "waktu,load1,app_cpu_pct,app_mem_mb,queue_cpu_pct,redis_used_mb,redis_clients,mysql_threads_connected,mysql_threads_running,fpm_total,fpm_running,queue_len"

while true; do
    now="$(date +%H:%M:%S)"
    load1="$(cut -d' ' -f1 /proc/loadavg 2>/dev/null)"

    stats="$(docker stats --no-stream --format '{{.Name}} {{.CPUPerc}} {{.MemUsage}}' "$APP" "$QUEUE" 2>/dev/null)"
    app_cpu="$(echo "$stats" | awk -v n="$APP" '$1==n {gsub("%","",$2); print $2}')"
    app_mem="$(echo "$stats" | awk -v n="$APP" '$1==n {print $3}' | to_mb)"
    queue_cpu="$(echo "$stats" | awk -v n="$QUEUE" '$1==n {gsub("%","",$2); print $2}')"

    redis_bytes="$(redis info memory | tr -d '\r' | awk -F: '$1=="used_memory" {print $2}')"
    redis_mb=""
    [ -n "$redis_bytes" ] && redis_mb="$(awk -v b="$redis_bytes" 'BEGIN {printf "%.0f", b/1048576}')"
    redis_clients="$(redis info clients | tr -d '\r' | awk -F: '$1=="connected_clients" {print $2}')"

    mysql="$(docker exec "$APP" php -r "$PHP_MYSQL" 2>/dev/null)"
    my_conn="$(echo "$mysql" | awk -F= '$1=="Threads_connected" {print $2}')"
    my_run="$(echo "$mysql" | awk -F= '$1=="Threads_running" {print $2}')"

    fpm="$(docker exec "$APP" sh -c "$FPM_COUNT" 2>/dev/null)"
    fpm_total="$(echo "$fpm" | awk '{print $1}')"
    fpm_run="$(echo "$fpm" | awk '{print $2}')"

    qkey="$(redis --scan --pattern '*queues:default' | head -1 | tr -d '\r')"
    qlen=""
    [ -n "$qkey" ] && qlen="$(redis llen "$qkey" | tr -d '\r')"

    echo "$now,$load1,$app_cpu,$app_mem,$queue_cpu,$redis_mb,$redis_clients,$my_conn,$my_run,$fpm_total,$fpm_run,$qlen"
    sleep "$INTERVAL"
done
