"""Sťahovač videí — backend.

Z odkazu na TikTok, Instagram, YouTube, Facebook, X alebo Reddit zistí, či sa za ním
nachádza video, ponúkne dostupné kvality (vrátane originálu bez prekódovania)
a stiahne zvolený súbor. Video sa nikdy neprekóduje – obraz a zvuk sa len
spoja do kontajnera (mp4, prípadne mkv/webm, ak to kodeky vyžadujú).

Spustenie:  python app.py           (http://localhost:8080)
Produkcia:  gunicorn -w 1 --threads 8 -b 0.0.0.0:8080 app:app
            (jeden worker – úlohy sa držia v pamäti procesu)
"""

from __future__ import annotations

import json
import os
import re
import shutil
import subprocess
import tempfile
import unicodedata
import threading
import time
import uuid
from urllib.parse import urlparse

from flask import Flask, abort, jsonify, request, send_file, send_from_directory
import yt_dlp

BASE_DIR = os.path.dirname(os.path.abspath(__file__))
STATIC_DIR = os.path.join(BASE_DIR, "static")
WORK_DIR = os.environ.get("STAHOVAC_TMP") or os.path.join(tempfile.gettempdir(), "stahovac")
JOB_TTL = int(os.environ.get("STAHOVAC_JOB_TTL", "1800"))          # s, potom sa súbor zmaže
MAX_ACTIVE = int(os.environ.get("STAHOVAC_MAX_ACTIVE", "3"))       # súbežné sťahovania
MAX_FILESIZE = int(os.environ.get("STAHOVAC_MAX_MB", "2048")) * 1024 * 1024

os.makedirs(WORK_DIR, exist_ok=True)


def find_ffmpeg() -> str | None:
    """ffmpeg zo systému, inak z balíčka imageio-ffmpeg (netreba ho inštalovať ručne)."""
    found = shutil.which("ffmpeg")
    if found:
        return found
    try:
        import imageio_ffmpeg
        return imageio_ffmpeg.get_ffmpeg_exe()
    except Exception:  # noqa: BLE001
        return None


FFMPEG = find_ffmpeg()

# Prihlásenie používateľa: cookies vo formáte Netscape (export z prehliadača).
# Umožní stiahnuť vekovo obmedzené, členské a vlastné súkromné videá a rieši
# hlášku „potvrďte, že nie ste robot“ (platformy ju hádžu serverom bez prihlásenia).
DATA_DIR = os.environ.get("STAHOVAC_DATA") or os.path.join(BASE_DIR, "data")
COOKIE_FILE = os.path.join(DATA_DIR, "cookies.txt")
MAX_COOKIE_BYTES = 512 * 1024


PROXY_FILE = os.path.join(DATA_DIR, "proxy.php")   # rovnaký súbor ako PHP verzia
PROXY_RE = re.compile(r"^(https?|socks5h?|socks4a?)://([^\s/@]+@)?[^\s/:@]+:\d{1,5}/?$", re.I)


def proxy_url() -> str | None:
    """Proxy pre YouTube (blokuje IP dátových centier). Prostredie STAHOVAC_PROXY alebo data/proxy.php."""
    val = os.environ.get("STAHOVAC_PROXY", "").strip()
    if not val and os.path.isfile(PROXY_FILE):
        with open(PROXY_FILE, encoding="utf-8") as fh:
            val = next((l.strip() for l in fh if l.strip() and not l.strip().startswith(("#", "<?"))), "")
    return val if val and PROXY_RE.match(val) else None


def cookies_file() -> str | None:
    return COOKIE_FILE if os.path.isfile(COOKIE_FILE) and os.path.getsize(COOKIE_FILE) > 0 else None


def looks_like_netscape(text: str) -> bool:
    if "# Netscape HTTP Cookie File" in text or "# HTTP Cookie File" in text:
        return True
    for line in text.splitlines():
        if line and not line.startswith("#") and line.count("\t") >= 5:
            return True
    return False


def save_cookies(text: str) -> None:
    text = text.replace("\r\n", "\n").strip()
    if len(text.encode()) > MAX_COOKIE_BYTES:
        raise UserError("Súbor s prihlásením je príliš veľký.")
    # povolíme aj „name=value; name2=value2“ z riadka document.cookie – prevedieme na Netscape
    if not looks_like_netscape(text) and "=" in text and "\t" not in text:
        raise UserError("Vložte súbor cookies.txt (formát Netscape), nie zoznam „name=value“. "
                        "Použite rozšírenie prehliadača „Get cookies.txt LOCALLY“.")
    if not looks_like_netscape(text):
        raise UserError("Toto nevyzerá ako súbor cookies.txt. Exportujte ho rozšírením "
                        "„Get cookies.txt LOCALLY“ a vložte celý obsah.")
    os.makedirs(DATA_DIR, exist_ok=True)
    if not text.startswith("# Netscape"):
        text = "# Netscape HTTP Cookie File\n" + text
    with open(COOKIE_FILE, "w", encoding="utf-8") as fh:
        fh.write(text + "\n")
    try:
        os.chmod(COOKIE_FILE, 0o600)
    except OSError:
        pass


