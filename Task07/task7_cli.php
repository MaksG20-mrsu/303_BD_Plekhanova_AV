<?php
$dbPath = __DIR__ . '/sto.db';

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (PDOException $e) {
    die("Ошибка подключения к БД: " . $e->getMessage() . PHP_EOL);
}

// Мастера из базы
$stmt = $pdo->query("SELECT id, full_name FROM employees WHERE position = 'master' ORDER BY full_name");
$masters = $stmt->fetchAll(PDO::FETCH_ASSOC);
$masterIds = array_column($masters, 'id');

echo "Доступные мастера:\n";
foreach ($masters as $m) {
    echo "  {$m['id']} — {$m['full_name']}\n";
}

// Ввод с валидацией
$selectedId = null;
while (true) {
    echo "Введите номер мастера (или Enter для всех): ";
    $input = trim(fgets(STDIN));
    if ($input === '') break;
    if (!ctype_digit($input)) { echo "Ошибка: нужно число.\n"; continue; }
    $id = (int)$input;
    if (!in_array($id, $masterIds)) { echo "Ошибка: такого мастера нет.\n"; continue; }
    $selectedId = $id;
    break;
}

// Запрос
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
if ($selectedId !== null) {
    $sql .= " AND e.id = :mid";
    $params[':mid'] = $selectedId;
}
$sql .= " ORDER BY e.full_name ASC, a.completed_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$rows) {
    echo "Нет данных.\n";
    exit;
}

// Ширины колонок
$w = ['id'=>6, 'name'=>22, 'date'=>20, 'serv'=>20, 'cost'=>10];
foreach ($rows as $r) {
    $w['id'] = max($w['id'], strlen((string)$r['master_id']));
    $w['name'] = max($w['name'], mb_strlen($r['master_name']));
    $w['date'] = max($w['date'], strlen((string)$r['work_date']));
    $w['serv'] = max($w['serv'], mb_strlen($r['service_name']));
    $w['cost'] = max($w['cost'], strlen(number_format((float)$r['cost'], 2)));
}

function line($w, $l, $m, $r) {
    $p = [];
    foreach ($w as $x) $p[] = str_repeat('─', $x + 2);
    return $l . implode($m, $p) . $r . "\n";
}
function row($cells, $w, $align) {
    $out = '│';
    $i = 0;
    foreach ($cells as $c) {
        $width = array_values($w)[$i];
        $pad = $width - mb_strlen($c);
        $out .= ($align[$i] === 'r')
            ? ' ' . str_repeat(' ', max(0, $pad)) . $c . ' │'
            : ' ' . $c . str_repeat(' ', max(0, $pad)) . ' │';
        $i++;
    }
    return $out . "\n";
}

$ww = array_values($w);
$al = ['r', 'l', 'l', 'l', 'r'];

echo "\n" . line($ww, '┌', '┬', '┐');
echo row(['Номер', 'ФИО мастера', 'Дата работы', 'Услуга', 'Стоимость'], $ww, $al);
echo line($ww, '├', '┼', '┤');
foreach ($rows as $r) {
    echo row([
        (string)$r['master_id'],
        $r['master_name'],
        (string)$r['work_date'],
        $r['service_name'],
        number_format((float)$r['cost'], 2, '.', '')
    ], $ww, $al);
}
echo line($ww, '└', '┴', '┘');
echo "Всего: " . count($rows) . "\n";