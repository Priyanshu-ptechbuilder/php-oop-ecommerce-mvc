<?php
session_start();

/* =========================
   DATABASE CLASS
=========================*/
class Database {

    private $host = "localhost";
    private $user = "root";
    private $pass = "MagentoA@999";
    private $dbname = "oop_ecommerce";
    public $conn;

    public function __construct() {
        $this->conn = new mysqli(
            $this->host,
            $this->user,
            $this->pass,
            $this->dbname
        );

        if ($this->conn->connect_error) {
            die("DB Connection Failed");
        }
    }

    public function getConnection() {
        return $this->conn;
    }
}


/* =========================
   ADMIN CLASS
=========================*/
class Admin {

    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Fetch all admins
    public function getAdmins() {
        $query = "
        SELECT user_id,name,email,phone,created_at 
        FROM users 
        WHERE role='admin'
        ORDER BY user_id DESC
        ";
        return $this->conn->query($query);
    }

    // Delete admin by ID
    public function deleteAdmin($id) {
        $stmt = $this->conn->prepare("DELETE FROM users WHERE user_id=? AND role='admin'");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
}


/* =========================
   OBJECT CREATION
=========================*/
$database = new Database();
$conn = $database->getConnection();

$adminObj = new Admin($conn);


/* =========================
   DELETE ADMIN
=========================*/
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $adminObj->deleteAdmin($id);
    header("Location: admin.php");
    exit;
}


/* =========================
   FETCH ADMINS
=========================*/
$admins = $adminObj->getAdmins();

?>

<!DOCTYPE html>
<html>

<head>
    <title>Admin Management</title>
    <link rel="stylesheet" href="css2/admins.css">
</head>

<body>

<div class="layout">
<div class="main-area">

<?php include 'includes/header.php'; ?>
<?php include 'includes/cat-header.php'; ?>

<div class="container">

<h2>Admin Management</h2>

<br>

<table border="1" cellpadding="10">
<tr>
<th>ID</th>
<th>Name</th>
<th>Email</th>
<th>Phone</th>
<th>Created At</th>
<th>Action</th>
</tr>

<?php while ($row = $admins->fetch_assoc()) { ?>
<tr>
<td><?php echo $row['user_id']; ?></td>
<td><?php echo $row['name']; ?></td>
<td><?php echo $row['email']; ?></td>
<td><?php echo $row['phone']; ?></td>
<td><?php echo $row['created_at']; ?></td>
<td>
<a href="?delete=<?php echo $row['user_id']; ?>">Delete</a>
</td>
</tr>
<?php } ?>

</table>

</div>
</div>
</div>

</body>
</html>