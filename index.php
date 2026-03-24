<?php
require_once 'config.php';
require_auth();

$totalBooks = (int) $conn->query("SELECT COUNT(*) AS total FROM books")->fetch_assoc()['total'];
$totalMembers = (int) $conn->query("SELECT COUNT(*) AS total FROM members")->fetch_assoc()['total'];
$activeIssues = (int) $conn->query("SELECT COUNT(*) AS total FROM issued_books WHERE return_date IS NULL")->fetch_assoc()['total'];
$availableBooks = (int) $conn->query("SELECT COALESCE(SUM(available_quantity), 0) AS total FROM books")->fetch_assoc()['total'];

$recentIssues = $conn->query("
    SELECT ib.id, b.title, m.name, ib.issue_date, ib.due_date
    FROM issued_books ib
    INNER JOIN books b ON ib.book_id = b.id
    INNER JOIN members m ON ib.member_id = m.id
    WHERE ib.return_date IS NULL
    ORDER BY ib.issue_date DESC
    LIMIT 5
");

require_once 'includes/header.php';
?>

<section class="hero-card">
    <div>
        <p class="eyebrow">Overview</p>
        <h3>Keep track of books, members, and borrowing activity in one place.</h3>
        <p class="muted">This dashboard gives you a clean admin space for books, members, and borrowing activity.</p>
    </div>
    <a href="issues.php" class="button primary">Manage Transactions</a>
</section>

<section class="stats-grid">
    <article class="stat-card">
        <span>Total Books</span>
        <strong><?= $totalBooks ?></strong>
    </article>
    <article class="stat-card">
        <span>Available Copies</span>
        <strong><?= $availableBooks ?></strong>
    </article>
    <article class="stat-card">
        <span>Members</span>
        <strong><?= $totalMembers ?></strong>
    </article>
    <article class="stat-card">
        <span>Active Issues</span>
        <strong><?= $activeIssues ?></strong>
    </article>
</section>

<section class="panel">
    <div class="section-heading">
        <div>
            <p class="eyebrow">Live Activity</p>
            <h3>Recently issued books</h3>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Book</th>
                    <th>Member</th>
                    <th>Issue Date</th>
                    <th>Due Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentIssues && $recentIssues->num_rows > 0): ?>
                    <?php while ($row = $recentIssues->fetch_assoc()): ?>
                        <tr>
                            <td><?= sanitize($row['title']) ?></td>
                            <td><?= sanitize($row['name']) ?></td>
                            <td><?= sanitize($row['issue_date']) ?></td>
                            <td><?= sanitize($row['due_date']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="empty-state">No issued books yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
