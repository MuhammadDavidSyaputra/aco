import pandas as pd
import numpy as np
import matplotlib.pyplot as plt
import random
import math

# === Load data Excel ===
df = pd.read_excel("data_jnt_siap.xlsx")

# Buat koordinat acak (jika file tidak memiliki kolom x, y)
num_nodes = len(df)
np.random.seed(42)
coordinates = np.random.uniform(0, 100, size=(num_nodes, 2))

# Hitung matriks jarak Euclidean
def euclidean_distance(a, b):
    return math.sqrt((a[0] - b[0])**2 + (a[1] - b[1])**2)

distance_matrix = np.zeros((num_nodes, num_nodes))
for i in range(num_nodes):
    for j in range(num_nodes):
        distance_matrix[i][j] = euclidean_distance(coordinates[i], coordinates[j])
        

# === Algoritma Ant Colony Optimization ===
class ACO:
    def __init__(self, n_ants, n_iterations, alpha, beta, rho, q):
        self.n_ants = n_ants
        self.n_iterations = n_iterations
        self.alpha = alpha
        self.beta = beta
        self.rho = rho
        self.q = q

    def run(self, dist_matrix):
        n = len(dist_matrix)
        pheromone = np.ones((n, n))
        best_distance = float('inf')
        best_path = []
        distance_log = []

        for iterasi in range(self.n_iterations):
            all_paths = []
            all_distances = []

            for _ in range(self.n_ants):
                path = [0]
                visited = set(path)

                for _ in range(n - 1):
                    current = path[-1]
                    probabilities = []
                    for j in range(n):
                        if j not in visited:
                            tau = pheromone[current][j] ** self.alpha
                            eta = (1 / dist_matrix[current][j]) ** self.beta if dist_matrix[current][j] > 0 else 0
                            probabilities.append(tau * eta)
                        else:
                            probabilities.append(0)

                    total = sum(probabilities)
                    if total == 0:
                        # Jika semua probabilitas 0, pilih acak dari yang belum dikunjungi
                        choices = [j for j in range(n) if j not in visited]
                        next_node = random.choice(choices)
                    else:
                        probabilities = [p / total for p in probabilities]
                        next_node = np.random.choice(range(n), p=probabilities)

                    path.append(next_node)
                    visited.add(next_node)

                path.append(0)  # kembali ke titik awal
                distance = sum(dist_matrix[path[i]][path[i+1]] for i in range(n))
                all_paths.append(path)
                all_distances.append(distance)

                if distance < best_distance:
                    best_distance = distance
                    best_path = path

            # Update pheromone
            pheromone *= (1 - self.rho)
            for i, path in enumerate(all_paths):
                for j in range(n):
                    from_node = path[j]
                    to_node = path[j + 1]
                    pheromone[from_node][to_node] += self.q / all_distances[i]

            distance_log.append(best_distance)

        return best_path, best_distance, distance_log

# === Eksekusi ACO ===
aco = ACO(n_ants=5, n_iterations=30, alpha=1, beta=5, rho=0.5, q=100)
best_path, best_distance, distance_log = aco.run(distance_matrix)

# === Output ke Terminal ===
print("Rute terbaik (dari node):", best_path)
print("Total jarak:", round(best_distance, 2))

# === Visualisasi Rute ===
try:
    x = [coordinates[i][0] for i in best_path]
    y = [coordinates[i][1] for i in best_path]
    plt.figure(figsize=(8, 6))
    plt.plot(x, y, marker='o', linestyle='-', color='blue')
    for i, node in enumerate(best_path):
        plt.text(coordinates[node][0], coordinates[node][1], str(node), fontsize=9)
    plt.title("Visualisasi Rute ACO")
    plt.xlabel("X")
    plt.ylabel("Y")
    plt.grid(True)
    plt.tight_layout()
    plt.show()
except Exception as e:
    print("❌ Terjadi error saat menampilkan grafik:")
    print(e)

# Pause agar output tidak langsung tertutup
try:
    input("Tekan Enter untuk keluar...")
except:
    pass