def clear_cookies() -> None:
    try:
        os.remove(COOKIE_FILE)
    except OSError:
        pass

PLATFORMS = {
    "youtube": ("youtube.com", "youtu.be", "youtube-nocookie.com"),
    "tiktok": ("tiktok.com",),
    "instagram": ("instagram.com", "instagr.am"),
    "facebook": ("facebook.com", "fb.watch", "fb.com"),
    "x": ("x.com", "twitter.com", "t.co"),
    "reddit": ("reddit.com", "redd.it"),
}
# Ďalšie povolené domény (napr. na testy): STAHOVAC_EXTRA_HOSTS="example.com,localhost"
EXTRA_HOSTS = tuple(h.strip().lower() for h in os.environ.get("STAHOVAC_EXTRA_HOSTS", "").split(",") if h.strip())

app = Flask(__name__, static_folder=None)


# --------------------------------------------------------------------------- pomocné

class UserError(Exception):
    """Chyba, ktorú zobrazíme používateľovi."""

    def __init__(self, message: str, status: int = 400):
        super().__init__(message)
        self.status = status


def normalize_url(url: str) -> str:
    url = (url or "").strip()
    if url and not re.match(r"^[a-z][a-z0-9+.-]*://", url, re.I):
        url = "https://" + url.lstrip("/")      # „facebook.com/reel/…“ bez https://
    return url


def detect_platform(url: str) -> str:
    try:
        parsed = urlparse(normalize_url(url))
    except ValueError:
        raise UserError("Toto nevyzerá ako platný odkaz.")
    if parsed.scheme not in ("http", "https") or not parsed.hostname:
        raise UserError("Vložte celý odkaz začínajúci na https://")
    host = parsed.hostname.lower()

    def matches(domain: str) -> bool:
        return host == domain or host.endswith("." + domain)

    for name, domains in PLATFORMS.items():
        if any(matches(d) for d in domains):
            return name
    if any(matches(d) for d in EXTRA_HOSTS):
        return "other"
    raise UserError("Podporované sú odkazy z TikToku, Instagramu, YouTube, Facebooku, X a Redditu.")


# YouTube ide najprv priamo; proxy je len záloha. Tu si pamätáme odkazy, ktoré išli cez proxy.
PROXY_ROUTES: dict[str, float] = {}


def base_opts(url: str = "", via_proxy: bool | None = None) -> dict:
    if via_proxy is None:   # sťahovanie: rovnaká cesta ako pri načítaní (platí 3 h)
        via_proxy = bool(url) and PROXY_ROUTES.get(url, 0) > time.time() - 3 * 3600
    proxy = proxy_url() if via_proxy else None
    return {
        **({"proxy": proxy} if proxy else {}),
        "quiet": True,
        "no_warnings": True,
        "noplaylist": True,
        "playlist_items": "1",           # tweet s viacerými videami: prvé
        "noprogress": True,
        "socket_timeout": 20,
        "retries": 3,
        "geo_bypass": True,
        "http_headers": {"Accept-Language": "sk,en;q=0.8"},
        **({"ffmpeg_location": FFMPEG} if FFMPEG else {}),
        **({"cookiefile": cookies_file()} if cookies_file() else {}),
    }


def friendly_error(exc: Exception) -> str:
    text = re.sub(r"\x1b\[[0-9;]*m", "", str(exc))
    low = text.lower()
    if "private" in low or "login" in low or "log in" in low or "cookies" in low:
        return ("Video je súkromné alebo vyžaduje prihlásenie. Pridajte svoje prihlásenie "
                "(cookies) cez tlačidlo „Prihlásenie“ a skúste znova.")
    if "unable to connect to proxy" in low or "proxyerror" in low or "tunnel connection failed" in low:
        return "Sťahovanie z YouTube je dočasne nedostupné. Skúste to neskôr."
    if "not a bot" in low or "sign in to confirm" in low:
        return ("YouTube teraz odmieta požiadavky z tohto servera (kontrola proti robotom). "
                "Skúste to o chvíľu znova.")
    if "unsupported url" in low:
        return "Na tomto odkaze sa nenašlo video."
    if "not available" in low or "unavailable" in low or "removed" in low or "404" in low:
        return "Video už nie je dostupné (bolo zmazané alebo je obmedzené)."
    if "no video formats" in low or "no formats" in low:
        return "Za odkazom sa nenachádza video (možno ide o fotku)."
    if "timed out" in low or "timeout" in low:
        return "Platforma neodpovedala včas. Skúste to znova."
    if "max-filesize" in low or "larger than max" in low:
        return "Video je príliš veľké."
    return "Video sa nepodarilo načítať. Skontrolujte odkaz a skúste znova."


