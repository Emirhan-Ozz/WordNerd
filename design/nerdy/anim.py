"""Nerdy animasyonları: her kare parametrelerle kurulur ve Cycles ile çizilir."""
import math
import sys
import bpy
from mathutils import Vector

sys.path.insert(0, '/home/claude/mascot')
import nerdy as N  # noqa: E402

D = bpy.data
C = bpy.context
BODY_Z, HALF, FRONT = N.BODY_Z, N.HALF, N.FRONT


def lerp(a, b, t):
    return a + (b - a) * t


def vlerp(a, b, t):
    return tuple(lerp(x, y, t) for x, y in zip(a, b))


def ease(t):
    return 0.5 - 0.5 * math.cos(math.pi * max(0.0, min(1.0, t)))


DEFAULT = {
    'root_z': 0.0, 'squash': 0.0, 'tilt': 0.0, 'turn': 0.0,
    'blink': 0.0, 'look': (0.0, 0.0), 'brow_z': 0.0, 'brow_tilt': 0.12,
    'mouth': 'smile', 'smile': 1.0, 'open': 0.0,
    'hand_l': (-1.35, -0.05, 0.85), 'hand_r': (1.35, -0.05, 0.85),
    'feet_lift': 0.0, 'wink': 0.0, 'thumb': 0.0, 'akimbo': 0.0,
}


