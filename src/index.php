<?php
require 'db.php';
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(24));
$db = database();
$programs = ['BS AI', 'BS CS', 'BS DS'];
$error = '';
$record = ['id' => '', 'name' => '', 'email' => '', 'program' => 'BS AI'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid form token');
    }
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        $stmt = $db->prepare('DELETE FROM students WHERE id = ?');
        $stmt->bind_param('i', $id); $stmt->execute();
        $_SESSION['flash'] = 'Student deleted.';
        header('Location: /', true, 303); exit;
    }
    $record = ['id' => $action === 'update' ? ($id ?: '') : '',
        'name' => trim($_POST['name'] ?? ''), 'email' => trim($_POST['email'] ?? ''),
        'program' => $_POST['program'] ?? ''];
    if (!in_array($action, ['add', 'update'], true) || ($action === 'update' && !$id)) {
        $error = 'Invalid action.';
    } elseif (strlen($record['name']) < 2 || strlen($record['name']) > 80) {
        $error = 'Name must contain 2 to 80 characters.';
    } elseif (!filter_var($record['email'], FILTER_VALIDATE_EMAIL) || strlen($record['email']) > 120) {
        $error = 'Enter a valid email address.';
    } elseif (!in_array($record['program'], $programs, true)) {
        $error = 'Choose a valid program.';
    } else {
        try {
            if ($action === 'update') {
                $stmt = $db->prepare('UPDATE students SET name = ?, email = ?, program = ? WHERE id = ?');
                $stmt->bind_param('sssi', $record['name'], $record['email'], $record['program'], $id);
            } else {
                $stmt = $db->prepare('INSERT INTO students (name,email,program) VALUES (?,?,?)');
                $stmt->bind_param('sss', $record['name'], $record['email'], $record['program']);
            }
            $stmt->execute();
            $_SESSION['flash'] = $action === 'update' ? 'Student updated.' : 'Student added.';
            header('Location: /', true, 303); exit;
        } catch (mysqli_sql_exception $exception) {
            if ($exception->getCode() !== 1062) { throw $exception; }
            $error = 'This email already exists.';
        }
    }
} elseif (isset($_GET['edit']) && filter_var($_GET['edit'], FILTER_VALIDATE_INT)) {
    $stmt = $db->prepare('SELECT * FROM students WHERE id = ?');
    $stmt->bind_param('i', $_GET['edit']); $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc() ?: $record;
}
$query = trim($_GET['q'] ?? '');
$stmt = $db->prepare('SELECT * FROM students WHERE LOCATE(?,name)>0 OR LOCATE(?,email)>0 ORDER BY id DESC');
$stmt->bind_param('ss', $query, $query); $stmt->execute();
$students = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$flash = $_SESSION['flash'] ?? ''; unset($_SESSION['flash']);
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Student Records | Assignment 3</title><link rel="stylesheet" href="style.css"></head>
<body><main>
<header><span class="badge">CSC418 / ASSIGNMENT 3</span><h1>Student Records</h1>
<p>Hussain Raza &middot; SP23-BAI-057 &middot; COMSATS Islamabad</p></header>
<?php if ($flash): ?><p class="success" role="status" id="message"><?= html($flash) ?></p><?php endif ?>
<?php if ($error): ?><p class="error" role="alert" id="error"><?= html($error) ?></p><?php endif ?>
<section class="card"><h2><?= $record['id'] ? 'Edit student' : 'Add student' ?></h2>
<form method="post" id="student-form">
<input type="hidden" name="csrf" value="<?= html($_SESSION['csrf']) ?>">
<input type="hidden" name="id" value="<?= html((string)$record['id']) ?>">
<input type="hidden" name="action" value="<?= $record['id'] ? 'update' : 'add' ?>">
<div class="fields"><label>Full name<input id="name" name="name" required minlength="2" maxlength="80" value="<?= html($record['name']) ?>"></label>
<label>Email<input id="email" name="email" type="email" required maxlength="120" value="<?= html($record['email']) ?>"></label>
<label>Program<select id="program" name="program"><?php foreach ($programs as $program): ?>
<option <?= $record['program']===$program?'selected':'' ?>><?= html($program) ?></option><?php endforeach ?></select></label></div>
<button id="save" type="submit"><?= $record['id'] ? 'Save changes' : 'Add student' ?></button>
<?php if ($record['id']): ?><a id="cancel" href="/">Cancel</a><?php endif ?>
</form></section>
<section class="card"><div class="list-heading"><h2>Saved students</h2><form method="get" id="search-form"><label for="search">Search</label>
<input id="search" name="q" placeholder="Name or email" value="<?= html($query) ?>"><button type="submit" id="find">Search</button><a id="clear" href="/">Clear</a></form></div>
<table><thead><tr><th>Name</th><th>Email</th><th>Program</th><th>Actions</th></tr></thead><tbody id="students">
<?php foreach ($students as $student): ?><tr data-email="<?= html($student['email']) ?>">
<td class="student-name"><?= html($student['name']) ?></td><td class="student-email"><?= html($student['email']) ?></td><td class="student-program"><?= html($student['program']) ?></td>
<td><a class="edit" href="?edit=<?= $student['id'] ?>">Edit</a>
<form method="post" class="delete-form" onsubmit="return confirm('Delete this student?')"><input type="hidden" name="csrf" value="<?= html($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $student['id'] ?>"><button class="delete" type="submit">Delete</button></form></td></tr>
<?php endforeach ?></tbody></table>
<?php if (!$students): ?><p id="empty">No students found.</p><?php endif ?>
<p id="count"><?= count($students) ?> student(s)</p></section>
<footer>PHP + MariaDB &middot; Docker deployment &middot; Selenium-tested CI pipeline</footer>
</main></body></html>
