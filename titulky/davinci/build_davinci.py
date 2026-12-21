#!/usr/bin/env python3
"""Zostaví balík „Subgen PS titulky“ pre DaVinci Resolve 20/21 (Mac).

Vytvorí šablóny animovaných titulkov (Titles > Subtitles > Animated):
  Subgen PS modre.setting, Subgen PS cervene.setting
plus náhľady .png, inštalátor pre Mac (.command), .drfx a návod.

Použitie: python3 build_davinci.py <výstupný_priečinok>
"""
import os, sys, shutil, zipfile, subprocess, textwrap

HERE = os.path.dirname(os.path.abspath(__file__))

# Rovnaké farby ako štýly „PS blue“ a „PS red“ v aplikácii (browser.js PRESETS)
STYLES = [
    {"file": "Subgen PS modre", "group": "SubgenPSModre", "label": "PS modré",
     "stroke": "#00007d", "hl": "#00b8fc"},
    {"file": "Subgen PS cervene", "group": "SubgenPSCervene", "label": "PS červené",
     "stroke": "#f50306", "hl": "#f8a0b6"},
]


def rgb(h):
    h = h.lstrip("#")
    return tuple(round(int(h[i:i + 2], 16) / 255, 6) for i in (0, 2, 4))


def setting(st):
    sr, sg, sb = rgb(st["stroke"])
    hr, hg, hb = rgb(st["hl"])
    hl = f"Element1 = {{ ElementColorR = {hr}, ElementColorG = {hg}, ElementColorB = {hb}, ElementColorA = 1, }},"
    wa = 'INPS_ExecuteOnChange = "tool:UpdateWordAnimation()",'
    return textwrap.dedent(f"""\
    {{
    	Tools = ordered() {{
    		{st["group"]} = GroupOperator {{
    			CustomData = {{
    				-- Vyslovované slovo dostane farbu {st["hl"]}, ostatné slová ostanú biele s obrysom {st["stroke"]}.
    				HighlightStyle = {{
    					{{ Time = 0, {hl} }},
    					{{ Time = 1, {hl} }},
    				}},
    			}},
    			Inputs = ordered() {{
    				StyledText = InstanceInput {{ SourceOp = "Template", Source = "StyledText", Page = "Controls", }},
    				Words = InstanceInput {{ SourceOp = "Template", Source = "Words", Page = "Controls", Default = 4, }},
    				WriteOn = InstanceInput {{ SourceOp = "Template", Source = "WriteOn", Page = "Controls", Default = 0, }},
    				Speaker = InstanceInput {{ SourceOp = "Template", Source = "Speaker", Page = "Controls", Default = 0, }},
    				Speed = InstanceInput {{ SourceOp = "Template", Source = "Speed", Page = "Controls", Default = 10, }},
    				Font = InstanceInput {{ SourceOp = "Template", Source = "Font", Page = "Controls", }},
    				Style = InstanceInput {{ SourceOp = "Template", Source = "Style", Page = "Controls", }},
    				Size = InstanceInput {{ SourceOp = "Template", Source = "Size", Page = "Controls", Default = 0.07, }},
    				Center = InstanceInput {{ SourceOp = "Template", Source = "Center", Page = "Controls", DefaultX = 0.5, DefaultY = 0.5, }},
    				Thickness2 = InstanceInput {{ SourceOp = "Template", Source = "Thickness2", Name = "Hrúbka obrysu", Page = "Controls", Default = 0.06, }},
    			}},
    			Outputs = {{
    				MainOutput1 = InstanceOutput {{ SourceOp = "Template", Source = "Output", }},
    			}},
    			ViewInfo = GroupInfo {{ Pos = {{ 0, 0 }} }},
    			Tools = ordered() {{
    				Template = TextPlus {{
    					CtrlWZoom = false,
    					Inputs = {{
    						GlobalIn = Input {{ Value = -1000, }},
    						GlobalOut = Input {{ Value = 20000, }},
    						Width = Input {{ Value = 1920, }},
    						Height = Input {{ Value = 1080, }},
    						UseFrameFormatSettings = Input {{ Value = 1, }},
    						StyledText = Input {{ Value = "Subgen PS titulky", }},
    						Font = Input {{ Value = "Montserrat", }},
    						Style = Input {{ Value = "ExtraBold Italic", }},
    						Size = Input {{ Value = 0.07, }},
    						LineSpacing = Input {{ Value = 1.05, }},
    						VerticalJustificationNew = Input {{ Value = 3, }},
    						HorizontalJustificationNew = Input {{ Value = 3, }},
    						Center = Input {{ Value = {{ 0.5, 0.5 }}, }},
    						Words = Input {{ Value = 4, }},
    						WriteOn = Input {{ Value = 0, }},
    						Speaker = Input {{ Value = 0, }},
    						Speed = Input {{ Value = 10, }},
    						SelectElement = Input {{ Value = 1, }},
    						Red1 = Input {{ Value = 1, }},
    						Green1 = Input {{ Value = 1, }},
    						Blue1 = Input {{ Value = 1, }},
    						Enabled2 = Input {{ Value = 1, }},
    						Name2 = Input {{ Value = "Obrys", }},
    						ElementShape2 = Input {{ Value = 1, }},
    						OutsideOnly2 = Input {{ Value = 1, }},
    						Thickness2 = Input {{ Value = 0.06, }},
    						Red2 = Input {{ Value = {sr}, }},
    						Green2 = Input {{ Value = {sg}, }},
    						Blue2 = Input {{ Value = {sb}, }},
    					}},
    					ViewInfo = OperatorInfo {{ Pos = {{ 0, 0 }} }},
    					UserControls = ordered() {{
    						StyledText = {{
    							LINKS_Name = "Text", LINKID_DataType = "Text", INPID_InputControl = "TextEditControl",
    							TEC_ReadOnly = true, TEC_Lines = 3, INP_External = false, ICS_ControlPage = "Controls",
    							{wa}
    						}},
    						Words = {{
    							LINKS_Name = "Words per line", LINKID_DataType = "Number", INPID_InputControl = "SliderControl",
    							INP_Integer = true, INP_MinScale = 1, INP_MaxScale = 12, INP_MinAllowed = 0, INP_Default = 4,
    							INP_External = false, ICS_ControlPage = "Controls",
    							{wa}
    						}},
    						WriteOn = {{
    							LINKS_Name = "Write On Words", LINKID_DataType = "Number", INPID_InputControl = "CheckboxControl",
    							INP_Integer = true, INP_Default = 0, INP_External = false, ICS_ControlPage = "Controls",
    							{wa}
    						}},
    						Speaker = {{
    							LINKS_Name = "Speaker", LINKID_DataType = "Number", INPID_InputControl = "CheckboxControl",
    							INP_Integer = true, INP_Default = 0, INP_External = false, ICS_ControlPage = "Controls",
    							{wa}
    						}},
    						Speed = {{
    							LINKS_Name = "Animation Speed", LINKID_DataType = "Number", INPID_InputControl = "SliderControl",
    							INP_MinScale = 0, INP_MaxScale = 20, INP_Default = 10, INP_External = false, ICS_ControlPage = "Controls",
    							{wa}
    						}},
    					}},
    				}},
    			}},
    		}},
    	}},
    	ActiveTool = "{st["group"]}"
    }}
    """)


