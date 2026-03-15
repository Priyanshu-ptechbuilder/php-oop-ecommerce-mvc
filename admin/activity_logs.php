<?php
session_start();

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

class ActivityLog
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    public function fetchLogs()
    {
        $query = "
        SELECT * FROM activity_logs
        ORDER BY created_at DESC
        ";

        return $this->conn->query($query);
    }
}


// Database object
$database = new Database();
$conn = $database->getConnection();

// Session & cookie check
if (!isset($_SESSION['user_admin']) && !isset($_COOKIE['user_admin'])) {
    header("Location: adminLogin.php");
    exit;
}

// ActivityLog object
$logObj = new ActivityLog($conn);
$logs = $logObj->fetchLogs();

?>

<!DOCTYPE html>
<html>

<head>
    <title>Activity Logs</title>
    <link rel="stylesheet" href="css2/activity_log.css">
</head>

<body>

    <div class="layout">
        <div class="main-area">

            <?php include 'includes/header.php'; ?>
            <?php include 'includes/cat-header.php'; ?>

            <div class="container">

                <h2>Activity Logs</h2>

                <br>

                <div class="table-container">

                    <table border='1' cellpadding='10'>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User ID</th>
                                <th>Action</th>
                                <th>Table</th>
                                <th>Record ID</th>
                                <th>Description</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($row = $logs->fetch_assoc()) { ?>

                                <tr>

                                    <td><?php echo $row['log_id']; ?></td>
                                    <td><?php echo $row['user_id']; ?></td>
                                    <td><?php echo $row['action_type']; ?></td>
                                    <td><?php echo $row['table_name']; ?></td>
                                    <td><?php echo $row['record_id']; ?></td>
                                    <td><?php echo $row['description']; ?></td>
                                    <td><?php echo $row['created_at']; ?></td>

                                </tr>

                            <?php } ?>

                        </tbody>

                    </table>

                </div>

            </div>

        </div>
    </div>

</body>

</html>