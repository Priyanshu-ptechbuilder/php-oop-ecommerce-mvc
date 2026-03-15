<?php
// error_reporting(E_ALL);
// ini_set('display_errors', 1);

session_start();

class CartPage {

    public $conn;
    public $consent;
    public $isLoggedIn;
    public $user_id;
    public $guest_cart = [];
    public $result;
    public $orders = [];
    public $total = 0;

    public function __construct() {

        $this->consent = $_COOKIE['cookie_consent']
            ?? $_SESSION['cookie_consent']
            ?? 'rejected';

        $this->handleAddProduct();

        $this->conn = new mysqli("localhost","root","MagentoA@999","oop_ecommerce");

        $this->isLoggedIn = isset($_SESSION['user']);

        if($this->isLoggedIn){
            $this->user_id = $_SESSION['user'];
        } else {
            $this->loadGuestCart();
        }

        $this->handleMinus();
        $this->handlePlus();
        $this->handleRemove();

        $this->loadCartData();
    }

    private function handleAddProduct() {

        if($_SERVER['REQUEST_METHOD']==='POST' 
        && isset($_POST['product_id'])
        && !isset($_POST['minus']) 
        && !isset($_POST['plus']) 
        && !isset($_POST['remove'])){

            $product_id = (int)$_POST['product_id'];
            $qty = 1;

            if(!isset($_SESSION['user'])){

                if($this->consent=="accepted"){

                    $cart=[];

                    if(isset($_COOKIE['guest_cart'])){
                        $cart=json_decode($_COOKIE['guest_cart'],true) ?? [];
                    }

                    $cart[$product_id] = ($cart[$product_id] ?? 0)+1;

                    setcookie("guest_cart",json_encode($cart),time()+3600*24*20,"/");

                } else {

                    $_SESSION['guest_cart'][$product_id] =
                        ($_SESSION['guest_cart'][$product_id] ?? 0)+1;
                }
            }

            header("Location: cart.php");
            exit;
        }
    }

    private function loadGuestCart(){

        if(isset($_COOKIE['guest_cart'])){
            $this->guest_cart=json_decode($_COOKIE['guest_cart'],true) ?? [];
        }
        elseif(isset($_SESSION['guest_cart'])){
            $this->guest_cart=$_SESSION['guest_cart'];
        }
    }


    //added this functon additonal for gutest add to cart
    private function updateGuestStorage(){

    if($this->consent=="accepted"){
        setcookie("guest_cart",json_encode($this->guest_cart),time()+3600*24*20,"/");
    } else {
        $_SESSION['guest_cart']=$this->guest_cart;
    }
}

//added this funciton additional for guest add to cart
private function saveGuestCart(){

    if($this->consent == "accepted"){
        setcookie("guest_cart", json_encode($this->guest_cart), time()+3600*24*20, "/");
    } else {
        $_SESSION['guest_cart'] = $this->guest_cart;
    }
}

    // private function handleMinus(){

    //     if(!$this->isLoggedIn) return;

    //     if(isset($_POST['minus'])){

    //         $cart_id=(int)$_POST['cart_id'];

    //         $stmt=$this->conn->prepare("select quantity from cart WHERE cart_id=? AND user_id=?");
    //         $stmt->bind_param("ii",$cart_id,$this->user_id);
    //         $stmt->execute();

    //         $result_qty=$stmt->get_result()->fetch_assoc();

    //         if($result_qty){

    //             if($result_qty['quantity']<=1){

    //                 $del=$this->conn->prepare("delete from cart where cart_id=? and user_id=?");
    //                 $del->bind_param("ii",$cart_id,$this->user_id);
    //                 $del->execute();

    //             } else {

    //                 $stmt=$this->conn->prepare("update cart set quantity=quantity-1 WHERE cart_id=? AND user_id=?");
    //                 $stmt->bind_param("ii",$cart_id,$this->user_id);
    //                 $stmt->execute();
    //             }
    //         }

