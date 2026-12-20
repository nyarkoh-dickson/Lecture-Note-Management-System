<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';

require_role('lecturer');
$pageTitle = 'Lecturer Dashboard — EduNotes Portal';
$extraCss = ['assets/css/lecturer-dashboard.css'];
require_once __DIR__ . '/../includes/header.php';

$lecturerId = (int) $_SESSION['user_id'];
$stmt = $pdo->prepare('SELECT COUNT(*) FROM lecturer_courses WHERE lecturer_id = ?');
$stmt->execute([$lecturerId]);
$assignedCoursesCount = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COUNT(*) FROM lecture_notes WHERE lecturer_id = ?');
$stmt->execute([$lecturerId]);
$uploadedNotesCount = (int) $stmt->fetchColumn();
$stmt = $pdo->prepare('SELECT COALESCE(SUM(download_count), 0) FROM lecture_notes WHERE lecturer_id = ?');
$stmt->execute([$lecturerId]);
$totalDownloadsCount = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT c.id, c.course_code, c.course_name,
    (SELECT COUNT(*) FROM lecture_notes WHERE course_id = c.id AND lecturer_id = ?) AS notes_count
    FROM lecturer_courses lc JOIN courses c ON lc.course_id = c.id
    WHERE lc.lecturer_id = ? ORDER BY c.course_code ASC");
$stmt->execute([$lecturerId, $lecturerId]);
$assignedCourses = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT n.*, c.course_code, c.course_name FROM lecture_notes n
    JOIN courses c ON n.course_id = c.id WHERE n.lecturer_id = ?
    ORDER BY n.created_at DESC LIMIT 6");
$stmt->execute([$lecturerId]);
$recentUploads = $stmt->fetchAll();
$lecturerName = $_SESSION['user_name'] ?? 'Lecturer';
?>

<main class="lecturer-dashboard">
    <header class="ld-heading">
        <div><div class="ld-breadcrumb">Dashboard <span>/</span> Lecturer workspace</div><h1>Lecturer Dashboard</h1></div>
        <div class="ld-date"><i class="bi bi-calendar3"></i> <?= e(date('l, j F Y')) ?></div>
    </header>

    <section class="ld-hero">
        <div class="ld-hero-pattern" aria-hidden="true"></div>
        <div class="ld-hero-body">
            <div class="ld-avatar" aria-hidden="true"><?= e(strtoupper(substr($lecturerName, 0, 1))) ?></div>
            <div class="ld-identity">
                <div class="ld-eyebrow">LECTURER PORTAL</div>
                <h2><?= e($lecturerName) ?></h2>
                <p><i class="bi bi-envelope"></i> <?= e($loggedInUser['email'] ?? ($_SESSION['user_email'] ?? '')) ?></p>
            </div>
            <span class="ld-role"><i class="bi bi-mortarboard-fill"></i> Lecturer</span>
            <a href="<?= BASE_URL ?>/lecturer/notes.php?action=create" class="ld-upload"><i class="bi bi-cloud-upload"></i> Upload Notes</a>
        </div>
    </section>

    <div class="ld-section-heading"><div><h2>Teaching overview</h2><p>Your courses and learning resources at a glance.</p></div></div>
    <section class="ld-stats" aria-label="Teaching statistics">
        <article class="ld-stat"><span class="ld-stat-icon"><i class="bi bi-journal-bookmark"></i></span><div><strong><?= $assignedCoursesCount ?></strong><span>Assigned Courses</span></div></article>
        <article class="ld-stat"><span class="ld-stat-icon"><i class="bi bi-file-earmark-text"></i></span><div><strong><?= $uploadedNotesCount ?></strong><span>Uploaded Notes</span></div></article>
        <article class="ld-stat"><span class="ld-stat-icon"><i class="bi bi-download"></i></span><div><strong><?= $totalDownloadsCount ?></strong><span>Total Downloads</span></div></article>
    </section>

    <div class="ld-content-grid">
        <section class="ld-panel ld-courses">
            <div class="ld-panel-title"><span><i class="bi bi-collection"></i> My Course Load</span><span class="ld-count"><?= count($assignedCourses) ?> courses</span></div>
            <p class="ld-panel-subtitle">Courses assigned to you. Open a course to manage its notes.</p>
            <?php if ($assignedCourses): ?>
                <div class="ld-course-grid">
                    <?php foreach ($assignedCourses as $course): ?>
                        <article class="ld-course-card">
                            <span class="ld-course-code"><?= e($course['course_code']) ?></span>
                            <h3 title="<?= e($course['course_name']) ?>"><?= e($course['course_name']) ?></h3>
                            <p class="ld-note-count"><i class="bi bi-file-text"></i> <?= (int) $course['notes_count'] ?> note<?= (int) $course['notes_count'] !== 1 ? 's' : '' ?></p>
                            <a href="<?= BASE_URL ?>/lecturer/notes.php?course_id=<?= (int) $course['id'] ?>" class="ld-manage-link">Manage notes <i class="bi bi-arrow-right"></i></a>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ld-empty"><i class="bi bi-journal-x"></i><p>You are not assigned to any courses yet.</p><small>Contact the administrator for course assignment.</small></div>
            <?php endif; ?>
        </section>

        <section class="ld-panel ld-recent">
            <div class="ld-panel-title"><span><i class="bi bi-clock-history"></i> Recent Uploads</span><a href="<?= BASE_URL ?>/lecturer/notes.php" class="ld-view-all">View notes <i class="bi bi-arrow-right"></i></a></div>
            <p class="ld-panel-subtitle">Your latest shared learning resources.</p>
            <?php if ($recentUploads): ?>
                <div class="ld-upload-list">
                    <?php foreach ($recentUploads as $upload): ?>
                        <article class="ld-upload-row">
                            <span class="ld-file-icon"><i class="bi bi-file-earmark-text"></i></span>
                            <div class="ld-upload-info">
                                <h3 class="ld-upload-title" title="<?= e($upload['title']) ?>"><?= e($upload['title']) ?></h3>
                                <div class="ld-upload-meta"><span class="ld-course-code"><?= e($upload['course_code']) ?></span><span><?= e(date('M d, Y', strtotime($upload['created_at']))) ?></span></div>
                            </div>
                            <span class="ld-downloads"><i class="bi bi-download"></i> <?= (int) $upload['download_count'] ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="ld-empty"><i class="bi bi-file-earmark-plus"></i><p>No notes uploaded yet.</p><a href="<?= BASE_URL ?>/lecturer/notes.php?action=create" class="ld-upload ld-empty-action"><i class="bi bi-cloud-upload"></i> Upload First Note</a></div>
            <?php endif; ?>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
