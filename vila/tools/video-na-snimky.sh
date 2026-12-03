#!/usr/bin/env bash
# Rozseká vlastné video prechádzky na snímky pre web.
# Použitie:  tools/video-na-snimky.sh moje-video.mp4 [počet_snímok] [šírka]
# Potom v app.js nastavte WALK.count na rovnaký počet snímok.
set -euo pipefail
IN="$1"; N="${2:-180}"; W="${3:-1600}"
OUT="$(dirname "$0")/../media/walk"
DUR=$(ffprobe -v error -show_entries format=duration -of csv=p=0 "$IN")
FPS=$(python3 -c "print($N / $DUR)")
rm -f "$OUT"/*.webp
ffmpeg -v error -i "$IN" -vf "fps=$FPS,scale=$W:-2" -frames:v "$N" -c:v libwebp -q:v 78 "$OUT/%04d.webp"
echo "Hotovo: $(ls "$OUT" | wc -l) snímok v $OUT"