TITLE_PREFIX = re.compile(
    r"^\s*(?:(?:reakcie|reactions?|zobrazenia|views?|komentáre|comments?)\s*:?\s*[\d.,\s]*[kmKM]?"
    r"|[\d.,\s]*[kmKM]?\s*(?:reakci\w*|reactions?|zobrazen\w*|views?|komentár\w*|comments?))\s*[|·•]\s*",
    re.I)


def clean_title(title: str | None, uploader: str | None = None) -> str | None:
    """Facebook/Instagram dávajú do názvu „Reakcie: 11 | popis | autor“ – necháme len popis."""
    if not title:
        return title
    t = title.strip()
    for _ in range(3):
        t2 = TITLE_PREFIX.sub("", t)
        if t2 == t:
            break
        t = t2
    if uploader and t.endswith(" | " + uploader):
        t = t[: -len(" | " + uploader)]
    t = re.sub(r"\s+", " ", t).strip(" |·")
    if len(t) > 140:
        t = t[:140].rsplit(" ", 1)[0] + "…"
    return t or title


def has_video(fmt: dict) -> bool:
    vcodec = fmt.get("vcodec")
    if vcodec == "none":
        return False
    if vcodec is None and fmt.get("height") is None and fmt.get("acodec") not in (None, "none"):
        return False
    # obrázkové „formáty“ (storyboardy) nechceme
    if fmt.get("format_note") == "storyboard" or (fmt.get("ext") in ("mhtml", "jpg", "png", "webp")):
        return False
    return True


def has_audio(fmt: dict) -> bool:
    acodec = fmt.get("acodec")
    return acodec not in ("none",) and not (acodec is None and fmt.get("vcodec") not in (None, "none") and fmt.get("height"))


def fmt_size(fmt: dict) -> int | None:
    size = fmt.get("filesize") or fmt.get("filesize_approx")
    if size:
        return int(size)
    tbr, dur = fmt.get("tbr"), fmt.get("_duration")
    if tbr and dur:
        return int(tbr * 1000 / 8 * dur)
    return None


def short_codec(codec: str | None) -> str:
    if not codec or codec == "none":
        return ""
    c = codec.lower()
    for prefix, label in (("avc", "H.264"), ("h264", "H.264"), ("hev", "H.265"), ("hvc", "H.265"),
                          ("h265", "H.265"), ("vp09", "VP9"), ("vp9", "VP9"), ("av01", "AV1"),
                          ("vp8", "VP8"), ("bytevc1", "H.265")):
        if c.startswith(prefix):
            return label
    return codec.split(".")[0].upper()


def pick_video_entry(info: dict) -> dict:
    """Pri kolekciách (napr. Instagram carousel) vyber prvé video."""
    if info.get("_type") in ("playlist", "multi_video") or info.get("entries"):
        for entry in info.get("entries") or []:
            if entry and any(has_video(f) for f in (entry.get("formats") or [entry])):
                return entry
        raise UserError("Za odkazom sa nenachádza video (možno ide o fotku).")
    return info