def build(p, body='#ffffff'):
    q = dict(DEFAULT)
    q.update(p)
    p = q
    N.reset()
    M = N.materials(body)
    base = N.coll('Nerdy')
    objs = []

    def add(o, m, smooth=True):
        N.put(o, base, m, smooth)
        objs.append(o)
        return o

    b = N.box((0, 0, BODY_Z), (2 * HALF, 2 * HALF, 2 * HALF), bevel=0.32)
    b.name = 'Body'
    add(b, M['body'])

    # eyes
    ez = BODY_Z + 0.28
    lx, lz = p['look']
    for s in (-1, 1):
        open_f = max(0.06, 1 - max(p['blink'], p['wink'] if s == 1 else 0.0))
        w = N.sphere((s * 0.4, FRONT + 0.02, ez), 0.27, scale=(1, 0.45, 1.08 * open_f))
        add(w, M['white'])
        if open_f > 0.35:
            pu = N.sphere((s * 0.4 - 0.02 + lx, FRONT - 0.1, ez - 0.02 + lz), 0.135, scale=(1, 0.55, 1.1 * min(1, open_f * 1.2)))
            add(pu, M['pupil'])
            sh = N.sphere((s * 0.4 + 0.04 + lx, FRONT - 0.17, ez + 0.06 + lz), 0.04)
            add(sh, M['shine'])
        else:
            if p['wink'] and s == 1:
                lid = N.curve([(s * 0.4 - 0.2, FRONT - 0.1, ez - 0.04), (s * 0.4, FRONT - 0.12, ez + 0.08), (s * 0.4 + 0.2, FRONT - 0.1, ez - 0.04)], 0.045, 'Lid')
            else:
                lid = N.curve([(s * 0.4 - 0.24, FRONT - 0.06, ez), (s * 0.4, FRONT - 0.09, ez - 0.05), (s * 0.4 + 0.24, FRONT - 0.06, ez)], 0.03, 'Lid')
            add(lid, M['pupil'], smooth=False)
        tilt = p['brow_tilt']
        bz = ez + 0.42 + p['brow_z'] + (0.06 * p['wink'] if s == -1 else -0.03 * p['wink'])
        br = N.capsule((s * 0.4 - 0.15, FRONT - 0.02, bz + s * tilt * 0.15), (s * 0.4 + 0.15, FRONT - 0.02, bz - s * tilt * 0.15), 0.055)
        add(N.join(br, 'Brow'), M['rim'])
        c = N.sphere((s * 0.72, FRONT - 0.005, BODY_Z - 0.12), 0.14, scale=(1.1, 0.25, 0.7))
        add(c, M['cheek'])

    # glasses
    for s in (-1, 1):
        add(N.torus((s * 0.4, FRONT - 0.15, ez), 0.33, 0.04, rot=(math.pi / 2, 0, 0)), M['rim'])
        add(N.cyl((s * 0.4, FRONT - 0.13, ez), 0.31, 0.01, rot=(math.pi / 2, 0, 0)), M['lens'])
        add(N.join(N.capsule((s * 0.72, FRONT - 0.12, ez + 0.05), (s * 0.93, -0.1, ez + 0.08), 0.03), 'Temple'), M['rim'])
    add(N.curve([(-0.08, FRONT - 0.15, ez + 0.06), (0, FRONT - 0.17, ez + 0.1), (0.08, FRONT - 0.15, ez + 0.06)], 0.03, 'Bridge'), M['rim'], smooth=False)

    # mouth
    mz = BODY_Z - 0.3
    y = FRONT - 0.03
    if p['mouth'] == 'o':
        o = p['open']
        add(N.sphere((0, FRONT - 0.01, mz - 0.03), 0.13, scale=(0.75 + 0.25 * o, 0.3, 0.6 + 0.6 * o)), M['mouth'])
    elif p['mouth'] == 'grin':
        o = p['open']
        g = half_disc((0, FRONT + 0.03, mz + 0.06), 0.26, 0.45 + 0.55 * o)
        add(g, M['mouth'], smooth=False)
        t = N.sphere((0, FRONT - 0.02, mz + 0.06 - 0.26 * (0.45 + 0.55 * o) * 0.62), 0.11, scale=(1.15, 0.25, 0.5 + 0.2 * o))
        add(t, M['tongue'])
    else:
        sm = p['smile']  # 1 happy, 0 flat, -1 sad
        w = 0.3 - 0.06 * max(0, -sm)
        add(N.curve([(-w, y, mz + 0.06 * sm - 0.04 * max(0, -sm)), (0, y - 0.02, mz - 0.14 * sm + 0.02 * max(0, -sm)), (w, y, mz + 0.06 * sm - 0.04 * max(0, -sm))], 0.045, 'Mouth'), M['mouth'], smooth=False)

    # arms
    sh_z = BODY_Z - 0.1
    for s, key in ((-1, 'hand_l'), (1, 'hand_r')):
        a = (s * (HALF - 0.02), 0, sh_z)
        h = p[key]
        mid = ((a[0] + h[0]) / 2 + s * 0.12, (a[1] + h[1]) / 2, (a[2] + h[2]) / 2 + (0.05 if h[2] < sh_z else -0.05))
        if s == -1 and p['akimbo']:
            mid = (a[0] - 0.42 * p['akimbo'], a[1], (a[2] + h[2]) / 2 - 0.05)
        add(N.curve([a, mid, h], 0.075, 'Arm'), M['limb'], smooth=False)
        add(N.sphere(h, 0.19, scale=(1, 0.9, 1)), M['glove'])
        if s == 1 and p['thumb']:
            th = N.join(N.capsule((h[0] - 0.04, h[1] - 0.05, h[2] + 0.08), (h[0] - 0.06, h[1] - 0.08, h[2] + 0.08 + 0.2 * p['thumb']), 0.065), 'Thumb')
            add(th, M['glove'])

    # legs and shoes (feet stay on the ground unless the body jumps)
    fl = p['feet_lift']
    for s in (-1, 1):
        x = s * 0.42
        add(N.join(N.capsule((x, 0, BODY_Z - HALF + 0.05), (x, 0, 0.3 + fl * 0.3), 0.08), 'Leg'), M['limb'])
        add(N.sphere((x, -0.12, 0.2 + fl * 0.3), 0.26, scale=(0.95, 1.35, 0.6)), M['shoe'])
        so = N.cyl((x, -0.12, 0.075 + fl * 0.3), 0.25, 0.06)
        so.scale = (0.95, 1.35, 1)
        add(so, M['sole'])

    root = D.objects.new('Root', None)
    C.scene.collection.objects.link(root)
    for o in objs:
        o.parent = root
    root.location = (0, 0, p['root_z'])
    sq = p['squash']
    root.scale = (1 + sq * 0.6, 1 + sq * 0.6, 1 - sq)
    root.rotation_euler = (0, p['tilt'], p['turn'])
    return M


