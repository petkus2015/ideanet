#!/bin/bash
# Zostaví Jarvis.app a Jarvis.dmg (spúšťa sa na Macu s Apple Silicon). Aplikácia beží od macOS 13 Ventura.
#   cd jarvis && ./mac/build.sh
# Výsledok: jarvis/build/Jarvis.dmg (a build/dist/Jarvis.app)
set -euo pipefail
cd "$(dirname "$0")/.."

PY="${PYTHON:-python3.12}"
MIN_MACOS="13.0"                       # najstarší podporovaný macOS (Ventura)
export MACOSX_DEPLOYMENT_TARGET="$MIN_MACOS"
command -v "$PY" >/dev/null || { echo "Chýba $PY (brew install python@3.12)"; exit 1; }

echo "▶ Virtuálne prostredie"
"$PY" -m venv build/venv
# shellcheck disable=SC1091
source build/venv/bin/activate
pip install -q -U pip wheel
pip install -q -r requirements.txt "pyinstaller>=6.10"

echo "▶ Balíky pre macOS $MIN_MACOS (Ventura)"
python mac/ventura.py fix "$MIN_MACOS"

echo "▶ Model budiaceho slova „Hey Jarvis“ (pribalí sa do aplikácie)"
python -c 'import openwakeword.utils as u; u.download_models(model_names=["hey_jarvis"])'

echo "▶ PyInstaller"
pyinstaller --noconfirm --clean --log-level WARN \
  --distpath build/dist --workpath build/work mac/Jarvis.spec

APP=build/dist/Jarvis.app
echo "▶ Kontrola: každý binárny súbor beží na macOS $MIN_MACOS"
python mac/ventura.py audit "$APP" "$MIN_MACOS"

echo "▶ Podpis (ad-hoc, bez Apple Developer účtu)"
codesign --force --deep --sign - --entitlements mac/entitlements.plist "$APP"
codesign --verify --deep --strict "$APP"

echo "▶ Kontrola zbalenej aplikácie"
"$APP/Contents/MacOS/Jarvis" --selftest

echo "▶ DMG"
rm -rf build/dmg build/Jarvis.dmg
mkdir -p build/dmg
cp -R "$APP" build/dmg/
ln -s /Applications build/dmg/Applications
hdiutil create -quiet -volname "Jarvis" -srcfolder build/dmg -ov -format UDZO build/Jarvis.dmg
du -sh "$APP" build/Jarvis.dmg
echo "✓ Hotovo: jarvis/build/Jarvis.dmg"
