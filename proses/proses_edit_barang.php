<?php  
include "connect.php";

$id     = isset($_POST['id']) ? htmlentities($_POST['id']) : "";
$name   = isset($_POST['nama']) ? htmlentities($_POST['nama']) : "";
$kurir  = isset($_POST['kurir']) ? htmlentities($_POST['kurir']) : "";
$jenis  = isset($_POST['jenis']) ? htmlentities($_POST['jenis']) : "";
$nohp   = isset($_POST['nohp']) ? htmlentities($_POST['nohp']) : "";
$alamat = isset($_POST['alamat']) ? htmlentities($_POST['alamat']) : "";

if (!empty($_POST['submit_barang_validate'])) {
    $query = mysqli_query($conn, "UPDATE tb_barang SET nama='$name', kurir='$kurir', jenis='$jenis', nohp='$nohp', alamat='$alamat' WHERE id='$id'");

    if ($query) {
        echo '<script>
                alert("Data berhasil dimasukkan");
                window.location.href = "../barang";
              </script>';
        exit;
    } else {
        echo '<script>
                alert("Data gagal dimasukkan");
                window.history.back();
              </script>';
        exit;
    }
}
?>