def half_disc(center, r, depth_scale):
    """Lower half of a flat disc facing the camera (open smile)."""
    import bmesh
    o = N.cyl(center, r, 0.08, rot=(math.pi / 2, 0, 0), verts=48)
    bm = bmesh.new()
    bm.from_mesh(o.data)
    geom = bm.verts[:] + bm.edges[:] + bm.faces[:]
    # local z of the cylinder is world -y; cut with plane through center along world z
    bmesh.ops.bisect_plane(bm, geom=geom, plane_co=(0, 0, 0), plane_no=(0, 1, 0), clear_outer=True, clear_inner=False)
    bmesh.ops.contextual_create(bm, geom=[e for e in bm.edges if e.is_boundary])
    bm.to_mesh(o.data)
    bm.free()
    o.scale = (1, 1, 1)
    o.data.update()
    # squash vertically
    for v in o.data.vertices:
        v.co.y *= depth_scale
    return o


# ---------------------------------------------------------------- animations
ARM_DOWN_L = (-1.35, -0.05, 0.85)
ARM_DOWN_R = (1.35, -0.05, 0.85)


def blink_at(t, at, width=0.06):
    d = abs(t - at)
    return max(0.0, 1 - d / width) if d < width else 0.0


def anim_idle(t):
    br = math.sin(t * 2 * math.pi)
    sway = math.sin(t * 2 * math.pi + 0.8)
    look = 0.05 * ease((t - 0.45) / 0.1) * (1 - ease((t - 0.8) / 0.1))
    return {
        'squash': 0.025 * br, 'root_z': 0.0,
        'blink': blink_at(t, 0.3, 0.05),
        'look': (look, 0.0),
        'hand_l': (-1.35 - 0.04 * sway, -0.05, 0.85 + 0.05 * br),
        'hand_r': (1.35 + 0.04 * sway, -0.05, 0.85 + 0.05 * br),
        'brow_z': 0.015 * br,
    }


def anim_wave(t):
    w = math.sin(t * 2 * math.pi * 2)  # two waves per loop
    ang = 0.35 * w
    cx, cz, r = 1.05, 1.55, 0.95
    hand = (cx + r * math.sin(0.45 + ang), -0.2, cz + r * math.cos(0.45 + ang))
    return {
        'tilt': -0.05 + 0.02 * w, 'squash': 0.015 * math.sin(t * 2 * math.pi),
        'hand_r': hand, 'hand_l': ARM_DOWN_L, 'blink': blink_at(t, 0.75, 0.05),
        'brow_z': 0.03, 'smile': 1.0,
    }


def anim_think(t):
    lx = 0.07 * math.sin(t * 2 * math.pi)
    tap = 0.04 * abs(math.sin(t * 2 * math.pi * 3))
    return {
        'look': (0.06 + lx * 0.6, 0.07), 'brow_tilt': 0.18, 'brow_z': 0.03,
        'mouth': 'smile', 'smile': 0.25,
        'hand_r': (0.55, FRONT - 0.35, BODY_Z - 0.52 + tap), 'hand_l': (-1.3, -0.05, 0.9),
        'tilt': 0.05 * math.sin(t * 2 * math.pi), 'squash': 0.015 * math.sin(t * 4 * math.pi),
        'blink': blink_at(t, 0.6, 0.05),
    }


