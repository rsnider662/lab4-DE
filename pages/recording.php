<?php

$servername = "localhost";
$username   = "teacher";
$password   = "";
$dbname     = "language";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Ошибка подключения: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $phone     = trim($_POST['phone']     ?? '');
    $email     = trim($_POST['email']     ?? '');
    $course_id = (int)($_POST['course_id'] ?? 0);

    if ($full_name === '') {
        $errors['full_name'] = "Введите ФИО.";
    }
    if ($phone === '') {
        $errors['phone'] = "Введите телефон.";
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = "Некорректный email.";
    }
    if ($course_id <= 0) {
        $errors['course_id'] = "Выберите курс.";
    }
    if (empty($_POST['agree'])) {
        $errors['agree'] = "Нужно согласие с правилами.";
    }

    if (empty($errors)) {
        $conn->begin_transaction();
        try {
            // 1. Найти активную группу выбранного курса
            //    (по схеме UNIQUE(course_id) группа у курса одна,
            //     но status может быть graduated/cancelled)
            $stmt = $conn->prepare(
                "SELECT group_id, manager_id
                   FROM group_study
                  WHERE course_id = ? AND status = 'active'
                  LIMIT 1"
            );
            $stmt->bind_param("i", $course_id);
            $stmt->execute();
            $grp = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$grp) {
                throw new RuntimeException("По выбранному курсу сейчас нет активной группы.");
            }
            $group_id   = (int)$grp['group_id'];
            $manager_id = (int)$grp['manager_id'];

            // 2. Найти клиента по телефону или создать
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

            // 3. Проверить, не записан ли уже в эту группу
            $stmt = $conn->prepare(
                "SELECT 1 FROM record WHERE client_id = ? AND group_id = ? LIMIT 1"
            );
            $stmt->bind_param("ii", $client_id, $group_id);
            $stmt->execute();
            $already = (bool)$stmt->get_result()->fetch_row();
            $stmt->close();

            if ($already) {
                throw new RuntimeException("Вы уже записаны на этот курс.");
            }

            // 4. Записать в группу
            $stmt = $conn->prepare(
                "INSERT INTO record (client_id, manager_id, group_id) VALUES (?, ?, ?)"
            );
            $stmt->bind_param("iii", $client_id, $manager_id, $group_id);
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

// Список курсов, у которых есть активная группа
$courses = [];
$res = $conn->query(
    "SELECT c.course_id, c.name
       FROM course c
       JOIN group_study g ON g.course_id = c.course_id
      WHERE g.status = 'active'
      ORDER BY c.name"
);
if ($res) {
    $courses = $res->fetch_all(MYSQLI_ASSOC);
}

$conn->close();
?>

<!-- <!DOCTYPE html>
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
                        <label for="select">Выберите курс:</label>
                        <p>
                            <select name="" id="">
                                <option value=""></option>
                                <option value=""></option>
                                <option value=""></option>
                            </select>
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
</html> -->

<!DOCTYPE html>
<html lang="ru">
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

                <?php if ($success): ?>
                    <p class="success">Вы успешно записаны на курс!</p>
                <?php endif; ?>

                <?php if (!empty($errors) && empty($errors['full_name']) && empty($errors['phone'])
                          && empty($errors['email']) && empty($errors['course_id'])
                          && empty($errors['agree'])): ?>
                    <p class="err"><?= htmlspecialchars(implode(' ', $errors)) ?></p>
                <?php endif; ?>

                <form method="post" action="">
                    <div>
                        <label for="full_name">ФИО:</label>
                        <p>
                            <input type="text" id="full_name" name="full_name"
                                   placeholder="Иванов Иван Иванович"
                                   value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>">
                            <?php if (!empty($errors['full_name'])): ?>
                                <span class="err"><?= $errors['full_name'] ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div>
                        <label for="phone">Телефон:</label>
                        <p>
                            <input type="text" id="phone" name="phone"
                                   placeholder="+7 923 123-45-67"
                                   value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            <?php if (!empty($errors['phone'])): ?>
                                <span class="err"><?= $errors['phone'] ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div>
                        <label for="email">Электронная почта:</label>
                        <p>
                            <input type="email" id="email" name="email"
                                   placeholder="email0@email.com"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                            <?php if (!empty($errors['email'])): ?>
                                <span class="err"><?= $errors['email'] ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div>
                        <label for="course_id">Выберите курс:</label>
                        <p>
                            <select name="course_id" id="course_id">
                                <option value="">— выберите курс —</option>
                                <?php foreach ($courses as $c): ?>
                                    <option value="<?= (int)$c['course_id'] ?>"
                                        <?= (($_POST['course_id'] ?? '') == $c['course_id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($c['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?php if (!empty($errors['course_id'])): ?>
                                <span class="err"><?= $errors['course_id'] ?></span>
                            <?php endif; ?>
                        </p>
                    </div>

                    <div>
                        <input type="checkbox" id="agree" name="agree"
                            <?= !empty($_POST['agree']) ? 'checked' : '' ?>>
                        <label for="agree">Подтвердите, что вы принимаете наши правила</label>
                        <?php if (!empty($errors['agree'])): ?>
                            <span class="err"><?= $errors['agree'] ?></span>
                        <?php endif; ?>
                    </div>

                    <p>
                        <button type="submit">Записаться</button>
                    </p>
                </form>
            </div>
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