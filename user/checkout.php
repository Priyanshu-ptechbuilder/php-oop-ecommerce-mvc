<?php
session_start();

class Checkout {

    private $conn;
    public $user;
    public $orders;
    public $c_user;
    public $address = "";
    public $addressErr = "";

    public function __construct() {

        if (!isset($_SESSION['user'])) {
            header("Location:login.php");
            exit;
        }

        if (!isset($_SESSION['orders']) || empty($_SESSION['orders'])) {
            header("Location:cart.php");
            exit;
        }

        $this->user = $_SESSION['user'];
        $this->orders = $_SESSION['orders'];

        $this->conn = new mysqli("localhost","root","MagentoA@999","oop_ecommerce");

        if ($this->conn->connect_error) {
            header("Location: dashboard.php");
            exit;
        }

        $this->getUserData();
    }

    private function getUserData() {

        $result = $this->conn->query("select * from users where user_id ='$this->user'");

        if ($result->num_rows === 1) {
            $this->c_user = $result->fetch_assoc();
        }
    }

    public function placeOrder() {

        if ($_SERVER['REQUEST_METHOD'] === "POST" && isset($_POST['place-order'])) {

            $this->address = $_POST['address'];
            $payment_method = $_POST['payment_methods'];
            $phone = $_POST['phone'];

            if (empty($this->address)) {

                $this->addressErr = "Address is required";

            } else {

                $status = "paid";

                $stmt = $this->conn->prepare(
                    'insert into orders (user_id,delivery_address,order_status,payment_method) values(?,?,?,?)'
                );

                $stmt->bind_param("isss",$this->user,$this->address,$status,$payment_method);

                if ($stmt->execute()) {

                    $order_id = $this->conn->insert_id;

                    $itemStmt = $this->conn->prepare(
                        "insert into order_items (order_id,product_id,product_name,product_image,price,quantity)
                         values (?,?,?,?,?,?)"
                    );

                    foreach ($this->orders as $order) {

                        $itemStmt->bind_param(
                            "iissdi",
                            $order_id,
                            $order['product_id'],
                            $order['product_name'],
                            $order['product_image'],
                            $order['price'],
                            $order['quantity']
                        );

                        $itemStmt->execute();
                    }

                    $deleteCart = $this->conn->prepare("delete from cart where user_id = ?");
                    $deleteCart->bind_param("i",$this->user);
                    $deleteCart->execute();

                    unset($_SESSION['orders']);

                    header("Location: orders.php");
                    exit;
                } else {
                    echo "order Failed!";
                }
            }
        }
    }
}

$checkout = new Checkout();
$checkout->placeOrder();

$total = 0;
$orders = $checkout->orders;
$c_user = $checkout->c_user;
$address = $checkout->address;
$addressErr = $checkout->addressErr;
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="css/cart.css">
    <style>
        .order-wrapper {
            display: flex;
            justify-content: space-between;
            /* margin-top: 20px; */
        }


        .order-btn {
            background-color: #ffffff;
            color: black;
            border: 1px solid #ccc;
            padding: 5px 18px;
            font-size: 16px;
            font-weight: bold;
            border-radius: 6px;
            cursor: pointer;
        }

        .order-btn:hover {
            background-color: cornflowerblue;
        }



        form {
            background: white;
            padding: 20px;
            max-width: 400px;
            border: 1px solid #ddd;
            border-radius: 6px;
            margin: 20px 10px;

        }

        /* labels */

        form label {
            display: block;
            margin-bottom: 12px;
            font-weight: 500;
        }

        /* inputs */

        form input,
        form select {
            width: 100%;
            padding: 8px;
            margin-top: 4px;
            border: 1px solid #ccc;
            border-radius: 4px;
        }
    </style>


</head>



<body>

    <div class="layout">
        <div class="main-area">
            <?php include "includes/header.php"; ?>
            <?php include "includes/cat-header.php"; ?>


            <table border='1' cellpadding='10'>
                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Quantity</th>
                    <th>Price</th>
                </tr>

                <?php foreach ($orders as $order) {
                    $subtotal = $order['price'] * $order['quantity'];
                    $total += $subtotal;
                ?>

                    <tr>
                        <td><img src="images/<?php echo $order['product_image']; ?>" width='50'>
                        <td><?php echo $order['product_name']; ?></td>
                        <td><?php echo $order['quantity']; ?></td>
                        <td><?php echo $subtotal; ?></td>
                    </tr>



                <?php } ?>

                <tr>
                    <td colspan="3" style="text-align:center"><strong>Total Price ₹</strong></td>
                    <td><strong><?php echo $total; ?></strong></td>
                </tr>
            </table>

            <form method="POST">
                <label>Name<input type="text" name="name" value="<?php echo $c_user['name']; ?>" readonly></label><br>
                <label>Phone<input type="text" name="phone" value="<?php echo $c_user['phone']; ?>"></label><br>
                <label>Address<span style="color:red">*<?php echo $addressErr; ?></span><input type="text" name="address" value="<?php echo $address ?>"></label><br>
                <label>Payment-Methods
                    <select name="payment_methods">
                        <option value="upi">UPI</option>
                        <option value="card">CARD</option>
                    </select>
                </label>

                <button type="submit" name="place-order" class="order-btn">Place Order</button>

            </form>


            <a href="cart.php">Cart Page</a>



        </div>
    </div>



</body>

</html>