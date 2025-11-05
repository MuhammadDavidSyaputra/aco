<?php
include "proses/connect.php";

/* =====================
   KONFIGURASI API ORS
   Ganti dengan API key milik Anda dari https://openrouteservice.org/sign-up/
===================== */
$ORS_API_KEY = "eyJvcmciOiI1YjNjZTM1OTc4NTExMTAwMDFjZjYyNDgiLCJpZCI6IjY2MDEwMmQ3YjQzMjRmMGM5MTAwODdkYjQyODE2MTUxIiwiaCI6Im11cm11cjY0In0="; // Ganti dengan API key milik Anda

// Fungsi hitung jarak Haversine
function distanceKm($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat/2) * sin($dLat/2) +
         cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
         sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    return $earthRadius * $c;
}

// Fungsi geocoding khusus Lhokseumawe
function geocodeORS($alamat, $apiKey) {
    // Tambahkan konteks lokasi & batasi pencarian ke Indonesia
    $alamat_lengkap = $alamat . ", Lhokseumawe, Aceh, Indonesia";
    $url = "https://api.openrouteservice.org/geocode/search"
         . "?api_key=" . $apiKey
         . "&text=" . urlencode($alamat_lengkap)
         . "&boundary.country=ID";

    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: MyApp/1.0\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);

    if ($response === FALSE) {
        return [null, null];
    }

    $data = json_decode($response, true);
    if (!empty($data['features'])) {
        $lng = $data['features'][0]['geometry']['coordinates'][0];
        $lat = $data['features'][0]['geometry']['coordinates'][1];

        // Cek radius maksimal 50 km dari pusat Lhokseumawe
        $centerLat = 5.1881;
        $centerLng = 97.1403;
        $maxDistanceKm = 50;
        $distance = distanceKm($centerLat, $centerLng, $lat, $lng);

        if ($distance <= $maxDistanceKm) {
            return [$lat, $lng];
        }
    }
    return [null, null];
}

// Proses tambah data lokasi baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['alamat_awal']) && isset($_POST['alamat_tujuan'])) {
    $alamat_awal = trim($_POST['alamat_awal']);
    $alamat_tujuan = trim($_POST['alamat_tujuan']);

    // Geocoding kedua alamat
    list($lat_awal, $lng_awal) = geocodeORS($alamat_awal, $ORS_API_KEY);
    list($lat_akhir, $lng_akhir) = geocodeORS($alamat_tujuan, $ORS_API_KEY);

    if ($lat_awal && $lat_akhir) {
        // Simpan ke tb_rute
        $stmt = $conn->prepare("INSERT INTO tb_rute (alamat_awal, lat_awal, long_awal, alamat_tujuan, lat_akhir, long_akhir) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sddsdd", $alamat_awal, $lat_awal, $lng_awal, $alamat_tujuan, $lat_akhir, $lng_akhir);

        if ($stmt->execute()) {
            echo "<div class='alert alert-success'>Data rute berhasil disimpan.</div>";
        } else {
            echo "<div class='alert alert-danger'>Gagal menyimpan data: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } else {
        echo "<div class='alert alert-warning'>Koordinat tidak ditemukan atau di luar area Lhokseumawe.</div>";
    }
}
//disini ya?
// Ambil semua data lokasi untuk ditampilkan di peta
$query = mysqli_query($conn, "SELECT * FROM tb_rute");
$ruteData = [];
while ($record = mysqli_fetch_assoc($query)) {
    $ruteData[] = $record;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Sistem Informasi GIS</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
  <style>
    body { background-color: #f8f9fa; }
    #map { height: 500px; width: 100%; border-radius: 10px; }
    .header-bg { background: linear-gradient(90deg, #007bff, #0056b3); color: white; padding: 30px 20px; border-radius: 0 0 20px 20px; }
  </style>
</head>
<body>
  <div class="header-bg text-center">
    <h2><i class="bi bi-geo-alt-fill"></i> Sistem Informasi GIS</h2>
    <p class="mb-0">Manajemen Data Geografis dengan Leaflet & OpenRouteService</p>
  </div>

  <div class="container mt-4">
    <button class="btn btn-primary mb-3" data-bs-toggle="modal" data-bs-target="#tambahModal">
      <i class="bi bi-plus-lg"></i> Tambah Rute
    </button>

    <!-- Modal -->
    <div class="modal fade" id="tambahModal" tabindex="-1" aria-labelledby="tambahModalLabel" aria-hidden="true">
      <div class="modal-dialog">
        <form method="POST">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title" id="tambahModalLabel">Tambah Rute Baru</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
              <div class="mb-3">
                <label for="alamat_awal" class="form-label">Alamat Awal</label>
                <input type="text" class="form-control" name="alamat_awal" id="alamat_awal" required>
              </div>
              <div class="mb-3">
                <label for="alamat_tujuan" class="form-label">Alamat Tujuan</label>
                <input type="text" class="form-control" name="alamat_tujuan" id="alamat_tujuan" required>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
          </div>
        </form>
      </div>
    </div>

    <!-- Peta -->
    <div id="map"></div>
  </div>

  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    var map = L.map('map').setView([5.187, 97.144], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19,
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var rute = <?php echo json_encode($ruteData); ?>;
    var apiKey = "<?php echo $ORS_API_KEY; ?>";
    var bounds = L.latLngBounds();

    rute.forEach(function(r) {
      if (r.lat_awal && r.long_awal) {
        L.marker([r.lat_awal, r.long_awal]).addTo(map)
          .bindPopup('<b>Awal:</b> ' + r.alamat_awal);
        bounds.extend([r.lat_awal, r.long_awal]);
      }
      if (r.lat_akhir && r.long_akhir) {
        L.marker([r.lat_akhir, r.long_akhir]).addTo(map)
          .bindPopup('<b>Tujuan:</b> ' + r.alamat_tujuan);
        bounds.extend([r.lat_akhir, r.long_akhir]);
      }

      // Polyline rute dari ORS
      if (r.lat_awal && r.long_awal && r.lat_akhir && r.long_akhir) {
        var url = `https://api.openrouteservice.org/v2/directions/driving-car?api_key=${apiKey}&start=${r.long_awal},${r.lat_awal}&end=${r.long_akhir},${r.lat_akhir}`;
        fetch(url)
          .then(res => res.json())
          .then(data => {
            if (data.features && data.features.length > 0) {
              var coords = data.features[0].geometry.coordinates.map(c => [c[1], c[0]]);
              L.polyline(coords, {color: 'blue', weight: 4}).addTo(map);
            }
          })
          .catch(err => console.error('Error ambil rute:', err));
      }
    });

    if (bounds.isValid()) {
      map.fitBounds(bounds);
    }
  </script>
</body>
</html>
