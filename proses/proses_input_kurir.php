<?php  
include "connect.php";

$name = (isset($_POST['nama'])) ? htmlentities($_POST['nama']) : "";
$jenis = (isset($_POST['jenis'])) ? htmlentities($_POST['jenis']) : "";
$nohp = (isset($_POST['nohp'])) ? htmlentities($_POST['nohp']) : "";

if (!empty($_POST['submit_kurir_validate'])) {
    $query = mysqli_query($conn, "INSERT INTO tb_kurir (nama, jenis, nohp) VALUES ('$name', '$jenis', '$nohp')");
    
    if ($query) {
        $message = '<script>alert("Data berhasil dimasukkan"); window.location="../kurir";</script>';
    } else {
        $message = '<script>alert("Data gagal dimasukkan");</script>';
    }
}
echo $message;
?>
