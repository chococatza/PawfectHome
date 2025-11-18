<?php
// Create a table
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "pawfecthome"; // Replace "db_name" with the actual name of your database.
// Create connection
$mysqli = new mysqli($servername, $username, $password, $dbname);
if ($mysqli->connect_errno) {
Echo $mysqli->connect_errno.": ".$mysqli->connect_error;
}
?>