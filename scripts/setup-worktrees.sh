#!/usr/bin/env bash
# Setup otomatis worktree — siapkan dependensi, .env, DB, dan asset build di setiap
# worktree baru supaya agent bisa langsung kerja (cerminan `composer setup`).
# Idempoten: worktree yang sudah siap ditandai marker di .git dan dilewati.
set -euo pipefail

# Aman dipanggil dari worktree mana pun (mis. setup hook Orca): .git worktree itu file,
# jadi ambil direktori .git bersama + path repo utamanya lewat git, bukan dari pwd.
COMMON_GIT_DIR="$(git -C "$(dirname "$0")/.." rev-parse --path-format=absolute --git-common-dir)"
MAIN_REPO="$(dirname "$COMMON_GIT_DIR")"
MARKER_DIR="$COMMON_GIT_DIR/worktree-setup"   # di dalam .git: tak pernah dilacak git
mkdir -p "$MARKER_DIR"

# Satu run pada satu waktu: composer/npm install tidak aman diparalelkan di worktree sama.
LOCK="$MARKER_DIR/lock"
if ! mkdir "$LOCK" 2>/dev/null; then
  # lock nyangkut >2 jam = run sebelumnya mati (mis. timeout automation), buang.
  if [ -n "$(find "$LOCK" -maxdepth 0 -mmin +120 2>/dev/null)" ]; then
    rm -rf "$LOCK"
    mkdir "$LOCK"
  else
    echo "run lain sedang berjalan, keluar."
    exit 0
  fi
fi
trap 'rm -rf "$LOCK"' EXIT

git worktree prune                  # buang entri worktree yang direktornya sudah hilang

while read -r wt; do
    [ -d "$wt" ] || continue

    # Marker: nama terbaca + cksum path supaya nggak tabrakan (a-b vs a_b).
    slug="${wt//[^A-Za-z0-9]/_}-$(printf '%s' "$wt" | cksum | cut -d' ' -f1)"
    marker="$MARKER_DIR/$slug.done"
    if [ -f "$marker" ]; then
        continue
    fi

    echo "== setup $wt"
    (
        cd "$wt"
        composer install --no-interaction --prefer-dist --no-progress
        if [ ! -f .env ]; then
            if [ -f "$MAIN_REPO/.env" ]; then
                cp "$MAIN_REPO/.env" .env        # pakai config repo utama kalau ada
            else
                cp .env.example .env
            fi
        fi
        grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force
        [ -f database/database.sqlite ] || touch database/database.sqlite   # migrate butuh file-nya
        php artisan migrate --force
        npm install --ignore-scripts
        npm run build
    )
    date '+%Y-%m-%d %H:%M:%S' > "$marker"       # hanya ditulis kalau setup sukses (set -e)
    echo "== siap $wt"
done < <(git worktree list --porcelain | sed -n 's/^worktree //p')