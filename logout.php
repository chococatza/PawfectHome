<?php
// (ไฟล์ logout.php - สร้างใหม่)

// 1. "เริ่ม" (Start) Session
session_start();

// 2. "ล้าง" (Clear) ข้อมูล
$_SESSION = array();

// 3. "ทำลาย" (Destroy) Session
session_destroy();

// 4. (สำคัญ!) "ส่ง" (Redirect) กลับไปหน้า Login
header("Location: login.html");
exit; // (หยุดการทำงานทันที)
?>