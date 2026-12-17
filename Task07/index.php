<?php
$dbPath = __DIR__ . '/sto.db';
$pdo = new PDO('sqlite:' . $dbPath);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec('PRAGMA foreign_keys = ON;');

$masters = $pdo->query("SELECT id, full_name FROM employees WHERE position = 'master' ORDER BY full_name")->fetchAll(PDO::FETCH_ASSOC);

$selectedId = isset($_GET['master_id']) && ctype_digit((string)$_GET['master_id']) ? (int)$_GET['master_id'] : null;
if ($selectedId !== null && !in_array($selectedId, array_column($masters, 'id'))) $selectedId = null;

$sql = "
    SELECT e.id AS master_id, e.full_name AS master_name,
           a.completed_at AS work_date, s.title AS service_name,
           aps.price_at_moment * aps.quantity AS cost
    FROM appointment_services aps
    JOIN appointments a ON a.id = aps.appointment_id
    JOIN employees e ON e.id = a.employee_id
    JOIN services s ON s.id = aps.service_id
    WHERE a.status = 'completed'
";
$params = [];
if ($selectedId !== null) { $sql .= " AND e.id = :mid"; $params[':mid'] = $selectedId; }
$sql .= " ORDER BY e.full_name ASC, a.completed_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Услуги мастеров</title>
    <style>
        body { font-family: sans-serif; margin: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 15px; }
        th, td { border: 1px solid #ccc; padding: 8px; }
        th { background: #eee; }
        td.cost { text-align: right; }
    </style>
</head>
<body>
<h1>Оказанные услуги мастеров СТО</h1>
<form method="get">
    <select name="master_id">
        <option value="">— Все мастера —</option>
        <?php foreach ($masters as $m): ?>
            <option value="<?= htmlspecialchars((string)$m['id']) ?>" <?= $selectedId === (int)$m['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['full_name']) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <button type="submit">Показать</button>
</form>

<?php if (!$rows): ?>
    <p>Нет данных</p>
<?php else: ?>
    <table>
        <tr><th>Номер</th><th>ФИО</th><th>Дата</th><th>Услуга</th><th>Стоимость</th></tr>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= htmlspecialchars((string)$r['master_id']) ?></td>
                <td><?= htmlspecialchars($r['master_name']) ?></td>
                <td><?= htmlspecialchars((string)$r['work_date']) ?></td>
                <td><?= htmlspecialchars($r['service_name']) ?></td>
                <td class="cost"><?= number_format((float)$r['cost'], 2, '.', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</body>
</html>