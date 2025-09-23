<?php
header("Content-Type: application/json");
$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? ''; // e.g. ?resource=students

$conn = new mysqli("localhost", "root", "", "sms_db");
if ($conn->connect_error) {
    die(json_encode(["error" => "DB Connection Failed"]));
}

function handleCRUD($conn, $table, $idField, $fields, $uniqueField = null) {
    global $method;

    switch ($method) {
        case "GET":
            if (isset($_GET['id'])) {
                $id = intval($_GET['id']);
                $result = $conn->query("SELECT * FROM $table WHERE $idField=$id");
                echo json_encode($result->fetch_assoc());
            } else {
                $result = $conn->query("SELECT * FROM $table");
                $rows = [];
                while ($row = $result->fetch_assoc()) $rows[] = $row;
                echo json_encode($rows);
            }
            break;

        case "POST":
            $data = json_decode(file_get_contents("php://input"), true);

            // 🔹 Check for duplicates if unique field is provided
            if ($uniqueField && isset($data[$uniqueField])) {
                $val = $conn->real_escape_string($data[$uniqueField]);
                $check = $conn->query("SELECT * FROM $table WHERE $uniqueField='$val'");
                if ($check && $check->num_rows > 0) {
                    echo json_encode(["error" => ucfirst($uniqueField) . " already exists."]);
                    return;
                }
            }

            $cols = implode(",", array_keys($fields));
            $vals = [];
            foreach ($fields as $f => $type) {
                $val = $type == "int" ? intval($data[$f]) : "'" . $conn->real_escape_string($data[$f]) . "'";
                $vals[] = $val;
            }
            $sql = "INSERT INTO $table ($cols) VALUES (" . implode(",", $vals) . ")";
            if ($conn->query($sql)) echo json_encode(["message" => "$table record added"]);
            else echo json_encode(["error" => $conn->error]);
            break;

        case "PUT":
            $input = file_get_contents("php://input");
            $data = json_decode($input, true); // try JSON first
            if (!$data) parse_str($input, $data); // fallback to form data

            if (!isset($data[$idField])) {
                echo json_encode(["error" => "Missing 'id' for update"]);
                return;
            }

            $id = intval($data[$idField]);
            $updates = [];
            foreach ($fields as $f => $type) {
                if (!isset($data[$f])) continue;
                $val = $type == "int" ? intval($data[$f]) : "'" . $conn->real_escape_string($data[$f]) . "'";
                $updates[] = "$f=$val";
            }

            if (!empty($updates)) {
                $sql = "UPDATE $table SET " . implode(",", $updates) . " WHERE $idField=$id";
                if ($conn->query($sql)) echo json_encode(["message" => "$table record updated"]);
                else echo json_encode(["error" => $conn->error]);
            } else {
                echo json_encode(["error" => "No fields to update"]);
            }
            break;

        case "DELETE":
            $input = file_get_contents("php://input");
            $data = json_decode($input, true); // try JSON first
            if (!$data) parse_str($input, $data); // fallback to form data

            if (!isset($data[$idField])) {
                echo json_encode(["error" => "Missing 'id' for delete"]);
                return;
            }

            $id = intval($data[$idField]);
            $sql = "DELETE FROM $table WHERE $idField=$id";
            if ($conn->query($sql)) echo json_encode(["message" => "$table record deleted"]);
            else echo json_encode(["error" => $conn->error]);
            break;

        default:
            echo json_encode(["error" => "Invalid request"]);
    }
}

// 🔹 Switch resources
switch ($resource) {
    case "students":
        handleCRUD($conn, "students", "student_id", [
            "name" => "string",
            "age" => "int",
            "class_id" => "int"
        ]);
        break;

    case "classes":
        handleCRUD($conn, "classes", "class_id", [
            "class_name" => "string"
        ], "class_name");
        break;

    case "users":
        handleCRUD($conn, "users", "user_id", [
            "username" => "string",
            "password" => "string"
        ], "username"); // ensures unique usernames
        break;

    default:
        echo json_encode(["error" => "Unknown resource. Use ?resource=students|classes|users"]);
}

$conn->close();
?>
