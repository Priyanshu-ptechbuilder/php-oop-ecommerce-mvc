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
            die("DB Connection Failed");
        }
    }

    public function getConnection()
    {
        return $this->conn;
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
            INSERT INTO activity_logs 
            (user_id,action_type,table_name,record_id,description) 
            VALUES (?,?,?,?,?)
        ");
        $log->bind_param("issis", $user_id, $action, $table, $record, $desc);
        $log->execute();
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

    public function getCategories()
    {
        return $this->conn->query("SELECT * FROM categories");
    }

    public function addProduct($name, $price, $image, $category)
    {
        $stmt = $this->conn->prepare("
            INSERT INTO products 
            (product_name,price,product_image,category_id) 
            VALUES (?,?,?,?)
        ");
        $stmt->bind_param("sdsi", $name, $price, $image, $category);
        $stmt->execute();
        return $stmt->insert_id;
    }

    // Validate product name
    public function validateName($name)
    {
        if (empty($name)) {
            return "Product name is required";
        } elseif (strlen($name) < 3) {
            return "Product name must be at least 3 characters";
        } elseif (!preg_match('/^[A-Za-z0-9\s\-]+$/', $name)) {
            return "Only letters, numbers, spaces and hyphens allowed";
        }
        return "";
    }

    // Validate price
    public function validatePrice($price)
    {
        if (empty($price)) {
            return "Price is required";
        } elseif (!preg_match('/^\d+(\.\d{1,2})?$/', $price)) {
            return "Price must be a valid number only (e.g. 299 or 299.99)";
        } elseif ($price <= 0) {
            return "Price must be greater than 0";
        }
        return "";
    }

    // Validate image
    public function validateImage($image)
    {
        if (empty($image)) {
            return "Image filename is required";
        } elseif (!preg_match('/\.(jpg|jpeg|png|webp|gif)$/i', $image)) {
            return "Image must end in .jpg .jpeg .png .webp or .gif";
        }
        return "";
    }

    // Validate category
    public function validateCategory($category)
    {
        if (empty($category) || !preg_match('/^\d+$/', $category)) {
            return "Please select a valid category";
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
}


/* =========================
   OBJECT CREATION
=========================*/
$database = new Database();
$conn = $database->getConnection();
$productObj = new Product($conn);
$logObj = new ActivityLog($conn);
$categories = $productObj->getCategories();


/* =========================
   FORM VARIABLES
=========================*/
$name = $price = $image = $category = "";
$nameErr = $priceErr = $imageErr = $categoryErr = "";
$csvUploadErrors = [];
$activeForm = "";

// ✅ Pull errors and values from session after redirect
if (isset($_SESSION['form_errors'])) {
    $nameErr     = $_SESSION['form_errors']['nameErr'];
    $priceErr    = $_SESSION['form_errors']['priceErr'];
    $imageErr    = $_SESSION['form_errors']['imageErr'];
    $categoryErr = $_SESSION['form_errors']['categoryErr'];
    $name        = $_SESSION['form_values']['name'];
    $price       = $_SESSION['form_values']['price'];
    $image       = $_SESSION['form_values']['image'];
    $category    = $_SESSION['form_values']['category'];

    // Clear after reading so they don't persist
    unset($_SESSION['form_errors']);
    unset($_SESSION['form_values']);
}




/* =========================
   SINGLE PRODUCT INSERT
=========================*/
if (isset($_POST['add_product'])) {
    $activeForm = "single";

    $name     = $productObj->testInput($_POST['product_name']);
    $price    = $productObj->testInput($_POST['price']);
    $image    = $productObj->testInput($_POST['product_image']);
    $category = $productObj->testInput($_POST['category_id']);

    $nameErr     = $productObj->validateName($name);
    $priceErr    = $productObj->validatePrice($price);
    $imageErr    = $productObj->validateImage($image);
    $categoryErr = $productObj->validateCategory($category);

    if (empty($nameErr) && empty($priceErr) && empty($imageErr) && empty($categoryErr)) {
        $record  = $productObj->addProduct($name, $price, $image, $category);
        $user_id = $_SESSION['user_id'] ?? 1;
        $logObj->addLog($user_id, "INSERT", "products", $record, "Added product '$name'");
        header("Location: adminProduct.php");
        exit;
    }

    // ✅ Store errors + old values in session then redirect
    $_SESSION['form_errors'] = [
        'nameErr'     => $nameErr,
        'priceErr'    => $priceErr,
        'imageErr'    => $imageErr,
        'categoryErr' => $categoryErr,
    ];
    $_SESSION['form_values'] = [
        'name'     => $name,
        'price'    => $price,
        'image'    => $image,
        'category' => $category,
    ];
    header("Location: add_product.php");
    exit;
}


/* =========================
   CSV BULK UPLOAD
=========================*/
if (isset($_POST['upload_csv'])) {
    $activeForm = "single"; // 👈 add this

    if ($_FILES['csv_file']['error'] === UPLOAD_ERR_OK) {  // ✅ correct check

        $file = fopen($_FILES['csv_file']['tmp_name'], "r");
        fgetcsv($file); // skip header

        $csvErrors = [];
        $validRows = [];

        // First pass — validate all rows
        $rowNum = 1;
        while (($data = fgetcsv($file, 1000, ",")) !== FALSE) {
            $rowNum++;

            $name     = $productObj->testInput($data[0] ?? '');
            $price    = $productObj->testInput($data[1] ?? '');
            $image    = $productObj->testInput($data[2] ?? '');
            $category = $productObj->testInput($data[3] ?? '');

            $nameErr     = $productObj->validateName($name);
            $priceErr    = $productObj->validatePrice($price);
            $imageErr    = $productObj->validateImage($image);
            $categoryErr = $productObj->validateCategory($category);

            if ($nameErr || $priceErr || $imageErr || $categoryErr) {
                $csvErrors[] = "Row $rowNum: " . implode(", ", array_filter([
                    $nameErr,
                    $priceErr,
                    $imageErr,
                    $categoryErr
                ]));
            } else {
                $validRows[] = [$name, $price, $image, $category];
            }
        }
        fclose($file);

        // If any errors — show them, insert nothing
        if (!empty($csvErrors)) {
            $csvUploadErrors = $csvErrors;
            header("Location: add_product.php");
            exit;
        } else {
            // All rows valid — insert all
            foreach ($validRows as $row) {
                $record  = $productObj->addProduct($row[0], $row[1], $row[2], $row[3]);
                $user_id = $_SESSION['user_id'] ?? 1;
                $logObj->addLog($user_id, "CSV_INSERT", "products", $record, "Bulk uploaded product '{$row[0]}'");
            }
            header("Location: adminProduct.php");
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html>

<head>
    <title>Add Product</title>
</head>

<body>

    <h2>Add Product</h2>

    <form method="POST">

        <label>
            Product Name: <span style="color:red">*<?php echo $nameErr; ?></span>
            <input type="text" name="product_name" value="<?php echo $name; ?>">
        </label>

        <br><br>

        <label>
            Price: <span style="color:red">*<?php echo $priceErr; ?></span>
            <input type="text" name="price" value="<?php echo $price; ?>">
        </label>

        <br><br>

        <label>
            Product Image Filename: <span style="color:red">*<?php echo $imageErr; ?></span>
            <input type="text" name="product_image" value="<?php echo $image; ?>">
        </label>

        <br><br>

        <label>
            Category: <span style="color:red">*<?php echo $categoryErr; ?></span>
            <select name="category_id">
                <option value="">-- Select Category --</option>
                <?php while ($cat = $categories->fetch_assoc()) { ?>
                    <option value="<?php echo $cat['category_id']; ?>"
                        <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>>
                        <?php echo $cat['category_name']; ?>
                    </option>
                <?php } ?>
            </select>
        </label>

        <br><br>

        <button type="submit" name="add_product">Add Product</button>

    </form>

    <hr>

    <h2>Bulk Upload Products (CSV)</h2>

    <?php if (!empty($csvUploadErrors)) { ?>
        <div style="color:red; margin-bottom:10px;">
            <strong>CSV Upload Failed. Fix these errors:</strong>
            <ul>
                <?php foreach ($csvUploadErrors as $err) { ?>
                    <li><?php echo $err; ?></li>
                <?php } ?>
            </ul>
        </div>
    <?php } ?>

    <form method="POST" enctype="multipart/form-data">
        <input type="file" name="csv_file" accept=".csv" required>
        <br><br>
        <button type="submit" name="upload_csv">Upload CSV</button>
    </form>

</body>

</html>