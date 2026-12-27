"""Čísla v hovorenej slovenčine: číslovky slovami so správnym tvarom podstatného mena.

Hlasový syntetizátor číta „21 °C“ alebo „2,5 %“ často v nesprávnom páde. Pred vyslovením
preto čísla s jednotkou, desatinné čísla a časy prepíšeme na slová:
    "21 °C"   → "dvadsaťjeden stupňov"
    "1 °C"    → "jeden stupeň"
    "2 %"     → "dve percentá"
    "-1,5 °C" → "mínus jeden celá päť stupňa"
    "7:30"    → "sedem tridsať"
"""
from __future__ import annotations

import re

_ONES = ["nula", "jeden", "dva", "tri", "štyri", "päť", "šesť", "sedem", "osem", "deväť",
         "desať", "jedenásť", "dvanásť", "trinásť", "štrnásť", "pätnásť", "šestnásť", "sedemnásť",
         "osemnásť", "devätnásť"]
_TENS = ["", "", "dvadsať", "tridsať", "štyridsať", "päťdesiat", "šesťdesiat", "sedemdesiat",
         "osemdesiat", "deväťdesiat"]
_HUNDREDS = ["", "sto", "dvesto", "tristo", "štyristo", "päťsto", "šesťsto", "sedemsto",
             "osemsto", "deväťsto"]

# rod: m = mužský (neživotný), f = ženský, n = stredný
_ONE = {"m": "jeden", "f": "jedna", "n": "jedno"}
_TWO = {"m": "dva", "f": "dve", "n": "dve"}

# jednotka → (rod, 1, 2–4, 5+ a desatinné = genitív sg. pri desatinných)
UNITS: dict[str, tuple[str, str, str, str, str]] = {
    # značka: (rod, tvar pre 1, pre 2–4, pre 5+, pre desatinné číslo)
    "°C": ("m", "stupeň", "stupne", "stupňov", "stupňa"),
    "°": ("m", "stupeň", "stupne", "stupňov", "stupňa"),
    "%": ("n", "percento", "percentá", "percent", "percenta"),
    "€": ("n", "euro", "eurá", "eur", "eura"),
    "EUR": ("n", "euro", "eurá", "eur", "eura"),
    "Kč": ("f", "koruna", "koruny", "korún", "koruny"),
    "km": ("m", "kilometer", "kilometre", "kilometrov", "kilometra"),
    "m": ("m", "meter", "metre", "metrov", "metra"),
    "cm": ("m", "centimeter", "centimetre", "centimetrov", "centimetra"),
    "mm": ("m", "milimeter", "milimetre", "milimetrov", "milimetra"),
    "km/h": ("m", "kilometer za hodinu", "kilometre za hodinu", "kilometrov za hodinu", "kilometra za hodinu"),
    "m/s": ("m", "meter za sekundu", "metre za sekundu", "metrov za sekundu", "metra za sekundu"),
    "kg": ("m", "kilogram", "kilogramy", "kilogramov", "kilogramu"),
    "g": ("m", "gram", "gramy", "gramov", "gramu"),
    "l": ("m", "liter", "litre", "litrov", "litra"),
    "W": ("m", "watt", "watty", "wattov", "wattu"),
    "kW": ("m", "kilowatt", "kilowatty", "kilowattov", "kilowattu"),
    "kWh": ("f", "kilowatthodina", "kilowatthodiny", "kilowatthodín", "kilowatthodiny"),
    "V": ("m", "volt", "volty", "voltov", "voltu"),
    "GB": ("m", "gigabajt", "gigabajty", "gigabajtov", "gigabajtu"),
    "MB": ("m", "megabajt", "megabajty", "megabajtov", "megabajtu"),
    "TB": ("m", "terabajt", "terabajty", "terabajtov", "terabajtu"),
    "h": ("f", "hodina", "hodiny", "hodín", "hodiny"),
    "hod": ("f", "hodina", "hodiny", "hodín", "hodiny"),
    "min": ("f", "minúta", "minúty", "minút", "minúty"),
    "s": ("f", "sekunda", "sekundy", "sekúnd", "sekundy"),
    "hPa": ("m", "hektopascal", "hektopascaly", "hektopascalov", "hektopascalu"),
    "mm/h": ("m", "milimeter za hodinu", "milimetre za hodinu", "milimetrov za hodinu", "milimetra za hodinu"),
}


def _below_thousand(n: int, gender: str = "m") -> str:
    h, rest = divmod(n, 100)
    parts = [_HUNDREDS[h]] if h else []
    if rest:
        if rest < 20:
            word = _ONE[gender] if rest == 1 else _TWO[gender] if rest == 2 else _ONES[rest]
            parts.append(word)
        else:
            t, o = divmod(rest, 10)
            # 21, 32 …: v zloženej číslovke sa používa základný tvar (dvadsaťjeden, tridsaťdva)
            parts.append(_TENS[t] + (_ONES[o] if o else ""))
    return "".join(parts)


