#!/usr/bin/env python3
"""
Draws the WordPress.org listing assets for Reshelfy as SVG and renders the PNGs:
banner-1544x500.png, banner-772x250.png, icon-256x256.png, icon-128x128.png, icon.svg.

Run it from the .wordpress-org/ folder:   cd .wordpress-org && python3 ../bin/make-assets.py
Needs rsvg-convert (librsvg) and the DM Sans font installed. It also leaves banner.svg
there, which you can delete. Then upload with: bin/release.sh --assets
"""
import math, subprocess
TEAL="#0E5A4C"; TEAL2="#147A66"; MINT="#DCEFE6"; CREAM="#F7F3EA"; INK="#1E2B2A"; MUTED="#53625F"
KRAFT="#D4A46A"; KRAFT_D="#B8854B"; KRAFT_L="#E6C08F"; TAPE="#EBD3AE"

def arrow(cx, cy, r, w, color, start=-50, sweep=280):
    """Circular 'return' arrow: an open ring with an arrowhead at its end."""
    a0=math.radians(start); a1=math.radians(start+sweep)
    x0,y0=cx+r*math.cos(a0), cy+r*math.sin(a0); x1,y1=cx+r*math.cos(a1), cy+r*math.sin(a1)
    large=1 if sweep>180 else 0
    ring=f"<path d='M{x0:.1f},{y0:.1f} A{r},{r} 0 {large} 1 {x1:.1f},{y1:.1f}' fill='none' stroke='{color}' stroke-width='{w}' stroke-linecap='round'/>"
    # arrowhead: at the end point, pointing along the direction of travel (tangent, clockwise)
    tx,ty=-math.sin(a1), math.cos(a1)   # tangent
    nx,ny=math.cos(a1), math.sin(a1)    # outward normal
    L=w*1.9; H=w*1.35
    tip=(x1+tx*L*0.9, y1+ty*L*0.9)
    b1=(x1+nx*H - tx*L*0.25, y1+ny*H - ty*L*0.25); b2=(x1-nx*H - tx*L*0.25, y1-ny*H - ty*L*0.25)
    head=f"<path d='M{tip[0]:.1f},{tip[1]:.1f} L{b1[0]:.1f},{b1[1]:.1f} L{b2[0]:.1f},{b2[1]:.1f} Z' fill='{color}' stroke='{color}' stroke-width='{w*0.35:.1f}' stroke-linejoin='round'/>"
    return ring+head

def box(x, y, w, h, body=KRAFT, side=KRAFT_D, top=KRAFT_L, tape=True):
    """Flat cardboard box seen from the front, with a lid strip and tape."""
    lid=h*0.2
    s=f"<rect x='{x}' y='{y+lid}' width='{w}' height='{h-lid}' rx='{w*0.04:.1f}' fill='{body}'/>"
    s+=f"<rect x='{x-w*0.03:.1f}' y='{y}' width='{w*1.06:.1f}' height='{lid:.1f}' rx='{w*0.04:.1f}' fill='{top}'/>"
    s+=f"<rect x='{x}' y='{y+lid}' width='{w}' height='{h*0.05:.1f}' fill='{side}' opacity='0.55'/>"
    if tape: s+=f"<rect x='{x+w*0.42:.1f}' y='{y}' width='{w*0.16:.1f}' height='{lid+h*0.16:.1f}' fill='{TAPE}'/>"
    return s

def icon_svg():
    S=256
    s=f"<svg xmlns='http://www.w3.org/2000/svg' width='{S}' height='{S}' viewBox='0 0 {S} {S}'>"
    s+=f"<rect width='{S}' height='{S}' rx='56' fill='{TEAL}'/>"
    # shelf
    s+=f"<rect x='34' y='190' width='188' height='16' rx='8' fill='{CREAM}'/>"
    s+=f"<rect x='58' y='206' width='12' height='20' rx='4' fill='{CREAM}' opacity='0.75'/><rect x='186' y='206' width='12' height='20' rx='4' fill='{CREAM}' opacity='0.75'/>"
    # box on the shelf
    s+=box(62, 58, 132, 132)
    # return arrow on the box front
    s+=arrow(128, 132, 30, 11, TEAL)
    return s+"</svg>"

def banner_svg():
    W,H=1544,500
    s=f"<svg xmlns='http://www.w3.org/2000/svg' width='{W}' height='{H}' viewBox='0 0 {W} {H}'>"
    s+=f"<rect width='{W}' height='{H}' fill='{CREAM}'/>"
    # soft backdrop circle behind the scene
    s+=f"<circle cx='1190' cy='250' r='230' fill='{MINT}'/>"
    # wordmark + tagline
    s+=f"<text x='110' y='235' font-family='DM Sans' font-weight='800' font-size='132' fill='{TEAL}' letter-spacing='-3'>Reshelfy</text>"
    s+=f"<text x='114' y='305' font-family='DM Sans' font-weight='500' font-size='40' fill='{INK}'>Turn returned items into new sales,</text>"
    s+=f"<text x='114' y='357' font-family='DM Sans' font-weight='500' font-size='40' fill='{INK}'>right on the original product page.</text>"
    s+=f"<rect x='114' y='398' width='96' height='8' rx='4' fill='{TEAL2}'/>"
    # shelf with brackets
    sx,sy,sw=930,382,500
    s+=f"<rect x='{sx}' y='{sy}' width='{sw}' height='22' rx='11' fill='{TEAL}'/>"
    for bx in (sx+60, sx+sw-76):
        s+=f"<rect x='{bx}' y='{sy+22}' width='16' height='42' rx='5' fill='{TEAL}' opacity='0.8'/>"
    # boxes: two plain ones and the 'hero' returned box with the arrow and a tag
    s+=box(985, 262, 120, 120)
    hx,hy,hw,hh=1135,212,180,170
    s+=box(hx,hy,hw,hh)
    s+=arrow(hx+hw/2, hy+hh*0.6, 40, 14, TEAL)
    # condition tag hanging from the hero box's corner
    s+=f"<path d='M{hx+hw-8},{hy+40} C{hx+hw+30},{hy+40} {hx+hw+40},{hy+70} {hx+hw+44},{hy+96}' fill='none' stroke='{INK}' stroke-width='3'/>"
    tx,ty=hx+hw+14,hy+96
    s+=f"<g transform='rotate(8 {tx+70} {ty+26})'><rect x='{tx}' y='{ty}' width='144' height='52' rx='12' fill='{TEAL}'/>"
    s+=f"<circle cx='{tx+20}' cy='{ty+26}' r='6' fill='{CREAM}'/>"
    s+=f"<text x='{tx+82}' y='{ty+34}' text-anchor='middle' font-family='DM Sans' font-weight='700' font-size='23' fill='{CREAM}'>Like New</text></g>"
    return s+"</svg>"

open('icon.svg','w').write(icon_svg()); open('banner.svg','w').write(banner_svg())  # banner.svg is only an intermediate file
for out,src,w,h in [('icon-256x256.png','icon.svg',256,256),('icon-128x128.png','icon.svg',128,128),
                    ('banner-1544x500.png','banner.svg',1544,500),('banner-772x250.png','banner.svg',772,250)]:
    subprocess.run(['rsvg-convert','-w',str(w),'-h',str(h),'-o',out,src],check=True)
print('ok')
