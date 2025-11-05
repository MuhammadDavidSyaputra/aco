<?php
include "connect.php";

$id = isset($_POST['id']) ? mysqli_real_escape_string($conn, $_POST['id']) : "";

if (!empty($id)) {
    $query = mysqli_query($conn, "DELETE FROM tb_operator WHERE id='$id'");

    if ($query) {
        echo '<script>
                alert("Data berhasil dihapus");
                window.location="../index.php?page=operator";
              </script>';
    } else {
        echo '<script>
                alert("Data gagal dihapus: ' . mysqli_error($conn) . '");
                window.location="../index.php?page=operator";
              </script>';
    }
} else {
    echo '<script>
            alert("ID tidak ditemukan");
            window.location="../index.php?page=operator";
          </script>';
}
?>
