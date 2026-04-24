<?php
include('C:/xampp/htdocs/project/includes/header.php');
?>

<div class="text-center py-5">

    <h1 class="display-4 fw-bold">BattleThread</h1>

    <p class="lead mt-3">
        The battlefield doesn’t end in-game.  
        Join the discussion, share strategies, and connect with the Battlefield community.
    </p>

    <div class="mt-4">
        <a href="/project/threads/threads.php" class="btn btn-primary btn-lg me-2">
            Browse Threads
        </a>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <a href="/project/auth/register.php" class="btn btn-outline-light btn-lg">
                Join the Community
            </a>
        <?php endif; ?>
    </div>

</div>

<div class="row text-center mt-5">

    <div class="col-md-4">
        <h4>💬 Discuss</h4>
        <p class="text-home-small">
            Talk tactics, updates, and everything Battlefield with other players.
        </p>
    </div>

    <div class="col-md-4">
        <h4>🔥 Share</h4>
        <p class="text-home-small">
            Post clips, screenshots, and experiences from your battles.
        </p>
    </div>

    <div class="col-md-4">
        <h4>🏆 Compete</h4>
        <p class="text-home-small">
            Climb the ranks through votes and become a top contributor.
        </p>
    </div>

</div>

<?php
include('C:/xampp/htdocs/project/includes/footer.php');
?>