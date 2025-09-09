<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
  exit(0);
}

// --- Database Connection ---
$host = 'localhost';
$dbname = 'react_todolist';
$user = 'root';
$pass = '';

try {
  $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
  $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
  http_response_code(500);
  die(json_encode(['error' => "Database connection failed: " . $e->getMessage()]));
}

// --- API Logic ---
$method = $_SERVER['REQUEST_METHOD'];

// READ all tasks
if ($method === 'GET') {
  $stmt = $pdo->query('SELECT id, title, completed FROM tasks ORDER BY created_at DESC');
  $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
  echo json_encode($tasks);
}

// CREATE a new task
if ($method === 'POST') {
  $data = json_decode(file_get_contents('php://input'), true);
  if (!empty($data['title'])) {
    $sql = "INSERT INTO tasks (title) VALUES (:title)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['title' => $data['title']]);
    http_response_code(201);
    echo json_encode(['status' => 'success', 'message' => 'Task added!']);
  } else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Title is required.']);
  }
}

// UPDATE a task (mark as complete/incomplete)
if ($method === 'PUT') {
  $data = json_decode(file_get_contents('php://input'), true);
  if (isset($data['id'], $data['completed'])) {
    $sql = "UPDATE tasks SET completed = :completed WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['completed' => $data['completed'], 'id' => $data['id']]);
    echo json_encode(['status' => 'success', 'message' => 'Task updated!']);
  } else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Task ID and completed status are required.']);
  }
}

// DELETE a task
if ($method === 'DELETE') {
  if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $sql = "DELETE FROM tasks WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['id' => $id]);
    echo json_encode(['status' => 'success', 'message' => 'Task deleted!']);
  } else {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Task ID is required.']);
  }
}
