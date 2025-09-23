<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "sms_db");

// Handle add class
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_class'])) {
    $class_name = $conn->real_escape_string($_POST['class_name']);
    $conn->query("INSERT INTO classes (class_name) VALUES ('$class_name')");
    header("Location: classes.php");
    exit();
}

// Handle delete class
if (isset($_GET['delete_class'])) {
    $id = intval($_GET['delete_class']);
    $conn->query("DELETE FROM classes WHERE class_id=$id");
    header("Location: classes.php");
    exit();
}

// Handle update class
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_class'])) {
    $id = intval($_POST['class_id']);
    $class_name = $conn->real_escape_string($_POST['class_name']);
    $conn->query("UPDATE classes SET class_name='$class_name' WHERE class_id=$id");
    header("Location: classes.php");
    exit();
}

// Fetch classes
$classes = $conn->query("SELECT * FROM classes");

// If editing a class
$edit_class = null;
if (isset($_GET['edit_class'])) {
    $id = intval($_GET['edit_class']);
    $result = $conn->query("SELECT * FROM classes WHERE class_id=$id");
    $edit_class = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Classes Management</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="sidebar">
    <a href="dashboard.php">Dashboard</a>
    <a href="classes.php">Classes</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main">
    <div class="header">
        <h2>Classes Management</h2>
    </div>

    <h3><?php echo $edit_class ? "Edit Class" : "Add Class"; ?></h3>
    <form method="POST">
        <input type="hidden" name="class_id" value="<?php echo $edit_class['class_id'] ?? ''; ?>">
        Class Name: <input type="text" name="class_name" value="<?php echo $edit_class['class_name'] ?? ''; ?>" required>
        <button type="submit" name="<?php echo $edit_class ? 'update_class' : 'add_class'; ?>">
            <?php echo $edit_class ? 'Update Class' : 'Add Class'; ?>
        </button>
        <?php if ($edit_class) { ?>
            <a href="classes.php" style="margin-left:10px;">Cancel</a>
        <?php } ?>
    </form>

    <h3>Classes List</h3>
    <table>
        <tr><th>ID</th><th>Class Name</th><th>Actions</th></tr>
        <?php while ($row = $classes->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $row['class_id']; ?></td>
            <td><?php echo $row['class_name']; ?></td>
            <td>
                <a class="action-btn edit-btn" href="classes.php?edit_class=<?php echo $row['class_id']; ?>">Edit</a>
                <a class="action-btn delete-btn" href="classes.php?delete_class=<?php echo $row['class_id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>
