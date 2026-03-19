<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $church = trim($_POST['church'] ?? '');
    $food_id = $_POST['food_id'] ?? null;
    $food_id = $food_id ? intval($food_id) : null;

    if ($name !== '' && $church !== '') {

        try {
            $pdo->beginTransaction();

            // Вставка пользователя, игнорируем дубликаты имени
            $stmt = $pdo->prepare("
                INSERT IGNORE INTO ch_meeting_for_sisters_users (name, church, food_id)
                VALUES (?, ?, ?)
            ");
            $stmt->execute([$name, $church, $food_id]);

            // rowCount() = 1 → запись реально добавлена, 0 → дубль
            $inserted = $stmt->rowCount();

            // уменьшаем remaining только если запись реально добавилась
            if ($inserted && $food_id) {
                $stmt = $pdo->prepare("
                    UPDATE ch_meeting_for_sisters_foods
                    SET remaining = remaining - 1
                    WHERE id = ? AND remaining > 0
                ");
                $stmt->execute([$food_id]);
            }

            $pdo->commit();

        } catch (Exception $e) {
            $pdo->rollBack();
            echo "Ошибка: " . $e->getMessage();
            exit;
        }

        header("Location: https://t.me/+iA37KWW3gMBmNjFi");
        exit;

    } else {
        header("Location: https://t.me/+iA37KWW3gMBmNjFi");
        exit;
    }

} else {
    http_response_code(405);
    echo "Метод не разрешён.";
}