def anim_hop(t):
    # anticipation squash -> jump -> land squash -> settle
    if t < 0.2:
        k = ease(t / 0.2)
        return {'squash': 0.12 * k, 'hand_l': vlerp(ARM_DOWN_L, (-1.4, -0.05, 0.75), k), 'hand_r': vlerp(ARM_DOWN_R, (1.4, -0.05, 0.75), k)}
    if t < 0.7:
        k = (t - 0.2) / 0.5
        h = 4 * k * (1 - k)
        return {'root_z': 0.75 * h, 'squash': -0.08 * h, 'feet_lift': 0.0,
                'hand_l': vlerp((-1.4, -0.05, 0.75), (-1.45, -0.1, 1.9), h), 'hand_r': vlerp((1.4, -0.05, 0.75), (1.45, -0.1, 1.9), h),
                'mouth': 'grin', 'open': h, 'brow_z': 0.06 * h}
    k = (t - 0.7) / 0.3
    sq = 0.13 * math.sin(math.pi * min(1, k * 1.4)) * (1 - k)
    return {'squash': sq, 'mouth': 'smile', 'smile': 1.0}


def anim_cheer(t):
    ph = (t * 2) % 1.0  # two jumps per loop
    h = 4 * ph * (1 - ph)
    sq = 0.1 * max(0.0, 1 - ph / 0.12) if ph < 0.12 else 0.0
    up = 0.15 * math.sin(t * 2 * math.pi * 2)
    return {
        'root_z': 0.45 * h, 'squash': sq - 0.05 * h,
        'hand_l': (-1.45, -0.15, 2.25 + up), 'hand_r': (1.45, -0.15, 2.25 - up),
        'mouth': 'grin', 'open': 0.4 + 0.6 * h, 'brow_z': 0.07, 'brow_tilt': 0.1,
        'tilt': 0.06 * math.sin(t * 2 * math.pi),
    }


def anim_sad(t):
    s = math.sin(t * 2 * math.pi)
    sigh = ease((t - 0.35) / 0.15) * (1 - ease((t - 0.6) / 0.2))
    return {
        'squash': 0.03 + 0.05 * sigh, 'root_z': 0.0, 'tilt': 0.03 * s,
        'look': (0.0, -0.06), 'brow_tilt': 0.42, 'brow_z': -0.02,
        'mouth': 'smile', 'smile': -1.0, 'blink': 0.35 + 0.3 * sigh,
        'hand_l': (-1.12, -0.1, 0.62 - 0.05 * sigh), 'hand_r': (1.12, -0.1, 0.62 - 0.05 * sigh),
    }


R0 = (0.78, -1.12, 1.08)


def anim_flick(t):
    # leaning, looks at the viewer, winks, flicks a letter tile up with the thumb and catches it
    sway = math.sin(t * 2 * math.pi)
    wink = blink_at(t, 0.17, 0.07) * 1.4
    hand = list(R0)
    if 0.28 <= t < 0.45:  # flick: quick jerk up, then back down
        k = (t - 0.28) / 0.17
        hand[2] += 0.32 * math.sin(math.pi * min(1, k * 1.6)) if k < 0.625 else 0.0
    if 0.66 <= t < 0.86:  # reach up to catch, then dip with the weight
        k = (t - 0.66) / 0.2
        hand[2] += 0.16 * math.sin(math.pi * k) - 0.08 * math.sin(math.pi * max(0, k - 0.4) / 0.6)
    up = ease((t - 0.34) / 0.12) * (1 - ease((t - 0.58) / 0.14))
    p = {
        'tilt': -0.13 + 0.015 * sway, 'turn': 0.06, 'squash': 0.01 * sway,
        'look': (0.03 * up, 0.08 * up), 'wink': min(1.0, wink), 'blink': blink_at(t, 0.93, 0.04),
        'brow_z': 0.03 * up, 'smile': 1.0, 'thumb': 1.0, 'akimbo': 1.0,
        'hand_r': tuple(hand), 'hand_l': (-0.98, -0.05, 0.95),
    }
    if 0.72 <= t < 0.9:
        p.update({'mouth': 'grin', 'open': 0.35 * math.sin(math.pi * (t - 0.72) / 0.18)})
    return p


ANIMS = {
    'idle': (anim_idle, 48, True),
    'wave': (anim_wave, 36, True),
    'think': (anim_think, 48, True),
    'hop': (anim_hop, 18, False),
    'cheer': (anim_cheer, 36, True),
    'sad': (anim_sad, 48, True),
    'flick': (anim_flick, 72, True),
}
