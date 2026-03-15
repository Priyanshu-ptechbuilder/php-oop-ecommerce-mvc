<?php
session_start();

class Orders {

    private $conn;
    private $user_id;
    public $result;

    public function __construct() {

        if (!isset($_SESSION['user']) && !isset($_COOKIE['user'])) {
            header("Location: login.php");
            exit;
        }

        $this->user_id = $_SESSION['user'] ?? $_COOKIE['user'];

        $this->conn = new mysqli("localhost","root","MagentoA@999","oop_ecommerce");

        $this->fetchOrders();
    }

    private function fetchOrders() {

        $query = "
        select 
        o.order_id,
        o.created_at,
        oi.product_name,
        oi.price,
        oi.quantity,
        oi.product_image,
        o.payment_method,
        o.order_status
        from orders o
        join order_items oi 
        on o.order_id = oi.order_id
        where o.user_id = $this->user_id
        order by o.order_id desc
        ";

        $this->result = $this->conn->query($query);
    }
}

$orderObj = new Orders();
$result = $orderObj->result;
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="css/cart.css">

</head>

<body>


    <div class="layout">

        <div class="main-area">


            <?php include "includes/header.php"; ?>
            <?php include "includes/cat-header.php"; ?>

            <h2>Your Orders</h2>

            <table border="1" cellpadding="10">

                <tr>
                    <th>Order ID</th>
                    <th>Date & Time</th>
                    <th>Status</th>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Mode</th>
                </tr>

                <?php
                $grand_total = 0;

                if ($result->num_rows > 0) {

                    while ($row = $result->fetch_assoc()) {
                        // echo "<pre>";
                        // print_r($row);
                        // echo "</pre>";

                        $subtotal = $row['price'] * $row['quantity'];
                        $grand_total += $subtotal;

                ?>

                        <tr>
                            <td><?php echo $row['order_id']; ?></td>
                            <td><?php echo date('d M Y h:i A', strtotime($row['created_at'])); ?></td>
                            <td><?php echo $row['order_status']; ?></td>
                            <td><img title="image" alt="image" src="images/<?php echo $row['product_image']; ?>" width="80"></td>
                            <td><?php echo $row['product_name']; ?></td>
                            <td>₹ <?php echo $row['price']; ?></td>
                            <td><?php echo $row['quantity']; ?></td>
                            <td>₹ <?php echo $subtotal; ?></td>
                            <td><?php echo $row['payment_method']; ?></td>
                        </tr>

                <?php }
                } ?>

                <tr>
                    <td colspan='8' align="center"><strong>Grand Total</strong></td>
                    <td><strong>₹ <?php echo $grand_total ?></td>

                </tr>




            </table>





        </div>
    </div>




</body>

</html>