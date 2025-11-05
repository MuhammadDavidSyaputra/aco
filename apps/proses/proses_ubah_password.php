<?php
session_start();
include "connect.php";

$id             = isset($_POST['id']) ? htmlentities($_POST['id']) : "";
$passwordlama   = isset($_POST['passwordlama']) ? md5(htmlentities($_POST['passwordlama'])) : "";
$passwordbaru   = isset($_POST['passwordbaru']) ? md5(htmlentities($_POST['passwordbaru'])) : "";
$repasswordbaru = isset($_POST['repasswordbaru']) ? md5(htmlentities($_POST['repasswordbaru'])) : ""; // 

$message = '';

if (!empty($_POST['ubah_password_validate'])) {
    // cek password lama
    $query = mysqli_query($conn, "SELECT * FROM tb_operator 
        WHERE username = '$_SESSION[username_aco]' 
        AND password = '$passwordlama'");
    $hasil = mysqli_fetch_array($query);

    if ($hasil) {
        // cek password baru dan konfirmasi
        if ($passwordbaru == $repasswordbaru) {
            // update password
            $query = mysqli_query($conn, "UPDATE tb_operator 
                SET password='$passwordbaru' 
                WHERE username = '$_SESSION[username_aco]'"); //  perbaiki spasi sebelum WHERE

            if ($query) {
                $message = '<script>alert("Password berhasil diubah"); window.history.back()</script>';
            } else {
                $message = '<script>alert("Password gagal diubah"); window.history.back()</script>';
            }
        } else {
            $message = '<script>alert("Password baru tidak sama"); window.history.back()</script>';
        }
    } else {
        $message = '<script>alert("Password lama tidak sesuai"); window.history.back()</script>';
    }
} else {
    header('location:../home');
}
echo $message;
