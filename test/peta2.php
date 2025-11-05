<?php
include "proses/connect.php";
$query = mysqli_query($conn, "SELECT * FROM tb_locations"); // tabel harus punya kolom nama, lat, lng
$lokasiData = [];
while ($row = mysqli_fetch_assoc($query)) {
  $lokasiData[] = $row;
}
?>
<!DOCTYPE html>
<html>

<head>
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.css" />
</head>

<body>
  <div class="container mt-3">
    <label>Lokasi Awal:</label>
    <select id="lokasiAwal" class="form-select">
      <option value="">Pilih Lokasi Awal</option>
      <?php foreach ($lokasiData as $lokasi) { ?>
        <option value="<?= $lokasi['latitude'] ?>,<?= $lokasi['longitude'] ?>">
          <?= $lokasi['alamat'] ?>
        </option>
      <?php } ?>
    </select>

    <label class="mt-3">Lokasi Tujuan:</label>
    <select id="lokasiTujuan" class="form-select">
      <option value="">Pilih Lokasi Tujuan</option>
      <?php foreach ($lokasiData as $lokasi) { ?>
        <option value="<?= $lokasi['latitude'] ?>,<?= $lokasi['longitude'] ?>">
          <?= $lokasi['alamat'] ?>
        </option>
      <?php } ?>
    </select>
  </div>

  <div id="map" style="height:500px" class="mt-4"></div>

  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
  <script src="https://unpkg.com/leaflet-routing-machine/dist/leaflet-routing-machine.js"></script>
  <script>
    var map = L.map('map').setView([-6.2, 106.8], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(map);

    var control = null;

    function buatRute(lat1, lng1, lat2, lng2) {
      if (control) {
        map.removeControl(control);
      }
      control = L.Routing.control({
        waypoints: [
          L.latLng(lat1, lng1),
          L.latLng(lat2, lng2)
        ],
        routeWhileDragging: true
      }).addTo(map);
    }

    document.getElementById('lokasiAwal').addEventListener('change', function() {
      var start = this.value.split(',');
      var endVal = document.getElementById('lokasiTujuan').value;
      if (start.length === 2 && endVal) {
        var end = endVal.split(',');
        buatRute(start[0], start[1], end[0], end[1]);
      }
    });

    document.getElementById('lokasiTujuan').addEventListener('change', function() {
      var end = this.value.split(',');
      var startVal = document.getElementById('lokasiAwal').value;
      if (end.length === 2 && startVal) {
        var start = startVal.split(',');
        buatRute(start[0], start[1], end[0], end[1]);
      }
    });
  </script>
</body>

</html>