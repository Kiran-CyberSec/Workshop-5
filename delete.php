<?php

require 'auth_check.php';
require_once 'connect.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    exit('Invalid course ID.');
}

$stmt = $pdo->prepare(
    "SELECT * FROM Courses WHERE CourseID = :id"
);
$stmt->execute([':id' => $id]);

$course = $stmt->fetch();

if (!$course) {
    exit('Course not found.');
}



if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        $stmt = $pdo->prepare(
            "DELETE FROM Courses WHERE CourseID = :id"
        );

        $stmt->execute([':id' => $id]);

        if (!empty($course['CourseImage'])) {

            $path = __DIR__ . '/uploads/'
                . basename($course['CourseImage']);

            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        error_log($e->getMessage());

        exit('The course could not be deleted. Please try again.');
    }
}


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Delete Course</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Delete Course</h1>

    <p>
        Are you sure you want to delete
        <strong><?= htmlspecialchars($course['CourseName']) ?></strong>?
    </p>

    <form method="POST" action="delete.php?id=<?= $id ?>">
        <button type="submit">Yes, Delete Course</button>
    </form>

    <a href="index.php">Cancel</a>

</body>
</html>
