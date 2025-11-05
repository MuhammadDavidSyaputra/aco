# ==========================================================
#  PROGRAM MANUAL ACO UNTUK NODE GRAF 1–5
#  HASIL: TABEL EXCEL + GRAFIK VISUAL
# ==========================================================

import pandas as pd
import numpy as np
import networkx as nx
import matplotlib.pyplot as plt

# --- Data node graf kamu ---
edges = {
    (1, 2): 0.46,
    (2, 3): 0.44,
    (3, 4): 0.31,
    (4, 5): 0.47
}
nodes = [1, 2, 3, 4, 5]

# --- Parameter ACO ---
alpha = 1.0   # pengaruh pheromone
beta = 2.0    # pengaruh jarak (heuristik)
rho = 0.1     # laju penguapan pheromone
tau0 = 0.01   # pheromone awal
Q = 100.0     # konstanta

# ----------------------------------------------------------
# 1️⃣ TABEL JARAK (MIRIP TABEL 4.1 DI SKRIPSI)
# ----------------------------------------------------------
matrix = pd.DataFrame('-', index=nodes, columns=nodes)
for (i, j), d in edges.items():
    matrix.loc[i, j] = d
    matrix.loc[j, i] = d
for n in nodes:
    matrix.loc[n, n] = 0

print("\n=== TABEL 4.1 Matriks Jarak Node ===")
print(matrix.to_string())

# ----------------------------------------------------------
# 2️⃣ TABEL PERHITUNGAN η, η², w(i,j), p(i,j)
# ----------------------------------------------------------
data = []
for (i, j), d in edges.items():
    eta = 1 / d
    eta2 = eta ** beta
    w = tau0 * eta2
    data.append({
        'Edge': f"{i}-{j}",
        'd(i,j)': d,
        'η': eta,
        'η²': eta2,
        'w(i,j)': w
    })

df_eta = pd.DataFrame(data)
df_eta['Σw(i,j)'] = df_eta['w(i,j)'].sum()
df_eta['p(i,j)'] = df_eta['w(i,j)'] / df_eta['Σw(i,j)']
df_eta = df_eta.round(6)

print("\n=== TABEL 4.2 Perhitungan η, η², w(i,j), p(i,j) ===")
print(df_eta.to_string(index=False))

# ----------------------------------------------------------
# 3️⃣ TABEL PHEROMONE (τ sebelum & sesudah)
# ----------------------------------------------------------
route = [1, 2, 3, 4, 5]
L = sum(edges[(i, j)] for i, j in zip(route[:-1], route[1:]))  # total jarak
delta_tau = Q / L
tau_new = (1 - rho) * tau0 + rho * delta_tau

pheromone_data = []
for (i, j) in edges.keys():
    pheromone_data.append({
        'Edge': f"{i}-{j}",
        'τ_awal': tau0,
        'Δτ': round(delta_tau, 6),
        'τ_baru': round(tau_new, 6)
    })
df_tau = pd.DataFrame(pheromone_data)

print("\n=== TABEL 4.3 Nilai Pheromone Sebelum dan Sesudah Update ===")
print(df_tau.to_string(index=False))

# ----------------------------------------------------------
# 4️⃣ INFORMASI JALUR TERBAIK
# ----------------------------------------------------------
print("\nRute terbaik : " + " → ".join(map(str, route)))
print(f"Total jarak (L) = {L:.4f}")
print(f"Δτ = {delta_tau:.4f}")
print(f"τ_baru = {tau_new:.4f}")

# ----------------------------------------------------------
# 5️⃣ SIMPAN SEMUA TABEL KE FILE EXCEL
# ----------------------------------------------------------
with pd.ExcelWriter("hasil_aco.xlsx") as writer:
    matrix.to_excel(writer, sheet_name="Tabel 4.1 Matriks Jarak")
    df_eta.to_excel(writer, sheet_name="Tabel 4.2 Perhitungan", index=False)
    df_tau.to_excel(writer, sheet_name="Tabel 4.3 Pheromone", index=False)

print("\n💾 Semua tabel sudah disimpan ke file: hasil_aco.xlsx")

# ----------------------------------------------------------
# 6️⃣ VISUALISASI GRAFIK NODE GRAF
# ----------------------------------------------------------
G = nx.Graph()
for (i, j), d in edges.items():
    G.add_edge(i, j, weight=d)

pos = {1:(0,0), 2:(1,0), 3:(2,0), 4:(3,0), 5:(4,0)}

plt.figure(figsize=(8,3))
nx.draw(G, pos, with_labels=True, node_color='skyblue', node_size=900, font_size=12)
nx.draw_networkx_edge_labels(G, pos, edge_labels={e: f"{w['weight']:.2f}" for e, w in G.edges.items()})
nx.draw_networkx_edges(G, pos, edgelist=list(edges.keys()), edge_color='red', width=3)

plt.title("Gambar 4.1 Visualisasi Jalur Terbaik ACO", fontsize=12)
plt.axis("off")
plt.tight_layout()
plt.show()
