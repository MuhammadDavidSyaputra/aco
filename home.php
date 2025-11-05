<div class="col-lg-9 mt-2">
    <div class="card">
        <div class="card-header">
            Dashboard
        </div>
        <div class="card-body">
            <?php
            include "proses/connect.php";

            // Ambil jumlah data dari masing-masing tabel
            $count_operator = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_operator"))['total'];
            $count_barang = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_barang"))['total'];
            $count_kurir = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM tb_kurir"))['total'];
            ?>

            <div class="row">
                <!-- Card Operator -->
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-primary h-100">
                        <div class="card-body">
                            <h5 class="card-title">Operator</h5>
                            <h2><?php echo $count_operator; ?></h2>
                        </div>
                        <div class="card-footer d-flex align-items-center justify-content-between">
                            <div class="small text-white">
                                <i class="fas fa-angle-right"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Barang -->
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-warning h-100">
                        <div class="card-body">
                            <h5 class="card-title">Barang</h5>
                            <h2><?php echo $count_barang; ?></h2>
                        </div>
                        <div class="card-footer d-flex align-items-center justify-content-between">
                            <div class="small text-white">
                                <i class="fas fa-angle-right"></i>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Kurir -->
                <div class="col-md-4 mb-3">
                    <div class="card text-white bg-success h-100">
                        <div class="card-body">
                            <h5 class="card-title">Kurir</h5>
                            <h2><?php echo $count_kurir; ?></h2>
                        </div>
                        <div class="card-footer d-flex align-items-center justify-content-between">
                            <div class="small text-white">
                                <i class="fas fa-angle-right"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>