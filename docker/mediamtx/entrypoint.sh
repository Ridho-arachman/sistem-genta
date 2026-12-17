#!/bin/sh
# Render template config MediaMTX sebelum start (issue #151).
#
# Hanya kredensial Control API (authInternalUsers) yang disubstitusi dari env:
# MediaMTX 1.21.4 tidak meng-ekspansi ${VAR} di nilai config. Bila kredensial
# kosong, diganti UUID acak supaya entri admin API tetap fail-closed (tidak
# pernah menjadi admin terbuka) dan container tetap start.
#
# ${CCTV_WEBHOOK_TOKEN} dan $MTX_* di string hook TIDAK disentuh di sini:
# MediaMTX meng-ekspansinya dari env proses saat hook dieksekusi (terverifikasi
# di issue #151).
set -eu

: "${CCTV_MEDIAMTX_USER:=$(cat /proc/sys/kernel/random/uuid)}"
: "${CCTV_MEDIAMTX_PASS:=$(cat /proc/sys/kernel/random/uuid)}"
export CCTV_MEDIAMTX_USER CCTV_MEDIAMTX_PASS

template="${1:-/mediamtx.yml}"

envsubst '${CCTV_MEDIAMTX_USER} ${CCTV_MEDIAMTX_PASS}' \
  < "$template" \
  > /tmp/mediamtx.rendered.yml

exec /mediamtx /tmp/mediamtx.rendered.yml