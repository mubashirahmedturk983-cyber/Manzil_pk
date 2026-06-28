<?php
include 'db_connect.php';
$sql = "
-- PASTE YOUR ENTIRE LOCAL .SQL FILE TEXT HERE
";
if (mysqli_multi_query($conn, $sql)) {
    echo "<h3>🎉 Database tables imported successfully into manzil_pk!</h3>";
} else {
    echo "Error importing: " . mysqli_error($conn);
}
?>