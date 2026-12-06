<?php
declare(strict_types=1);


header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;
$input = json_decode(file_get_contents('php://input'), true);

// Validate the body for POST and PUT
$errors = [];
$name = "";
$price = 0;
$stock = 0;

if ($method == 'POST' || $method == 'PUT') {
    // name: required, 1-100 chars
    if (!isset($input['name']) || trim($input['name']) === '') {
        $errors['name'] = 'name is required';
    } else if (strlen($input['name']) > 100) {
        $errors['name'] = 'name must be 1-100 characters';
    } else {
        $name = $input['name'];
    }

    // price: required, number >= 0
    if (!isset($input['price']) || !is_numeric($input['price']) || $input['price'] < 0) {
        $errors['price'] = 'price is required and must be a number >= 0';
    } else {
        $price = $input['price'];
    }

    // stock: optional integer >= 0 (default 0)
    if (isset($input['stock'])) {
        if (!is_numeric($input['stock']) || $input['stock'] < 0 || (int)$input['stock'] != $input['stock']) {
            $errors['stock'] = 'stock must be an integer >= 0';
        } else {
            $stock = (int)$input['stock'];
        }
    }
}

switch ($method) {

    case 'GET':
        if ($id === null) {
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products");
            $stmt->execute();
            echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        } else {
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                echo json_encode($row);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'not found']);
            }
        }
        break;

    case 'POST':
        if (count($errors) > 0) {
            http_response_code(422);
            echo json_encode(['error' => 'validation', 'fields' => $errors]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
            $stmt->execute([$name, $price, $stock]);
            $newId = (int)$pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $stmt->execute([$newId]);
            http_response_code(201);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        }
        break;

    case 'PUT':
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        } else if (count($errors) > 0) {
            http_response_code(422);
            echo json_encode(['error' => 'validation', 'fields' => $errors]);
        } else {
            $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
            $stmt->execute([$name, $price, $stock, $id]);
            $stmt = $pdo->prepare("SELECT id, name, price, stock FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
        }
        break;

    case 'DELETE':
        $stmt = $pdo->prepare("SELECT id FROM products WHERE id = ?");
        $stmt->execute([$id]);
        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        } else {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(['deleted' => true]);
        }
        break;
}