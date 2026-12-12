"""Derive site assets from the official Alpha Associates Tanzania logo.

Run from the project root:

    python scripts/generate-assets.py

The master file lives at ``assets/brand/alpha-logo.png``. Every asset used by
the site (header lockup, dark-surface lockup, round card badge, favicons, PWA
icons and the social image) is generated from that one file so the branding
never drifts.
"""

from __future__ import annotations

import base64
import io
from pathlib import Path

from PIL import Image, ImageChops, ImageDraw, ImageFont

ROOT = Path(__file__).resolve().parent.parent
ASSETS = ROOT / "public" / "assets"
ICONS = ASSETS / "icons"
SOURCE = ROOT / "assets" / "brand" / "alpha-logo.png"

GREEN_900 = "#0F3D2E"
GREEN_100 = "#E6F4EC"
WHITE = "#FFFFFF"

FONT_BOLD = "C:/Windows/Fonts/arialbd.ttf"
FONT_REGULAR = "C:/Windows/Fonts/arial.ttf"


def load_source() -> Image.Image:
    if not SOURCE.exists():
        raise SystemExit(f"Missing brand source: {SOURCE}")
    image = Image.open(SOURCE).convert("RGBA")
    bbox = image.getchannel("A").getbbox()
    if bbox is None:
        raise SystemExit("Brand source is fully transparent")
    return image.crop(bbox)


def split_lockup(image: Image.Image) -> tuple[Image.Image, Image.Image]:
    """Return the emblem (mark) and the wordmark as separate images.

    The supplied artwork is one lockup with the emblem on the left and the
    wordmark on the right, separated by a vertical gap. Find the widest empty
    column band inside the content and split there.
    """
    width, height = image.size
    alpha = image.getchannel("A")

    columns: list[int] = []
    for x in range(width):
        column = alpha.crop((x, 0, x + 1, height))
        columns.append(column.getbbox() is not None)

    best: tuple[int, int] | None = None
    start: int | None = None
    for x, filled in enumerate(columns):
        if not filled and start is None:
            start = x
        elif filled and start is not None:
            if best is None or (x - start) > (best[1] - best[0]):
                best = (start, x)
            start = None
    if start is not None and (best is None or (width - start) > (best[1] - best[0])):
        best = (start, width)

    if best is None or best[0] == 0 or best[1] == width:
        # No clear gap: treat the whole file as the mark.
        return image.copy(), Image.new("RGBA", (1, 1), (0, 0, 0, 0))

    mark = image.crop((0, 0, best[0], height))
    wordmark = image.crop((best[1], 0, width, height))
    return trim(mark), trim(wordmark)


def trim(image: Image.Image, pad_ratio: float = 0.0) -> Image.Image:
    bbox = image.getchannel("A").getbbox()
    if bbox is None:
        return image
    image = image.crop(bbox)
    if pad_ratio <= 0:
        return image
    width, height = image.size
    pad = round(max(width, height) * pad_ratio)
    canvas = Image.new("RGBA", (width + pad * 2, height + pad * 2), (0, 0, 0, 0))
    canvas.paste(image, (pad, pad))
    return canvas


def recolor_for_dark(image: Image.Image) -> Image.Image:
    """Swap near-black ink for white so the lockup reads on deep green."""
    out = image.copy()
    pixels = out.load()
    width, height = out.size
    for y in range(height):
        for x in range(width):
            r, g, b, a = pixels[x, y]
            if a == 0:
                continue
            if r < 70 and g < 70 and b < 70:
                pixels[x, y] = (255, 255, 255, a)
            elif g > r + 15 and b > r:
                # Keep the brand teal but lift it slightly for contrast.
                pixels[x, y] = (min(255, r + 40), min(255, g + 35), min(255, b + 35), a)
    return out


def fit_into(image: Image.Image, box: int) -> Image.Image:
    ratio = min(box / image.width, box / image.height)
    size = (max(1, round(image.width * ratio)), max(1, round(image.height * ratio)))
    return image.resize(size, Image.LANCZOS)


def circle_canvas(size: int, fill: tuple[int, int, int, int]) -> Image.Image:
    image = Image.new("RGBA", (size, size), (0, 0, 0, 0))
    draw = ImageDraw.Draw(image)
    draw.ellipse((0, 0, size - 1, size - 1), fill=fill)
    return image


