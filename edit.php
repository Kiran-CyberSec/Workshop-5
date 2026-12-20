<?php

require 'auth_check.php';
require_once 'connect.php';

$errors = [];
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

$courseName = $course['CourseName'];
$courseLevel = $course['CourseLevel'];
$courseDuration = $course['courseDurations'];
$description = $course['Descriptions'];
$courseImage = $course['CourseImage'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $courseName = trim($_POST['CourseName'] ?? '');
    $courseLevel = trim($_POST['CourseLevel'] ?? '');
    $courseDuration = trim($_POST['courseDurations'] ?? '');
    $description = trim($_POST['Descriptions'] ?? '');
    $courseImage = trim($_POST['CourseImage'] ?? '');

 
    if ($courseName === '') {
        $errors[] = 'Course name is required.';
    }

    if ($courseLevel === '') {
        $errors[] = 'Course level is required.';
    }

    if ($courseDuration === '') {
        $errors[] = 'Course duration is required.';
    }

    if ($description === '') {
        $errors[] = 'Course description is required.';
    }

  
    if (strlen($courseName) > 150) {
        $errors[] = 'Course name must not exceed 150 characters.';
    }

    if (strlen($courseLevel) > 50) {
        $errors[] = 'Course level must not exceed 50 characters.';
    }

    if (strlen($courseDuration) > 50) {
        $errors[] = 'Course duration must not exceed 50 characters.';
    }

    if (strlen($courseImage) > 255) {
        $errors[] = 'Course image path must not exceed 255 characters.';
    }

    
$maxSize = 2 * 1024 * 1024; 

$allowed = [
    'image/jpeg' => 'jpg',
    'image/png' => 'png',
    'image/webp' => 'webp',
];

$imageFile = null;
$imagePath = null;
$mime = null;

$file = $_FILES['file'] ?? null;

if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'The upload failed. Please try again.';
    } elseif ($file['size'] > $maxSize) {
        $errors[] = 'File is too large (maximum 2 MB).';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($allowed[$mime])) {
            $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
            $mime = null;
        }
    }
}

if (!$errors && $mime !== null) {

    $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];

    $imagePath = __DIR__ . '/uploads/' . $imageFile;

    if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
        $errors[] = 'The image could not be saved.';
        $imageFile = null;
        $imagePath = null;
    }
}

if (!$errors) {

    try {

        $stmt = $pdo->prepare(
            "UPDATE Courses
             SET CourseName = :name,
                 CourseLevel = :level,
                 courseDurations = :duration,
                 Descriptions = :description,
                 CourseImage = COALESCE(:image, CourseImage)
             WHERE CourseID = :id"
        );

        $stmt->execute([
            ':name' => $courseName,
            ':level' => $courseLevel,
            ':duration' => $courseDuration,
            ':description' => $description,
            ':image' => $imageFile,
            ':id' => $id
        ]);

        if ($imageFile !== null && !empty($course['CourseImage'])) {

            $oldPath = __DIR__ . '/uploads/'
                . basename($course['CourseImage']);

            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        header('Location: index.php');
        exit;

    } catch (PDOException $e) {

        if ($imagePath !== null && is_file($imagePath)) {
            unlink($imagePath);
        }

        error_log($e->getMessage());

        $errors[] = 'The record could not be saved. Please try again.';
    }
}

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Course</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <h1>Edit Course</h1>

    <?php if (!empty($errors)): ?>
        <?php foreach ($errors as $error): ?>
            <p style="color: red;">
                <?= htmlspecialchars($error) ?>
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST" action="edit.php?id=<?= $id ?>" enctype="multipart/form-data">

        <label>Course Name:</label>
        <input type="text" name="CourseName"
               value="<?= htmlspecialchars($courseName) ?>">
        <br><br>

        <label>Course Level:</label>
        <input type="text" name="CourseLevel"
               value="<?= htmlspecialchars($courseLevel) ?>">
        <br><br>

        <label>Course Duration:</label>
        <input type="text" name="courseDurations"
               value="<?= htmlspecialchars($courseDuration) ?>">
        <br><br>

        <label>Description:</label>
        <textarea name="Descriptions"><?= htmlspecialchars($description) ?></textarea>
        <br><br>

      <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
      <input type="file" id="file" name="file"
       accept="image/jpeg,image/png,image/webp">
       <br><br>

        <button type="submit">Update Course</button>

    </form>

    <a href="index.php">Back to Courses</a>

</body>
</html>
