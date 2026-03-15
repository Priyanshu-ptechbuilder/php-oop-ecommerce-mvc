<?php
session_start();

class Login
{

    private $conn;
    public $password = "";
    public $email = "";
    public $passwordErr = "";
    public $emailErr = "";

    public function __construct()
    {

        if ($_SERVER["REQUEST_METHOD"] === "POST") {

            $this->validate();
        }
    }

    private function test_input($data)
    {

        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data);
        return $data;
    }

    private function validate()
    {

        if (empty($_POST["password"])) {
            $this->passwordErr = "password is required";
        } else {
            $this->password = $this->test_input($_POST["password"]);

            if (!preg_match("/(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}/", $this->password)) {
                $this->passwordErr = "password is wrong";
            }
        }

        if (empty($_POST["email"])) {
            $this->emailErr = "Eamil is required";
        } else {
            $this->email = $this->test_input($_POST["email"]);

            if (
                !filter_var($this->email, FILTER_VALIDATE_EMAIL)
                || !preg_match('/@(gmail\.com|googlemail\.com)$/', $this->email)
            ) {

                $this->emailErr = "Invalid Gmail email format";
            }
        }
    }

    public function loginUser()
    {

        if (isset($_POST["login"]) && empty($this->passwordErr) && empty($this->emailErr)) {

            $this->conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

            if ($this->conn->connect_error) {
                die("Connection failed:" . $this->conn->connect_error);
            }

            $stmt = $this->conn->prepare("SELECT user_id,password FROM users WHERE email=?");
            $stmt->bind_param("s", $this->email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {

                $user = $result->fetch_assoc();

                if (password_verify($this->password, $user['password'])) {

                    $_SESSION["user"] = $user["user_id"];


                    setcookie("user", $user["user_id"], time() + 3600, "/");


                    $this->mergeGuestCart($_SESSION["user"]);

                    header("Location: dashboard.php");
                    exit;
                } else {
                    echo "Invalid Login credentials";
                }
            } else {
                echo "Invalid Login credentials";
            }

            $this->conn->close();
        }
    }

    private function mergeGuestCart($user_id)
    {

        $guest_cart = [];

        if (isset($_COOKIE['guest_cart'])) {

            $cookieCart = json_decode($_COOKIE['guest_cart'], true);

            if (is_array($cookieCart)) {

                foreach ($cookieCart as $pid => $qty) {

                    if (isset($guest_cart[$pid])) {
                        $guest_cart[$pid] += $qty;
                    } else {
                        $guest_cart[$pid] = $qty;
                    }
                }
            }
        }

        if (isset($_SESSION['guest_cart'])) {

            foreach ($_SESSION['guest_cart'] as $pid => $qty) {

                if (isset($guest_cart[$pid])) {
                    $guest_cart[$pid] += $qty;
                } else {
                    $guest_cart[$pid] = $qty;
                }
            }
        }

        if (!empty($guest_cart)) {

            foreach ($guest_cart as $product_id => $qty) {

                $product_id = (int)$product_id;

                $checkProduct = $this->conn->prepare("SELECT product_id FROM products WHERE product_id=?");
                $checkProduct->bind_param("i", $product_id);
                $checkProduct->execute();

                if ($checkProduct->get_result()->num_rows == 0) continue;

                $check = $this->conn->prepare("SELECT cart_id,quantity FROM cart WHERE user_id=? AND product_id=?");
                $check->bind_param("ii", $user_id, $product_id);
                $check->execute();

                $res = $check->get_result();

                if ($res->num_rows > 0) {

                    $row = $res->fetch_assoc();
                    $new_qty = $row['quantity'] + $qty;

                    $update = $this->conn->prepare("UPDATE cart SET quantity=? WHERE cart_id=?");
                    $update->bind_param("ii", $new_qty, $row['cart_id']);
                    $update->execute();
                } else {

                    $insert = $this->conn->prepare("INSERT INTO cart(user_id,product_id,quantity) VALUES(?,?,?)");
                    $insert->bind_param("iii", $user_id, $product_id, $qty);
                    $insert->execute();
                }
            }

            unset($_SESSION['guest_cart']);
            setcookie("guest_cart", "", time() - 3600, "/");
        }
    }
}

$login = new Login();
$login->loginUser();

$password = $login->password;
$email = $login->email;
$passwordErr = $login->passwordErr;
$emailErr = $login->emailErr;
?>




<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/login.css">
    <title>Login</title>
</head>

<body>

    <form method="post">
        <h4 style="text-align:center">E-commerce-Oops</h4>

        <label>
            Email:<span style="color:red">*<?php echo $emailErr ?></span>
            <input
                type="text"
                name="email"
                value="<?php echo $email ?>">
        </label>

        <br><br>
        <label>
            Password:<span style="color:red">*<?php echo $passwordErr ?></span>
            <input
                type="text"
                name="password"
                value="<?php echo $password ?>">
        </label>


        <br><br>
        <button type="submit" name="login">Login</button>


        <a href="register.php" class="button-link">Register</a>
    </form>

</body>

</html>