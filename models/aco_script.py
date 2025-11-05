import tkinter as tk
from tkinter import messagebox
import mysql.connector
import numpy as np
import json
import random
import os
from math import radians, sin, cos, sqrt, atan2

def haversine(lat1, lon1, lat2, lon2):
    R = 6371.0
    dlat = radians(lat2 - lat1)
    dlon = radians(lon2 - lon1)
    a = sin(dlat / 2)**2 + cos(radians(lat1)) * cos(radians(lat2)) * sin(dlon / 2)**2
    return R * 2 * atan2(sqrt(a), sqrt(1 - a))

def jalankan_aco():
    try:
        names = ["J&T Express Lhokseumawe"]
        coordinates = [(5.177349879949456, 97.15241759483382)]
        coord_to_name = {coordinates[0]: [names[0]]}

        conn = mysql.connector.connect(
            host="localhost",
            user="root",
            password="",
            database="db_aco"
        )
        cursor = conn.cursor()
        cursor.execute("SELECT alamat, latitude, longitude FROM tb_pengiriman")

        seen = set(coordinates)
        for (alamat, lat, lon) in cursor.fetchall():
            if lat and lon:
                coord = (float(lat), float(lon))
                if coord not in seen:
                    names.append(alamat)
                    coordinates.append(coord)
                    coord_to_name[coord] = [alamat]
                    seen.add(coord)
                else:
                    if alamat not in coord_to_name[coord]:
                        coord_to_name[coord].append(alamat)

        cursor.close()
        conn.close()

        n = len(names)
        kecepatan = 40  # km/h
        distance_matrix = np.zeros((n, n))
        for i in range(n):
            for j in range(n):
                if i != j:
                    distance_matrix[i][j] = haversine(*coordinates[i], *coordinates[j])

        alpha, beta = 1.0, 2.0
        evaporation, Q = 0.5, 100
        pheromone = np.ones((n, n))
        best_distance = float("inf")
        best_route = []
        num_ants, num_iterations = n, 100
        idx_start = 0

        def select_next(current, unvisited):
            prob = []
            for j in unvisited:
                tau = pheromone[current][j] ** alpha
                eta = (1.0 / distance_matrix[current][j]) ** beta
                prob.append(tau * eta)
            total = sum(prob)
            prob = [p / total for p in prob]
            return random.choices(unvisited, weights=prob, k=1)[0]

        for _ in range(num_iterations):
            for _ in range(num_ants):
                route = [idx_start]
                unvisited = list(range(n))
                unvisited.remove(idx_start)

                while unvisited:
                    next_node = select_next(route[-1], unvisited)
                    route.append(next_node)
                    unvisited.remove(next_node)

                route.append(idx_start)
                total_dist = sum(distance_matrix[route[i]][route[i+1]] for i in range(n))
                if total_dist < best_distance:
                    best_distance = total_dist
                    best_route = route.copy()

                pheromone *= (1 - evaporation)
                for i in range(n):
                    a, b = route[i], route[i+1]
                    pheromone[a][b] += Q / total_dist

        lokasi = [names[i] for i in best_route]
        koordinat = [coordinates[i] for i in best_route]

        total_jarak = 0
        total_waktu = 0

        result = {
            "lokasi": lokasi,
            "koordinat": [[lat, lon] for lat, lon in koordinat],
            "polyline": [],
            "matrix_km": [],
            "matrix_menit": [],
            "total_jarak_km": 0,
            "total_waktu_menit": 0
        }

        for i in range(len(best_route) - 1):
            asal = coordinates[best_route[i]]
            tujuan = coordinates[best_route[i + 1]]
            jarak = distance_matrix[best_route[i]][best_route[i + 1]]
            waktu = (jarak / kecepatan) * 60

            result["polyline"].append({
                "from": [asal[0], asal[1]],
                "to": [tujuan[0], tujuan[1]],
                "jarak_km": round(jarak, 2),
                "waktu_menit": round(waktu, 2)
            })

            result["matrix_km"].append(round(jarak, 2))
            result["matrix_menit"].append(round(waktu, 2))
            total_jarak += jarak
            total_waktu += waktu

        result["total_jarak_km"] = round(total_jarak, 2)
        result["total_waktu_menit"] = round(total_waktu, 2)

        with open("output_rute.json", "w", encoding="utf-8") as f:
            json.dump(result, f, ensure_ascii=False, indent=2)

        # === Tampilkan GUI ===
        output_text.delete(1.0, tk.END)
        output_text.insert(tk.END, "🛣️ Rute Pengiriman Terbaik:\n\n")
        for i, segment in enumerate(result["polyline"]):
            asal = coord_to_name.get(tuple(segment["from"]), ["(???)"])[0]
            tujuan = coord_to_name.get(tuple(segment["to"]), ["(???)"])[0]
            output_text.insert(tk.END, f"{i+1}. Dari '{asal}' ke '{tujuan}'\n")
            output_text.insert(tk.END, f"   ↪️ Jarak: {segment['jarak_km']} km, Waktu: {segment['waktu_menit']} menit\n\n")

        output_text.insert(tk.END, "\n📍 Rute Lengkap:\n")
        for i, (lok, koor) in enumerate(zip(result["lokasi"], result["koordinat"])):
            output_text.insert(tk.END, f"{i+1}. {lok} ({koor})\n")

        output_text.insert(tk.END, f"\n📏 Total Jarak: {result['total_jarak_km']} km\n")
        output_text.insert(tk.END, f"⏱️ Total Waktu: {result['total_waktu_menit']} menit\n")

    except Exception as e:
        messagebox.showerror("Error", str(e))

# === GUI ===
root = tk.Tk()
root.title("ACO GUI - Ant Colony Optimization")
root.geometry("800x600")

frame = tk.Frame(root)
frame.pack(pady=10)

btn_run = tk.Button(
    frame, text="Jalankan ACO", command=jalankan_aco,
    font=("Arial", 12), bg="green", fg="white", padx=10, pady=5
)
btn_run.pack()

output_text = tk.Text(root, height=25, width=100, font=("Courier", 10))
output_text.pack(padx=10, pady=10)

root.mainloop()
