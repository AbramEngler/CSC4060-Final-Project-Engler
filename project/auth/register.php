



<?php 
    require 'C:/xampp/htdocs/project/config/db.php';
    include('C:/xampp/htdocs/project/includes/header.php');

    if (isset($_POST['submit'])) 
        {
            $username = $_POST['username'];
            $email = $_POST['email'];
            $first = $_POST['first_name'];
            $last = $_POST['last_name'];
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

            $sql = "INSERT INTO users (username, email, first_name, last_name, pass)
                    VALUES (?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssss", $username, $email, $first, $last, $password);
            if ($stmt->execute()) 
            {
                echo "User registered successfully!";
            } 
            
            else 
            {
                echo "Error: " . $stmt->error;
            }
        }

?>

<!-- <h2>Register Account</h2> -->

<div class="row justify-content-center mt-5">
    <div class="col-md-6">
        <div class="card shadow">
            <div class="card-body" style="background-color: rgb(198, 221, 223);">
                <h3 class="card-title mb-4" style="text-align: center; color:rgb(0, 0, 0);">Register Account</h3>

                <?php if (!empty($message)): ?>
                    <div class="alert <?php echo strpos($message,'Error')===false ? 'alert-success' : 'alert-danger'; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label" style="color:rgb(0, 0, 0);">Username</label>
                        <input type="text" class="form-control" name="username" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="color:rgb(0, 0, 0);">Email</label>
                        <input type="email" class="form-control" name="email" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="color:rgb(0, 0, 0);">First Name</label>
                        <input type="text" class="form-control" name="first_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="color:rgb(0, 0, 0);">Last Name</label>
                        <input type="text" class="form-control" name="last_name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" style="color:rgb(0, 0, 0);">Password</label>
                        <input type="password" class="form-control" name="password" required>
                    </div>

                    <button type="submit" name="submit" class="btn btn-success w-100">Register</button>
                </form>

            </div>
        </div>
    </div>
</div>


<?php
    include('C:/xampp/htdocs/project/includes/footer.php');
?>