    //         header("Location: cart.php");
    //         exit;
    //     }
    // }

private function handleMinus(){

    if(isset($_POST['minus'])){

        if($this->isLoggedIn){

            $cart_id=(int)$_POST['cart_id'];

            $stmt=$this->conn->prepare("SELECT quantity FROM cart WHERE cart_id=? AND user_id=?");
            $stmt->bind_param("ii",$cart_id,$this->user_id);
            $stmt->execute();
            $result=$stmt->get_result()->fetch_assoc();

            if($result){
                if($result['quantity'] > 1){
                    $update=$this->conn->prepare("UPDATE cart SET quantity=quantity-1 WHERE cart_id=? AND user_id=?");
                    $update->bind_param("ii",$cart_id,$this->user_id);
                    $update->execute();
                } else {
                    $delete=$this->conn->prepare("DELETE FROM cart WHERE cart_id=? AND user_id=?");
                    $delete->bind_param("ii",$cart_id,$this->user_id);
                    $delete->execute();
                }
            }

        } else {

            $product_id=(int)$_POST['product_id'];

            if(isset($this->guest_cart[$product_id])){

                if($this->guest_cart[$product_id] > 1){
                    $this->guest_cart[$product_id]--;
                } else {
                    unset($this->guest_cart[$product_id]);
                }

                $this->saveGuestCart();
            }
        }

        header("Location: cart.php");
        exit;
    }
}



    // private function handlePlus(){

    //     if(!$this->isLoggedIn) return;

    //     if(isset($_POST['plus'])){

    //         $cart_id=(int)$_POST['cart_id'];

    //         $stmt=$this->conn->prepare("UPDATE cart SET quantity=quantity+1 WHERE cart_id=? AND user_id=? and quantity>=1");
    //         $stmt->bind_param("ii",$cart_id,$this->user_id);
    //         $stmt->execute();

    //         header("Location: cart.php");
    //         exit;
    //     }
    // }

private function handlePlus(){

    if(isset($_POST['plus'])){

        if($this->isLoggedIn){

            $cart_id=(int)$_POST['cart_id'];

            $stmt=$this->conn->prepare("UPDATE cart SET quantity=quantity+1 WHERE cart_id=? AND user_id=?");
            $stmt->bind_param("ii",$cart_id,$this->user_id);
            $stmt->execute();

        } else {

            $product_id=(int)$_POST['product_id'];

            if(isset($this->guest_cart[$product_id])){
                $this->guest_cart[$product_id]++;
                $this->saveGuestCart();
            }
        }

        header("Location: cart.php");
        exit;
    }
}


    // private function handleRemove(){

    //     if(!$this->isLoggedIn) return;

    //     if(isset($_POST['remove'])){

    //         $cart_id=(int)$_POST['cart_id'];

    //         $stmt=$this->conn->prepare("DELETE FROM cart WHERE cart_id=? AND user_id=?");
    //         $stmt->bind_param("ii",$cart_id,$this->user_id);
    //         $stmt->execute();

    //         header("Location: cart.php");
    //         exit;
    //     }
    // }

    private function handleRemove(){

    if(isset($_POST['remove'])){

        if($this->isLoggedIn){

            $cart_id=(int)$_POST['cart_id'];

            $stmt=$this->conn->prepare("DELETE FROM cart WHERE cart_id=? AND user_id=?");
            $stmt->bind_param("ii",$cart_id,$this->user_id);
            $stmt->execute();

        } else {

            $product_id=(int)$_POST['product_id'];

            unset($this->guest_cart[$product_id]);
            $this->updateGuestStorage();
        }

        header("Location: cart.php");
        exit;
    }
}

