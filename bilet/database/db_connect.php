<?php
$servername = "localhost";
$username = "Efecan";
$password = "212121";
$dbname = "bilet";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

?>