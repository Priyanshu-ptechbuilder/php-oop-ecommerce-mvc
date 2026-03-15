<?php
session_start();

class Dashboard
{

    private $conn;
    public $user = null;

    public function __construct()
    {

        $this->conn = new mysqli('localhost', "root", "MagentoA@999", "oop_ecommerce");

        if ($this->conn->connect_error) {
            die("Db connection failed");
        }

        $this->checkLogin();
    }

    private function checkLogin()
    {

        if (isset($_SESSION['user']) || isset($_COOKIE['user'])) {

            $id = (int)($_SESSION['user'] ?? $_COOKIE['user']);

            $stmt = $this->conn->prepare("SELECT * FROM users WHERE user_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $this->user = $result->fetch_assoc();
            }
        }
    }

    public function getUser()
    {
        return $this->user;
    }
}

$dashboard = new Dashboard();
$user = $dashboard->getUser();

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>dashboard</title>
    <link rel="stylesheet" href="css/dashboard.css">
</head>

<body>

    <div class="layout">

        <div class="main-area">

            <?php include 'includes/cookie.php'; ?>
            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <div class="content">
                <div class="card">
                    <h2>Welcome, <?php echo $user ? $user['name'] : 'Guest User'; ?> 👋</h2>
                    <p>User dashboard.</p>
                </div>
            </div>

        </div>
    </div>

</body>

</html>