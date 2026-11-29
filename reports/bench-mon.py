#!/usr/bin/env python3
"""usage: mon.py LABEL SECONDS GROUP=cont1,cont2 [GROUP=...]  -> prints CPU% avg and anon memory (MiB) per group"""
import sys, time, subprocess
label, secs = sys.argv[1], float(sys.argv[2])
groups = {}
for g in sys.argv[3:]:
    name, conts = g.split('=')
    paths = []
    for c in conts.split(','):
        cid = subprocess.run(['docker','inspect','-f','{{.Id}}',c],capture_output=True,text=True).stdout.strip()
        if cid: paths.append(f'/sys/fs/cgroup/system.slice/docker-{cid}.scope')
    groups[name] = paths
def cpu(p): return int(next(l for l in open(p+'/cpu.stat') if l.startswith('usage_usec')).split()[1])
def anon(p):
    # same as docker stats: memory.current - inactive_file
    s = dict(l.split() for l in open(p+'/memory.stat'))
    return int(open(p+'/memory.current').read()) - int(s['inactive_file'])
t0 = time.monotonic(); c0 = {g: sum(cpu(p) for p in ps) for g, ps in groups.items()}
mem = {g: [] for g in groups}
while time.monotonic() - t0 < secs:
    for g, ps in groups.items(): mem[g].append(sum(anon(p) for p in ps))
    time.sleep(1)
dt = time.monotonic() - t0
out = [label]
for g, ps in groups.items():
    c = (sum(cpu(p) for p in ps) - c0[g]) / 1e6 / dt * 100
    m = mem[g]
    out.append(f'{g}:cpu={c:.0f}% mem_avg={sum(m)/len(m)/2**20:.0f}MiB mem_max={max(m)/2**20:.0f}MiB')
print(' '.join(out), flush=True)