THUMB_JS = r"""
const {chromium}=require('playwright');const fs=require('fs');
(async()=>{const [font,out,stroke,hl]=process.argv.slice(2);
const b=await chromium.launch();const p=await b.newPage({viewport:{width:320,height:180}});
const f=fs.readFileSync(font).toString('base64');
await p.setContent(`<style>@font-face{font-family:M;src:url(data:font/ttf;base64,${f})}
body{margin:0;width:320px;height:180px;background:#05060A;display:flex;align-items:center;justify-content:center}
div{font:italic 800 34px M;color:#fff;-webkit-text-stroke:7px ${stroke};paint-order:stroke fill;text-align:center;line-height:1.15}
span{color:${hl}}</style><div>TITULKY <span>PS</span><br>SUBGEN</div>`);
await p.waitForTimeout(150);await p.screenshot({path:out});await b.close();})();
"""

INSTALL = """#!/bin/bash
# Subgen PS titulky – inštalácia pre DaVinci Resolve (Mac)
cd "$(dirname "$0")"
DEST="$HOME/Library/Application Support/Blackmagic Design/DaVinci Resolve/Fusion/Templates/Edit/Titles/Subtitles/Animated"
mkdir -p "$DEST"
cp -f "Sablony/Subgen PS modre.setting" "Sablony/Subgen PS modre.png" "$DEST/"
cp -f "Sablony/Subgen PS cervene.setting" "Sablony/Subgen PS cervene.png" "$DEST/"
mkdir -p "$HOME/Library/Fonts"
cp -f "Font/Montserrat-ExtraBoldItalic.ttf" "$HOME/Library/Fonts/"
echo ""
echo "Hotovo. Šablóny sú v:"
echo "  $DEST"
echo "Font Montserrat ExtraBold Italic je nainštalovaný."
echo ""
echo "Zatvor a znova otvor DaVinci Resolve."
echo "Nájdeš ich v Effects > Titles > Subtitles > Animated."
echo ""
read -n 1 -s -r -p "Stlač ľubovoľný kláves na zatvorenie…"
"""