    private function loadCartData(){

        if($this->isLoggedIn){

            $query="SELECT c.cart_id, c.quantity,
                           p.product_name,
                           p.product_image,
                           p.price
                    FROM cart c
                    JOIN products p ON c.product_id=p.product_id
                    WHERE c.user_id={$this->user_id}";

            $this->result=$this->conn->query($query);

        } else {

            $this->result=[];

            foreach($this->guest_cart as $product_id=>$quantity){

                $stmt=$this->conn->prepare("SELECT * FROM products WHERE product_id=?");
                $stmt->bind_param("i",$product_id);
                $stmt->execute();

                $product=$stmt->get_result()->fetch_assoc();

                if($product){
                    $product['quantity']=$quantity;
                    $this->result[]=$product;
                }
            }
        }
    }
}

$cart = new CartPage();

$isLoggedIn = $cart->isLoggedIn;
$result = $cart->result;
$total = $cart->total;
$orders = $cart->orders;
?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="css/cart.css">
    <style>
        .checkout-btn {

            display: inline-block;
            background-color: bisque;
            color: black;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            font-weight: bold;
            border: none;
            text-align: center;
        }
    </style>
</head>

<body>


    <div class="layout">

        <div class="main-area">


            <?php include "includes/header.php"; ?>
            <?php include "includes/cat-header.php"; ?>

            <h2>Your Cart</h2>

            <table border="1" cellpadding="10">

                <tr>
                    <th>Image</th>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Subtotal</th>
                    <th>Action</th>
                </tr>

                <?php
                if ($isLoggedIn) {

                    if ($result->num_rows > 0) {

                        while ($row = $result->fetch_assoc()) {

                            $subtotal = $row['price'] * $row['quantity'];
                            $total += $subtotal;

                            $orders[] = $row;
                ?>



                            <tr>

                                <td><img title="image" alt="image" src="images/<?php echo $row['product_image']; ?>" width="80"></td>
                                <td><?php echo $row['product_name']; ?></td>
                                <td>₹ <?php echo $row['price']; ?></td>

                                <td>

                                    <form method="POST">

                                        <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">
                                        <button name="minus">-</button>
                                        <span><?php echo $row['quantity']; ?></span>
                                        <button name="plus">+</button>

                                        <!-- <button name="update_qty">Update</button> -->

                                    </form>

                                </td>

                                <td>₹ <?php echo $subtotal; ?></td>

                                <td>

                                    <form method="POST">

                                        <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">

                                        <button name="remove">Remove</button>

                                    </form>

                                </td>

                            </tr>

                        <?php
                        }
                    } else {
                        echo "<tr><td colspan='6'>Cart Empty</td></tr>";
                    }
                }


                // guest user cart (cookie/session)

                else {
                    if (!empty($result)) {

                        foreach ($result as $row) {

                            $subtotal = $row['price'] * $row['quantity'];
                            $total += $subtotal;
                        ?>

                            <tr>
                                <td><img src="images/<?php echo $row['product_image']; ?>" width="80"></td>
                                <td><?php echo $row['product_name']; ?></td>
                                <td>₹ <?php echo $row['price']; ?></td>


                                <!-- <td><?php echo $row['quantity']; ?></td> -->

                                <td>

                                    <form method="POST">

                                        <input type="hidden" name="product_id" value="<?php echo $row['product_id']; ?>">
                                        <button name="minus">-</button>
                                        <span><?php echo $row['quantity']; ?></span>
                                        <button name="plus">+</button>
                                   </form>

                                </td>



                                <td>₹ <?php echo $subtotal; ?></td>
                                <td>Guest Cart</td>
                            </tr>



                <?php }
                    } else {
                        echo "<tr><td colspan='6'>Cart Empty</td></tr>";
                    }
                }


                ?>

                <tr>
                    <td colspan="5" style="text-align:center"><strong>Total: ₹</strong></td>
                    <td><strong><?php echo $total; ?></strong></td><br>


                </tr>

            </table>

            <?php
            $_SESSION['orders'] = $orders;

            // echo "<pre>";
            // print_r($_SESSION['orders']);
            // echo "</pre>";

            ?>



            <a href="checkout.php" class="checkout-btn">Checkout</a>
        </div>
    </div>




</body>

</html>