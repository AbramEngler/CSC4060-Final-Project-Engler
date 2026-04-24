<?php
require 'C:/xampp/htdocs/project/config/db.php';
include('C:/xampp/htdocs/project/includes/header.php');

$message_id = isset($_GET['message_id']) ? intval($_GET['message_id']) : 0;

if ($message_id === 0) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Invalid thread.</div></div>";
    include('C:/xampp/htdocs/project/includes/footer.php');
    exit();
}

// *************************************************************************************
// HANDLE REPLY
// *************************************************************************************
if (isset($_POST['reply']) && isset($_SESSION['user_id'])) {

    $body = trim($_POST['body']);
    $parent_id = intval($_POST['parent_id']);
    $user_id = $_SESSION['user_id'];

    if ($body !== '') {

        // get forum_id from parent message
        $stmt = $conn->prepare("SELECT forum_id FROM messages WHERE message_id=?");
        $stmt->bind_param("i", $parent_id);
        $stmt->execute();
        $forum_id = $stmt->get_result()->fetch_assoc()['forum_id'];

        $stmt = $conn->prepare("
            INSERT INTO messages (parent_id, forum_id, user_id, subject, body, date_entered)
            VALUES (?, ?, ?, NULL, ?, NOW())
        ");
        $stmt->bind_param("iiis", $parent_id, $forum_id, $user_id, $body);
        $stmt->execute();
    }

    header("Location: thread.php?message_id=$message_id");
    exit();
}

// *************************************************************************************
// HANDLE VOTES
// *************************************************************************************
if (isset($_POST['vote']) && isset($_SESSION['user_id'])) {

    $msg_id = intval($_POST['msg_id']);
    $vote = intval($_POST['vote']);
    $user_id = $_SESSION['user_id'];

    $stmt = $conn->prepare("
        INSERT INTO votes (message_id, user_id, vote_type)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE vote_type=?
    ");
    $stmt->bind_param("iiii", $msg_id, $user_id, $vote, $vote);
    $stmt->execute();

    header("Location: thread.php?message_id=$message_id");
    exit();
}

// *************************************************************************************
// GET THREAD
// *************************************************************************************
$stmt = $conn->prepare("
    SELECT m.*, u.username,
           COALESCE(SUM(v.vote_type),0) as score
    FROM messages m
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN votes v ON m.message_id = v.message_id
    WHERE m.message_id=?
    GROUP BY m.message_id
");
$stmt->bind_param("i", $message_id);
$stmt->execute();
$thread = $stmt->get_result()->fetch_assoc();
$op_user_id = $thread['user_id'];

if (!$thread) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Thread not found.</div></div>";
    include('C:/xampp/htdocs/project/includes/footer.php');
    exit();
}

// *************************************************************************************
// THREAD SCORE
// *************************************************************************************
$stmt = $conn->prepare("
    SELECT COALESCE(SUM(vote_type),0) as score
    FROM votes v 
    WHERE v.message_id=?
");
$stmt->bind_param("i", $message_id);
$stmt->execute();
$score = $stmt->get_result()->fetch_assoc()['score'];

// *************************************************************************************
// GET ALL REPLIES
// *************************************************************************************
$stmt = $conn->prepare("
    SELECT m.*,
           u.username,
           COALESCE(v.score, 0) AS score
    FROM messages m
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN (
        SELECT message_id, SUM(vote_type) AS score
        FROM votes
        GROUP BY message_id
    ) v ON m.message_id = v.message_id
    WHERE m.parent_id IS NOT NULL
    ORDER BY m.date_entered ASC
");
$stmt->execute();
$result = $stmt->get_result();

$replies = [];
while ($row = $result->fetch_assoc()) {
    $replies[$row['parent_id']][] = $row;
}

// *************************************************************************************
// count replies 
function countReplies($parent_id, $replies) {
    if (!isset($replies[$parent_id])) return 0;

    $count = count($replies[$parent_id]);

    foreach ($replies[$parent_id] as $reply) {
        $count += countReplies($reply['message_id'], $replies);
    }

    return $count;
}

$totalReplies = countReplies($message_id, $replies);


// GET MESSAGE IMAGES
function getMessageMedia($conn, $message_id) {
    $stmt = $conn->prepare("
        SELECT file_path 
        FROM message_media 
        WHERE message_id = ?
    ");
    $stmt->bind_param("i", $message_id);
    $stmt->execute();
    return $stmt->get_result();
}

// *************************************************************************************
// RECURSIVE REPLY RENDER
// *************************************************************************************
function displayReplies($parent_id, $replies, $level = 0) {

    

    if (!isset($replies[$parent_id])) return;
    

    $collapseId = "children-$parent_id";

    if ($level >= 2) {
        echo "<div id='$collapseId' style='display:none;'>";
    } else {
        echo "<div id='$collapseId'>";
    }

    foreach ($replies[$parent_id] as $reply) {

    $shouldCollapse = ($level >= 2);

        echo "<div style='margin-left:" . ($level * 25) . "px' class='card mb-2'>";
        echo "<div class='card-body'>";

        // highlight OP
        echo "<p>" . nl2br(htmlspecialchars($reply['body'])) . "</p>";
            $isOP = ($reply['user_id'] == $GLOBALS['op_user_id']);

            echo "<small>";

            echo "<b>" . htmlspecialchars($reply['username']) . "</b>";

            if ($isOP) {
                echo " <span class='badge bg-info text-dark'>OP</span>";
            }

            echo " • " . $reply['date_entered'];

            echo "</small>";

            
        echo "<div class='mt-2'>";

        // collapse replies
        if (isset($replies[$reply['message_id']])) {

    echo "<button class='btn btn-sm btn-outline-secondary'
        onclick='toggleReplies(" . $reply['message_id'] . ", this)'>
        Show/Hide Replies
    </button>";
}
        // reply button
        if (isset($_SESSION['user_id'])) {
            echo "<button class='btn btn-sm btn-outline-primary'
                    onclick='toggleReplyForm(" . $reply['message_id'] . ")'>
                    Reply
                  </button>";
        }

        if (!isset($_SESSION['user_id'])) {
            echo " <strong>{$reply['score']}</strong> votes";
        }

        // voting 
        if (isset($_SESSION['user_id'])) { 
            echo "<form method='POST' style='display:inline; margin-left:10px;'> 
                <input type='hidden' name='msg_id' value='{$reply['message_id']}'> 
                <button name='vote' value='1' class='btn btn-success btn-sm'>⬆</button> </form>"; 
            
            echo " <strong>{$reply['score']}</strong> "; 
            
            echo "<form method='POST' style='display:inline;'> 
                <input type='hidden' name='msg_id' value='{$reply['message_id']}'> 
                <button name='vote' value='-1' class='btn btn-danger btn-sm'>⬇</button> </form>"; 
        } 
        
        echo "</div>";

        // reply form
        if (isset($_SESSION['user_id'])) {
            echo "
            <div id='reply-form-{$reply['message_id']}' style='display:none; margin-top:10px;'>
                <form method='POST'>
                    <input type='hidden' name='parent_id' value='{$reply['message_id']}'>
                    <textarea name='body' class='form-control mb-2' required></textarea>
                    <button class='btn btn-primary btn-sm' name='reply'>Post</button>
                </form>
            </div>";
        }

        echo "</div></div>";

        displayReplies($reply['message_id'], $replies, $level + 1);
    }

    echo "</div>";
}
?>

<!-- ************************************************************************************* -->
<!-- THREAD VIEW -->
<!-- ************************************************************************************* -->

<div class="container mt-4">

<a href="threads.php?forum_id=<?= $thread['forum_id'] ?>" class="btn btn-secondary mb-3">
← Back
</a>

<!-- ORIGINAL THREAD -->
<div class="card mb-3">
    <div class="card-body">
        <h3><?= htmlspecialchars($thread['subject']) ?></h3>
        <p><?= nl2br(htmlspecialchars($thread['body'])) ?></p>
        <?php
            $media = getMessageMedia($conn, $message_id);

            while ($img = $media->fetch_assoc()) {
                echo "<div class='mt-2'>";
                echo "<img src='/project/" . htmlspecialchars($img['file_path']) . "'
                    style='max-width:100%; border-radius:8px;'>";
                echo "</div>";
            }
        ?>

        <small>
            Posted by <b><?= htmlspecialchars($thread['username']) ?></b>
            on <?= $thread['date_entered'] ?>
        </small>

        <div class="mt-2">

            <?php if (isset($_SESSION['user_id'])): ?>

                <form method="POST" style="display:inline;">
                    <input type="hidden" name="msg_id" value="<?= $message_id ?>">
                    <button name="vote" value="1" class="btn btn-success btn-sm">⬆</button>
                </form>

                <strong><?= $score ?></strong>

                <form method="POST" style="display:inline;">
                    <input type="hidden" name="msg_id" value="<?= $message_id ?>">
                    <button name="vote" value="-1" class="btn btn-danger btn-sm">⬇</button>
                </form>

            <?php else: ?>

                <strong><?= $score ?></strong> votes

            <?php endif; ?>

        </div>
    </div>
</div>

<!-- MAIN REPLY -->
<?php if (isset($_SESSION['user_id'])): ?>
<div class="card mb-3">
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="parent_id" value="<?= $message_id ?>">
            <textarea name="body" class="form-control mb-2" placeholder='Write a reply...' required></textarea>
            <button class="btn btn-primary" name="reply">Reply</button>
        </form>
    </div>
</div>
<?php endif; ?>

<h5>Replies (<?= $totalReplies ?>)</h5>

<?php displayReplies($message_id, $replies); ?>

</div>

<!-- ************************************************************************************* -->
<!-- JS -->
<!-- ************************************************************************************* -->
<script>
function toggleReplyForm(id) {
    const el = document.getElementById('reply-form-' + id);
    el.style.display = (el.style.display === 'none') ? 'block' : 'none';
}

function toggleReplies(id, btn) {
    const el = document.getElementById('children-' + id);

    if (!el) return;

    if (el.style.display === 'none') {
        el.style.display = 'block';
        btn.innerText = "Hide Replies";
    } else {
        el.style.display = 'none';
        btn.innerText = "Show Replies";
    }
}
</script>

<?php include('C:/xampp/htdocs/project/includes/footer.php'); ?>