<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

class CategoryHeader
{

    private $cat_conn;
    public $menu = [];
    public $current_cat = NULL;

    public function __construct()
    {

        $this->cat_conn = new mysqli("localhost", "root", "MagentoA@999", "oop_ecommerce");

        if ($this->cat_conn->connect_error) {
            die("Connection failed");
        }

        $this->loadCategories();
        $this->setCurrentCategory();
    }

    private function loadCategories()
    {

        $cat_result = $this->cat_conn->query("SELECT * FROM categories");

        while ($cat_row = $cat_result->fetch_assoc()) {
            $this->menu[$cat_row['parent_id']][] = $cat_row;
        }
    }

    private function setCurrentCategory()
    {

        $this->current_cat = isset($_GET['cat']) ? (int)$_GET['cat'] : NULL;
    }

    public function buildCategoryMenu($parent_id)
    {

        if (isset($this->menu[$parent_id])) {

            echo "<ul class='submenu'>";

            foreach ($this->menu[$parent_id] as $cat) {

                $hasChild = isset($this->menu[$cat['category_id']]);

                echo "<li>";

                if ($hasChild) {

                    echo "<a href='?" . http_build_query(array_merge($_GET, [
                        'cat' => $cat['category_id'],
                        'sidebar' => 'open'
                    ])) . "'>";
                    echo $cat['category_name'];
                    echo "</a>";
                } else {

                    echo "<a href='products.php?cat=" . $cat['category_id'] . "'>";
                    echo $cat['category_name'];
                    echo "</a>";
                }

                echo "</li>";
            }

            echo "</ul>";
        }
    }

    public function getParent($current_cat)
    {

        return $this->cat_conn->query("SELECT parent_id FROM categories WHERE category_id = $current_cat");
    }
}

$catObj = new CategoryHeader();

$menu = $catObj->menu;
$current_cat = $catObj->current_cat;

?>

<link rel="stylesheet" href="css/cat_header.css">
<link rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<div class="cat_header">

    <?php include 'includes/cookie.php' ?>



    <?php
    /* dynamic parent categories */

    if (isset($menu[NULL])) {

        foreach ($menu[NULL] as $parent) {

            echo "<a href='products.php?cat=" . $parent['category_id'] . "'>"
                . $parent['category_name'] .
                "</a>";
        }
    }
    ?>

</div>

