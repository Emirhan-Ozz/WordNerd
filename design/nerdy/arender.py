import sys, os; sys.path.insert(0,'/home/claude/mascot')
import anim, nerdy as N, bpy
D=bpy.data
name=sys.argv[-1]
fn,n,loop=anim.ANIMS[name]
out=f'/home/claude/mascot/anim/{name}'; os.makedirs(out,exist_ok=True)
def gray(m,v): m.node_tree.nodes['Principled BSDF'].inputs['Base Color'].default_value=(v,v,v,1)
for k in range(n):
    t = k/n if loop else k/(n-1)
    anim.build(fn(t))
    N.scene_setup(res=320, samples=14)
    D.objects['Cam'].data.lens=50
    gray(D.materials['Body'],0.92); gray(D.materials['Limb'],0.30); gray(D.materials['Shoe'],0.22)
    N.render(f'{out}/b{k:02d}.png')
    sc=bpy.context.scene; sc.cycles.samples=2; sc.cycles.use_denoising=False
    for m in D.materials:
        nt=m.node_tree; o=nt.nodes['Material Output']
        if m.name in ('Body','Limb','Shoe'):
            e=nt.nodes.new('ShaderNodeEmission'); e.inputs['Color'].default_value=(1,1,1,1); nt.links.new(e.outputs[0],o.inputs['Surface'])
        else:
            h=nt.nodes.new('ShaderNodeHoldout'); nt.links.new(h.outputs[0],o.inputs['Surface'])
    N.render(f'{out}/m{k:02d}.png')
