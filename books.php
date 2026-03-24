<?php
require_once 'config.php';
require_auth();

$editBook = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $title = trim($_POST['title'] ?? '');
    $author = trim($_POST['author'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $isbn = trim($_POST['isbn'] ?? '');
    $quantity = (int) ($_POST['quantity'] ?? 0);

    if ($action === 'add') {
        if ($title === '' || $author === '' || $quantity < 1) {
            redirect_with_message('books.php', 'Title, author, and quantity are required.', 'error');
        }

        $stmt = $conn->prepare("INSERT INTO books (title, author, category, isbn, quantity, available_quantity) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param('ssssii', $title, $author, $category, $isbn, $quantity, $quantity);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('books.php', 'Book added successfully.');
    }

    if ($action === 'update') {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id < 1 || $title === '' || $author === '' || $quantity < 1) {
            redirect_with_message('books.php', 'Please provide valid book details.', 'error');
        }

        $current = $conn->prepare("SELECT quantity, available_quantity FROM books WHERE id = ?");
        $current->bind_param('i', $id);
        $current->execute();
        $book = $current->get_result()->fetch_assoc();
        $current->close();

        if (!$book) {
            redirect_with_message('books.php', 'Book not found.', 'error');
        }

        $issuedCount = (int) $book['quantity'] - (int) $book['available_quantity'];
        if ($quantity < $issuedCount) {
            redirect_with_message('books.php', 'Quantity cannot be less than currently issued copies.', 'error');
        }

        $availableQuantity = $quantity - $issuedCount;

        $stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, category = ?, isbn = ?, quantity = ?, available_quantity = ? WHERE id = ?");
        $stmt->bind_param('ssssiii', $title, $author, $category, $isbn, $quantity, $availableQuantity, $id);
        $stmt->execute();
        $stmt->close();

        redirect_with_message('books.php', 'Book updated successfully.');
    }
}

if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];

    $checkStmt = $conn->prepare("SELECT COUNT(*) AS total FROM issued_books WHERE book_id = ? AND return_date IS NULL");
    $checkStmt->bind_param('i', $id);
    $checkStmt->execute();
    $active = (int) $checkStmt->get_result()->fetch_assoc()['total'];
    $checkStmt->close();

    if ($active > 0) {
        redirect_with_message('books.php', 'Cannot delete a book with active issue records.', 'error');
    }

    $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();

    redirect_with_message('books.php', 'Book deleted successfully.');
}

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];
    $stmt = $conn->prepare("SELECT * FROM books WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editBook = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

$books = $conn->query("SELECT * FROM books ORDER BY id DESC");

require_once 'includes/header.php';
?>

<section class="content-grid">
    <article class="panel form-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Book Form</p>
                <h3><?= $editBook ? 'Update book' : 'Add a new book' ?></h3>
            </div>
        </div>

        <form method="POST" class="form-grid">
            <input type="hidden" name="action" value="<?= $editBook ? 'update' : 'add' ?>">
            <?php if ($editBook): ?>
                <input type="hidden" name="id" value="<?= (int) $editBook['id'] ?>">
            <?php endif; ?>

            <label>
                <span>Title</span>
                <input type="text" name="title" required value="<?= $editBook ? sanitize($editBook['title']) : '' ?>">
            </label>
            <label>
                <span>Author</span>
                <input type="text" name="author" required value="<?= $editBook ? sanitize($editBook['author']) : '' ?>">
            </label>
            <label>
                <span>Category</span>
                <input type="text" name="category" value="<?= $editBook ? sanitize($editBook['category']) : '' ?>">
            </label>
            <label>
                <span>ISBN</span>
                <input type="text" name="isbn" value="<?= $editBook ? sanitize($editBook['isbn']) : '' ?>">
            </label>
            <label>
                <span>Quantity</span>
                <input type="number" min="1" name="quantity" required value="<?= $editBook ? (int) $editBook['quantity'] : 1 ?>">
            </label>

            <div class="form-actions">
                <button type="submit" class="button primary"><?= $editBook ? 'Update Book' : 'Save Book' ?></button>
                <?php if ($editBook): ?>
                    <a href="books.php" class="button secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </article>

    <article class="panel table-panel">
        <div class="section-heading">
            <div>
                <p class="eyebrow">Inventory</p>
                <h3>Books list</h3>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Title</th>
                        <th>Author</th>
                        <th>Category</th>
                        <th>Total</th>
                        <th>Available</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($books && $books->num_rows > 0): ?>
                        <?php while ($row = $books->fetch_assoc()): ?>
                            <tr>
                                <td><?= sanitize($row['title']) ?></td>
                                <td><?= sanitize($row['author']) ?></td>
                                <td><?= sanitize($row['category']) ?></td>
                                <td><?= (int) $row['quantity'] ?></td>
                                <td><?= (int) $row['available_quantity'] ?></td>
                                <td class="actions">
                                    <a href="books.php?edit=<?= (int) $row['id'] ?>" class="text-link">Edit</a>
                                    <a href="books.php?delete=<?= (int) $row['id'] ?>" class="text-link danger" data-confirm="Delete this book?">Delete</a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">No books added yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </article>
</section>

<?php require_once 'includes/footer.php'; ?>
