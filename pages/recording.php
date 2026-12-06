<?php

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "dbname";

$conn = new mysql($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("жуй" . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$error = [];
$success = false;

// писал не сам (

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name']  ?? '');
    $phone      = trim($_POST['phone']      ?? '');
    $email      = trim($_POST['email']      ?? '');
    $service_id = (int)($_POST['service_id'] ?? 0);

    if ($full_name === '') {
        $errors['full_name'] = "Введите ФИО.";
    }
    if ($phone === '') {
        $errors['phone'] = "Введите телефон.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Некорректный email.";
    }
    if ($service_id <= 0) {
        $errors['service_id'] = "Выберите услугу.";
    }
    if (empty($_POST['agree'])) {
        $errors['agree'] = "Нужно согласие с политикой клуба.";
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("SELECT client_id FROM client WHERE phone = ? LIMIT 1");
            $stmt->bind_param("s", $phone);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($row) {
                $client_id = (int)$row['client_id'];
                $stmt = $conn->prepare(
                    "UPDATE client SET full_name = ?, email = ? WHERE client_id = ?"
                );
                $stmt->bind_param("ssi", $full_name, $email, $client_id);
                $stmt->execute();
                $stmt->close();
            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO client (full_name, phone, email) VALUES (?, ?, ?)"
                );
                $stmt->bind_param("sss", $full_name, $phone, $email);
                $stmt->execute();
                $client_id = $conn->insert_id;
                $stmt->close();
            }

            $stmt = $conn->prepare(
                "INSERT INTO record (client_id, service_id, trainer_id, created_by_admin_id)
                 VALUES (?, ?, NULL, NULL)"
            );
            $stmt->bind_param("ii", $client_id, $service_id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            $success = true;
        } catch (Throwable $e) {
            $conn->rollback();
            $errors[] = "Ошибка сохранения: " . $e->getMessage();
        }
    }
}

// )

$services = [];
if ($res = $conn->query("SELECT ...")) {
    $services = $res->fetch_all(MYSQL_ASSOC);
}

$conn->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Страница записи</title>
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
    <main>
        <section>
            <div class="chtoto">
            <h2>Заполните данные</h2>
            <div class="forma">
                <form>
                    <div>
                        <label for="username">ФИО:</label>
                        <p>
                            <input type="text" id="username" name="username" placeholder="Иванов Иван Иванович">
                        </p>
                    </div>
                    <div>
                        <label for="number">Телефон:</label>
                        <p>
                            <input type="text" id="number" name="number" placeholder="+7 923 123-45-67">
                        </p>
                    </div>
                    <div>
                        <label for="email">Электронная почта:</label>
                        <p>
                            <input type="text" id="number" name="number" placeholder="email0@email.com">
                        </p>
                    </div>
                    <div>
                        <input type="checkbox">
                        <label for="checkbox">Подтвердите, что вы принимаете наши правила</label>
                    </div>
                    <p>
                        <button>Записаться</button>
                    </p>
                </form>
            </div>
        </section>
    </main>
    <footer>
        <h2>Контактная информация:</h2>
        <p>Ул. Пушкина, дом Колотушкина 6а</p>
        <p>+7 (923) 123-45-67</p>
        <p>email0@email.com</p>
    </footer>
</body>
</html>