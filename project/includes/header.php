
<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<<!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
    body {
        background-color: rgb(55, 65, 64);
        color: #e9ecef;
    }

    .card {
    background-color: rgb(198, 221, 223);
    color: #2c3938;
    border: 1px solid #3f4a49;
    }

    .card a {
        color: rgb(55, 65, 64);
        text-decoration: none;
    }

    .card a:hover {
        color: #75bfff;
    }

    .text-muted {
        color: #5e7a77 !important;
    }

    .text-home-small {
        color: rgb(198, 221, 223) !important;
    }

    .navbar {
        border-bottom: 1px solid #1f2a2a;
    }

    .text-center.py-5 {
    background: linear-gradient(145deg, #2f3b3a, #3a4746);
    border-radius: 12px;
    padding: 60px 20px;
}


    </style>

    <meta charset="utf-8">
    <title>BattleThread</title>

</head>
<body style="background-color: rgb(55, 65, 64);">

<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand" href="/project/index.php">BattleThread</a>

        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link text-light" href="/project/index.php">Home</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link text-light" href="/project/threads/threads.php">Threads</a>
                </li>
            </ul>

            <ul class="navbar-nav">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item">
                        <span class="nav-link text-light">
                            Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>
                        </span>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/project/auth/logout.php">Logout</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="/project/auth/login.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="/project/auth/register.php">Register</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container mt-4">

<style>
.reply-container {
    position: relative;
    padding-left: 18px;
    margin-left: 10px;
    border-left: 2px solid #dee2e6; 
}

.reply-card {
    margin-top: 8px;
}

.reply-meta {
    font-size: 0.85rem;
    color: #6c757d;
}
</style>