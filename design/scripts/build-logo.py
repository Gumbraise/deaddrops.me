"""
Builds the deaddrops.me logo: the pictogram + the "deaddrops.me" wordmark, outlined from JetBrains Mono Bold (OFL),
so it is a pure vector image that looks the same everywhere (no font needed).

    python3 design/scripts/build-logo.py path/to/JetBrainsMono-Bold.ttf

Writes assets/icons/deaddrops-logo.svg and assets/icons/deaddrops-mark.svg (currentColor, used in the pages)
and assets/images/brand/*.svg.
"""
import sys
from pathlib import Path

from fontTools.pens.svgPathPen import SVGPathPen
from fontTools.pens.transformPen import TransformPen
from fontTools.ttLib import TTFont

ROOT = Path(__file__).resolve().parents[2]
PICTOGRAM = 'M12 12h16v8H12z M12 44h16v8H12z M12 24h20v-4h16q4 0 4 4v16q0 4-4 4H32v-4H12z M40 24h8v4h-8z M40 36h8v4h-8z'

FONT_SIZE = 30      # in units of the 64-unit pictogram grid
BASELINE = 41.5
TEXT_X = 66         # 14 units after the pictogram (which ends at 52)
TRACKING = -0.5     # per letter


def number(value: float) -> str:
    text = f'{value:.2f}'.rstrip('0').rstrip('.')
    return '0' if text == '-0' else text


def outline(font: TTFont, text: str, x: float) -> tuple[str, float]:
    glyphs = font.getGlyphSet()
    cmap = font.getBestCmap()
    scale = FONT_SIZE / font['head'].unitsPerEm
    commands = []
    for char in text:
        name = cmap[ord(char)]
        pen = SVGPathPen(glyphs, ntos=number)
        glyphs[name].draw(TransformPen(pen, (scale, 0, 0, -scale, x, BASELINE)))
        commands.append(pen.getCommands())
        x += glyphs[name].width * scale + TRACKING
    return ' '.join(c for c in commands if c), x - TRACKING


def main(font_path: str) -> None:
    font = TTFont(font_path)
    word, x = outline(font, 'deaddrops', TEXT_X)
    tld, end = outline(font, '.me', x)

    # Tight frame: the pictogram spans 12..52 vertically, the letters stay inside it.
    left, top, height = 12, 12, 40
    width = number(end - left + 1)
    view_box = f'{left} {top} {width} {height}'

    def svg(fg: str, muted: str, muted_opacity: str = '', label: bool = True) -> str:
        role = ' role="img" aria-label="deaddrops.me"' if label else ''
        return (
            f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{view_box}"{role}>'
            f'<path fill="{fg}" fill-rule="evenodd" d="{PICTOGRAM}"/>'
            f'<path fill="{fg}" d="{word}"/>'
            f'<path fill="{muted}"{muted_opacity} d="{tld}"/>'
            '</svg>\n'
        )

    # Inline in the pages (Symfony UX Icons): follows the text color, ".me" at half opacity.
    (ROOT / 'assets/icons/deaddrops-logo.svg').write_text(svg('currentColor', 'currentColor', ' fill-opacity=".5"', label=False))

    # The pictogram alone, framed like in the logo (same height for the compact header).
    (ROOT / 'assets/icons/deaddrops-mark.svg').write_text(
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="12 12 40 40" fill="currentColor"><path fill-rule="evenodd" d="{PICTOGRAM}"/></svg>\n'
    )

    brand = ROOT / 'assets/images/brand'
    (brand / 'deaddrops-logo-current.svg').write_text(svg('currentColor', 'currentColor', ' fill-opacity=".5"'))
    (brand / 'deaddrops-logo-light.svg').write_text(svg('#171717', '#737373'))
    (brand / 'deaddrops-logo-dark.svg').write_text(svg('#FAFAFA', '#A3A3A3'))
    print(f'viewBox {view_box}')


if __name__ == '__main__':
    main(sys.argv[1])
