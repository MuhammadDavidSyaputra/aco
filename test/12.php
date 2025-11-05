<?
include "proses/connect_peta.php";
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<div class="col-lg-9 mt-2">
  <div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
      <span>Peta</span>
      <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#ModalTambahLokasi">Tambah Data</button>
    </div>
    <!-- Akhir Tambah Data -->
    <div class="modal fade" id="ModalTambahLokasi" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
          <div class="modal-header">
            <h1 class="modal-title fs-5" id="exampleModalLabel">Tambah Lokasi</h1>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <form class="needs-validation" novalidate action="proses/proses_input_peta.php" method="POST">
              <div class="row">
                <div class="col-lg-6">
                  <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="floatingInput" placeholder="Your Name" name="titik awal" required>
                    <label for="floatingInput">Titik Awal</label>
                    <div class="invalid-feedback">
                      Masukkan Titik AWal
                    </div>
                  </div>
                </div>
                <div class="col-lg-6">
                  <div class="form-floating mb-3">
                    <input type="text" class="form-control" id="floatingInput" placeholder="Your Name" name="titik akhir" required>
                    <label for="floatingInput">Titik Akhir</label>
                    <div class="invalid-feedback">
                      Masukkan Titik Akhir
                    </div>
                  </div>
                </div>
              </div>


              <div class="row">
                <div class="col-6">
                  <div class="form-floating mb-3">
                    <input type="number" class="form-control" id="latitude_awal" name="latitude_awal" placeholder="Latitude Awal" step="any" required>
                    <label for="latitude_awal">Latitude Awal</label>
                    <div class="invalid-feedback">Masukkan Latitude Awal</div>
                  </div>
                  <div class="form-floating mb-3">
                    <input type="number" class="form-control" id="longitude_awal" name="longitude_awal" placeholder="Longitude Awal" step="any" required>
                    <label for="longitude_awal">Longitude Awal</label>
                    <div class="invalid-feedback">Masukkan Longitude Awal</div>
                  </div>
                </div>

                <div class="col-6">
                  <div class="form-floating mb-3">
                    <input type="number" class="form-control" id="latitude_akhir" name="latitude_akhir" placeholder="Latitude Akhir" step="any" required>
                    <label for="latitude_akhir">Latitude Akhir</label>
                    <div class="invalid-feedback">Masukkan Latitude Akhir</div>
                  </div>
                  <div class="form-floating mb-3">
                    <input type="number" class="form-control" id="longitude_akhir" name="longitude_akhir" placeholder="Longitude Akhir" step="any" required>
                    <label for="longitude_akhir">Longitude Akhir</label>
                    <div class="invalid-feedback">Masukkan Longitude Akhir</div>
                  </div>
                </div>
              </div>

              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success" name="submit_lokasi_validate" value="12345">Save changes</button>
              </div>
            </form>
          </div>

        </div>
      </div>
    </div>
    <!-- Akhir Tambah Data -->
    <div class="card-body">
      <h5 class="card-title">Ini Halaman Tampilan Peta</h5>
      <div id="map" style="height: 400px;"></div>
      <div id="infoRoute" class="mt-3 text-success"></div>
    </div>
  </div>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
  (() => {
    'use strict';

    const map = L.map('map').setView([5.1880, 97.1467], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    function loadRoute() {
      fetch("aco/output_rute.json")
        .then(res => res.json())
        .then(data => {
          // Cek apakah ada data
          const coords = data.route || data.waypoints || [];

          // Jika tidak ada titik, jangan tampilkan apa-apa
          if (!coords.length) {
            console.log("Tidak ada data rute.");
            return;
          }

          // Hapus polyline & marker lama jika ada
          if (window.routeLine) {
            map.removeLayer(window.routeLine);
          }
          if (window.markers) {
            window.markers.forEach(m => map.removeLayer(m));
          }

          // Tambahkan marker
          window.markers = coords.map(loc =>
            L.marker([loc.lat, loc.lng])
            .bindPopup(loc.name || '')
            .addTo(map)
          );

          // Tambahkan polyline
          const latlngs = coords.map(loc => [loc.lat, loc.lng]);
          window.routeLine = L.polyline(latlngs, {
            color: 'blue',
            weight: 4
          }).addTo(map);

          // Zoom ke polyline
          map.fitBounds(window.routeLine.getBounds());
        })
        .catch(err => {
          console.error("Gagal memuat rute:", err);
        });
    }


    loadRoute(); // Panggil saat awal

    // Validasi dan kirim form
    const forms = document.querySelectorAll('.needs-validation');

    Array.from(forms).forEach(form => {
      form.addEventListener('submit', function(event) {
        event.preventDefault();
        event.stopPropagation();

        if (!form.checkValidity()) {
          form.classList.add('was-validated');
          return;
        }

        const formData = new FormData(form);

        fetch("home.php", {
            method: "POST",
            body: formData
          })
          .then(res => res.json())
          .then(data => {
            console.log("ACO dijalankan:", data);

            // Jika script PHP mengembalikan status error
            if (data.status === "error") {
              alert("Gagal: " + data.message);
              return;
            }

            // Tunggu sejenak untuk memastikan file JSON selesai ditulis
            setTimeout(() => {
              loadRoute(); // Fungsi untuk me-refresh dan menampilkan polyline dan marker
            }, 500);

            // Tutup modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('ModalTambahLokasi'));
            if (modal) modal.hide();

            // Reset form dan validasi
            form.reset();
            form.classList.remove('was-validated');
          })
          .catch(err => {
            console.error("Gagal menjalankan ACO:", err);
            alert("Terjadi kesalahan saat mengirim data.");
          });

      }, false);
    });

    (() => {
      'use strict'

      // Fetch all the forms we want to apply custom Bootstrap validation styles to
      const forms = document.querySelectorAll('.needs-validation')

      // Loop over them and prevent submission
      Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
          if (!form.checkValidity()) {
            event.preventDefault()
            event.stopPropagation()
          }

          form.classList.add('was-validated')
        }, false)
      })
    })()
  })();
</script>