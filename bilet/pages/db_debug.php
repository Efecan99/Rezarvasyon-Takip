<?php
include '../database/db_connect.php';

$tables = ['sefer', 'tickets', 'seats'];
$results = [];

foreach ($tables as $table) {
    $res = $conn->query("SELECT COUNT(*) AS c FROM $table");
    if (!$res) {
        $results[$table] = ['error' => $conn->error];
        continue;
    }
    $row = $res->fetch_assoc();
    $results[$table] = ['count' => $row['c']];
}

function sampleRows($conn, $table, $limit = 5) {
    $res = $conn->query("SELECT * FROM $table LIMIT $limit");
    if (!$res) {
        return ['error' => $conn->error];
    }
    $rows = [];
    while ($row = $res->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

$sample = [];
foreach (['sefer', 'tickets', 'seats'] as $table) {
    $sample[$table] = sampleRows($conn, $table);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DB Debug</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        pre { background: #f5f5f5; padding: 15px; border-radius: 6px; overflow-x: auto; }
        h2 { margin-top: 30px; }
    </style>
</head>
<body>
    <h1>Database Debug</h1>
    <p>This page shows row counts and sample data from your application tables.</p>

    <?php foreach ($results as $table => $info): ?>
        <h2><?php echo htmlspecialchars($table); ?></h2>
        <?php if (isset($info['error'])): ?>
            <p style="color: red;">Error: <?php echo htmlspecialchars($info['error']); ?></p>
        <?php else: ?>
            <p>Row count: <?php echo htmlspecialchars($info['count']); ?></p>
            <pre><?php echo htmlspecialchars(print_r($sample[$table], true)); ?></pre>
        <?php endif; ?>
    <?php endforeach; ?>

    <p><a href="index.php">Back to home</a></p>
</body>
</html>