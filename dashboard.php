<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "sms_db");

// Handle add student
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_student'])) {
    $name = $conn->real_escape_string($_POST['name']);
    $age = intval($_POST['age']);
    $class_id = intval($_POST['class_id']);
    $conn->query("INSERT INTO students (name, age, class_id) VALUES ('$name', $age, $class_id)");
}

// Handle delete student
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM students WHERE student_id=$id");
    header("Location: dashboard.php");
    exit();
}

// Handle update student
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_student'])) {
    $id = intval($_POST['student_id']);
    $name = $conn->real_escape_string($_POST['name']);
    $age = intval($_POST['age']);
    $class_id = intval($_POST['class_id']);
    $conn->query("UPDATE students SET name='$name', age=$age, class_id=$class_id WHERE student_id=$id");
    header("Location: dashboard.php");
    exit();
}

// Fetch students & stats
$students = $conn->query("SELECT s.student_id, s.name, s.age, c.class_name, s.class_id 
                          FROM students s LEFT JOIN classes c ON s.class_id = c.class_id");

$total_students = $conn->query("SELECT COUNT(*) AS count FROM students")->fetch_assoc()['count'];
$total_classes = $conn->query("SELECT COUNT(*) AS count FROM classes")->fetch_assoc()['count'];

// If editing a student
$edit_student = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    $result = $conn->query("SELECT * FROM students WHERE student_id=$id");
    $edit_student = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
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
        <h2>Welcome, <?php echo $_SESSION['user']; ?>!</h2>
    </div>

    <div class="cards">
        <div class="card">
            <h3>Total Students</h3>
            <p><?php echo $total_students; ?></p>
        </div>
        <div class="card">
            <h3>Total Classes</h3>
            <p><?php echo $total_classes; ?></p>
        </div>
    </div>

    <h3><?php echo $edit_student ? "Edit Student" : "Add Student"; ?></h3>
    <form method="POST">
        <input type="hidden" name="student_id" value="<?php echo $edit_student['student_id'] ?? ''; ?>">
        Name: <input type="text" name="name" value="<?php echo $edit_student['name'] ?? ''; ?>" required>
        Age: <input type="number" name="age" value="<?php echo $edit_student['age'] ?? ''; ?>" required>
        Class:
        <select name="class_id">
            <?php
            $result = $conn->query("SELECT * FROM classes");
            while ($row = $result->fetch_assoc()) {
                $selected = ($edit_student && $row['class_id'] == $edit_student['class_id']) ? "selected" : "";
                echo "<option value='{$row['class_id']}' $selected>{$row['class_name']}</option>";
            }
            ?>
        </select>
        <button type="submit" name="<?php echo $edit_student ? 'update_student' : 'add_student'; ?>">
            <?php echo $edit_student ? 'Update Student' : 'Add Student'; ?>
        </button>
        <?php if ($edit_student) { ?>
            <a href="dashboard.php" style="margin-left:10px;">Cancel</a>
        <?php } ?>
    </form>

    <h3>Students List</h3>
    <table>
        <tr><th>ID</th><th>Name</th><th>Age</th><th>Class</th><th>Actions</th></tr>
        <?php while ($row = $students->fetch_assoc()) { ?>
        <tr>
            <td><?php echo $row['student_id']; ?></td>
            <td><?php echo $row['name']; ?></td>
            <td><?php echo $row['age']; ?></td>
            <td><?php echo $row['class_name']; ?></td>
            <td>
                <a class="action-btn edit-btn" href="dashboard.php?edit=<?php echo $row['student_id']; ?>">Edit</a>
                <a class="action-btn delete-btn" href="dashboard.php?delete=<?php echo $row['student_id']; ?>" onclick="return confirm('Are you sure?')">Delete</a>
            </td>
        </tr>
        <?php } ?>
    </table>
</div>
</body>
</html>