def build_options(info: dict) -> list[dict]:
    """Zoznam ponúkaných kvalít. Prvá je vždy originál (najvyššia kvalita)."""
    duration = info.get("duration")
    formats = info.get("formats") or [info]
    for f in formats:
        f["_duration"] = duration
        # Facebook „hd“/„sd“ = progresívne MP4 (H.264 + AAC), kodek v údajoch chýba
        if f.get("format_id") in ("hd", "sd") and not f.get("vcodec") and not f.get("acodec"):
            f["vcodec"], f["acodec"] = "avc1", "mp4a"
        # X: progresívne MP4 (http-*) majú obraz aj zvuk, kodeky v údajoch chýbajú
        if info.get("extractor_key") == "Twitter" and str(f.get("format_id", "")).startswith("http-") and not f.get("acodec"):
            f["vcodec"], f["acodec"] = f.get("vcodec") or "avc1", "mp4a"

    videos = [f for f in formats if has_video(f) and (f.get("url") or f.get("fragments") or f.get("manifest_url"))]
    if not videos:
        raise UserError("Za odkazom sa nenachádza video (možno ide o fotku).")
    audios = [f for f in formats if not has_video(f) and has_audio(f)]
    best_audio = max(audios, key=lambda f: (f.get("abr") or f.get("tbr") or 0), default=None)
    best_audio_size = fmt_size(best_audio) if best_audio else 0

    def rank(f: dict):
        return (f.get("height") or 0, f.get("width") or 0, f.get("fps") or 0, f.get("tbr") or 0,
                1 if has_audio(f) else 0)

    def describe(f: dict) -> dict:
        muxed = has_audio(f)
        size = fmt_size(f)
        if size and not muxed and best_audio_size:
            size += best_audio_size
        w, h = f.get("width"), f.get("height")
        return {
            "width": w,
            "height": h,
            "fps": round(f["fps"]) if f.get("fps") else None,
            "codec": short_codec(f.get("vcodec")),
            "size": size,
            "spec": f["format_id"] if (muxed or not best_audio) else f"{f['format_id']}+{best_audio['format_id']}",
        }

    best = max(videos, key=rank)
    original = describe(best)
    # presný formát + záloha; „bv*+ba“ samo by k videu so zvukom (TikTok) pridalo druhú stopu
    original.update(id="original", label="Originál", hint="Najvyššia kvalita, bez prekódovania",
                    spec=f"{original['spec']}/bv+ba/b")
    options = [original]

    # jedna možnosť na každé nižšie rozlíšenie (podľa kratšej strany – funguje aj pre video na výšku)
    by_res: dict[int, dict] = {}
    for f in videos:
        if not f.get("height"):
            continue
        key = min(f["height"], f.get("width") or f["height"])
        if key not in by_res or rank(f) > rank(by_res[key]):
            by_res[key] = f
    best_key = min(best.get("height") or 0, best.get("width") or best.get("height") or 0)
    for key in sorted(by_res, reverse=True):
        if key >= best_key:
            continue
        opt = describe(by_res[key])
        opt.update(id=f"r{key}", label=f"{key}p", hint="Menší súbor")
        options.append(opt)
        if len(options) >= 6:
            break

    # MP4 s H.264 – prehrá každý telefón (originál býva VP9/AV1 na YouTube, H.265 na TikToku)
    avcs = [f for f in videos if short_codec(f.get("vcodec")) == "H.264"]
    if original["codec"] not in ("H.264", "") and avcs:
        avc = max(avcs, key=lambda f: (rank(f), f.get("format_id") == "hd"))
        opt = describe(avc)
        if not opt.get("height") and avc.get("format_id") == "hd":
            opt["codec"] = "H.264 HD"
        same = next((o for o in options if o.get("spec") == opt["spec"]), None)
        if same:   # táto verzia už je v zozname podľa rozlíšenia – len ju označíme
            same["hint"] = "Prehrá každý telefón"
        else:
            opt.update(id="compat", label="MP4 (H.264)", hint="Prehrá každý telefón",
                       spec=f"{opt['spec']}/bv[vcodec^=avc]+ba/b[vcodec^=avc]")
            options.append(opt)

    # Zvuk: ak má platforma oddelené stopy (YouTube, Instagram, FB), vezmeme najlepšiu zvukovú.
    # Ak sú všetky videá so zvukom (TikTok), vytiahneme zvuk z videa – samostatná stopa
    # na TikToku býva len hudba, nie skutočný zvuk videa.
    split_streams = any(not has_audio(f) for f in videos)
    if split_streams and best_audio:
        a_spec, a_size, a_codec = "ba/b", best_audio_size or None, best_audio.get("acodec") or ""
    else:
        muxed = max((f for f in videos if has_audio(f)), key=lambda f: -(f.get("height") or 0), default=best)
        a_spec, a_size, a_codec = muxed["format_id"], None, muxed.get("acodec") or ""
    options.extend(audio_options(a_spec, a_size, a_codec, duration, bool(FFMPEG)))
    return options


def audio_options(spec: str, size: int | None, codec: str, duration: float | None, has_ffmpeg: bool) -> list[dict]:
    """Zvuk na výber: MP3 320 kbps (prehrá všetko) a WAV (bezstratový, najvyššia kvalita).
    Bez ffmpeg sa prevádzať nedá, vtedy sa ponúkne pôvodná stopa."""
    codec = (codec or "").split(".")[0].upper()
    codec = {"MP4A": "AAC", "OPUS": "Opus", "NONE": ""}.get(codec, codec)
    if not has_ffmpeg:
        return [{"id": "audio", "label": "Zvuk", "hint": "Pôvodná stopa (M4A)", "spec": spec, "audio": True,
                 "aformat": "best", "codec": codec, "size": size}]
    return [
        {"id": "audio-mp3", "label": "Zvuk MP3", "hint": "320 kbps – prehrá každé zariadenie", "spec": spec,
         "audio": True, "aformat": "mp3", "codec": "MP3", "size": int(duration * 320000 / 8) if duration else None},
        {"id": "audio-wav", "label": "Zvuk WAV", "hint": "Bezstratový – najvyššia kvalita, na strih", "spec": spec,
         "audio": True, "aformat": "wav", "codec": "WAV", "size": int(duration * 48000 * 2 * 2) if duration else None},
    ]


