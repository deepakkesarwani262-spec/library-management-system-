<?php
require_once 'config.php';
require_auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'issue') {
        $bookId = (int) ($_POST['book_id'] ?? 0);
        $memberId = (int) ($_POST['member_id'] ?? 0);
        $issueDate = $_POST['issue_date'] ?? date('Y-m-d');
        $dueDate = $_POST['due_date'] ?? date('Y-m-d', strtotime('+7 days'));

        if ($bookId < 1 || $memberId < 1) {
            redirect_with_message('issues.php', 'Please select a valid book and member.', 'error');
        }

        $bookStmt = $conn->prepare("SELECT available_quantity FROM books WHERE id = ?");
        $bookStmt->bind_param('i', $bookId);
        $bookStmt->execute();
        $book = $bookStmt->get_result()->fetch_assoc();
        $bookStmt->close();

        if (!$book || (int) $book['available_quantity'] < 1) {
            redirect_with_message('issues.php', 'Selected book is not available right now.', 'error');
        }

        $stmt = $conn->prepare("INSERT INTO issued_books (book_id, member_id, issue_date, due_date) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('iiss', $bookId, $memberId, $issueDate, $dueDate);
        $stmt->execute();
        $stmt->close();

        $updateStmt = $conn->prepare("UPDATE books SET available_quantity = available_quantity - 1 WHERE id = ?");
        $updateStmt->bind_param('i', $bookId);
        $updateStmt->execute();
        $updateStmt->close();

        redirect_with_message('issues.php', 'Book issued successfully.');
    }

    if ($action === 'return') {
        $issueId = (int) ($_POST['issue_id'] ?? 0);
        $returnDate = $_POST['return_date'] ?? date('Y-m-d');

        $issueStmt = $conn->prepare("SELECT book_id, return_date FROM issued_books WHERE id = ?");
        $issueStmt->bind_param('i', $issueId);
        $issueStmt->execute();
        $issue = $issueStmt->get_result()->fetch_assoc();
        $issueStmt->close();

        if (!$issue) {
            redirect_with_message('issues.php', 'Issue record not found.', 'error');
        }

        if ($issue['return_date'] !== null) {
            redirect_with_message('issues.php', 'This book has already been returned.', 'error');
        }

        $stmt = $conn->prepare("UPDATE issued_books SET return_date = ? WHERE id = ?");
        $stmt->bind_param('si', $returnDate, $issueId);
        $stmt->execute();
        $stmt->close();

        $updateStmt = $conn->prepare("UPDATE books SET available_quantity = available_quantity + 1 WHERE id = ?");
        $updateStmt->bind_param('i', $issue['book_id']);
        $updateStmt->execute();
        $updateStmt->close();

        redirect_with_message('issues.php', 'Book returned successfully.');
    }
}

$books = $conn->query("SELECT id, title, available_quantity FROM books WHERE available_quantity > 0 ORDER BY title ASC");
$members = $conn->query("SELECT id, name, membership_no FROM members ORDER BY name ASC");
$issueHistory = $conn->query("
    SELECT ib.id, b.title, m.name, m.membership_no, ib.issue_date, ib.due_date, ib.return_date
    FROM issued_books ib
    INNER JOIN books b ON ib.book_id = b.id
    INNER JOIN members m ON ib.member_id = m.id
    ORDER BY ib.id DESC
");

require_once 'includes/header.php';
?>

<section class="content-grid issue-layout">
    <article class="panel form-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Borrow Book</p>
                <h3>Issue a book</h3>
            </div>
        </div>

        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="issue">

            <label>
                <span>Book</span>
                <select name="book_id" required>
                    <option value="">Select a book</option>
                    <?php if ($books): ?>
                        <?php while ($book = $books->fetch_assoc()): ?>
                            <option value="<?= (int) $book['id'] ?>">
                                <?= sanitize($book['title']) ?> (<?= (int) $book['available_quantity'] ?> available)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </label>

            <label>
                <span>Member</span>
                <select name="member_id" required>
                    <option value="">Select a member</option>
                    <?php if ($members): ?>
                        <?php while ($member = $members->fetch_assoc()): ?>
                            <option value="<?= (int) $member['id'] ?>">
                                <?= sanitize($member['name']) ?> (<?= sanitize($member['membership_no']) ?>)
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </label>

            <label>
                <span>Issue Date</span>
                <input type="date" name="issue_date" value="<?= date('Y-m-d') ?>" required>
            </label>

            <label>
                <span>Due Date</span>
                <input type="date" name="due_date" value="<?= date('Y-m-d', strtotime('+7 days')) ?>" required>
            </label>

            <div class="form-actions">
                <button type="submit" class="button primary">Issue Book</button>
            </div>
        </form>
    </article>

    <article class="panel table-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Transactions</p>
                <h3>Issue and return history</h3>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Book</th>
                        <th>Member</th>
                        <th>Issued</th>
                        <th>Due</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($issueHistory && $issueHistory->num_rows > 0): ?>
                        <?php while ($row = $issueHistory->fetch_assoc()): ?>
                            <?php $isReturned = $row['return_date'] !== null; ?>
                            <tr>
                                <td><?= sanitize($row['title']) ?></td>
                                <td><?= sanitize($row['name']) ?> (<?= sanitize($row['membership_no']) ?>)</td>
                                <td><?= sanitize($row['issue_date']) ?></td>
                                <td><?= sanitize($row['due_date']) ?></td>
                                <td>
                                    <span class="badge <?= $isReturned ? 'returned' : 'active' ?>">
                                        <?= $isReturned ? 'Returned' : 'Issued' ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!$isReturned): ?>
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="action" value="return">
                                            <input type="hidden" name="issue_id" value="<?= (int) $row['id'] ?>">
                                            <input type="hidden" name="return_date" value="<?= date('Y-m-d') ?>">
                                            <button type="submit" class="button small secondary">Return</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="muted">Completed</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">No issue records found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php require_once 'includes/footer.php'; ?>
