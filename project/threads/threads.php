<?php
require 'C:/xampp/htdocs/project/config/db.php';
include('C:/xampp/htdocs/project/includes/header.php');

$forum_id = isset($_GET['forum_id']) ? intval($_GET['forum_id']) : 0;
$message_id = isset($_GET['message_id']) ? intval($_GET['message_id']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'new';

// *************************************************************************************=
// CASE 1: SHOW ALL FORUM BOARDS
// *************************************************************************************=
if ($forum_id === 0 && $message_id === 0) {

    $result = $conn->query("SELECT * FROM forums ORDER BY forum_id ASC");


    echo "<div class='container mt-4'>";
    
    echo "<h2 class='mb-4'>Forum Boards</h2>";
    echo "<div class='row'>";

    while ($row = $result->fetch_assoc()) {

        echo "
        <div class='col-md-4 mb-3'>
            <div class='card h-100 shadow-sm'>
                <div class='card-body'>
                    <h5 class='card-title'>
                        <a href='threads.php?forum_id={$row['forum_id']}' style='text-decoration:none;'>
                            " . htmlspecialchars($row['name']) . "
                        </a>
                    </h5>
                    <p class='card-text text-muted'>
                        Click to view threads
                    </p>
                </div>
            </div>
        </div>
        ";
    }

echo "</div></div>";

    while ($row = $result->fetch_assoc()) {
        echo "<a href='threads.php?forum_id={$row['forum_id']}' 
                class='list-group-item list-group-item-action'>";
        echo "<strong>" . htmlspecialchars($row['name']) . "</strong>";
        echo "</a>";
    }

    echo "</div>";
    echo "</div>";

    include('C:/xampp/htdocs/project/includes/footer.php');
    exit();
}

// *************************************************************************************
// CASE 2: SHOW THREADS IN A FORUM
// *************************************************************************************
if ($forum_id > 0 && $message_id === 0) {

$stmt = $conn->prepare("SELECT name FROM forums WHERE forum_id = ?");
$stmt->bind_param("i", $forum_id);
$stmt->execute();
$forum = $stmt->get_result()->fetch_assoc();

$forum_name = $forum ? $forum['name'] : 'Forum';

$orderBy = "m.date_entered DESC"; // default = new

if ($sort === "top") {
    $orderBy = "score DESC";
} 

elseif ($sort === "hot") {
    $orderBy = "(score / POW(GREATEST(TIMESTAMPDIFF(HOUR, m.date_entered, NOW()), 2), 1.5)) DESC";
}

    $stmt = $conn->prepare("
    SELECT m.*, u.username,
           COALESCE(v.score, 0) AS score,
           (SELECT COUNT(*) 
            FROM messages m2 
            WHERE m2.parent_id = m.message_id) AS reply_count
    FROM messages m
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN (
        SELECT message_id, SUM(vote_type) AS score
        FROM votes
        GROUP BY message_id
    ) v ON m.message_id = v.message_id
    WHERE m.forum_id = ? AND m.parent_id IS NULL
    GROUP BY m.message_id
    ORDER BY $orderBy
");

    $stmt->bind_param("i", $forum_id);
    $stmt->execute();
    $threads = $stmt->get_result();

    echo "<div class='container mt-4'>";

    echo "<a href='threads.php' class='btn btn-secondary mb-3'>← Back to Forums</a>";

    echo "<h2 class='mb-4'>" . htmlspecialchars($forum_name) . "</h2>";

    // *************************************************************************************
    // CREATE THREAD BUTTON
    // *************************************************************************************
    
    echo "<div class='mb-3'>

    <a href='threads.php?forum_id=$forum_id&sort=new' class='btn btn-info btn-sm'>
        New
    </a>

    <a href='threads.php?forum_id=$forum_id&sort=top' class='btn btn-info btn-sm'>
        Top
    </a>

    <a href='threads.php?forum_id=$forum_id&sort=hot' class='btn btn-info btn-sm'>
        Hot
    </a>

</div>";
    
    if (isset($_SESSION['user_id'])) {
        echo "<button class='btn btn-primary mb-3' onclick='toggleThreadForm()'>
                + Create Post
              </button>";

        echo "
        <div id='thread-form' style='display:none;' class='card mb-4'>
            <div class='card-body'>
                <form method='POST' enctype='multipart/form-data'>
                    <input type='text' name='subject' class='form-control mb-2' placeholder='Thread title' required>

                    <textarea name='body' class='form-control mb-2' placeholder='Write post body...' required></textarea>

                    <input type='file' name='images[]' class='form-control mb-2' multiple accept='image/*'>

                    <button type='submit' name='create_thread' class='btn btn-success'>Post</button>
                </form>
            </div>
        </div>
        ";
    }

    // *************************************************************************************
    // HANDLE CREATE THREAD
    // *************************************************************************************
    if (isset($_POST['create_thread']) && isset($_SESSION['user_id'])) {

    $subject = trim($_POST['subject']);
    $body = trim($_POST['body']);
    $user_id = $_SESSION['user_id'];

    if ($subject !== '' && $body !== '') {

        //Insert thread first
        $stmt = $conn->prepare("
            INSERT INTO messages (parent_id, forum_id, user_id, subject, body, date_entered)
            VALUES (NULL, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("iiss", $forum_id, $user_id, $subject, $body);
        $stmt->execute();

        $message_id = $conn->insert_id;

        //Handle image uploads
        if (!empty($_FILES['images']['name'][0])) {

            foreach ($_FILES['images']['tmp_name'] as $i => $tmpName) {

                if ($_FILES['images']['error'][$i] === 0) {

                    $original = $_FILES['images']['name'][$i];
                    $clean = preg_replace('/[^a-zA-Z0-9._-]/', '_', $original);

                    $fileName = time() . "_" . $clean;
                    
                    $uploadDir = "C:/xampp/htdocs/project/uploads/";
                    $targetPath = $uploadDir . $fileName;

                    // web path
                    $dbPath = "uploads/" . $fileName;

                    move_uploaded_file($tmpName, $targetPath);

                    //store image in media table
                    $stmt = $conn->prepare("
                    INSERT INTO message_media (message_id, media_type, file_path)
                    VALUES (?, 'image', ?)
                    ");
                    $stmt->bind_param("is", $message_id, $dbPath);
                    $stmt->execute();
                }
            }
        }
    }

    header("Location: threads.php?forum_id=$forum_id");
    exit();
}

    // *************************************************************************************
    // DISPLAY THREADS
    // *************************************************************************************
    while ($row = $threads->fetch_assoc()) {

        echo "<div class='card mb-3'>";
        echo "<div class='card-body'>";

        //display post name 
        echo "<h5>
                <a href='thread.php?message_id={$row['message_id']}'>
                    " . htmlspecialchars($row['subject']) . "
                </a>
              </h5>";

        echo "<p>" . nl2br(htmlspecialchars(substr($row['body'], 0, 150))) . "...</p>";

        //display date posted
        echo "<small class='text-muted'>
        " . htmlspecialchars($row['username']) . " • " . 
        date("M j, Y", strtotime($row['date_entered'])) . "
      </small>";

        echo "<div class='mt-2 text-muted'>";

        //display votes and replies 
        echo "<strong>{$row['score']}</strong> votes • ";
        echo "<strong>{$row['reply_count']}</strong> replies";

        echo "</div>";

        echo "</div></div>";
    }

    echo "</div>";

    include('C:/xampp/htdocs/project/includes/footer.php');
    exit();
}
?>


<?php include('C:/xampp/htdocs/project/includes/footer.php'); ?>