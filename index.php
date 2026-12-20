<?php

require_once 'session_config.php';
require_once 'connect.php';
require_once 'functions.php';
// Get search, filter and page values
$search = trim($_GET['q'] ?? '');
$filter = trim($_GET['filter'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));

$perPage = 10;


$where = [];
$params = [];

if ($search !== '') {
    $where[] = 'm.CourseName LIKE :search';
    $params['search'] = '%' . $search . '%';
}

if ($filter !== '') {
    $where[] = 'm.CourseLevel = :filter';
    $params['filter'] = $filter;
}

$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$fromSql = ' FROM Courses m';

$count = $pdo->prepare(
    'SELECT COUNT(*)' . $fromSql . $whereSql
);

$count->execute($params);

$totalRecords = (int) $count->fetchColumn();

$totalPages = max(1, (int) ceil($totalRecords / $perPage));

$page = min($page, $totalPages);

$offset = ($page - 1) * $perPage;


$sql = 'SELECT m.CourseID, m.CourseName, m.CourseLevel,
               m.courseDurations, m.Descriptions, m.CourseImage'
     . $fromSql . $whereSql
     . ' ORDER BY m.CourseID DESC LIMIT :limit OFFSET :offset';

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}

$stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$featuredCourses = $stmt->fetchAll();


$beginnerCourses = getCoursesByLevel($featuredCourses, "Beginner");

$courseSummaries = getCourseSummaries($featuredCourses);

$totalWeeks = getTotalWeeks($featuredCourses);


$levelStmt = $pdo->query(
    "SELECT DISTINCT CourseLevel FROM Courses ORDER BY CourseLevel"
);

$courseLevels = $levelStmt->fetchAll(PDO::FETCH_COLUMN);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meghraj's StudyCenter | Student Learning Platform</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <header>
        <h1>Meghraj's <span>StudyCenter.</span></h1>
        <p>Your Gateway to Knowledge</p>
    </header>

    <nav>
        <a href="#home">Home</a>
        <a href="#courses">Courses</a>
        <a href="#resources">Resources</a>
        <a href="#media">Media</a>
        <a href="#about">About</a>
        <?php if (isset($_SESSION['user_id'])): ?>
    <a href="add.php">Add Course</a>
    <a href="logout.php">Logout</a>
<?php else: ?>
    <a href="login.php">Login</a>
    <a href="register.php">Register</a>
<?php endif; ?>
    </nav>

    <main id="home">

        <div class="content">

            <section class="welcome">
                <h2>Learn Something New Today!</h2>
                <p>
                    Welcome to Meghraj's StudyCenter, a platform designed
                    to help students learn new skills, explore educational
                    resources and improve their knowledge.
                </p>
                <a href="#courses" class="btn">Explore Courses</a>
            </section>

            
          <section id="courses">
    <h2>Popular Courses</h2>

<form method="GET" action="index.php" class="search-form">

    <input
        type="text"
        name="q"
        placeholder="Search courses..."
        value="<?= htmlspecialchars($search) ?>"
    >

    <select name="filter">
        <option value="">All Course Levels</option>

        <?php foreach ($courseLevels as $level): ?>
            <option value="<?= htmlspecialchars($level) ?>"
                <?= $filter === $level ? 'selected' : '' ?>>
                <?= htmlspecialchars($level) ?>
            </option>
        <?php endforeach; ?>

    </select>

    <button type="submit">Search</button>

</form>







    <div class="course-grid">

        <?php if (count($featuredCourses) > 0): ?>

            <?php foreach ($featuredCourses as $course): ?>

                <article class="course-card">

                   <?php
                   $imageFile = trim($course['CourseImage'] ?? '');
                   $imageFile = preg_replace('#^/?uploads/#', '', $imageFile);
                   ?>

                   <img src="uploads/<?= htmlspecialchars($imageFile, ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($course["CourseName"]) ?>">

                    <h3><?= htmlspecialchars($course["CourseName"]) ?></h3>

                    <p><?= htmlspecialchars($course["Descriptions"]) ?></p>

                    <span><?= htmlspecialchars($course["CourseLevel"]) ?></span>

                    <a href="https://www.w3schools.com/html/">
                        Learn More
                    </a>
                    <a href="edit.php?id=<?= $course['CourseID'] ?>">Edit</a>
                    <a href="delete.php?id=<?= $course['CourseID'] ?>">Delete</a>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No records found.</p>

        <?php endif; ?>

    </div>
</section>