UNINSTALL = """#!/bin/bash
DEST="$HOME/Library/Application Support/Blackmagic Design/DaVinci Resolve/Fusion/Templates/Edit/Titles/Subtitles/Animated"
rm -f "$DEST/Subgen PS modre.setting" "$DEST/Subgen PS modre.png" "$DEST/Subgen PS cervene.setting" "$DEST/Subgen PS cervene.png"
echo "Šablóny Subgen PS boli odstránené. Reštartuj DaVinci Resolve."
read -n 1 -s -r -p "Stlač ľubovoľný kláves na zatvorenie…"
"""


def main(out):
    root = os.path.join(out, "Subgen PS titulky pre DaVinci")
    shutil.rmtree(root, ignore_errors=True)
    for d in ("Sablony", "Font"):
        os.makedirs(os.path.join(root, d))
    js = os.path.join(out, "_thumb.js")
    open(js, "w").write(THUMB_JS)
    font = os.path.join(HERE, "Montserrat-ExtraBoldItalic.ttf")
    for st in STYLES:
        base = os.path.join(root, "Sablony", st["file"])
        open(base + ".setting", "w", encoding="utf-8").write(setting(st))
        subprocess.run(["node", js, font, base + ".png", st["stroke"], st["hl"]], check=True)
    os.remove(js)
    shutil.copy(font, os.path.join(root, "Font"))
    shutil.copy(os.path.join(HERE, "OFL.txt"), os.path.join(root, "Font"))
    shutil.copy(os.path.join(HERE, "NAVOD.txt"), root)
    for name, body in (("Instalovat.command", INSTALL), ("Odinstalovat.command", UNINSTALL)):
        p = os.path.join(root, name)
        open(p, "w").write(body)
        os.chmod(p, 0o755)
    # .drfx = alternatívna inštalácia (pretiahnuť do stránky Fusion)
    with zipfile.ZipFile(os.path.join(root, "Subgen PS titulky.drfx"), "w", zipfile.ZIP_DEFLATED) as z:
        for st in STYLES:
            for ext in (".setting", ".png"):
                z.write(os.path.join(root, "Sablony", st["file"] + ext),
                        f"Edit/Titles/Subtitles/Animated/{st['file']}{ext}")
    # ZIP so zachovanými právami spúšťania pre .command
    zpath = os.path.join(out, "Subgen-PS-titulky-DaVinci-Mac.zip")
    if os.path.exists(zpath):
        os.remove(zpath)
    subprocess.run(["zip", "-qr", zpath, os.path.basename(root)], cwd=out, check=True)
    print(zpath)


if __name__ == "__main__":
    main(os.path.abspath(sys.argv[1] if len(sys.argv) > 1 else "."))
