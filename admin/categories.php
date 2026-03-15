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
            die("db connection failed");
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
        $stmt = $this->conn->prepare("
            INSERT INTO activity_logs (user_id, action_type, table_name, record_id, description)
            VALUES (?,?,?,?,?)
        ");
        $stmt->bind_param("issis", $user_id, $action, $table, $record, $desc);
        $stmt->execute();
    }
}

/* =========================
   CATEGORY CLASS
=========================*/
class Category
{
    private $conn;
    private $logObj;

    public function __construct($db, $logObj)
    {
        $this->conn = $db;
        $this->logObj = $logObj;
    }

    // Fetch all categories
    public function getAll()
    {
        return $this->conn->query("SELECT * FROM categories ORDER BY category_id");
    }

    // Fetch single category by ID
    public function getById($id)
    {
        $stmt = $this->conn->prepare("SELECT * FROM categories WHERE category_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    // Check duplicate name under same parent
    public function isDuplicate($name, $parent_id, $excludeId = null)
    {
        if ($parent_id === null || $parent_id === "") {
            $sql = "SELECT category_id FROM categories WHERE category_name=? AND parent_id IS NULL";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("s", $name);
        } else {
            $sql = "SELECT category_id FROM categories WHERE category_name=? AND parent_id=?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("si", $name, $parent_id);
        }

        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) return false;

        if ($excludeId) {
            $row = $result->fetch_assoc();
            return $row['category_id'] != $excludeId;
        }

        return true;
    }

    // Check if name is same as its parent's name
    public function isSameAsParent($name, $parent_id)
    {
        if (!$parent_id) return false;

        $stmt = $this->conn->prepare("SELECT category_name FROM categories WHERE category_id=?");
        $stmt->bind_param("i", $parent_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();

        return $row && strtolower(trim($row['category_name'])) === strtolower(trim($name));
    }

    // Check circular parent (child set as parent of itself)
    public function isCircular($id, $newParentId)
    {
        $current = $newParentId;
        while ($current !== null) {
            if ($current == $id) return true;
            $row = $this->getById($current);
            $current = $row['parent_id'] ?? null;
        }
        return false;
    }

    // Check if category has children
    public function hasChildren($id)
    {
        $stmt = $this->conn->prepare("SELECT category_id FROM categories WHERE parent_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        return $stmt->get_result()->num_rows > 0;
    }

    // Add category
    public function add($name, $parent_id = null, $user_id = 1)
    {
        if ($this->isSameAsParent($name, $parent_id)) {
            return "A subcategory cannot have the same name as its parent category.";
        }

        if ($this->isDuplicate($name, $parent_id)) {
            return "A category with this name already exists under the same parent.";
        }

        $stmt = $this->conn->prepare("INSERT INTO categories (category_name, parent_id) VALUES (?,?)");
        $stmt->bind_param("si", $name, $parent_id);
        $stmt->execute();
        $this->logObj->addLog($user_id, "INSERT", "categories", $stmt->insert_id, "Added category '$name'");

        return "";
    }

    // Update category
    public function update($id, $name, $parent_id = null, $user_id = 1)
    {
        if ($parent_id && $this->isCircular($id, $parent_id)) {
            return "Cannot set a child category as its own parent.";
        }

        if ($this->isSameAsParent($name, $parent_id)) {
            return "A subcategory cannot have the same name as its parent category.";
        }

        if ($this->isDuplicate($name, $parent_id, $id)) {
            return "A category with this name already exists under the same parent.";
        }

        $stmt = $this->conn->prepare("UPDATE categories SET category_name=?, parent_id=? WHERE category_id=?");
        $stmt->bind_param("sii", $name, $parent_id, $id);
        $stmt->execute();
        $this->logObj->addLog($user_id, "UPDATE", "categories", $id, "Updated category '$name'");

        return "";
    }

    // Delete category
    public function delete($id, $user_id = 1)
    {
        if ($this->hasChildren($id)) {
            return "Cannot delete — this category has subcategories. Delete them first.";
        }

        $stmt = $this->conn->prepare("DELETE FROM categories WHERE category_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $this->logObj->addLog($user_id, "DELETE", "categories", $id, "Deleted category id $id");

        return "";
    }

    // Recursive display
    public function showCats($parent, $level, $map)
    {
        if (isset($map[$parent])) {
            foreach ($map[$parent] as $cat) {
                $lvl = $level == 0 ? "Parent" : ($level == 1 ? "SubCategory" : "Child");
                echo "<tr>";
                echo "<td>{$cat['category_id']}</td>";
                echo "<td>" . str_repeat("--", $level) . "{$cat['category_name']}</td>";
                echo "<td>{$parent}</td>";
                echo "<td>$lvl</td>";
                echo "<td>" . ($level == 0 ? "-" : "<a href='?delete={$cat['category_id']}'>Delete</a>") . "</td>";
                echo "<td><a href='?edit={$cat['category_id']}'>Edit</a></td>";
                echo "</tr>";
                $this->showCats($cat['category_id'], $level + 1, $map);
            }
        }
    }

    // Recursive dropdown for hierarchy
    public function dropdownCats($parent, $level, $map, $selected = null)
    {
        if (isset($map[$parent])) {
            foreach ($map[$parent] as $cat) {
                $indent = str_repeat("--", $level);
                $sel = ($selected == $cat['category_id']) ? "selected" : "";
                echo "<option value='{$cat['category_id']}' $sel>
                    $indent {$cat['category_name']}
                  </option>";
                $this->dropdownCats($cat['category_id'], $level + 1, $map, $selected);
            }
        }
    }
}

/* =========================
   SESSION CHECK
=========================*/
if (!isset($_SESSION['user_admin']) && !isset($_COOKIE['user_admin'])) {
    header("Location: adminLogin.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();

$logObj = new ActivityLog($conn);
$catObj = new Category($conn, $logObj);

$user_id = $_SESSION['user_id'] ?? 1;

/* =========================
   HANDLE ACTIONS
=========================*/

// Add category
if (isset($_POST['add_category'])) {
    $error = $catObj->add($_POST['name'], $_POST['parent_id'] ?: null, $user_id);
    if ($error) {
        $_SESSION['cat_error'] = $error;
    }
    header("Location: categories.php");
    exit;
}

// Update category
if (isset($_POST['update_category'])) {
    $error = $catObj->update($_POST['category_id'], $_POST['name'], $_POST['parent_id'] ?: null, $user_id);
    if ($error) {
        $_SESSION['cat_error'] = $error;
    }
    header("Location: categories.php");
    exit;
}

// Delete category
if (isset($_GET['delete'])) {
    $error = $catObj->delete($_GET['delete'], $user_id);
    if ($error) {
        $_SESSION['cat_error'] = $error;
    }
    header("Location: categories.php");
    exit;
}

/* =========================
   FETCH DATA
=========================*/
$categories = $catObj->getAll();

// Build parent-child map
$cat_map = [];
while ($row = $categories->fetch_assoc()) {
    $cat_map[$row['parent_id']][] = $row;
}

/* =========================
   EDIT DATA
=========================*/
$editData = null;
if (isset($_GET['edit'])) {
    $editData = $catObj->getById($_GET['edit']);
    if ($editData) {
        $logObj->addLog($user_id, "EDIT_VIEW", "categories", $_GET['edit'], "Opened edit page for category '{$editData['category_name']}'");
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management</title>
    <link rel="stylesheet" href="css2/categories.css">
</head>

<body>

    <div class="layout">
        <div class="main-area">

            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <div class="container">

                <h2>Category Management</h2>

                <?php if (isset($_SESSION['cat_error'])) { ?>
                    <p style="color:red; font-weight:600; margin-bottom:10px;">
                        ⚠️ <?php echo $_SESSION['cat_error'];
                            unset($_SESSION['cat_error']); ?>
                    </p>
                <?php } ?>

                <div class="card">
                    <?php if ($editData) { ?>
                        <h3>Edit Category</h3>
                    <?php } else { ?>
                        <h3>Add Category</h3>
                    <?php } ?>

                    <form method="post">

                        <label>Category Name
                            <input type="text" name="name"
                                value="<?php echo $editData['category_name'] ?? ''; ?>" required>
                            <input type="hidden" name="category_id"
                                value="<?php echo $editData['category_id'] ?? ''; ?>">
                        </label>

                        <br><br>

                        <label>Parent Category</label><br>

                        <select name="parent_id">
                            <option value="">None (Parent Category)</option>
                            <?php $catObj->dropdownCats(null, 0, $cat_map, $editData['parent_id'] ?? null); ?>
                        </select>

                        <br><br>

                        <?php if ($editData) { ?>
                            <button type="submit" name="update_category">Update Category</button>
                        <?php } else { ?>
                            <button type="submit" name="add_category">Add Category</button>
                        <?php } ?>

                    </form>
                </div>

                <div class="card">
                    <h3>All Categories</h3>
                    <div class="table-container">
                        <table border="1">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Category</th>
                                    <th>Parent</th>
                                    <th>Level</th>
                                    <th colspan="2">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $catObj->showCats(null, 0, $cat_map); ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </div>

</body>

</html>