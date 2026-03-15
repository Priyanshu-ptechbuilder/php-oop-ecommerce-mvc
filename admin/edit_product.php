<?php
session_start();

$conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

if ($conn->connect_error) {
    die("DB Connection Failed");
}

$id = $_GET['id'];

//fetch product
$stmt = $conn->prepare("SELECT * FROM products WHERE product_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();


// 🔹 LOG EDIT PAGE OPEN
if ($product) {

    $log = $conn->prepare("INSERT INTO activity_logs (user_id,action_type,table_name,record_id,description) VALUES (?,?,?,?,?)");

    $user_id = $_SESSION['user_id'] ?? 1;
    $action = "EDIT_VIEW";
    $table = "products";
    $record = $id;
    $desc = "Opened edit page for product '{$product['product_name']}'";

    $log->bind_param("issis", $user_id, $action, $table, $record, $desc);
    $log->execute();
}


//fetch categories
$categories = $conn->query("SELECT * FROM categories");


//update product
if (isset($_POST['update_product'])) {

    $name = $_POST['product_name'];
    $price = $_POST['price'];
    $image = $_POST['product_image'];
    $category = $_POST['category_id'];

    $stmt = $conn->prepare("UPDATE products SET product_name=?, price=?, product_image=?, category_id=? WHERE product_id=?");

    $stmt->bind_param("sdsii", $name, $price, $image, $category, $id);
    $stmt->execute();


    // 🔹 LOG UPDATE PRODUCT
    $log = $conn->prepare("INSERT INTO activity_logs (user_id,action_type,table_name,record_id,description) VALUES (?,?,?,?,?)");

    $user_id = $_SESSION['user_id'] ?? 1;
    $action = "UPDATE";
    $table = "products";
    $record = $id;
    $desc = "Updated product '$name'";

    $log->bind_param("issis", $user_id, $action, $table, $record, $desc);
    $log->execute();


    header("Location: adminProduct.php");
    exit;
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Edit Product</title>
</head>

<body>

    <div class="container">

        <h2>Edit Product</h2>

        <form method="POST">

            <label>Product Name</label><br>
            <input type="text" name="product_name"
                value="<?php echo $product['product_name']; ?>" required>

            <br><br>

            <label>Price</label><br>
            <input type="number" step="0.01" name="price"
                value="<?php echo $product['price']; ?>" required>

            <br><br>

            <label>Product Image</label><br>
            <input type="text" name="product_image"
                value="<?php echo $product['product_image']; ?>">

            <br><br>

            <label>Category</label><br>

            <select name="category_id">

                <?php while ($cat = $categories->fetch_assoc()) { ?>

                    <option value="<?php echo $cat['category_id']; ?>"
                        <?php if ($product['category_id'] == $cat['category_id']) echo "selected"; ?>>

                        <?php echo $cat['category_name']; ?>

                    </option>

                <?php } ?>

            </select>

            <br><br>

            <button type="submit" name="update_product">
                Update Product
            </button>

        </form>

    </div>

</body>

</html>