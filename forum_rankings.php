<?php
require_once __DIR__ . '/config.php';
header('Content-Type: text/html; charset=UTF-8');
$type = (string)($_GET['type'] ?? '');
if (!in_array($type, ['sm', 'nap', 'task'], true)) { http_response_code(400); exit('Bảng xếp hạng không hợp lệ.'); }

function rank_escape($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function rank_number($value) { return number_format((float)$value, 0, ',', '.'); }
function rank_json($value) { $data = json_decode((string)$value, true); return is_array($data) ? $data : []; }

$rows = [];
if ($type === 'nap') {
    $result = $conn->query('SELECT p.name, a.tongnap FROM player p JOIN account a ON a.id = p.account_id');
    while ($row = $result->fetch_assoc()) $rows[] = ['name' => $row['name'], 'value' => (int)$row['tongnap']];
    usort($rows, fn($a, $b) => $b['value'] <=> $a['value']);
    $title = 'Top Nạp'; $heading = 'Điểm nạp';
} elseif ($type === 'sm') {
    $result = $conn->query('SELECT name, data_point, pet FROM player');
    while ($row = $result->fetch_assoc()) {
        $point = rank_json($row['data_point']);
        $pet = rank_json($row['pet']);
        $petPoint = isset($pet[1]) ? rank_json($pet[1]) : [];
        $self = (float)($point[1] ?? 0); $disciple = (float)($petPoint[1] ?? 0);
        $rows[] = ['name' => $row['name'], 'value' => $self + $disciple, 'self' => $self, 'disciple' => $disciple];
    }
    usort($rows, fn($a, $b) => $b['value'] <=> $a['value']);
    $title = 'Top Sức Mạnh'; $heading = 'Tổng sức mạnh';
} else {
    $result = $conn->query('SELECT name, data_task FROM player');
    while ($row = $result->fetch_assoc()) {
        $task = rank_json($row['data_task']);
        $rows[] = ['name' => $row['name'], 'main' => (int)($task[0] ?? 0), 'sub' => (int)($task[1] ?? 0)];
    }
    usort($rows, fn($a, $b) => ($b['main'] <=> $a['main']) ?: ($b['sub'] <=> $a['sub']));
    $title = 'Top Nhiệm Vụ'; $heading = 'Nhiệm vụ';
}
$rows = array_slice($rows, 0, 20);
?>
<h3><?= rank_escape($title) ?></h3>
<div class="ranking-scroll"><table class="ranking-table"><thead><tr><th>Hạng</th><th>Nhân vật</th><th><?= rank_escape($heading) ?></th><?php if ($type === 'sm'): ?><th>Chi tiết</th><?php endif; ?></tr></thead><tbody>
<?php foreach ($rows as $index => $row): ?><tr><td><?= $index + 1 ?></td><td><?= rank_escape($row['name']) ?></td><td><?= $type === 'task' ? rank_escape($row['main'] . '-' . $row['sub']) : rank_number($type === 'nap' ? $row['value'] / 10 : $row['value']) ?></td><?php if ($type === 'sm'): ?><td>Sư: <?= rank_number($row['self']) ?><br>Đệ: <?= rank_number($row['disciple']) ?></td><?php endif; ?></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="<?= $type === 'sm' ? 4 : 3 ?>">Chưa có dữ liệu xếp hạng.</td></tr><?php endif; ?>
</tbody></table></div>
