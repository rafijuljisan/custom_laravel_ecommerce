#!/usr/bin/env python3
"""
Builds mPDF-safe copies of Noto Serif Bengali.

mPDF cannot parse some advanced GPOS (positioning) lookups. This empties only
those lookups and keeps GSUB, which forms the Bengali conjuncts and vowel signs.

Run from the project root:  python3 scripts/make-pdf-fonts.py
"""
import sys
from pathlib import Path

from fontTools.ttLib import TTFont

FONT_DIR = Path("resources/fonts/notoserifbengali")
UNSUPPORTED = {5, 7, 8}  # mark-to-ligature, contextual, chained contextual


def lookup_type(lookup):
    # Type 9 is a wrapper; the real type is stored in its subtables.
    if lookup.LookupType == 9 and lookup.SubTable:
        return lookup.SubTable[0].ExtensionLookupType
    return lookup.LookupType


def convert(weight):
    source = FONT_DIR / f"NotoSerifBengali-{weight}.ttf"
    target = FONT_DIR / f"NotoSerifBengaliPdf-{weight}.ttf"

    if not source.exists():
        sys.exit(f"Missing font: {source}")

    font = TTFont(source)
    removed = 0

    if "GPOS" in font and font["GPOS"].table.LookupList:
        for lookup in font["GPOS"].table.LookupList.Lookup:
            if lookup_type(lookup) in UNSUPPORTED:
                lookup.LookupType = 1
                lookup.SubTable = []
                lookup.SubTableCount = 0
                removed += 1

    font.save(target)
    print(f"{target.name}: removed {removed} unsupported lookup(s)")


if __name__ == "__main__":
    for weight in ("Regular", "Bold"):
        convert(weight)
