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
        $this->conn = new mysqli($this->host, $this->user, $this->pass, $this->dbname);
        if ($this->conn->connect_error) {
            die("DB Connection Failed");
        }
    }

    public function getConnection()
    {
        return $this->conn;
    }
}


/* =========================
   PRODUCT CLASS
=========================*/
class Product
{

    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Fetch all products with category name
    public function getProducts()
    {
        $query = "
            SELECT products.*, categories.category_name 
            FROM products 
            JOIN categories ON products.category_id = categories.category_id
            ORDER BY product_id DESC
        ";
        return $this->conn->query($query);
    }

    // Get product name by ID
    public function getProductName($id)
    {
        $stmt = $this->conn->prepare("SELECT product_name FROM products WHERE product_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $res = $stmt->get_result();
        return $res->fetch_assoc();
    }

    // Delete product by ID
    public function deleteProduct($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM products WHERE product_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
}


/* =========================
   ACTIVITY LOG CLASS
=========================*/
class ActivityLog
{

    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function addLog($user_id, $action, $table, $record, $desc)
    {
        $log = $this->conn->prepare("
            INSERT INTO activity_logs (user_id, action_type, table_name, record_id, description) 
            VALUES (?,?,?,?,?)
        ");
        $log->bind_param("issis", $user_id, $action, $table, $record, $desc);
        $log->execute();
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

$productObj = new Product($conn);
$logObj = new ActivityLog($conn);


/* =========================
   DELETE PRODUCT
=========================*/
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    // get product name
    $product = $productObj->getProductName($id);

    // delete product
    $productObj->deleteProduct($id);

    // log delete
    $user_id = $_SESSION['user_id'] ?? 1;
    $logObj->addLog($user_id, "DELETE", "products", $id, "Deleted product '{$product['product_name']}'");

    header("Location: adminProduct.php");
    exit;
}

/* =========================
   DELETE ALL PRODUCTS
=========================*/
if (isset($_GET['delete_all'])) {

    // delete all products
    $conn->query("DELETE FROM products");

    // log activity
    // $user_id = $_SESSION['user_id'] ;
    // $logObj->addLog($user_id, "DELETE", "products", 0, "Deleted ALL products");

    header("Location: adminProduct.php");
    exit;
}



/* =========================
   FETCH PRODUCTS
=========================*/
$products = $productObj->getProducts();

?>

<!DOCTYPE html>
<html>

<head>
    <title>Products</title>
    <link rel="stylesheet" href="css2/products.css">
</head>

<body>

    <div class="layout">
        <div class="main-area">

            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <div class="container">

                <h2>Products</h2>

                <a href="add_product.php"><button>Add Product</button></a>
                <button onclick="confirmDeleteAll()">Delete All Products</button>

                <br><br>

                <div class="table-container">
                    <table border="1" cellpadding="10">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Price</th>
                                <th>Image</th>
                                <th>Category</th>
                                <th>Created</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php while ($row = $products->fetch_assoc()) { ?>
                                <tr>
                                    <td><?php echo $row['product_id']; ?></td>
                                    <td><?php echo $row['product_name']; ?></td>
                                    <td><?php echo $row['price']; ?></td>
                                    <td>
                                        <?php if ($row['product_image']) { ?>
                                            <img alt="image" title="image" width="60" src="images/<?php echo $row['product_image']; ?>">
                                        <?php } ?>
                                    </td>
                                    <td><?php echo $row['category_name']; ?></td>
                                    <td><?php echo $row['created_at']; ?></td>
                                    <td>
                                        <a href="edit_product.php?id=<?php echo $row['product_id']; ?>">Edit</a> |
                                        <a href="?delete=<?php echo $row['product_id']; ?>">Delete</a>
                                       
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>

                    </table>
                </div>

            </div>
        </div>
    </div>

    <script>
        function confirmDeleteAll(){
            if(confirm("Are you sure you want to delete All pfoducts? this action can't be undone.")){
                window.location.href="adminProduct.php?delete_all=1"
            }
        }
    </script>

</body>

</html>