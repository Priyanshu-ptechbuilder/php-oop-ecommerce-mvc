<?php
session_start();

class Products
{

    private $conn;
    public $cat_id;
    public $products;

    public function __construct()
    {
        $this->conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

        $this->cat_id = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;

        $this->handleAddToCart();
        $this->fetchProducts();
    }

    private function handleAddToCart()
    {
        if (isset($_POST['add_to_cart'])) {

            $product_id = (int)$_POST['product_id'];

            $consent = $_COOKIE['cookie_consent'] ?? $_SESSION['cookie_consent'] ?? 'rejected';

            if (isset($_SESSION['user'])) {

                $user_id = $_SESSION['user'];

                $check = $this->conn->prepare("SELECT cart_id, quantity FROM cart WHERE user_id=? AND product_id=?");
                $check->bind_param("ii", $user_id, $product_id);
                $check->execute();

                $result = $check->get_result();

                if ($result->num_rows > 0) {

                    $row = $result->fetch_assoc();
                    $new_qty = $row['quantity'] + 1;

                    $update = $this->conn->prepare("UPDATE cart SET quantity=? WHERE cart_id=?");
                    $update->bind_param("ii", $new_qty, $row['cart_id']);
                    $update->execute();
                } else {

                    $insert = $this->conn->prepare("INSERT INTO cart(user_id, product_id, quantity) VALUES(?,?,1)");
                    $insert->bind_param("ii", $user_id, $product_id);
                    $insert->execute();
                }
            } else {

                if ($consent == "accepted") {

                    $cart = isset($_COOKIE['guest_cart'])
                        ? json_decode($_COOKIE['guest_cart'], true)
                        : [];

                    $cart[$product_id] = ($cart[$product_id] ?? 0) + 1;

                    setcookie("guest_cart", json_encode($cart), time() + 3600 * 24 * 20, "/");
                } else {

                    if (!isset($_SESSION['guest_cart'])) {
                        $_SESSION['guest_cart'] = [];
                    }

                    $_SESSION['guest_cart'][$product_id] =
                        ($_SESSION['guest_cart'][$product_id] ?? 0) + 1;
                }
            }

            header("Location: products.php?cat=" . $this->cat_id);
            exit;
        }
    }

    // Recursively builds a flat array of products grouped by leaf category name
    private function buildProductTree($cat_id, &$tree)
    {
        $stmt = $this->conn->prepare("SELECT * FROM categories WHERE parent_id=?");
        $stmt->bind_param("i", $cat_id);
        $stmt->execute();
        $children = $stmt->get_result();

        if ($children->num_rows > 0) {
            // Has children — keep going deeper
            while ($child = $children->fetch_assoc()) {
                $this->buildProductTree($child['category_id'], $tree);
            }
        } else {
            // Leaf category — fetch products
            $pStmt = $this->conn->prepare("SELECT * FROM products WHERE category_id=?");
            $pStmt->bind_param("i", $cat_id);
            $pStmt->execute();
            $result = $pStmt->get_result();

            if ($result->num_rows > 0) {
                $catStmt = $this->conn->prepare("SELECT category_name FROM categories WHERE category_id=?");
                $catStmt->bind_param("i", $cat_id);
                $catStmt->execute();
                $catRow = $catStmt->get_result()->fetch_assoc();

                $tree[$catRow['category_name']] = $result;
            }
        }
    }

    private function fetchProducts()
    {
        // Check if this category has any children
        $check = $this->conn->prepare("SELECT * FROM categories WHERE parent_id=?");
        $check->bind_param("i", $this->cat_id);
        $check->execute();
        $children = $check->get_result();

        if ($children->num_rows > 0) {
            // Has subcategories — recursively collect all products grouped by leaf category
            $this->products = [];
            $this->buildProductTree($this->cat_id, $this->products);
        } else {
            // Leaf category — fetch products directly
            $stmt = $this->conn->prepare("SELECT * FROM products WHERE category_id=?");
            $stmt->bind_param("i", $this->cat_id);
            $stmt->execute();
            $this->products = $stmt->get_result();
        }
    }

    public function getSubCategories()
    {
        $stmt = $this->conn->prepare("SELECT * FROM categories WHERE parent_id=?");
        $stmt->bind_param("i", $this->cat_id);
        $stmt->execute();
        return $stmt->get_result();
    }
}

$productObj = new Products();

$products    = $productObj->products;
$cat_id      = $productObj->cat_id;
$subcategories = $productObj->getSubCategories();
?>

<!DOCTYPE html>
<html>

<head>
    <link rel="stylesheet" href="css/product.css">
</head>

<body>

    <div class="layout">
        <div class="main-area">

            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <?php if ($subcategories->num_rows > 0) { ?>
                <div class="subcategory-section">
                    <div class="subcategory-list">
                        <?php while ($sub = $subcategories->fetch_assoc()) { ?>
                            <a class="subcategory-card"
                                href="products.php?cat=<?php echo $sub['category_id']; ?>">
                                <?php echo $sub['category_name']; ?>
                            </a>
                        <?php } ?>
                    </div>
                </div>
            <?php } ?>

            <div class="product-container">

                <?php if (is_array($products)) { ?>

                    <?php if (empty($products)) { ?>
                        <h3>No Products Found</h3>
                    <?php } ?>

                    <?php foreach ($products as $subcat => $sub_products) { ?>

                        <div class="subcategory-products">
                            <h2><?php echo htmlspecialchars($subcat); ?></h2>
                            <div class="product-container">

                                <?php while ($row = $sub_products->fetch_assoc()) { ?>
                                    <div class="product-card">
                                        <img src="images/<?php echo $row['product_image']; ?>"
                                            alt="<?php echo htmlspecialchars($row['product_name']); ?>">
                                        <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>
                                        <p>₹ <?php echo number_format($row['price']); ?></p>
                                        <form method="POST">
                                            <input type="hidden" name="product_id"
                                                value="<?php echo $row['product_id']; ?>">
                                            <button type="submit" name="add_to_cart">
                                                Add To Cart
                                            </button>
                                        </form>
                                    </div>
                                <?php } ?>

                            </div>
                        </div>

                    <?php } ?>

                <?php } else { ?>

                    <?php if ($products->num_rows > 0) { ?>

                        <?php while ($row = $products->fetch_assoc()) { ?>
                            <div class="product-card">
                                <img alt="<?php echo htmlspecialchars($row['product_name']); ?>"
                                    src="images/<?php echo $row['product_image']; ?>">
                                <h3><?php echo htmlspecialchars($row['product_name']); ?></h3>
                                <p>₹ <?php echo number_format($row['price']); ?></p>
                                <form method="POST">
                                    <input type="hidden" name="product_id"
                                        value="<?php echo $row['product_id']; ?>">
                                    <button type="submit" name="add_to_cart">
                                        Add To Cart
                                    </button>
                                </form>
                            </div>
                        <?php } ?>

                    <?php } else { ?>
                        <h3>No Products Found</h3>
                    <?php } ?>

                <?php } ?>

            </div>

        </div>
    </div>

</body>

</html>