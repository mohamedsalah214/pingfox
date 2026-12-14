#!/usr/bin/env bash
#
# Pingfox agent for Linux: reports CPU, memory, disks, network and top
# processes to Pingfox every 30 seconds. Pure bash + /proc, no dependencies
# besides curl.
#
#   Install:    curl -fsSL https://PINGFOX/agent/pingfox-agent.sh | sudo PINGFOX_URL=https://PINGFOX PINGFOX_TOKEN=pfx_... bash
#   Uninstall:  curl -fsSL https://PINGFOX/agent/pingfox-agent.sh | sudo bash -s uninstall
#   Status:     systemctl status pingfox-agent
#
set -uo pipefail

VERSION="1.0"
INSTALL_DIR="/opt/pingfox-agent"
CONF="/etc/pingfox-agent.conf"
SERVICE="/etc/systemd/system/pingfox-agent.service"

json_escape() {
    local s="${1//\\/\\\\}"
    s="${s//\"/\\\"}"
    s="${s//$'\t'/ }"
    s="${s//$'\n'/ }"
    printf '%s' "$s"
}

cpu_percent() {
    local u1 n1 s1 i1 w1 q1 sq1 st1 u2 n2 s2 i2 w2 q2 sq2 st2
    read -r _ u1 n1 s1 i1 w1 q1 sq1 st1 _ < /proc/stat
    sleep 1
    read -r _ u2 n2 s2 i2 w2 q2 sq2 st2 _ < /proc/stat
    local idle=$(( (i2 + w2) - (i1 + w1) ))
    local total=$(( (u2 + n2 + s2 + i2 + w2 + q2 + sq2 + st2) - (u1 + n1 + s1 + i1 + w1 + q1 + sq1 + st1) ))
    if [ "$total" -le 0 ]; then echo 0; return; fi
    awk -v i="$idle" -v t="$total" 'BEGIN { v = (1 - i / t) * 100; if (v < 0) v = 0; printf "%.1f", v }'
}

mem_kb() { awk -v k="$1:" '$1 == k { print $2; exit }' /proc/meminfo; }

disks_json() {
    df -P -B1 -x tmpfs -x devtmpfs -x squashfs -x overlay -x efivarfs 2>/dev/null \
        | awk 'NR > 1 && $2 > 0 && !seen[$1]++ { gsub(/"/, "", $6); printf "%s{\"mount\":\"%s\",\"total\":%s,\"used\":%s}", (n++ ? "," : ""), $6, $2, $3 }'
}

network_totals() {
    awk -F'[: ]+' 'NR > 2 && $2 !~ /^(lo|veth|docker|br-|virbr)/ { rx += $3; tx += $11 } END { printf "%.0f %.0f", rx, tx }' /proc/net/dev
}

processes_json() {
    ps -eo comm=,%cpu=,%mem= --sort=-%cpu 2>/dev/null | head -n 5 \
        | awk '{ gsub(/"/, "", $1); printf "%s{\"name\":\"%s\",\"cpu\":%s,\"mem\":%s}", (n++ ? "," : ""), $1, $2, $3 }'
}

build_report() {
    local cpu load1 load5 load15 mem_total mem_avail swap_total swap_free rx tx uptime os kernel arch cores model
    cpu=$(cpu_percent)
    read -r load1 load5 load15 _ < /proc/loadavg
    mem_total=$(mem_kb MemTotal)
    mem_avail=$(mem_kb MemAvailable)
    if [ -z "$mem_avail" ]; then
        mem_avail=$(( $(mem_kb MemFree) + $(mem_kb Buffers) + $(mem_kb Cached) ))
    fi
    swap_total=$(mem_kb SwapTotal); swap_free=$(mem_kb SwapFree)
    read -r rx tx <<< "$(network_totals)"
    uptime=$(cut -d. -f1 /proc/uptime)
    os=$( (. /etc/os-release 2>/dev/null && echo "${PRETTY_NAME:-}") || true)
    [ -z "$os" ] && os=$(uname -s)
    kernel=$(uname -r); arch=$(uname -m)
    cores=$(nproc 2>/dev/null || echo 1)
    model=$(awk -F': ' '/^(model name|Hardware|Model)/ { print $2; exit }' /proc/cpuinfo)

    printf '{"agent":"pingfox-agent/%s linux","hostname":"%s","os":"%s","kernel":"%s","arch":"%s","uptime":%s,' \
        "$VERSION" "$(json_escape "$(hostname)")" "$(json_escape "$os")" "$(json_escape "$kernel")" "$(json_escape "$arch")" "${uptime:-0}"
    printf '"cpu":{"percent":%s,"cores":%s,"model":"%s","load":[%s,%s,%s]},' \
        "$cpu" "$cores" "$(json_escape "${model:-$arch}")" "$load1" "$load5" "$load15"
    printf '"memory":{"total":%s,"used":%s,"swap_total":%s,"swap_used":%s},' \
        "$(( mem_total * 1024 ))" "$(( (mem_total - mem_avail) * 1024 ))" "$(( ${swap_total:-0} * 1024 ))" "$(( (${swap_total:-0} - ${swap_free:-0}) * 1024 ))"
    printf '"disks":[%s],"network":{"rx_bytes":%s,"tx_bytes":%s},"processes":[%s]}' \
        "$(disks_json)" "${rx:-0}" "${tx:-0}" "$(processes_json)"
}

