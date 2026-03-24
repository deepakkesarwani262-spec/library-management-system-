<?php
require_once 'config.php';
require_auth();

$editMember = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $membershipNo = trim($_POST['membership_no'] ?? '');

    if ($name === '' || $membershipNo === '') {
        redirect_with_message('members.php', 'Name and membership number are required.', 'error');
    }

    if ($action === 'add') {
        $stmt = $conn->prepare("INSERT INTO members (name, email, phone, membership_no) VALUES (?, ?, ?, ?)");
        $stmt->bind_param('ssss', $name, $email, $phone, $membershipNo);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('members.php', 'Member added successfully.');
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE members SET name = ?, email = ?, phone = ?, membership_no = ? WHERE id = ?");
        $stmt->bind_param('ssssi', $name, $email, $phone, $membershipNo, $id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('members.php', 'Member updated successfully.');
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $checkStmt = $conn->prepare("SELECT COUNT(*) AS total FROM issued_books WHERE member_id = ? AND return_date IS NULL");
    $checkStmt->bind_param('i', $id);
    $checkStmt->execute();
    $active = (int) $checkStmt->get_result()->fetch_assoc()['total'];
    $checkStmt->close();

    if ($active > 0) {
        redirect_with_message('members.php', 'Cannot delete a member with active issued books.', 'error');
    }

    $stmt = $conn->prepare("DELETE FROM members WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    redirect_with_message('members.php', 'Member deleted successfully.');
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM members WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editMember = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$members = $conn->query("SELECT * FROM members ORDER BY id DESC");

require_once 'includes/header.php';
?>

<section class="content-grid">
    <article class="panel form-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Member Form</p>
                <h3><?= $editMember ? 'Update member' : 'Register a member' ?></h3>
            </div>
        </div>

        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="<?= $editMember ? 'update' : 'add' ?>">
            <?php if ($editMember): ?>
                <input type="hidden" name="id" value="<?= (int) $editMember['id'] ?>">
            <?php endif; ?>

            <label>
                <span>Full Name</span>
                <input type="text" name="name" required value="<?= $editMember ? sanitize($editMember['name']) : '' ?>">
            </label>
            <label>
                <span>Email</span>
                <input type="email" name="email" value="<?= $editMember ? sanitize($editMember['email']) : '' ?>">
            </label>
            <label>
                <span>Phone</span>
                <input type="text" name="phone" value="<?= $editMember ? sanitize($editMember['phone']) : '' ?>">
            </label>
            <label>
                <span>Membership No.</span>
                <input type="text" name="membership_no" required value="<?= $editMember ? sanitize($editMember['membership_no']) : '' ?>">
            </label>

            <div class="form-actions">
                <button type="submit" class="button primary"><?= $editMember ? 'Update Member' : 'Save Member' ?></button>
                <?php if ($editMember): ?>
                    <a href="members.php" class="button secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </article>

    <article class="panel table-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Registered Users</p>
                <h3>Members list</h3>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Membership No.</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($members && $members->num_rows > 0): ?>
                        <?php while ($row = $members->fetch_assoc()): ?>
                            <tr>
                                <td><?= sanitize($row['name']) ?></td>
                                <td><?= sanitize($row['email']) ?></td>
                                <td><?= sanitize($row['phone']) ?></td>
                                <td><?= sanitize($row['membership_no']) ?></td>
                                <td class="actions">
                                    <a href="members.php?edit=<?= (int) $row['id'] ?>" class="text-link">Edit</a>
                                    <a href="members.php?delete=<?= (int) $row['id'] ?>" class="text-link danger" data-confirm="Delete this member?">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="empty-state">No members registered yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php require_once 'includes/footer.php'; ?>
