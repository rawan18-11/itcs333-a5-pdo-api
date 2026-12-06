<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

function respond($status, $data) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

if ($id !== null && (!ctype_digit((string)$id) || (int)$id < 1)) {
    respond(404, ['error' => 'not found']);
}

if ($method === 'GET') {
    if ($id === null) {
        $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id");
        $stmt->execute();
        respond(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, $product);
}

if ($method === 'POST' || $method === 'PUT') {

    if ($method === 'PUT') {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            respond(404, ['error' => 'not found']);
        }
    }

    $data = json_decode(file_get_contents('php://input'), true);

    if (!is_array($data)) {
        $data = [];
    }

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;
    $errors = [];

    if (!is_string($name) || trim($name) === '' || strlen(trim($name)) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if ($errors) {
        respond(422, [
            'error' => 'validation',
            'fields' => $errors
        ]);
    }

    $name = trim($name);

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            "INSERT INTO products (name, price, stock) VALUES (?, ?, ?)"
        );
        $stmt->execute([$name, $price, $stock]);
        $id = (int)$pdo->lastInsertId();
        $status = 201;
    } else {
        $stmt = $pdo->prepare(
            "UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?"
        );
        $stmt->execute([$name, $price, $stock, $id]);
        $status = 200;
    }

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);

    respond($status, $stmt->fetch(PDO::FETCH_ASSOC));
}

if ($method === 'DELETE') {
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() === 0) {
        respond(404, ['error' => 'not found']);
    }

    respond(200, ['deleted' => true]);
}

respond(405, ['error' => 'method not allowed']);
