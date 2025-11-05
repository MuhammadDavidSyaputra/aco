import networkx as nx
import matplotlib.pyplot as plt
import pandas as pd
from collections import defaultdict
import os

# === PARAMETER & DATA GRAF ===
edges = [
    ('1','2',0.46),
    ('2','3',0.44),
    ('3','4',0.31),
    ('4','5',0.47)
]

alpha = 1      # pengaruh pheromone
beta = 2       # pengaruh jarak
rho = 0.5      # tingkat evaporasi
Q = 100        # konstanta pheromone
tau0 = 1.0     # nilai awal pheromone
iterations = 3 # jumlah iterasi

# === Membangun Graf ===
G = nx.Graph()
for u,v,d in edges:
    G.add_edge(u,v,weight=d)

nodes = list(G.nodes())
tau = {(u,v): tau0 for u,v in G.edges()}
for u,v in list(tau.keys()):
    tau[(v,u)] = tau[(u,v)]  # simetris

# === Fungsi Pembantu ===
def get_distance(u,v):
    return G[u][v]['weight'] if G.has_edge(u,v) else float('inf')

def w(i,j):
    d = get_distance(i,j)
    if d == float('inf'): return 0
    return (tau[(i,j)]**alpha) * ((1/d)**beta)

def choose_next(i, unvisited):
    weights = {j: w(i,j) for j in unvisited if G.has_edge(i,j)}
    s = sum(weights.values())
    probs = {j: (val/s if s>0 else 0) for j,val in weights.items()}
    chosen = max(probs, key=probs.get) if probs else None
    return chosen, probs

def tour_length(route):
    total = 0
    for a,b in zip(route, route[1:]):
        if G.has_edge(a,b):
            total += get_distance(a,b)
    return total

def draw_graph(G, tau, route=None, title="", filename=None):
    pos = nx.spring_layout(G, seed=42)
    plt.figure(figsize=(6,4))
    edge_colors = []
    widths = []
    for u,v in G.edges():
        edge_colors.append(tau[(u,v)])
        widths.append(2 + tau[(u,v)]*0.8)
    nx.draw(G, pos, with_labels=True, node_color='skyblue', node_size=1200,
            width=widths, edge_color=edge_colors, edge_cmap=plt.cm.Blues)
    labels = nx.get_edge_attributes(G,'weight')
    nx.draw_networkx_edge_labels(G, pos, edge_labels={k: f"{v:.2f}" for k,v in labels.items()})
    if route:
        path_edges = [(a,b) for a,b in zip(route, route[1:]) if G.has_edge(a,b)]
        nx.draw_networkx_edges(G, pos, edgelist=path_edges, edge_color='red', width=3)
    plt.title(title)
    if filename:
        plt.savefig(filename, bbox_inches='tight')
    plt.close()

# === Buat Folder Output ===
os.makedirs("output", exist_ok=True)

# === Simulasi ACO ===
start = '1'

for it in range(1, iterations+1):
    print(f"\n=== ITERASI {it} ===")

    unvisited = [n for n in nodes if n != start]
    route = [start]
    cur = start
    step_data = []

    while unvisited:
        chosen, probs = choose_next(cur, unvisited)
        for j,p in probs.items():
            step_data.append({
                "Step": len(route),
                "Dari": cur,
                "Ke": j,
                "w(i,j)": w(cur,j),
                "p(i,j)": p
            })
        if chosen is None:
            break
        route.append(chosen)
        unvisited.remove(chosen)
        cur = chosen

    L = tour_length(route)
    print("Tur:", route)
    print("Panjang Tur (L):", round(L,4))

    df = pd.DataFrame(step_data)
    pheromone_df = pd.DataFrame([
        {"Edge": f"{a}-{b}", "τ(i,j)": round(tau[(a,b)],6)} for (a,b) in G.edges()
    ])

    # Simpan tabel ke file
    df.to_csv(f"output/prob_iterasi_{it}.csv", index=False)
    pheromone_df.to_csv(f"output/pheromone_iterasi_{it}_before.csv", index=False)

    # Update pheromone
    delta = defaultdict(float)
    deposit = Q / L if L != 0 else 0
    for a,b in zip(route, route[1:]):
        if G.has_edge(a,b):
            delta[(a,b)] += deposit
            delta[(b,a)] += deposit

    for key in tau:
        tau[key] = (1 - rho) * tau[key]
    for (a,b), val in delta.items():
        if (a,b) in tau:
            tau[(a,b)] += rho * val

    pheromone_df_after = pd.DataFrame([
        {"Edge": f"{a}-{b}", "τ(i,j)": round(tau[(a,b)],6)} for (a,b) in G.edges()
    ])
    pheromone_df_after.to_csv(f"output/pheromone_iterasi_{it}_after.csv", index=False)

    # Simpan grafik
    draw_graph(G, tau, route, 
               title=f"Iterasi {it} (L={L:.3f})", 
               filename=f"output/graf_iterasi_{it}.png")

print("\n✅ Simulasi selesai. Semua hasil disimpan di folder 'output/'")