# --------------------------------------------------------------------------- úlohy

JOBS: dict[str, dict] = {}
JOBS_LOCK = threading.Lock()


def active_jobs() -> int:
    return sum(1 for j in JOBS.values() if j["status"] in ("queued", "downloading", "processing", "converting"))


MP4_VIDEO = {"h264", "hevc", "av1", "vp9", "mpeg4"}
MP4_AUDIO = {"aac", "mp3", "opus", "ac3", "eac3", "flac", "alac"}


def remux_to_mp4(path: str) -> str:
    """MKV/WebM prebalí do MP4 bez prekódovania (-c copy), ak to kodeky dovolia.

    Telefóny (najmä iPhone) MKV neotvoria, MP4 áno. Kvalita sa nemení.
    """
    if path.lower().endswith(".mp4") or not FFMPEG:
        return path
    try:
        # kodeky zistíme z výpisu „ffmpeg -i“ (ffprobe nemusí byť k dispozícii)
        probe = subprocess.run([FFMPEG, "-hide_banner", "-i", path], capture_output=True, text=True, timeout=60)
        streams = re.findall(r"Stream #\d+:\d+.*?: (Video|Audio): (\w+)", probe.stderr)
        vcodecs = {c for t, c in streams if t == "Video" and c not in ("mjpeg", "png")}
        acodecs = {c for t, c in streams if t == "Audio"}
        if not vcodecs or not vcodecs <= MP4_VIDEO or not acodecs <= MP4_AUDIO:
            return path
        target = os.path.splitext(path)[0] + ".mp4"
        cmd = [FFMPEG, "-y", "-v", "error", "-i", path, "-map", "0:v", "-map", "0:a?", "-c", "copy",
               "-movflags", "+faststart"]
        if "hevc" in vcodecs:
            cmd += ["-tag:v", "hvc1"]  # aby HEVC prehral aj iPhone
        subprocess.run(cmd + [target], capture_output=True, timeout=600, check=True)
        os.remove(path)
        return target
    except Exception as exc:  # noqa: BLE001 – pri neúspechu ponecháme pôvodný súbor
        app.logger.info("remux skipped: %s", exc)
        return path


H264_ARGS = ["-map", "0:v:0", "-map", "0:a:0?", "-c:v", "libx264", "-preset", "veryfast", "-crf", "20",
             "-pix_fmt", "yuv420p", "-profile:v", "high", "-c:a", "aac", "-b:a", "192k", "-movflags", "+faststart"]


def convert_to_h264(path: str, job: dict, duration: float | None) -> str:
    """Prekóduje obraz do H.264 (+ AAC) v MP4 – prehrá každý telefón, počítač aj strihový program."""
    probe = subprocess.run([FFMPEG, "-hide_banner", "-i", path], capture_output=True, text=True, timeout=60)
    if "Video: h264" in probe.stderr:
        return path   # už je H.264
    if not duration:
        m = re.search(r"Duration: (\d+):(\d+):([\d.]+)", probe.stderr)
        duration = int(m[1]) * 3600 + int(m[2]) * 60 + float(m[3]) if m else None
    target = os.path.splitext(path)[0] + ".h264.mp4"
    job.update(status="converting", percent=None)
    proc = subprocess.Popen([FFMPEG, "-y", "-v", "error", "-i", path, *H264_ARGS, "-progress", "pipe:1", target],
                            stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, text=True)
    job["proc"] = proc
    for line in proc.stdout:
        if job.get("cancel"):
            proc.kill()
            break
        m = re.match(r"out_time_(?:us|ms)=(\d+)", line)
        if m and duration:
            job["percent"] = min(99.0, round(int(m[1]) / 1e6 / duration * 100, 1))
    proc.wait()
    job.pop("proc", None)
    if job.get("cancel"):
        raise yt_dlp.utils.DownloadCancelled("cancelled")
    if proc.returncode != 0 or not os.path.exists(target):
        raise UserError("Video sa nepodarilo previesť na H.264.")
    os.remove(path)
    final = os.path.splitext(path)[0] + ".mp4"
    os.replace(target, final)
    return final


