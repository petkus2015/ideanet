#!/usr/bin/env bash
# Zostaví inštalačný balík orbita-<verzia>.zip (obsah je v koreni archívu, rozbalí sa priamo do webu).
set -euo pipefail
cd "$(dirname "$0")"
python3 -I build.py