<?php if ($totalPages > 1): ?>

    <div class="pagination">

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>

            <?php
            $queryParams = [
                'q' => $search,
                'filter' => $filter,
                'page' => $i
            ];
            ?>

            <a href="index.php?<?= htmlspecialchars(http_build_query($queryParams)) ?>"
               <?= $page === $i ? 'class="active"' : '' ?>>
                <?= $i ?>
            </a>

        <?php endfor; ?>

    </div>

<?php endif; ?>








   
           <section id="beginner-courses">
    <h2>Beginner Courses</h2>

    <div class="course-grid">

        <?php if (count($beginnerCourses) > 0): ?>

            <?php foreach ($beginnerCourses as $course): ?>

                <article class="course-card">

                    <?php
                    $imageFile = trim($course['CourseImage'] ?? '');
                    $imageFile = preg_replace('#^/?uploads/#', '', $imageFile);
                    ?>

                    <img src="uploads/<?= htmlspecialchars($imageFile, ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($course["CourseName"]) ?>">

                    <h3><?= htmlspecialchars($course["CourseName"]) ?></h3>

                    <p><?= htmlspecialchars($course["Descriptions"]) ?></p>

                    <span><?= htmlspecialchars($course["CourseLevel"]) ?></span>

                    <a href="https://www.w3schools.com/html/">
                        Learn More
                    </a>

                </article>

            <?php endforeach; ?>

        <?php else: ?>

            <p>No records found.</p>

        <?php endif; ?>

    </div>
</section>

            
            <section id="course-glance">
                <h2>Course at a Glance</h2>

                <ul>
                    <?php foreach ($courseSummaries as $summary): ?>
                       <li><?= htmlspecialchars($summary) ?></li>
                    <?php endforeach; ?>
                </ul>
            </section>


            <section id="total-study-time">
                <h2>Total Study Time</h2>

                <p>
                    Total study time: <?= $totalWeeks ?> weeks
                </p>
            </section>

            <section id="resources">
                <h2>Study Resources</h2>

                <div class="resource-box">
                    <h3>Useful Learning Materials</h3>

                    <ul>
                        <li>Programming Notes</li>
                        <li>Computer Science Tutorials</li>
                        <li>Cyber Security Guides</li>
                        <li>Assignment Preparation</li>
                        <li>Online Research Materials</li>
                    </ul>
                </div>
            </section>

            <section id="media">
                <h2>Learning Media</h2>

                <figure>
                    <img src="https://images.unsplash.com/photo-1434030216411-0b793f4b4173?w=800"
                         alt="Student studying at a desk">

                    <figcaption>
                        A comfortable environment helps students focus.
                    </figcaption>
                </figure>

                <h3>Watch a Learning Video</h3>

                <p>
                    Learn HTML and CSS through this beginner-friendly tutorial.
                </p>

                <a href="https://www.youtube.com/watch?v=UB1O30fR-EE"
                   target="_blank" rel="noopener noreferrer">
                    Watch HTML and CSS Tutorial on YouTube
                </a>

                <h3>Listen to Learning Audio</h3>

                <audio controls>
                    <source src="https://www.w3schools.com/html/horse.mp3"
                            type="audio/mpeg">
                    Your browser does not support audio.
                </audio>

            </section>

        </div>

        <aside>
            <h2>Student Corner</h2>

            <h3>Announcements</h3>
            <p>Week 1 Workshop: Create your first learning platform.</p>

            <hr>

            <h3>Study Tips</h3>

            <ul>
                <li>Manage your time.</li>
                <li>Take regular breaks.</li>
                <li>Make short notes.</li>
                <li>Practice every day.</li>
            </ul>

            <hr>

            <h3>Useful Websites</h3>

            <ul>
                <li><a href="https://www.w3schools.com/">W3Schools</a></li>
                <li><a href="https://www.hackthebox.com/">Hack The Box</a></li>
                <li><a href="https://tryhackme.com/">Try hack Me</a></li>
            </ul>
        </aside>

    </main>

    <section id="about" class="about">
        <h2>About Meghraj's StudyCenter</h2>

        <p>
            Meghraj's StudyCenter is a student learning platform created
            by Meghraj Shah to help students access educational
            materials, improve their skills and explore new topics.
        </p>
    </section>

    <footer>
        <p>&copy; 2026 Meghraj shah. All Rights Reserved.</p>
        <p>Created by Meghraj | Week 1 Workshop</p>
    </footer>

</body>
</html>
