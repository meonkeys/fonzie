#!/usr/bin/env python3
# SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
# SPDX-License-Identifier: AGPL-3.0-or-later
"""Generate the launcher icon from android/icon.svg. Run via `just icon`.

Writes the adaptive icon's foreground as an Android vector drawable, and prints a square SVG of the whole icon
on stdout for rendering the F-Droid store icon.

Handles only the SVG features icon.svg uses: path/circle/polygon, groups
with inherited presentation attributes, and objectBoundingBox linear
gradients. Fails loudly on anything else.
"""
import re
import sys
import xml.etree.ElementTree as ET

SVG = '{http://www.w3.org/2000/svg}'
RES = 'android/app/src/main/res'
# Adaptive icons are 108x108dp; launchers show roughly the middle 72dp.
SCALE = 0.135
CENTER_Y = 55
INHERITED = ('fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'opacity')


def to_path(el):
    tag = el.tag.removeprefix(SVG)
    if tag == 'path':
        return ' '.join(el.get('d').split())
    if tag == 'circle':
        cx, cy, r = (float(el.get(k)) for k in ('cx', 'cy', 'r'))
        return f'M{cx - r:g},{cy:g} a{r:g},{r:g} 0 1,0 {2 * r:g},0 a{r:g},{r:g} 0 1,0 {-2 * r:g},0 Z'
    if tag == 'polygon':
        return 'M' + ' L'.join(el.get('points').split()) + ' Z'
    sys.exit(f'icon.py: unsupported element <{tag}>')


def shapes(el, inherited):
    attrs = dict(inherited)
    attrs.update({k: el.get(k) for k in INHERITED if el.get(k) is not None})
    tag = el.tag.removeprefix(SVG)
    if tag in ('svg', 'g'):
        for child in el:
            yield from shapes(child, attrs)
    elif tag != 'defs':
        yield to_path(el), attrs


def gradients(root):
    def fraction(s):
        return float(s.rstrip('%')) / 100

    found = {}
    for g in root.iter(SVG + 'linearGradient'):
        stops = [(fraction(s.get('offset')), s.get('stop-color')) for s in g.iter(SVG + 'stop')]
        found[g.get('id')] = [fraction(g.get(k)) for k in ('x1', 'y1', 'x2', 'y2')], stops
    return found


def bbox(d):
    # Includes curve control points: close enough for placing a gradient.
    nums = [float(n) for n in re.findall(r'-?\d+(?:\.\d+)?', d)]
    xs, ys = nums[0::2], nums[1::2]
    return min(xs), min(ys), max(xs), max(ys)


def gradient_xml(gradient, d):
    (x1, y1, x2, y2), stops = gradient
    left, top, right, bottom = bbox(d)
    w, h = right - left, bottom - top
    items = ''.join(f'\n                    <item android:offset="{o:g}" android:color="{c}" />' for o, c in stops)
    return f'''
            <aapt:attr name="android:fillColor">
                <gradient
                    android:type="linear"
                    android:startX="{left + x1 * w:g}"
                    android:startY="{top + y1 * h:g}"
                    android:endX="{left + x2 * w:g}"
                    android:endY="{top + y2 * h:g}">{items}
                </gradient>
            </aapt:attr>'''


def path_xml(d, a, grads):
    fill, stroke = a.get('fill', '#000000'), a.get('stroke', 'none')
    attrs, children = [f'android:pathData="{d}"'], ''
    if fill.startswith('url(#'):
        children = gradient_xml(grads[fill[5:-1]], d)
    elif fill != 'none':
        attrs.append(f'android:fillColor="{fill}"')
        if 'opacity' in a:
            attrs.append(f'android:fillAlpha="{a["opacity"]}"')
    if stroke != 'none':
        attrs.append(f'android:strokeColor="{stroke}"')
        attrs.append(f'android:strokeWidth="{a.get("stroke-width", "1")}"')
        if 'stroke-linecap' in a:
            attrs.append(f'android:strokeLineCap="{a["stroke-linecap"]}"')
        if 'stroke-linejoin' in a:
            attrs.append(f'android:strokeLineJoin="{a["stroke-linejoin"]}"')
    body = '\n            '.join(attrs)
    if children:
        return f'\n        <path\n            {body}>{children}\n        </path>'
    return f'\n        <path\n            {body} />'


def vector(root, center):
    grads = gradients(root)
    paths = ''.join(path_xml(d, a, grads) for d, a in shapes(root, {}))
    cx, cy = center
    return f'''<?xml version="1.0" encoding="utf-8"?>
<!-- Generated from android/icon.svg by `just icon`. Do not edit. -->
<vector xmlns:android="http://schemas.android.com/apk/res/android"
    xmlns:aapt="http://schemas.android.com/aapt"
    android:width="108dp"
    android:height="108dp"
    android:viewportWidth="108"
    android:viewportHeight="108">
    <group
        android:pivotX="{cx:g}"
        android:pivotY="{cy:g}"
        android:scaleX="{SCALE}"
        android:scaleY="{SCALE}"
        android:translateX="{54 - cx:g}"
        android:translateY="{CENTER_Y - cy:g}">{paths}
    </group>
</vector>
'''


def main():
    root = ET.parse('android/icon.svg').getroot()
    _, _, width, height = (float(n) for n in root.get('viewBox').split())
    cx, cy = width / 2, height / 2
    with open(f'{RES}/drawable/ic_launcher_foreground.xml', 'w') as f:
        f.write(vector(root, (cx, cy)))

    colors = open(f'{RES}/values/colors.xml').read()
    background = re.search(r'name="ic_launcher_background">([^<]+)<', colors)[1]
    art = open('android/icon.svg').read()
    art = art[art.index('>', art.index('<svg')) + 1:art.rindex('</svg>')]
    print(f'''<svg xmlns="http://www.w3.org/2000/svg" viewBox="18 18 72 72">
<rect width="108" height="108" fill="{background}"/>
<g transform="translate(54 {CENTER_Y}) scale({SCALE}) translate({-cx:g} {-cy:g})">{art}</g>
</svg>''')


main()
