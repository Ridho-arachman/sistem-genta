# syntax=docker/dockerfile:1
# MediaMTX + curl untuk eksekusi webhook hook runOnAvailable/runOnUnavailable (issue #151).
# Image resmi bluenviron/mediamtx tidak punya shell/curl sama sekali (bahkan `cat`),
# dan hook dieksekusi tanpa shell — image resmi tidak bisa mengirim webhook.
#
# Entrypoint merender template config: MediaMTX 1.21.4 TIDAK meng-ekspansi ${VAR}
# di nilai config (terverifikasi di issue #151), jadi kredensial Control API
# disubstitusi dari env container saat start. ${CCTV_WEBHOOK_TOKEN} dan $MTX_*
# di string hook sengaja tidak dirender di sini: MediaMTX ekspansi saat hook jalan.
#
# Issue #168: non-root (USER genta, UID 1000). Semua port MediaMTX > 1024
# (8554 RTSP, 8888 HLS, 8889 WebRTC, 9997 API) — aman untuk non-root.
# Entrypoint merender config ke /tmp (world-writable) sebelum exec.
FROM alpine:3.21

RUN apk add --no-cache curl gettext

# User non-root (issue #168): UID/GID 1000 sama dengan user `genta` di image app
# agar konsistensi ownership di bind-mount.
RUN adduser -D -u 1000 genta

COPY --from=bluenviron/mediamtx:1.21.4 /mediamtx /mediamtx
# --chmod: bit executable bisa hilang saat context di-build dari Windows.
COPY --chmod=0755 docker/mediamtx/entrypoint.sh /entrypoint.sh

USER genta

ENTRYPOINT ["/entrypoint.sh"]
CMD ["/mediamtx.yml"]