def nice_filename(path: str, title: str | None, video_id: str | None) -> str:
    """Čitateľný názov bez znakov, ktoré prehliadače odmietajú (napr. „...“, lomky, emoji)."""
    ext = os.path.splitext(path)[1].lower()
    name = re.sub(r"#\S+", " ", title or "")                  # hashtagy preč
    # bez diakritiky – niektoré prehliadače inak názov zahodia a uložia „download“
    name = unicodedata.normalize("NFKD", name).encode("ascii", "ignore").decode()
    name = re.sub(r"[^\w\s\-]", " ", name, flags=re.UNICODE)    # len písmená, čísla, medzery, pomlčky
    name = re.sub(r"\s+", " ", name).strip(" -_")[:60].rstrip(" -_")
    if not name:
        name = "video"
    if video_id:
        name += f" - {re.sub(r'[^\w-]', '', video_id)[:24]}"
    return name + ext


def run_job(job_id: str, url: str, spec: str, audio_only: bool, aformat: str = "best", to_h264: bool = False) -> None:
    job = JOBS[job_id]
    out_dir = os.path.join(WORK_DIR, job_id)
    os.makedirs(out_dir, exist_ok=True)
    streams_seen: list[str] = []

    def on_progress(d: dict) -> None:
        if job.get("cancel"):
            raise yt_dlp.utils.DownloadCancelled("cancelled")
        name = d.get("filename") or d.get("tmpfilename") or ""
        if name and name not in streams_seen:
            streams_seen.append(name)
        if d["status"] == "downloading":
            total = d.get("total_bytes") or d.get("total_bytes_estimate")
            done = d.get("downloaded_bytes") or 0
            job.update(status="downloading", stream=len(streams_seen),
                       percent=round(done / total * 100, 1) if total else None,
                       downloaded=done, total=total, speed=d.get("speed"), eta=d.get("eta"))
        elif d["status"] == "finished":
            job.update(percent=100)

    def on_post(d: dict) -> None:
        if d["status"] == "started":
            job.update(status="processing")

    opts = base_opts(url)
    opts.update(
        format=spec,
        outtmpl={"default": os.path.join(out_dir, "%(title).80B [%(id)s].%(ext)s")},
        merge_output_format="mp4/mkv",   # mp4, ak to kodeky dovolia, inak mkv – vždy bez prekódovania
        progress_hooks=[on_progress],
        postprocessor_hooks=[on_post],
        max_filesize=MAX_FILESIZE,
        concurrent_fragment_downloads=4,
        windowsfilenames=True,
    )
    if audio_only:
        opts["merge_output_format"] = None
        # z video súboru ponecháme len zvukovú stopu, bez prekódovania
        if aformat == "mp3":   # MP3 v najvyššej kvalite (320 kbps)
            opts["postprocessors"] = [{"key": "FFmpegExtractAudio", "preferredcodec": "mp3", "preferredquality": "320"}]
        elif aformat == "wav":  # bezstratový WAV
            opts["postprocessors"] = [{"key": "FFmpegExtractAudio", "preferredcodec": "wav"}]
        else:
            opts["postprocessors"] = [{"key": "FFmpegExtractAudio", "preferredcodec": "best"}]

    try:
        with yt_dlp.YoutubeDL(opts) as ydl:
            info = ydl.extract_info(url, download=True)
            info = pick_video_entry(info) if not audio_only else info
        files = [f for f in os.listdir(out_dir) if not f.endswith((".part", ".ytdl", ".tmp"))]
        if not files:
            raise UserError("Video sa nepodarilo stiahnuť.")
        path = max((os.path.join(out_dir, f) for f in files), key=os.path.getsize)
        if not audio_only:
            job.update(status="processing")
            path = remux_to_mp4(path)
            if to_h264 and FFMPEG:
                path = convert_to_h264(path, job, info.get("duration"))
        job.update(status="done", percent=100, path=path,
                   filename=nice_filename(path, clean_title(info.get("title"), info.get("uploader")), info.get("id")),
                   size=os.path.getsize(path), finished=time.time())
    except UserError as exc:
        job.update(status="error", error=str(exc), finished=time.time())
    except yt_dlp.utils.DownloadCancelled:
        job.update(status="cancelled", finished=time.time())
        shutil.rmtree(out_dir, ignore_errors=True)
    except Exception as exc:  # noqa: BLE001 – chybu prekladáme pre používateľa
        app.logger.warning("download failed: %s", exc)
        job.update(status="error", error=friendly_error(exc), finished=time.time())
        shutil.rmtree(out_dir, ignore_errors=True)


