# PyInstaller: zbalí Jarvisa do Jarvis.app (spúšťa mac/build.sh).
# -*- mode: python ; coding: utf-8 -*-
import os

from PyInstaller.utils.hooks import collect_all

ROOT = os.path.abspath(os.path.join(SPECPATH, ".."))
VERSION = os.environ.get("JARVIS_VERSION", "1.0.0")

datas = [
    (os.path.join(ROOT, "ui"), "ui"),
    (os.path.join(ROOT, "config.example.toml"), "."),
]
binaries = []
hiddenimports = ["webview.platforms.cocoa", "pyttsx3.drivers", "pyttsx3.drivers.nsss"]

# Knižnice s dynamickými importmi a dátovými súbormi (modely, konfigurácie) – zbaliť celé.
for package in ["openwakeword", "speechbrain", "hyperpyyaml", "faster_whisper", "ctranslate2",
                "onnxruntime", "webview", "edge_tts", "miniaudio", "sounddevice", "_sounddevice_data",
                "tokenizers", "huggingface_hub", "torchaudio"]:
    try:
        d, b, h = collect_all(package)
    except Exception as exc:  # balík nemusí existovať v každej verzii
        print(f"collect_all({package}) preskočené: {exc}")
        continue
    datas += d
    binaries += b
    hiddenimports += h

a = Analysis(
    [os.path.join(ROOT, "jarvis.py")],
    pathex=[ROOT],
    binaries=binaries,
    datas=datas,
    hiddenimports=hiddenimports,
    excludes=["tkinter", "matplotlib", "IPython", "jupyter", "pytest", "tensorflow"],
    noarchive=False,
)
pyz = PYZ(a.pure)
exe = EXE(
    pyz,
    a.scripts,
    [],
    exclude_binaries=True,
    name="Jarvis",
    console=False,
    argv_emulation=False,
    target_arch=None,
    codesign_identity=None,
    entitlements_file=os.path.join(SPECPATH, "entitlements.plist"),
)
coll = COLLECT(exe, a.binaries, a.datas, strip=False, upx=False, name="Jarvis")
app = BUNDLE(
    coll,
    name="Jarvis.app",
    icon=os.path.join(SPECPATH, "Jarvis.icns"),
    bundle_identifier="local.jarvis.assistant",
    version=VERSION,
    info_plist={
        "CFBundleDisplayName": "Jarvis",
        "CFBundleName": "Jarvis",
        "CFBundleShortVersionString": VERSION,
        "LSMinimumSystemVersion": "12.0",
        "NSHighResolutionCapable": True,
        "LSApplicationCategoryType": "public.app-category.productivity",
        "NSMicrophoneUsageDescription": "Jarvis počúva vaše príkazy („Hey Jarvis“) a overuje, že hovoríte vy.",
        "NSAppleEventsUsageDescription": "Jarvis na váš pokyn ovláda aplikácie a systém (hudba, vypnutie počítača).",
        "NSLocalNetworkUsageDescription": "Jarvis sa pripája k Home Assistant vo vašej domácej sieti.",
        "NSBonjourServices": ["_home-assistant._tcp"],
    },
)
