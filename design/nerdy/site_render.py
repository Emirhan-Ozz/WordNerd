import sys; sys.path.insert(0,'/home/claude/mascot')
import nerdy, bpy
D=bpy.data
OUT='/home/claude/mascot/site/'
TINT_BODY=('Body',)
TINT_DARK=('Limb','Shoe')
def gray(m, v):
    n=m.node_tree.nodes['Principled BSDF']; n.inputs['Base Color'].default_value=(v,v,v,1)
def setup_mask():
    # every material -> holdout, tinted ones -> white emission
    for m in D.materials:
        nt=m.node_tree; out=nt.nodes['Material Output']
        if m.name in TINT_BODY+TINT_DARK:
            e=nt.nodes.new('ShaderNodeEmission'); e.inputs['Color'].default_value=(1,1,1,1); e.inputs['Strength'].default_value=1
            nt.links.new(e.outputs[0], out.inputs['Surface'])
        else:
            h=nt.nodes.new('ShaderNodeHoldout'); nt.links.new(h.outputs[0], out.inputs['Surface'])
for pose,expr in [('idle','happy'),('wave','happy'),('cheer','wow'),('sad','sad'),('think','think')]:
    nerdy.build('#ffffff',expr,pose)
    sc=bpy.context.scene; sc.cycles.samples=40; sc.render.resolution_x=sc.render.resolution_y=480
    nerdy.show('Acc_face_round')
    gray(D.materials['Body'], 0.92); gray(D.materials['Limb'], 0.30); gray(D.materials['Shoe'], 0.22)
    nerdy.render(OUT+f'{pose}.png')
    setup_mask(); sc.cycles.samples=4; sc.cycles.use_denoising=False
    nerdy.render(OUT+f'{pose}-mask.png')
