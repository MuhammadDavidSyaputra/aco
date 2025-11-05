import mysql.connector
import numpy as np
import json
import random
import datetime
from math import radians, sin, cos, sqrt, atan2
from difflib import SequenceMatcher

# Batas wilayah Lhokseumawe (kurang lebih)
LAT_MIN, LAT_MAX = 5.0, 5.3
LON_MIN, LON_MAX = 96.9, 97.3

def haversine(lat1, lon1, lat2, lon2):
    R = 6371.0
    dlat = radians(lat2 - lat1)
    dlon = radians(lon2 - lon1)
    a = sin(dlat / 2)**2 + cos(radians(lat1)) * cos(radians(lat2)) * sin(dlon / 2)**2
    return R * 2 * atan2(sqrt(a), sqrt(1 - a))

def is_similar(a, b, threshold=0.85):
    return SequenceMatcher(None, a.lower(), b.lower()).ratio() >= threshold

def is_route_similar(route1, route2, threshold=0.8):
    same = sum(1 for a, b in zip(route1, route2) if a == b)
    return (same / len(route1)) >= threshold

def jalankan_aco_semua():
    conn = None
    try:
        # Koneksi ke database
        conn = mysql.connector.connect(host="localhost", user="root", password="", database="db_aco")
        cursor = conn.cursor()

        # Titik awal tetap
        names = ["J&T Express Lhokseumawe"]
        coordinates = [(5.17735, 97.15241)]

        # Ambil data dari tabel pengiriman
        cursor.execute("SELECT alamat, latitude, longitude FROM tb_pengiriman WHERE latitude IS NOT NULL AND longitude IS NOT NULL")

        seen_coords = set(coordinates)
        seen_addresses = set(names)

        for (alamat, lat, lon) in cursor.fetchall():
            try:
                lat, lon = float(lat), float(lon)
                # Validasi posisi agar masih dalam batas kota
                if lat == 0.0 or lon == 0.0 or not (LAT_MIN <= lat <= LAT_MAX and LON_MIN <= lon <= LON_MAX):
                    continue
            except:
                continue

            coord = (lat, lon)
            if coord in seen_coords or any(is_similar(alamat, existing) for existing in seen_addresses):
                continue

            names.append(alamat)
            coordinates.append(coord)
            seen_coords.add(coord)
            seen_addresses.add(alamat)

        n = len(names)
        if n <= 2:
            print("⚠️ Data lokasi tidak cukup untuk menghitung rute.")
            return

        # Matriks jarak antar titik
        distance_matrix = np.zeros((n, n))
        for i in range(n):
            for j in range(n):
                if i != j:
                    distance_matrix[i][j] = haversine(*coordinates[i], *coordinates[j])

        # Parameter ACO
        alpha, beta = 1.0, 2.0
        evaporation, Q = 0.5, 100
        local_evaporation = 0.1
        tau_0 = 1.0
        pheromone = np.full((n, n), tau_0)

        num_ants, num_iterations = n, 100
        idx_start, idx_end = 0, n - 1
        intermediate_nodes = list(range(1, n - 1))
        best_routes = []

        def select_next(current, unvisited, epsilon=0.1):
            if not unvisited:
                return None
            if random.random() < epsilon:
                return random.choice(unvisited)
            prob = []
            for j in unvisited:
                dist = distance_matrix[current][j]
                if dist <= 0 or not np.isfinite(dist):
                    prob.append(0)
                else:
                    tau = pheromone[current][j] ** alpha
                    eta = (1.0 / dist) ** beta
                    prob.append(tau * eta)
            total = sum(prob)
            if total <= 0 or not np.isfinite(total):
                return random.choice(unvisited)
            prob = [p / total for p in prob]
            return random.choices(unvisited, weights=prob, k=1)[0]

        # Jalankan ACO
        for _ in range(num_iterations):
            for _ in range(num_ants):
                route = [idx_start]
                unvisited = intermediate_nodes.copy()
                while unvisited:
                    next_node = select_next(route[-1], unvisited)
                    if next_node is None:
                        break
                    route.append(next_node)
                    unvisited.remove(next_node)

                    # Local pheromone update
                    a, b = route[-2], route[-1]
                    pheromone[a][b] = (1 - local_evaporation) * pheromone[a][b] + local_evaporation * tau_0

                route.append(idx_end)
                total_dist = sum(distance_matrix[route[i]][route[i + 1]] for i in range(len(route) - 1))

                # Global pheromone update
                pheromone *= (1 - evaporation)
                for i in range(len(route) - 1):
                    a, b = route[i], route[i + 1]
                    pheromone[a][b] += Q / total_dist

                best_routes.append((total_dist, route.copy()))

        # Ambil 3 rute terbaik
        best_routes.sort(key=lambda x: x[0])
        top_routes = []
        for dist, route in best_routes:
            if all(not is_route_similar(route, r[1]) for r in top_routes):
                top_routes.append((dist, route))
            if len(top_routes) == 3:
                break

        # Susun hasil JSON akhir (tanpa kondisi jalan)
        result = {"alternatives": []}
        speed_kmh = 40

        for dist, route in top_routes:
            total_distance = 0
            total_duration = 0
            polyline = []
            waypoints = []
            seen_coords = set()

            for i in range(len(route) - 1):
                a, b = route[i], route[i + 1]
                if coordinates[a] == coordinates[b]:
                    continue
                dist_km = distance_matrix[a][b]
                dur_min = (dist_km / speed_kmh) * 60
                total_distance += dist_km
                total_duration += dur_min
                polyline.append({
                    "from": {"lat": coordinates[a][0], "lng": coordinates[a][1]},
                    "to": {"lat": coordinates[b][0], "lng": coordinates[b][1]},
                    "distance_km": round(dist_km, 2),
                    "duration_min": round(dur_min, 2)
                })

            for idx in route:
                coord = coordinates[idx]
                if coord not in seen_coords:
                    waypoints.append({
                        "name": names[idx],
                        "lat": coord[0],
                        "lng": coord[1]
                    })
                    seen_coords.add(coord)

            result["alternatives"].append({
                "total_distance_km": round(total_distance, 2),
                "total_duration_min": round(total_duration, 2),
                "polyline": polyline,
                "waypoints": waypoints
            })

        # === Simpan ke database ===
        cursor.execute("""
            INSERT INTO tb_rute_json (data)
            VALUES (%s)
        """, (json.dumps(result, ensure_ascii=False),))
        conn.commit()
        print("✅ JSON rute berhasil disimpan ke database.")

        # === Simpan juga ke file JSON lokal ===
        timestamp = datetime.datetime.now().strftime("%Y%m%d_%H%M%S")
        filename = f"rute_aco_{timestamp}.json"
        with open(filename, "w", encoding="utf-8") as f:
            json.dump(result, f, ensure_ascii=False, indent=4)
        print(f"✅ JSON rute juga disimpan ke file '{filename}'.")

        cursor.close()
        conn.close()

    except Exception as e:
        if conn:
            cursor = conn.cursor()
            cursor.execute("""
                INSERT INTO tb_rute_json (data)
                VALUES (%s)
            """, (json.dumps({"error": str(e)}, ensure_ascii=False),))
            conn.commit()
            cursor.close()
            conn.close()
        print(f"❌ Error: {e}, sudah disimpan ke database.")

jalankan_aco_semua()
