"""Nerdy: WordNerd maskotu. Blender (bpy) ile modeller, aksesuarlar ayrı koleksiyonlarda."""
import math
import bpy
from mathutils import Vector

C = bpy.context
D = bpy.data


def hexcol(h, a=1.0):
    h = h.lstrip('#')
    srgb = [int(h[i:i + 2], 16) / 255 for i in (0, 2, 4)]
    lin = [c / 12.92 if c <= 0.04045 else ((c + 0.055) / 1.055) ** 2.4 for c in srgb]
    return (*lin, a)


def mat(name, color, rough=0.5, metal=0.0, emit=0.0, coat=0.0, alpha=1.0, transmission=0.0):
    m = D.materials.get(name) or D.materials.new(name)
    m.use_nodes = True
    b = m.node_tree.nodes['Principled BSDF']
    b.inputs['Base Color'].default_value = hexcol(color)
    b.inputs['Roughness'].default_value = rough
    b.inputs['Metallic'].default_value = metal
    b.inputs['Coat Weight'].default_value = coat
    b.inputs['Alpha'].default_value = alpha
    b.inputs['Transmission Weight'].default_value = transmission
    if emit:
        b.inputs['Emission Color'].default_value = hexcol(color)
        b.inputs['Emission Strength'].default_value = emit
    return m


def coll(name, hidden=False):
    c = D.collections.get(name)
    if not c:
        c = D.collections.new(name)
        C.scene.collection.children.link(c)
    c.hide_render = hidden
    c.hide_viewport = hidden
    return c


def put(obj, collection, material=None, smooth=True):
    for c in obj.users_collection:
        c.objects.unlink(obj)
    collection.objects.link(obj)
    if material is not None:
        obj.data.materials.clear()
        obj.data.materials.append(material)
    if smooth and obj.type == 'MESH':
        for p in obj.data.polygons:
            p.use_smooth = True
    return obj