def cleanup_loop() -> None:
    while True:
        time.sleep(60)
        now = time.time()
        with JOBS_LOCK:
            for job_id, job in list(JOBS.items()):
                if job.get("finished") and now - job["finished"] > JOB_TTL:
                    shutil.rmtree(os.path.join(WORK_DIR, job_id), ignore_errors=True)
                    JOBS.pop(job_id, None)


threading.Thread(target=cleanup_loop, daemon=True).start()


# --------------------------------------------------------------------------- náhľady

THUMBS: dict[str, tuple[str, float]] = {}   # token -> (url, čas)


def register_thumb(url: str | None) -> str | None:
    """Náhľad posielame cez server – Instagram/TikTok inak obrázky na cudzej stránke blokujú."""
    if not url or not url.startswith(("http://", "https://")):
        return None
    now = time.time()
    for k, (_, t) in list(THUMBS.items()):
        if now - t > JOB_TTL:
            THUMBS.pop(k, None)
    token = uuid.uuid4().hex
    THUMBS[token] = (url, now)
    return f"/api/thumb/{token}"


# --------------------------------------------------------------------------- API

@app.before_request
def same_origin_only():
    """Akcie (POST) len z vlastnej stránky, nie z cudzích webov."""
    if request.method != "POST":
        return None
    site = request.headers.get("Sec-Fetch-Site", "")
    origin = request.headers.get("Origin", "")
    host = (request.host or "").split(":")[0].lower()
    if site in ("cross-site", "same-site"):
        return jsonify(error="Požiadavka z cudzej stránky bola zablokovaná."), 403
    if site in ("same-origin", "none") or origin in ("", "null"):
        return None
    hosts = {h.strip().split(":")[0].removeprefix("www.") for h in
             [host, *request.headers.get("X-Forwarded-Host", "").lower().split(",")] if h.strip()}
    if (urlparse(origin).hostname or "").lower().removeprefix("www.") not in hosts:
        return jsonify(error="Požiadavka z cudzej stránky bola zablokovaná."), 403
    return None


@app.after_request
def security_headers(resp):
    resp.headers.setdefault("X-Content-Type-Options", "nosniff")
    resp.headers.setdefault("Referrer-Policy", "same-origin")
    resp.headers.setdefault("X-Frame-Options", "DENY")
    resp.headers.setdefault("Permissions-Policy", "camera=(), microphone=(), geolocation=()")
    if resp.mimetype == "text/html":
        resp.headers.setdefault("Content-Security-Policy",
                                "default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; "
                                "worker-src 'self' blob:; object-src 'none'; base-uri 'none'; frame-ancestors 'none'")
    return resp


@app.errorhandler(UserError)
def handle_user_error(exc: UserError):
    return jsonify(error=str(exc)), exc.status


@app.post("/api/info")
def api_info():
    url = normalize_url((request.get_json(silent=True) or {}).get("url") or "")
    if not url:
        raise UserError("Vložte odkaz na video.")
    platform = detect_platform(url)

    def extract(via_proxy: bool) -> dict:
        opts = base_opts(url, via_proxy=via_proxy)
        opts["skip_download"] = True
        with yt_dlp.YoutubeDL(opts) as ydl:
            return ydl.extract_info(url, download=False)

    via_proxy = False
    try:
        info = extract(False)                         # najprv normálne, priamo
    except Exception as exc:  # noqa: BLE001
        low = str(exc).lower()
        if platform == "youtube" and proxy_url() and ("not a bot" in low or "sign in to confirm" in low):
            try:
                info, via_proxy = extract(True), True   # záloha: proxy
            except Exception as exc2:  # noqa: BLE001
                app.logger.info("info via proxy failed: %s", exc2)
                raise UserError(friendly_error(exc), 422)
        else:
            app.logger.info("info failed: %s", exc)
            raise UserError(friendly_error(exc), 422)
    info = pick_video_entry(info)
    if platform == "youtube":
        for u in {url, info.get("webpage_url") or url}:
            if via_proxy:
                PROXY_ROUTES[u] = time.time()
            else:
                PROXY_ROUTES.pop(u, None)
    options = build_options(info)
    if info.get("is_live"):
        raise UserError("Živé vysielanie sa nedá stiahnuť.")
    thumb = info.get("thumbnail")
    if not thumb and info.get("thumbnails"):
        thumb = info["thumbnails"][-1].get("url")
    return jsonify(
        platform=platform,
        url=info.get("webpage_url") or url,
        title=clean_title(info.get("title") or info.get("description"), info.get("uploader")) or "Video",
        uploader=info.get("uploader") or info.get("channel") or info.get("creator"),
        duration=info.get("duration"),
        thumbnail=register_thumb(thumb),
        width=options[0].get("width"),
        height=options[0].get("height"),
        options=options,
        h264=bool(FFMPEG),   # server vie prekódovať do H.264
    )


