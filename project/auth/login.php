


<?php
//session_start();
require 'C:/xampp/htdocs/project/config/db.php';
include('C:/xampp/htdocs/project/includes/header.php');

if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        if (password_verify($password, $user['pass'])) {

            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];

            header("Location: ../index.php");
            exit();

        } else {
            $error = "Invalid password";
        }
    } else {
        echo "User not found";
    }
}

if (!empty($error)) echo "<p style='color:red;'>$error</p>";

?>


<!-- <h2>Login</h2> -->

<div class="row justify-content-center mt-5">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-body" style="background-color: rgb(198, 221, 223);">
                <h3 class="card-title mb-4" style="text-align: center; color:rgb(0, 0, 0);">Log In</h3>

                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="email" class="form-label" style="color:rgb(0, 0, 0);">Email</label>
                        <input type="email" class="form-control" name="email" id="email" required>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label" style="color:rgb(0, 0, 0);">Password</label>
                        <input type="password" class="form-control" name="password" id="password" required>
                    </div>

                    <button type="submit" name="login" class="btn btn-primary w-100" >Log In</button>
                </form>

            </div>
        </div>
    </div>
</div>


<?php
include('C:/xampp/htdocs/project/includes/footer.php');

?>