def number(n: int, gender: str = "m") -> str:
    """Celé číslo slovami (do miliardy). Rod ovplyvňuje 1 a 2 (jeden/jedna/jedno, dva/dve)."""
    if n < 0:
        return "mínus " + number(-n, gender)
    if n == 0:
        return "nula"
    if n >= 1_000_000_000:
        return str(n)
    millions, rest = divmod(n, 1_000_000)
    thousands, units = divmod(rest, 1000)
    out = []
    if millions:
        out.append("milión" if millions == 1 else
                   (_below_thousand(millions, "m") + (" milióny" if 2 <= millions <= 4 else " miliónov")))
    if thousands:
        out.append("tisíc" if thousands == 1 else _below_thousand(thousands, "f" if thousands == 2 else "m") + "tisíc")
    if units:
        out.append(_below_thousand(units, gender))
    return " ".join(out)


def _decimal(whole: int, frac: str, negative: bool) -> str:
    """2,5 → dve celé päť; 1,5 → jedna celá päť; 5,25 → päť celých dvadsaťpäť."""
    if whole == 1:
        celá = "jedna celá"
    elif 2 <= whole <= 4:
        celá = number(whole, "f") + " celé"
    else:
        celá = number(whole, "f") + " celých"
    frac_words = " ".join(_ONES[int(d)] for d in frac) if frac.startswith("0") else number(int(frac), "f")
    return ("mínus " if negative else "") + celá + " " + frac_words


def _with_unit(raw: str, unit: str) -> str:
    gender, one, few, many, dec = UNITS[unit]
    negative = raw.lstrip().startswith(("-", "−"))
    digits = raw.lstrip("-−+ ").replace(" ", "")
    if re.search(r"[.,]\d", digits):
        whole, frac = re.split(r"[.,]", digits, maxsplit=1)
        frac = frac.rstrip("0") or "0"
        if frac == "0":
            digits = whole
        else:
            return _decimal(int(whole), frac, negative) + " " + dec
    n = int(digits)
    noun = one if n == 1 else few if 2 <= n <= 4 else many
    return ("mínus " if negative and n else "") + number(n, gender) + " " + noun


_UNIT_RE = "|".join(sorted((re.escape(u) for u in UNITS), key=len, reverse=True))
_NUM_UNIT = re.compile(r"(?<![\w.,])([-−+]?\d{1,3}(?:[  ]\d{3})*(?:[.,]\d+)?|[-−+]?\d+(?:[.,]\d+)?)\s?(" + _UNIT_RE + r")(?![\w/])")
_TIME = re.compile(r"\b([01]?\d|2[0-3]):([0-5]\d)\b")
_DECIMAL = re.compile(r"(?<![\w.,])([-−]?)(\d+)[.,](\d+)(?![\w.,]*\d)")


# „o siedmej“, „od ôsmej“, „do desiatej“ – radová číslovka (ž. rod, genitív/lokál)
_HOUR_EJ = ["nultej", "prvej", "druhej", "tretej", "štvrtej", "piatej", "šiestej", "siedmej", "ôsmej",
            "deviatej", "desiatej", "jedenástej", "dvanástej", "trinástej", "štrnástej", "pätnástej",
            "šestnástej", "sedemnástej", "osemnástej", "deviatnástej", "dvadsiatej", "dvadsiatej prvej",
            "dvadsiatej druhej", "dvadsiatej tretej"]
# čas po predložke: „o 7:30“, „do 16:00“ alebo „o 7 hod.“ (samotné „o 2“ nemusí byť čas)
_TIME_PREP = re.compile(r"\b(o|od|do|po|okolo)\s+([01]?\d|2[0-3])(?::([0-5]\d)|(\s*(?:hod\.?|h)(?!\w)))(?![\d%°]|[.,:]\d)", re.I)


def _time_after_prep(m: re.Match) -> str:
    hour, minutes = int(m.group(2)), m.group(3)
    out = f"{m.group(1)} {_HOUR_EJ[hour]}" + (" hodine" if m.group(4) and m.group(1).lower() == "o" else "")
    if minutes and minutes != "00":
        out += " " + number(int(minutes), "f")
    return out


def spoken(text: str) -> str:
    """Prepíše čísla s jednotkami, časy a desatinné čísla na slová (pred hlasovým výstupom)."""
    text = _TIME_PREP.sub(_time_after_prep, text)
    text = _NUM_UNIT.sub(lambda m: _with_unit(m.group(1), m.group(2)), text)
    text = _TIME.sub(lambda m: number(int(m.group(1)), "f") + ("" if m.group(2) == "00" else " " + number(int(m.group(2)), "f")), text)
    text = _DECIMAL.sub(lambda m: _decimal(int(m.group(2)), m.group(3), bool(m.group(1))), text)
    return text
