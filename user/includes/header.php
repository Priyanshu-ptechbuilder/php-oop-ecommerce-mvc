<?php
if(session_status() == PHP_SESSION_NONE) {
    session_start();
}


class Header {

    private $conn;
    public $cart_count = 0;
    public $user = null;
    public $username = "Guest";

    public function __construct() {

        $this->conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

        $this->processUser();
    }

    private function processUser() {

        if (isset($_SESSION['user']) || isset($_COOKIE['user'])) {

            $user_id = $_SESSION['user'] ?? $_COOKIE['user'];

            $stmt = $this->conn->prepare("SELECT name FROM users WHERE user_id=?");
            $stmt->bind_param("i", $user_id);
            $stmt->execute();
            $this->user = $stmt->get_result()->fetch_assoc();

            $cart_stmt = $this->conn->prepare("SELECT SUM(quantity) as total FROM cart WHERE user_id=?");
            $cart_stmt->bind_param("i", $user_id);
            $cart_stmt->execute();

            $cart_result = $cart_stmt->get_result()->fetch_assoc();

            if ($cart_result['total']) {
                $this->cart_count = $cart_result['total'];
            }

        } else {

            $consent = $_COOKIE['cookie_consent'] ?? $_SESSION['cookie_consent'] ?? 'rejected';

            if ($consent == "accepted" && isset($_COOKIE['guest_cart'])) {

                $guest_cart = json_decode($_COOKIE['guest_cart'], true);

            } else {

                $guest_cart = $_SESSION['guest_cart'] ?? [];
            }

            if (!empty($guest_cart)) {

                foreach ($guest_cart as $qty) {
                    $this->cart_count += $qty;
                }
            }
        }

        $this->username = $this->user ? ucwords($this->user['name']) : "Guest";
    }

    public function closeConnection() {
        $this->conn->close();
    }
}

$headerObj = new Header();

$user = $headerObj->user;
$cart_count = $headerObj->cart_count;
$username = $headerObj->username;

?>
<link rel="stylesheet" href="css/header.css">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<div class="header">

<!-- left header -->
<div class="header-left">

<a href="dashboard.php" class="href">
<h3 class="logo">E-maRt.in</h3>
</a>

<div class="location-mg">
<i class="fa-solid fa-location-dot"></i>

<div>
<h5>Deliver to</h5>
<h4><?php echo $username; ?></h4>
</div>
</div>

</div>

<div class="header-right">

<?php if ($user): ?>

<div class="account-box">

<div class="account-text">
<span>Hello,<?php echo $username; ?></span>
<strong>Account</strong>
</div>

<div class="account-dropdown">
<a href="profile.php" class="href">Profile</a>
<a href="settings.php">Settings</a>

<form action="logout.php" method="post">
<button class="logout-btn">Logout</button>
</form>
</div>

</div>

<?php else: ?>
<a href="login.php">Login/Signup</a>
<?php endif; ?>

<div class="orders-box">
<a href="orders.php" class="orders-text">
<div class="orders-text">
<span>Returns</span>
<strong>& Orders</strong>
</div>
</a>
</div>

<div class="cart-box">
<a href="cart.php">
<i style="color:black" class="fa-solid fa-cart-shopping"></i>
<span class="cart-count"><?php echo $cart_count; ?></span>
</a>
</div>

</div>
</div>

<?php $headerObj->closeConnection(); ?>
