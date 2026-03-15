<?php
session_start();



$name = $email = $password  = "";
$nameErr = $emailErr = $passwordErr   = "";

// validation 

if ($_SERVER["REQUEST_METHOD"] === "POST"  && isset($_POST["register"])) {

    // name validation 
    if (empty($_POST["name"])) {
        $nameErr = "Name is required";
    } else {
        $name = test_input($_POST["name"]);

        if (strlen($_POST["name"]) < 3) {
            $nameErr = "Minmum 3 character is required";
        } else if (!preg_match("/^[A-Za-z ]+$/", $name)) {
            $nameErr =  "Name must contain only letters and spaces";
        }
    }


    // email validation 
    if (empty($_POST["email"])) {
        $emailErr = "Eamil is required";
    } else {
        $email = test_input($_POST["email"]);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !preg_match('/@(gmail\.com|googlemail\.com)$/', $email)) {
            $emailErr = "Invalid Gmail email format";
        }
    }


    //password validation
    if (empty(trim($_POST["password"]))) {
        $passwordErr = "password is required";
    } else {
        $password = test_input($_POST["password"]);
        // below is for hasing the password 
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        if (!preg_match("/^(?=.*\d)(?=.*[a-z])(?=.*[A-Z])(?!.*\s).{8,}$/", $password)) {
            $passwordErr = "Password must be at least 8 chars, include upper, lower, number, and must not contain spaces in between";
        }
    }


    // database logic
    if (
        empty($nameErr) && empty($emailErr) && empty($passwordErr)
    ) {
        $conn = new mysqli('localhost', "root", "MagentoA@999", "oop_ecommerce");
        if ($conn->connect_error) {
            header("Location: register.php");

            exit;
        }

        // duplicate check from register
        $stmt = $conn->prepare("select user_id from users where email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $emailErr = "Email already registered!";
        } else {




            // INSERT
            $sql = "INSERT INTO users (name,email,password)
                    VALUES ('$name','$email','$hashedPassword')";

            if ($conn->query($sql)) {


                // ✅ IMPORTANT PART (SESSION COMPATIBILITY)
                $_SESSION["user"] = $conn->insert_id; // SAME KEY AS LOGIN

                header("Location: dashboard.php");
                exit;
            }



            $conn->close();
        }
    }
}


function test_input($data)
{
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}



?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="css/register.css">
    <title>Register</title>
</head>

<body>




    <div class="form-container">
        <h4 style="text-align:center">E-commerce-Oops</h4>
        <form method="post" novalidate>
            <label>
                Name:<span style="color:red">*<?php echo $nameErr ?></span>
                <input
                    type="text"
                    name="name"
                    value="<?php echo $name ?>">
            </label>

            <br><br>

            <label>
                Email:<span style="color:red">*<?php echo $emailErr  ?></span>
                <input
                    type="text"
                    name="email"
                    value="<?php echo $email ?>">
            </label>

            <br><br>


            <label>
                Password:<span style="color:red">*<?php echo $passwordErr  ?></span>
                <input
                    type="text"
                    name="password"
                    value="<?php echo $password ?>">
            </label>



            <br><br>
            <button type="submit" name="register">Register</button>
            <a href="login.php" class="button-link">Login</a>
        </form>
    </div>

</body>

</html>