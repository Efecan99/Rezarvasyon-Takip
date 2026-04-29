<?php
$conn = new mysqli('localhost', 'Efecan', '212121', 'bilet');
if ($conn->connect_error) {
    echo 'CONNECT_ERROR:' . $conn->connect_error;
    exit(1);
}
$tables = ['sefer', 'tickets', 'seats'];
foreach ($tables as $table) {
    $res = $conn->query("SELECT COUNT(*) AS c FROM $table");
    if (!$res) {
        echo "ERR_$table:" . $conn->error . "\n";
        continue;
    }
    $row = $res->fetch_assoc();
    echo "$table:" . $row['c'] . "\n";
}
