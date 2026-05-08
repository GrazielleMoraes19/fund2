<?php
session_start();
if (empty($_SESSION['admin_logado'])) { header('Location: login.php'); exit; }
require_once '../config/db.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) { header('Location: index.php'); exit; }

$conn = getConnection();
$stmt = $conn->prepare("DELETE FROM inscricoes WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
$conn->close();

$_SESSION['msg_sucesso'] = 'Inscrição excluída com sucesso.';
header('Location: index.php');
exit;