def make_round_badge(mark: Image.Image, path: Path, size: int = 320) -> None:
    """White passport-style disc with the emblem centred inside."""
    badge = circle_canvas(size, (255, 255, 255, 255))
    inner = fit_into(mark, round(size * 0.72))
    badge.alpha_composite(inner, ((size - inner.width) // 2, (size - inner.height) // 2))
    badge.save(path, optimize=True)
    print("wrote", path.relative_to(ROOT))


def make_icon(mark: Image.Image, path: Path, size: int, plate_ratio: float) -> None:
    """Green tile with a white disc and the emblem, safe for any icon surface."""
    tile = Image.new("RGBA", (size, size), GREEN_900)
    plate_size = round(size * plate_ratio)
    plate = circle_canvas(plate_size, (255, 255, 255, 255))
    inner = fit_into(mark, round(plate_size * 0.68))
    plate.alpha_composite(inner, ((plate_size - inner.width) // 2, (plate_size - inner.height) // 2))
    offset = ((size - plate_size) // 2, (size - plate_size) // 2)
    tile.alpha_composite(plate, offset)
    tile.save(path, optimize=True)
    print("wrote", path.relative_to(ROOT))


def make_round_icon(mark: Image.Image, path: Path, size: int) -> None:
    """Transparent background, just the white disc (favicon/touch icon)."""
    make_round_badge(mark, path, size)


def emblem_data_uri(mark: Image.Image) -> str:
    buffer = io.BytesIO()
    fit_into(mark, 112).save(buffer, format="PNG", optimize=True)
    return base64.b64encode(buffer.getvalue()).decode("ascii")


def make_favicon_svg(mark: Image.Image, path: Path) -> None:
    payload = emblem_data_uri(mark)
    svg = f"""<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" role="img" aria-label="Alpha Associates Tanzania Limited">
  <rect width="64" height="64" rx="14" fill="#0F3D2E"/>
  <circle cx="32" cy="32" r="25" fill="#FFFFFF"/>
  <image x="9" y="9" width="46" height="46" href="data:image/png;base64,{payload}"/>
</svg>
"""
    path.write_text(svg, encoding="utf-8")
    print("wrote", path.relative_to(ROOT))


def make_og(mark: Image.Image, path: Path) -> None:
    width, height = 1200, 630
    image = Image.new("RGB", (width, height), GREEN_900)
    plate = circle_canvas(156, (255, 255, 255, 255))
    inner = fit_into(mark, round(156 * 0.70))
    plate.alpha_composite(inner, ((156 - inner.width) // 2, (156 - inner.height) // 2))
    image.paste(plate, (92, 88), plate)

    draw = ImageDraw.Draw(image)
    draw.text((92, 300), "Digital business cards", font=ImageFont.truetype(FONT_BOLD, 64), fill=WHITE)
    sub_font = ImageFont.truetype(FONT_REGULAR, 34)
    draw.text((92, 396), "Alpha Associates Tanzania Limited", font=sub_font, fill=GREEN_100)
    draw.text(
        (92, 450),
        "Find a team member. Save the contact. Share the card.",
        font=sub_font,
        fill=GREEN_100,
    )
    draw.rectangle([92, 540, 1108, 542], fill=GREEN_100)
    draw.text((92, 570), "aatl.co.tz", font=ImageFont.truetype(FONT_REGULAR, 28), fill=GREEN_100)

    image.save(path, optimize=True)
    print("wrote", path.relative_to(ROOT))


def main() -> None:
    ICONS.mkdir(parents=True, exist_ok=True)
    lockup = load_source()
    mark, _wordmark = split_lockup(lockup)

    # The site shows the lockup at roughly 150 CSS pixels wide, so 400px keeps
    # it crisp on 2x screens without shipping the full-resolution master.
    header_lockup = lockup.copy()
    header_lockup.thumbnail((400, 400), Image.LANCZOS)

    header_lockup.save(ASSETS / "logo.png", optimize=True)
    print("wrote", (ASSETS / "logo.png").relative_to(ROOT))

    recolor_for_dark(header_lockup).save(ASSETS / "logo-light.png", optimize=True)
    print("wrote", (ASSETS / "logo-light.png").relative_to(ROOT))

    make_round_badge(mark, ASSETS / "logo-badge.png")

    make_favicon_svg(mark, ICONS / "favicon.svg")
    make_round_icon(mark, ICONS / "favicon-32.png", 32)
    make_round_icon(mark, ICONS / "apple-touch-icon.png", 180)
    make_icon(mark, ICONS / "icon-192.png", 192, 0.72)
    make_icon(mark, ICONS / "icon-512.png", 512, 0.72)
    make_icon(mark, ICONS / "icon-maskable-512.png", 512, 0.56)
    make_og(mark, ICONS / "og-logo.png")


if __name__ == "__main__":
    main()
