<?php
session_start();

/* =========================
   DATABASE CLASS
=========================*/
class Database
{

    private $host = "localhost";
    private $user = "root";
    private $pass = "MagentoA@999";
    private $dbname = "oop_ecommerce";
    public $conn;

    public function __construct()
    {
        $this->conn = new mysqli(
            $this->host,
            $this->user,
            $this->pass,
            $this->dbname
        );

        if ($this->conn->connect_error) {
            die("Connection failed:" . $this->conn->connect_error);
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}


/* =========================
   ADMIN AUTH CLASS
=========================*/
class AdminAuth
{

    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Validate email
    public function validateEmail($email)
    {
        if (empty($email)) {
            return "Email is required";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@(gmail\.com|googlemail\.com)$/', $email)) {
            return "Invalid Gmail email format";
        }
        return "";
    }

    // Validate password
    public function validatePassword($password)
    {
        if (empty($password)) {
            return "Password is required";
        } elseif (!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}/", $password)) {
            return "Password is wrong";
        }
        return "";
    }

    // Sanitize input
    public function testInput($data)
    {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    // Attempt login
    public function login($email, $password)
    {
        $stmt = $this->conn->prepare("SELECT user_id,password,role FROM users WHERE email=? AND role='admin'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION["user_admin"] = $user["user_id"];
                $_SESSION['role'] = "admin";
                setcookie("user_admin", $user["user_id"], time() + 3600, "/");
                header("Location: adminDashboard.php");
                exit;
            } else {
                return "Invalid Login credentials";
            }
        } else {
            return "Invalid Login credentials";
        }
    }
}


/* =========================
   MAIN LOGIN LOGIC
=========================*/
$email = $password = "";
$emailErr = $passwordErr = "";
$loginError = "";

$database = new Database();
$conn = $database->getConnection();
$auth = new AdminAuth($conn);

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['login'])) {

    $email = $auth->testInput($_POST['email']);
    $password = $auth->testInput($_POST['password']);

    $emailErr = $auth->validateEmail($email);
    $passwordErr = $auth->validatePassword($password);

    if (empty($emailErr) && empty($passwordErr)) {
        $loginError = $auth->login($email, $password); // either redirects or returns error
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css2/adminLogin.css">
    <title>Login</title>
</head>

<body>

    <form method="post">
        <h4 style="text-align:center">Admin-Panel</h4>

        <label>
            Email: <span style="color:red">*<?php echo $emailErr ?></span>
            <input type="text" name="email" value="<?php echo $email ?>">
        </label>

        <br><br>
        <label>
            Password: <span style="color:red">*<?php echo $passwordErr ?></span>
            <input type="text" name="password" value="<?php echo $password ?>">
        </label>

        <br><br>
        <button type="submit" name="login">Login</button>

        <?php if (!empty($loginError)) echo "<p style='color:red;'>$loginError</p>"; ?>
    </form>

</body>

</html>