@app.post("/api/download")
def api_download():
    data = request.get_json(silent=True) or {}
    url = normalize_url(data.get("url") or "")
    spec = (data.get("spec") or "bv*+ba/b").strip()
    detect_platform(url)
    if len(spec) > 200 or not re.fullmatch(r"[\w\-+/*\[\]^=<>.,: ]+", spec):
        raise UserError("Neplatná kvalita.")
    with JOBS_LOCK:
        if active_jobs() >= MAX_ACTIVE:
            raise UserError("Server práve sťahuje iné videá. Skúste to o chvíľu.", 429)
        job_id = uuid.uuid4().hex
        JOBS[job_id] = {"status": "queued", "percent": 0, "created": time.time()}
    aformat = data.get("aformat") if data.get("aformat") in ("mp3", "wav") else "best"
    to_h264 = bool(data.get("h264")) and not data.get("audio")
    if to_h264 and not FFMPEG:
        raise UserError("Na prevod do H.264 treba na serveri ffmpeg (setup.php).", 503)
    threading.Thread(target=run_job, args=(job_id, url, spec, bool(data.get("audio")), aformat, to_h264),
                     daemon=True).start()
    return jsonify(id=job_id)


def get_job(job_id: str) -> dict:
    job = JOBS.get(job_id) if re.fullmatch(r"[0-9a-f]{32}", job_id) else None
    if not job:
        abort(404)
    return job


@app.get("/api/cookies")
def api_cookies_state():
    return jsonify(present=bool(cookies_file()))


@app.post("/api/cookies")
def api_cookies_set():
    data = request.get_json(silent=True) or {}
    if data.get("clear"):
        clear_cookies()
        return jsonify(present=False)
    save_cookies(str(data.get("text") or ""))
    return jsonify(present=True)


@app.get("/api/thumb/<token>")
def api_thumb(token: str):
    item = THUMBS.get(token)
    if not item:
        abort(404)
    try:
        with yt_dlp.YoutubeDL(base_opts()) as ydl:
            resp = ydl.urlopen(item[0])
            ctype = resp.headers.get("Content-Type", "image/jpeg")
            data = resp.read(5 * 1024 * 1024)
    except Exception:  # noqa: BLE001
        abort(404)
    if not ctype.startswith("image/"):
        abort(404)
    return app.response_class(data, mimetype=ctype, headers={"Cache-Control": "private, max-age=3600"})


@app.get("/api/jobs/<job_id>")
def api_job(job_id: str):
    job = get_job(job_id)
    public = {k: job.get(k) for k in ("status", "percent", "stream", "downloaded", "total",
                                      "speed", "eta", "filename", "size", "error")}
    return jsonify(public)


@app.post("/api/jobs/<job_id>/cancel")
@app.delete("/api/jobs/<job_id>")
def api_cancel(job_id: str):
    get_job(job_id)["cancel"] = True
    return jsonify(ok=True)


@app.get("/api/jobs/<job_id>/file")
def api_file(job_id: str):
    job = get_job(job_id)
    if job["status"] != "done" or not os.path.exists(job.get("path", "")):
        abort(404)
    return send_file(job["path"], as_attachment=True, download_name=job["filename"],
                     conditional=True, max_age=0)


# --------------------------------------------------------------------------- frontend

@app.get("/")
def index():
    return send_from_directory(STATIC_DIR, "index.html")


@app.get("/<path:name>")
def static_files(name: str):
    return send_from_directory(STATIC_DIR, name)


def local_ips() -> list[str]:
    import socket
    ips = set()
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
            sock.connect(("10.255.255.255", 1))
            ips.add(sock.getsockname()[0])
    except OSError:
        pass
    return sorted(ip for ip in ips if not ip.startswith("127."))


if __name__ == "__main__":
    port = int(os.environ.get("PORT", "8080"))
    print("\n  Sťahovač videí beží")
    print(f"  Na tomto počítači:  http://localhost:{port}")
    for ip in local_ips():
        print(f"  Z telefónu (rovnaká Wi-Fi):  http://{ip}:{port}")
    if not FFMPEG:
        print("  POZOR: chýba ffmpeg – spájanie obrazu a zvuku nebude fungovať.")
    print("  Ukončíte zatvorením okna alebo Ctrl+C\n")
    if os.environ.get("STAHOVAC_OPEN_BROWSER") == "1":
        import webbrowser
        threading.Timer(1.5, lambda: webbrowser.open(f"http://localhost:{port}")).start()
    app.run(host="0.0.0.0", port=port, threaded=True)