def sphere(loc, r, scale=(1, 1, 1), seg=40):
    bpy.ops.mesh.primitive_uv_sphere_add(segments=seg, ring_count=seg // 2, radius=r, location=loc)
    o = C.active_object
    o.scale = scale
    return o


def cyl(loc, r, depth, rot=(0, 0, 0), verts=40):
    bpy.ops.mesh.primitive_cylinder_add(vertices=verts, radius=r, depth=depth, location=loc, rotation=rot)
    return C.active_object


def cone(loc, r1, r2, depth, rot=(0, 0, 0), verts=40):
    bpy.ops.mesh.primitive_cone_add(vertices=verts, radius1=r1, radius2=r2, depth=depth, location=loc, rotation=rot)
    return C.active_object


def torus(loc, major, minor, rot=(0, 0, 0), arc=None):
    bpy.ops.mesh.primitive_torus_add(major_radius=major, minor_radius=minor, location=loc, rotation=rot,
                                     major_segments=64, minor_segments=20)
    return C.active_object


def box(loc, size, rot=(0, 0, 0), bevel=0.0):
    bpy.ops.mesh.primitive_cube_add(size=1, location=loc, rotation=rot)
    o = C.active_object
    o.scale = size
    bpy.ops.object.transform_apply(scale=True)
    if bevel:
        m = o.modifiers.new('bevel', 'BEVEL')
        m.width = bevel
        m.segments = 6
        m.limit_method = 'NONE'
    return o


def capsule(a, b, r):
    a, b = Vector(a), Vector(b)
    d = b - a
    o = cyl((a + b) / 2, r, d.length)
    o.rotation_mode = 'QUATERNION'
    o.rotation_quaternion = Vector((0, 0, 1)).rotation_difference(d.normalized())
    s1 = sphere(a, r, seg=24)
    s2 = sphere(b, r, seg=24)
    return [o, s1, s2]


def join(objs, name):
    bpy.ops.object.select_all(action='DESELECT')
    for o in objs:
        o.select_set(True)
    C.view_layer.objects.active = objs[0]
    bpy.ops.object.join()
    o = C.active_object
    o.name = name
    return o


def curve(points, bevel, name):
    cu = D.curves.new(name, 'CURVE')
    cu.dimensions = '3D'
    cu.bevel_depth = bevel
    cu.bevel_resolution = 6
    cu.use_fill_caps = True
    sp = cu.splines.new('BEZIER')
    sp.bezier_points.add(len(points) - 1)
    for p, co in zip(sp.bezier_points, points):
        p.co = co
        p.handle_left_type = p.handle_right_type = 'AUTO'
    o = D.objects.new(name, cu)
    C.scene.collection.objects.link(o)
    return o


def reset():
    bpy.ops.wm.read_factory_settings(use_empty=True)


# ---------------------------------------------------------------- materials
def materials(body='#6aaa64'):
    return {
        'body': mat('Body', body, rough=0.42, coat=0.35),
        'limb': mat('Limb', '#2b2d31', rough=0.55),
        'glove': mat('Glove', '#f4f4f2', rough=0.6),
        'white': mat('EyeWhite', '#ffffff', rough=0.25, coat=0.5),
        'pupil': mat('Pupil', '#141417', rough=0.2, coat=0.8),
        'shine': mat('Shine', '#ffffff', rough=0.1, emit=3.0),
        'rim': mat('Rim', '#1a1a1b', rough=0.35),
        'lens': mat('Lens', '#dfeff5', rough=0.05, alpha=0.18),
        'mouth': mat('Mouth', '#3a1f22', rough=0.5),
        'tongue': mat('Tongue', '#e8747c', rough=0.5),
        'cheek': mat('Cheek', '#f29a9a', rough=0.7),
        'shoe': mat('Shoe', '#2b2d31', rough=0.5),
        'sole': mat('Sole', '#f4f4f2', rough=0.6),
        'gold': mat('Gold', '#e8b923', rough=0.25, metal=1.0),
        'dark': mat('Dark', '#1d1f24', rough=0.45),
        'red': mat('Red', '#d6455b', rough=0.45),
        'blue': mat('Blue', '#3d7bd9', rough=0.45),
        'cream': mat('Cream', '#f3ead6', rough=0.7),
        'yellow': mat('Yellow', '#f2c94c', rough=0.45),
        'wood': mat('Wood', '#e2b98a', rough=0.6),
        'silver': mat('Silver', '#c9ced6', rough=0.2, metal=1.0),
        'glass': mat('Glass', '#bfe3ff', rough=0.05, alpha=0.3),
        'shade': mat('ShadeLens', '#121418', rough=0.08, coat=1.0),
    }


# ---------------------------------------------------------------- character
BODY_Z = 1.5          # center of the tile body
HALF = 0.9            # half size of the tile
FRONT = -HALF         # front face y


def build_body(M):
    body = coll('Nerdy_Body')
    b = box((0, 0, BODY_Z), (2 * HALF, 2 * HALF, 2 * HALF), bevel=0.32)
    b.name = 'Body'
    put(b, body, M['body'])
    return b


def build_face(M, expression='happy'):
    face = coll('Nerdy_Face')
    ez = BODY_Z + 0.28
    ex = 0.4
    parts = []
    for s in (-1, 1):
        w = sphere((s * ex, FRONT + 0.02, ez), 0.27, scale=(1, 0.45, 1.08))
        w.name = f'EyeWhite{s}'
        put(w, face, M['white'])
        look = 0.03 if expression != 'think' else 0.07
        py = 0.07 if expression != 'think' else 0.1
        p = sphere((s * ex - 0.02 + (0.06 if expression == 'think' else 0), FRONT - 0.1, ez - 0.02 + py * (1 if expression == 'think' else 0)), 0.135, scale=(1, 0.55, 1.1))
        p.name = f'Pupil{s}'
        put(p, face, M['pupil'])
        h = sphere((s * ex + 0.04 + (0.06 if expression == 'think' else 0), FRONT - 0.17, ez + 0.06 + (0.07 if expression == 'think' else 0)), 0.04)
        h.name = f'Shine{s}'
        put(h, face, M['shine'])
        if expression == 'sad':
            # droopy lids
            lid = sphere((s * ex, FRONT - 0.01, ez + 0.16), 0.28, scale=(1.02, 0.5, 0.5))
            lid.rotation_euler = (0, s * -0.35, 0)
            put(lid, face, M['body'])
        # eyebrows
        tilt = {'happy': 0.12, 'sad': 0.4, 'think': 0.25 if s > 0 else -0.05, 'wow': 0.0}.get(expression, 0.1)
        bz = ez + 0.42 + (0.06 if expression == 'wow' else 0) + (0.06 if expression == 'think' and s > 0 else 0)
        brow = capsule((s * ex - 0.15, FRONT - 0.02, bz - s * tilt * 0.15 * -1), (s * ex + 0.15, FRONT - 0.02, bz + s * tilt * 0.15 * -1), 0.055)
        brow = join(brow, f'Brow{s}')
        put(brow, face, M['rim'])
        c = sphere((s * 0.72, FRONT - 0.005, BODY_Z - 0.12), 0.14, scale=(1.1, 0.25, 0.7))
        c.name = f'Cheek{s}'
        put(c, face, M['cheek'])

    mz = BODY_Z - 0.3
    y = FRONT - 0.03
    if expression == 'happy':
        mo = curve([(-0.3, y, mz + 0.06), (0, y - 0.02, mz - 0.14), (0.3, y, mz + 0.06)], 0.045, 'Mouth')
        put(mo, face, M['mouth'], smooth=False)
    elif expression == 'wow':
        mo = sphere((0, FRONT - 0.01, mz - 0.03), 0.13, scale=(0.9, 0.3, 1.15))
        mo.name = 'Mouth'
        put(mo, face, M['mouth'])
    elif expression == 'sad':
        mo = curve([(-0.24, y, mz - 0.1), (0, y - 0.02, mz + 0.02), (0.24, y, mz - 0.1)], 0.042, 'Mouth')
        put(mo, face, M['mouth'], smooth=False)
    else:  # think
        mo = curve([(-0.18, y, mz - 0.02), (0.05, y - 0.02, mz - 0.05), (0.22, y, mz + 0.04)], 0.04, 'Mouth')
        put(mo, face, M['mouth'], smooth=False)
    return face


def build_glasses(M, name='Acc_face_round', hidden=False):
    g = coll(name, hidden)
    ez = BODY_Z + 0.28
    for s in (-1, 1):
        r = torus((s * 0.4, FRONT - 0.15, ez), 0.33, 0.04, rot=(math.pi / 2, 0, 0))
        put(r, g, M['rim'])
        l = cyl((s * 0.4, FRONT - 0.13, ez), 0.31, 0.01, rot=(math.pi / 2, 0, 0))
        put(l, g, M['lens'])
        t = capsule((s * 0.72, FRONT - 0.12, ez + 0.05), (s * 0.93, -0.1, ez + 0.08), 0.03)
        put(join(t, 'Temple'), g, M['rim'])
    br = curve([(-0.08, FRONT - 0.15, ez + 0.06), (0, FRONT - 0.17, ez + 0.1), (0.08, FRONT - 0.15, ez + 0.06)], 0.03, 'Bridge')
    put(br, g, M['rim'], smooth=False)
    return g


def build_limbs(M, pose='idle'):
    lc = coll('Nerdy_Limbs')
    # arms: (shoulder) -> (hand) per pose
    sh_z = BODY_Z - 0.1
    arm = {
        'idle':  {-1: (-1.35, -0.05, 0.85), 1: (1.35, -0.05, 0.85)},
        'wave':  {-1: (-1.35, -0.05, 0.85), 1: (1.45, -0.15, 2.35)},
        'cheer': {-1: (-1.45, -0.15, 2.35), 1: (1.45, -0.15, 2.35)},
        'sad':   {-1: (-1.15, -0.1, 0.65), 1: (1.15, -0.1, 0.65)},
        'think': {-1: (-1.35, -0.05, 0.85), 1: (0.55, FRONT - 0.35, BODY_Z - 0.52)},
        'hold':  {-1: (-1.35, -0.05, 0.85), 1: (1.3, -0.55, 1.05)},
    }[pose]
    for s in (-1, 1):
        a = (s * (HALF - 0.02), 0, sh_z)
        h = arm[s]
        mid = ((a[0] + h[0]) / 2 + s * 0.12, (a[1] + h[1]) / 2, (a[2] + h[2]) / 2 + (0.05 if h[2] < sh_z else -0.05))
        o = curve([a, mid, h], 0.075, f'Arm{s}')
        put(o, lc, M['limb'], smooth=False)
        g = sphere(h, 0.19, scale=(1, 0.9, 1))
        g.name = f'Hand{s}'
        put(g, lc, M['glove'])
    for s in (-1, 1):
        x = s * 0.42
        l = capsule((x, 0, BODY_Z - HALF + 0.05), (x, 0, 0.3), 0.08)
        put(join(l, f'Leg{s}'), lc, M['limb'])
        sh = sphere((x, -0.12, 0.2), 0.26, scale=(0.95, 1.35, 0.6))
        sh.name = f'Shoe{s}'
        put(sh, lc, M['shoe'])
        so = cyl((x, -0.12, 0.075), 0.25, 0.06)
        so.scale = (0.95, 1.35, 1)
        put(so, lc, M['sole'])


# ---------------------------------------------------------------- accessories
TOP = BODY_Z + HALF


def acc_head(M):
    # graduation cap
    c = coll('Acc_head_gradcap', True)
    put(cyl((0, 0, TOP + 0.05), 0.62, 0.32), c, M['dark'])
    put(box((0, 0, TOP + 0.24), (1.55, 1.55, 0.07), rot=(0, 0, math.pi / 4), bevel=0.02), c, M['dark'])
    put(sphere((0, 0, TOP + 0.29), 0.06), c, M['gold'])
    t = curve([(0, 0, TOP + 0.29), (0.5, -0.3, TOP + 0.29), (0.78, -0.5, TOP + 0.05)], 0.018, 'Tassel')
    put(t, c, M['gold'], smooth=False)
    put(cone((0.78, -0.5, TOP - 0.05), 0.07, 0.02, 0.2), c, M['gold'])

    # headphones
    c = coll('Acc_head_headphones', True)
    band = torus((0, 0, BODY_Z + 0.25), 1.08, 0.07, rot=(math.pi / 2, 0, math.pi / 2))
    # keep only the upper half
    bpy.ops.object.mode_set(mode='EDIT')
    bpy.ops.mesh.select_all(action='DESELECT')
    bpy.ops.object.mode_set(mode='OBJECT')
    for v in band.data.vertices:
        v.select = (band.matrix_world @ v.co).z < BODY_Z + 0.25
    bpy.ops.object.mode_set(mode='EDIT')
    bpy.ops.mesh.delete(type='VERT')
    bpy.ops.object.mode_set(mode='OBJECT')
    put(band, c, M['dark'])
    for s in (-1, 1):
        put(cyl((s * 1.0, 0, BODY_Z + 0.25), 0.36, 0.2, rot=(0, math.pi / 2, 0)), c, M['red'])
        put(cyl((s * 1.12, 0, BODY_Z + 0.25), 0.28, 0.1, rot=(0, math.pi / 2, 0)), c, M['dark'])

    # crown
    c = coll('Acc_head_crown', True)
    put(cyl((0, 0, TOP + 0.1), 0.62, 0.22, verts=8), c, M['gold'])
    for i in range(8):
        ang = i * math.pi / 4 + math.pi / 8
        put(cone((0.6 * math.cos(ang), 0.6 * math.sin(ang), TOP + 0.35), 0.13, 0.0, 0.32, verts=4), c, M['gold'])
        if i % 2 == 0:
            put(sphere((0.64 * math.cos(ang), 0.64 * math.sin(ang), TOP + 0.1), 0.07), c, M['red'])

    # beanie
    c = coll('Acc_head_beanie', True)
    bean = sphere((0, 0, TOP - 0.1), 0.95, scale=(1.02, 1.02, 0.62))
    put(bean, c, M['blue'])
    put(torus((0, 0, TOP - 0.12), 0.97, 0.12), c, M['cream'])
    put(sphere((0, 0, TOP + 0.52), 0.2), c, M['cream'])

    # party hat
    c = coll('Acc_head_party', True)
    put(cone((0.15, 0, TOP + 0.45), 0.42, 0.02, 0.95, rot=(0, 0.18, 0)), c, M['yellow'])
    for k, z in enumerate((0.2, 0.45, 0.7)):
        put(torus((0.15 + z * 0.18, 0, TOP + z), 0.42 * (1 - (z + 0.02) / 0.95), 0.035, rot=(0, 0.18, 0)), c, M['red'] if k % 2 == 0 else M['blue'])
    put(sphere((0.32, 0, TOP + 0.95), 0.1), c, M['red'])


def acc_face(M):
    ez = BODY_Z + 0.28
    build_glasses(M, 'Acc_face_round', hidden=False)

    c = coll('Acc_face_sunglasses', True)
    for s in (-1, 1):
        l = cyl((s * 0.4, FRONT - 0.15, ez), 0.33, 0.05, rot=(math.pi / 2, 0, 0))
        l.scale = (1.12, 0.85, 1)
        put(l, c, M['shade'])
        put(join(capsule((s * 0.74, FRONT - 0.12, ez + 0.08), (s * 0.93, -0.1, ez + 0.1), 0.03), 'T'), c, M['dark'])
    put(join(capsule((-0.12, FRONT - 0.16, ez + 0.12), (0.12, FRONT - 0.16, ez + 0.12), 0.035), 'Bridge'), c, M['dark'])

    c = coll('Acc_face_monocle', True)
    put(torus((0.4, FRONT - 0.15, ez), 0.33, 0.04, rot=(math.pi / 2, 0, 0)), c, M['gold'])
    put(cyl((0.4, FRONT - 0.13, ez), 0.31, 0.01, rot=(math.pi / 2, 0, 0)), c, M['lens'])
    ch = curve([(0.73, FRONT - 0.15, ez - 0.05), (0.85, FRONT - 0.2, BODY_Z - 0.4), (0.6, FRONT - 0.12, BODY_Z - 0.7)], 0.012, 'Chain')
    put(ch, c, M['gold'], smooth=False)

    c = coll('Acc_face_bowtie', True)
    bz = BODY_Z - HALF + 0.2
    for sx in (-1, 1):
        w = cone((sx * 0.2, FRONT - 0.1, bz), 0.21, 0.03, 0.36, rot=(0, sx * -math.pi / 2, 0), verts=32)
        w.scale = (0.9, 0.45, 1)
        put(w, c, M['blue'])
    put(sphere((0, FRONT - 0.13, bz), 0.085, scale=(1, 0.7, 1)), c, M['blue'])

    c = coll('Acc_face_scarf', True)
    put(box((0, 0, BODY_Z - HALF + 0.3), (2 * HALF + 0.1, 2 * HALF + 0.1, 0.26), bevel=0.1), c, M['red'])
    tail = box((0.5, FRONT - 0.1, BODY_Z - HALF + 0.02), (0.26, 0.08, 0.5), rot=(0.08, 0, 0.12), bevel=0.04)
    put(tail, c, M['red'])
    for k in range(3):
        put(box((0.5 + 0.01 * k, FRONT - 0.15, BODY_Z - HALF + 0.16 - k * 0.15), (0.27, 0.02, 0.045), rot=(0.08, 0, 0.12)), c, M['cream'])


def acc_outfit(M):
    c = coll('Acc_outfit_cape', True)
    bpy.ops.mesh.primitive_plane_add(size=1, location=(0, HALF + 0.12, BODY_Z - 0.45))
    p = C.active_object
    p.scale = (2.2, 1, 2.3)
    p.rotation_euler = (math.pi / 2 - 0.12, 0, 0)
    bpy.ops.object.transform_apply(scale=True, rotation=True)
    sub = p.modifiers.new('sub', 'SUBSURF')
    sub.levels = 3
    sub.render_levels = 3
    sol = p.modifiers.new('sol', 'SOLIDIFY')
    sol.thickness = 0.04
    put(p, c, M['red'])
    put(torus((0, 0, BODY_Z + HALF - 0.45), 0.0 + 1.0, 0.07), c, M['red'])
    for s in (-1, 1):
        put(sphere((s * 0.55, FRONT - 0.03, BODY_Z + 0.55), 0.09), c, M['gold'])

    shell_h = 0.44
    shell_z = BODY_Z - HALF + shell_h / 2 - 0.01

    c = coll('Acc_outfit_hoodie', True)
    put(box((0, 0, shell_z), (2 * HALF + 0.08, 2 * HALF + 0.08, shell_h), bevel=0.3), c, M['blue'])
    put(box((0, 0.2, BODY_Z + HALF - 0.12), (2 * HALF + 0.12, 1.2, 0.34), bevel=0.15), c, M['blue'])
    put(box((0, FRONT - 0.05, shell_z - 0.05), (0.9, 0.04, 0.26), bevel=0.06), c, M['blue'])
    for sx in (-1, 1):
        put(join(capsule((sx * 0.16, FRONT - 0.08, shell_z + 0.22), (sx * 0.18, FRONT - 0.09, shell_z), 0.022), 'S'), c, M['cream'])

    c = coll('Acc_outfit_jacket', True)
    put(box((0, 0, shell_z), (2 * HALF + 0.08, 2 * HALF + 0.08, shell_h), bevel=0.3), c, M['dark'])
    shirt = cone((0, FRONT - 0.04, shell_z + 0.02), 0.32, 0.0, 0.01, rot=(math.pi / 2, 0, math.pi), verts=3)
    shirt.scale = (1, 1, 1)
    shirt.location.z = shell_z + 0.05
    put(shirt, c, M['cream'], smooth=False)
    for k in range(2):
        put(sphere((0.12, FRONT - 0.06, shell_z - 0.1 - k * 0.1), 0.035), c, M['gold'])


def acc_hand(M):
    hx, hy, hz = 1.3, -0.55, 1.05

    c = coll('Acc_hand_book', True)
    put(box((hx + 0.05, hy - 0.05, hz + 0.25), (0.7, 0.22, 0.9), rot=(0, 0.25, 0), bevel=0.03), c, M['blue'])
    put(box((hx + 0.07, hy - 0.05, hz + 0.25), (0.64, 0.24, 0.84), rot=(0, 0.25, 0)), c, M['cream'])
    put(box((hx + 0.04, hy - 0.17, hz + 0.37), (0.4, 0.02, 0.08), rot=(0, 0.25, 0)), c, M['gold'])

    c = coll('Acc_hand_pencil', True)
    put(cyl((hx, hy - 0.05, hz + 0.45), 0.08, 1.0, rot=(0, 0.3, 0), verts=6), c, M['yellow'])
    put(cone((hx + 0.16, hy - 0.05, hz + 0.99), 0.08, 0.0, 0.2, rot=(0, 0.3, 0), verts=6), c, M['wood'])
    put(cyl((hx - 0.14, hy - 0.05, hz - 0.03), 0.085, 0.12, rot=(0, 0.3, 0)), c, M['red'])

    c = coll('Acc_hand_magnifier', True)
    put(join(capsule((hx, hy, hz - 0.15), (hx + 0.12, hy - 0.05, hz + 0.45), 0.06), 'Handle'), c, M['dark'])
    put(torus((hx + 0.22, hy - 0.08, hz + 0.85), 0.36, 0.06, rot=(math.pi / 2, 0, 0)), c, M['silver'])
    put(cyl((hx + 0.22, hy - 0.08, hz + 0.85), 0.33, 0.02, rot=(math.pi / 2, 0, 0)), c, M['glass'])

    c = coll('Acc_hand_stopwatch', True)
    put(cyl((hx + 0.05, hy - 0.12, hz + 0.3), 0.36, 0.14, rot=(math.pi / 2, 0, 0)), c, M['silver'])
    put(cyl((hx + 0.05, hy - 0.2, hz + 0.3), 0.3, 0.02, rot=(math.pi / 2, 0, 0)), c, M['cream'])
    put(join(capsule((hx + 0.05, hy - 0.22, hz + 0.3), (hx + 0.15, hy - 0.22, hz + 0.5), 0.022), 'Hand'), c, M['red'])
    put(cyl((hx + 0.05, hy - 0.12, hz + 0.72), 0.06, 0.12), c, M['silver'])
    put(torus((hx + 0.05, hy - 0.12, hz + 0.82), 0.08, 0.025, rot=(math.pi / 2, 0, 0)), c, M['silver'])

    c = coll('Acc_hand_trophy', True)
    cup = cone((hx + 0.05, hy - 0.05, hz + 0.6), 0.16, 0.42, 0.55)
    put(cup, c, M['gold'])
    for s in (-1, 1):
        put(torus((hx + 0.05 + s * 0.43, hy - 0.05, hz + 0.65), 0.15, 0.04, rot=(math.pi / 2, 0, 0)), c, M['gold'])
    put(cyl((hx + 0.05, hy - 0.05, hz + 0.22), 0.05, 0.25), c, M['gold'])
    put(box((hx + 0.05, hy - 0.05, hz + 0.05), (0.45, 0.35, 0.14), bevel=0.03), c, M['dark'])


# ---------------------------------------------------------------- scene
def scene_setup(res=900, samples=48):
    sc = C.scene
    sc.render.engine = 'CYCLES'
    sc.cycles.device = 'CPU'
    sc.cycles.samples = samples
    sc.cycles.use_denoising = True
    sc.render.film_transparent = True
    sc.render.resolution_x = res
    sc.render.resolution_y = res
    sc.view_settings.view_transform = 'Standard'
    sc.render.image_settings.file_format = 'PNG'
    sc.render.image_settings.color_mode = 'RGBA'

    w = D.worlds.new('World')
    sc.world = w
    w.use_nodes = True
    w.node_tree.nodes['Background'].inputs['Color'].default_value = (0.9, 0.92, 0.95, 1)
    w.node_tree.nodes['Background'].inputs['Strength'].default_value = 0.55

    cam_d = D.cameras.new('Cam')
    cam_d.lens = 62
    cam = D.objects.new('Cam', cam_d)
    sc.collection.objects.link(cam)
    cam.location = (1.7, -8.4, 2.7)
    target = Vector((0.0, 0, 1.38))
    cam.rotation_euler = (target - cam.location).to_track_quat('-Z', 'Y').to_euler()
    sc.camera = cam

    def light(name, loc, energy, size, color=(1, 1, 1)):
        ld = D.lights.new(name, 'AREA')
        ld.energy = energy
        ld.size = size
        ld.color = color
        o = D.objects.new(name, ld)
        sc.collection.objects.link(o)
        o.location = loc
        o.rotation_euler = (Vector((0, 0, 1.4)) - Vector(loc)).to_track_quat('-Z', 'Y').to_euler()
    light('Key', (-4, -6, 6), 900, 4)
    light('Fill', (5, -5, 2.5), 300, 5, (0.9, 0.95, 1))
    light('Rim', (2, 5, 5), 700, 3)



def build(body='#6aaa64', expression='happy', pose='idle'):
    reset()
    M = materials(body)
    build_body(M)
    build_face(M, expression)
    build_limbs(M, pose)
    acc_head(M)
    acc_face(M)
    acc_outfit(M)
    acc_hand(M)
    scene_setup()
    return M


def show(*names):
    """Show exactly these accessory collections (plus the base)."""
    for c in D.collections:
        if c.name.startswith('Acc_'):
            vis = c.name in names
            c.hide_render = not vis
            c.hide_viewport = not vis


def render(path):
    C.scene.render.filepath = path
    bpy.ops.render.render(write_still=True)