load_conf() {
    # shellcheck disable=SC1090
    [ -f "$CONF" ] && . "$CONF"
    : "${PINGFOX_URL:?PINGFOX_URL is not set}"
    : "${PINGFOX_TOKEN:?PINGFOX_TOKEN is not set}"
    PINGFOX_INTERVAL="${PINGFOX_INTERVAL:-30}"
}

send_report() {
    # The token goes through a curl config on stdin-less fd, never on the command line.
    build_report | curl -fsS -m 15 -X POST \
        -K <(printf 'header = "Authorization: Bearer %s"\n' "$PINGFOX_TOKEN") \
        -H "Content-Type: application/json" -H "Accept: application/json" \
        --data-binary @- "${PINGFOX_URL%/}/api/agent/report" > /dev/null
}

run_loop() {
    load_conf
    while true; do
        send_report || echo "pingfox-agent: report failed" >&2
        sleep "$PINGFOX_INTERVAL"
    done
}

install_agent() {
    if [ "$(id -u)" -ne 0 ]; then echo "Run as root (sudo)." >&2; exit 1; fi
    : "${PINGFOX_URL:?Set PINGFOX_URL, e.g. PINGFOX_URL=https://pingfox.example.com}"
    : "${PINGFOX_TOKEN:?Set PINGFOX_TOKEN (shown on the server page in Pingfox)}"
    command -v curl > /dev/null || { echo "curl is required." >&2; exit 1; }

    mkdir -p "$INSTALL_DIR"
    curl -fsSL "${PINGFOX_URL%/}/agent/pingfox-agent.sh" -o "$INSTALL_DIR/pingfox-agent.sh"
    chmod 755 "$INSTALL_DIR/pingfox-agent.sh"

    ( umask 077; printf 'PINGFOX_URL=%q\nPINGFOX_TOKEN=%q\nPINGFOX_INTERVAL=%q\n' "${PINGFOX_URL%/}" "$PINGFOX_TOKEN" "${PINGFOX_INTERVAL:-30}" > "$CONF" )
    chmod 600 "$CONF"

    echo "Sending a first report…"
    if ! "$INSTALL_DIR/pingfox-agent.sh" once; then
        echo "✗ Pingfox did not accept the report. Check PINGFOX_URL and PINGFOX_TOKEN." >&2
        exit 1
    fi

    if command -v systemctl > /dev/null && [ -d /run/systemd/system ]; then
        cat > "$SERVICE" <<EOF
[Unit]
Description=Pingfox monitoring agent
After=network-online.target
Wants=network-online.target

[Service]
ExecStart=$INSTALL_DIR/pingfox-agent.sh run
Restart=always
RestartSec=10

[Install]
WantedBy=multi-user.target
EOF
        systemctl daemon-reload
        systemctl enable --now pingfox-agent > /dev/null 2>&1
        echo "✓ Pingfox agent installed and running (systemctl status pingfox-agent)."
    else
        ( crontab -l 2>/dev/null | grep -v pingfox-agent; echo "@reboot $INSTALL_DIR/pingfox-agent.sh run > /dev/null 2>&1" ) | crontab -
        nohup "$INSTALL_DIR/pingfox-agent.sh" run > /dev/null 2>&1 &
        echo "✓ Pingfox agent installed (started now and on every boot)."
    fi
}

uninstall_agent() {
    if [ "$(id -u)" -ne 0 ]; then echo "Run as root (sudo)." >&2; exit 1; fi
    if command -v systemctl > /dev/null; then
        systemctl disable --now pingfox-agent > /dev/null 2>&1 || true
        rm -f "$SERVICE"
        systemctl daemon-reload || true
    fi
    ( crontab -l 2>/dev/null | grep -v pingfox-agent ) | crontab - 2>/dev/null || true
    pkill -f "$INSTALL_DIR/pingfox-agent.sh" 2>/dev/null || true
    rm -rf "$INSTALL_DIR" "$CONF"
    echo "✓ Pingfox agent removed."
}

case "${1:-install}" in
    install) install_agent ;;
    run) run_loop ;;
    once) load_conf; send_report ;;
    report) build_report; echo ;;
    uninstall) uninstall_agent ;;
    *) echo "Usage: pingfox-agent.sh [install|run|once|report|uninstall]" >&2; exit 2 ;;
esac
