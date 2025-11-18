<?php
// (ไฟล์ create_hash.php)

$my_password = "12345555"; // ‼️ ใส่รหัสที่คุณอยากใช้เทสตรงนี้

$hash = password_hash($my_password, PASSWORD_DEFAULT);

echo "นี่คือ Hash ของคุณ (ก๊อปปี้ทั้งหมดนี้):";
echo "<hr>";
echo $hash;
?>