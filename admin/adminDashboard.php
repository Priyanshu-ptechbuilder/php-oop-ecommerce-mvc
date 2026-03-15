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
            die("Db connection failed");
        }
    }

    public function getConnection() {
        return $this->conn;
    }
}


/* =========================
   ADMIN DASHBOARD CLASS
=========================*/
class AdminDashboard {

    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Get logged-in admin user
    public function getAdminUser($id) {
        $stmt = $this->conn->prepare("SELECT * FROM users WHERE user_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows === 1) {
            return $result->fetch_assoc();
        }
        return null;
    }

    // Get total parent categories
    public function getParentCategoryCount() {
        $res = $this->conn->query("SELECT COUNT(*) AS total FROM categories WHERE parent_id IS NULL");
        return $res->fetch_assoc();
    }

    // Get total subcategories
    public function getSubCategoryCount() {
        $res = $this->conn->query("
            SELECT COUNT(*) AS subcategories 
            FROM categories 
            WHERE parent_id IN (SELECT category_id FROM categories WHERE parent_id IS NULL)
        ");
        return $res->fetch_assoc();
    }

    // Get total child categories
    public function getChildCategoryCount() {
        $res = $this->conn->query("
            SELECT COUNT(*) AS child_categories
            FROM categories
            WHERE parent_id IN (
                SELECT category_id
                FROM categories
                WHERE parent_id IN (
                    SELECT category_id FROM categories WHERE parent_id IS NULL
                )
            )
        ");
        return $res->fetch_assoc();
    }

    // Get total users
    public function getUserCount() {
        $res = $this->conn->query("SELECT COUNT(*) AS total_users FROM users WHERE role='user'");
        return $res->fetch_assoc();
    }
}


/* =========================
   SESSION CHECK
=========================*/
$database = new Database();
$conn = $database->getConnection();

if (!isset($_SESSION['user_admin']) && !isset($_COOKIE['user_admin'])) {
    header("Location: adminLogin.php");
    exit;
}

$id = $_SESSION['user_admin'] ?? $_COOKIE['user_admin'];
$dashboard = new AdminDashboard($conn);

$user = $dashboard->getAdminUser($id);
$par_cat_count = $dashboard->getParentCategoryCount();
$sub_cat_count = $dashboard->getSubCategoryCount();
$chi_cat_count = $dashboard->getChildCategoryCount();
$user_count = $dashboard->getUserCount();

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin-dashboard</title>
<link rel="stylesheet" href="css2/adminDashboard.css">
</head>

<body>

<div class="layout">

<div class="main-area">

<?php include 'includes/header.php'; ?>
<?php include 'includes/cat-header.php'; ?>

<div class="content">

<div class="card">
<h2>Welcome, <?php echo $user['name'] ?> 👋</h2>
<p>Admin dashboard.</p>
</div>

<div class="card">
<h3>Total Parent Categories: <?php echo $par_cat_count['total']; ?></h3>
</div>

<div class="card">
<h3>Total Subcategories: <?php echo $sub_cat_count['subcategories']; ?></h3>
</div>

<div class="card">
<h3>Total Child Categories: <?php echo $chi_cat_count['child_categories']; ?></h3>
</div>

<div class="card">
<h3>Total Users: <?php echo $user_count['total_users']; ?></h3>
</div>

</div>

</div>
</div>

</body>
</html>