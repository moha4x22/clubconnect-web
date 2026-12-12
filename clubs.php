<?php
/* ==========================================================
   clubs.php - the club directory connected to MySQL
   1. SEARCH : the search form sends GET to this same page
   2. INSERT : the Add a new club form sends POST (action = add)
   3. DELETE : the Delete button of each row sends POST (action = delete)
   ========================================================== */
require "config.php";
require "classes.php";
$conn = connectDB();            // connect to the database

/* ---------- INSERT and DELETE (they run before any HTML is printed) ---------- */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $action = isset($_POST["action"]) ? $_POST["action"] : "";

  if ($action == "add") {
    // read the values from the form
    $name        = trim($_POST["name"]);
    $category    = $_POST["category"];
    $meets       = trim($_POST["meets"]);
    $members     = (int)$_POST["members"];
    $fee         = (float)$_POST["fee"];
    $description = trim($_POST["description"]);
    $categories  = array("Academic", "Culture", "Sports", "Volunteering");

    // check the values again in PHP (the user can switch JavaScript off)
    if (strlen($name) < 3 || strlen($name) > 60 || !in_array($category, $categories) ||
        $meets == "" || $description == "" || $members < 1 || $members > 500 || $fee < 0 || $fee > 50) {
      mysqli_close($conn);
      header("Location: clubs.php?msg=invalid#add");
      exit;
    }

    // clean the texts before I use them in SQL
    $nameSql = esc($conn, $name);
    $meetsSql = esc($conn, $meets);
    $descSql = esc($conn, $description);

    // the club name must be new, so I search for it first
    $check = runQuery($conn, "SELECT id FROM clubs WHERE name = '$nameSql'");
    if (mysqli_num_rows($check) > 0) {
      mysqli_close($conn);
      header("Location: clubs.php?msg=duplicate#add");
      exit;
    }

    // 3- specify SQL statement
    $sql = "INSERT INTO clubs (name, category, description, meets, members, fee) ";
    $sql .= "VALUES ('$nameSql', '$category', '$descSql', '$meetsSql', $members, $fee);";
    // 4- execute query
    runQuery($conn, $sql);
    // 5- close DB connection
    mysqli_close($conn);
    header("Location: clubs.php?msg=added");
    exit;
  }

  if ($action == "delete") {
    $id = (int)$_POST["club_id"];
    $sql = "DELETE FROM clubs WHERE id = $id";
    runQuery($conn, $sql);
    mysqli_close($conn);
    header("Location: clubs.php?msg=deleted");
    exit;
  }
}

/* ---------- SEARCH (SELECT) ---------- */
$text     = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$category = isset($_GET["category"]) ? $_GET["category"] : "";
$maxFee   = (isset($_GET["max_fee"]) && $_GET["max_fee"] !== "") ? (float)$_GET["max_fee"] : "";
$msg      = isset($_GET["msg"]) ? $_GET["msg"] : "";

$clubs = loadClubs($conn, $text, $category, $maxFee);      // array of Club objects (the result of the search)
$allClubs = loadClubs($conn, "", "", "");                  // all the clubs, to show the count
mysqli_close($conn);                                       // close DB connection

$pageTitle = "Clubs";
$pageDescription = "Directory of the student clubs at SQU, read from a MySQL database with search, add and delete.";
include "header.php";
?>
<h1 class="text-primary">Student clubs</h1>
<p class="lead">Browse the clubs at SQU. The table is read from the MySQL database by PHP. You can search it, add a new club and delete a club. All numbers are sample data.</p>

<?php showMessage($msg); ?>

<!-- Search form: GET, the results appear on this same page -->
<div class="card mb-3"><div class="card-body">
  <form method="get" action="clubs.php">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-4">
        <label for="clubSearch" class="form-label fw-bold">Search clubs</label>
        <input type="text" class="form-control" id="clubSearch" name="q" value="<?php echo e($text); ?>" placeholder="Name, activity or day">
      </div>
      <div class="col-6 col-md-3">
        <label for="clubCategory" class="form-label fw-bold">Category</label>
        <select class="form-select" id="clubCategory" name="category">
          <option value="">All categories</option>
<?php foreach (array("Academic", "Culture", "Sports", "Volunteering") as $cat) { ?>
          <option value="<?php echo $cat; ?>"<?php if ($category == $cat) { echo " selected"; } ?>><?php echo $cat; ?></option>
<?php } ?>
        </select>
      </div>
      <div class="col-6 col-md-2">
        <label for="clubFee" class="form-label fw-bold">Max fee (OMR)</label>
        <input type="number" class="form-control" id="clubFee" name="max_fee" min="0" max="50" step="0.5" value="<?php echo e($maxFee); ?>" placeholder="e.g. 5">
      </div>
      <div class="col-6 col-md-1 d-grid"><button type="submit" class="btn btn-primary">Search</button></div>
      <div class="col-6 col-md-2 d-grid"><a href="clubs.php" class="btn btn-outline-secondary">Show all</a></div>
    </div>
  </form>
</div></div>

<p class="text-muted">Showing <?php echo count($clubs); ?> of <?php echo count($allClubs); ?> clubs</p>
<?php showClubsTable($clubs); ?>

<!-- Add a club (INSERT) -->
<div class="card my-4" id="add">
  <div class="card-header bg-success text-white fw-bold">Add a new club</div>
  <div class="card-body">
    <form method="post" action="clubs.php" novalidate onsubmit="return checkForm(event)">
      <input type="hidden" name="action" value="add">
      <div class="row">
        <div class="col-12 col-md-6"><div class="mb-3">
          <label for="newName" class="form-label">Club name</label>
          <input type="text" class="form-control" id="newName" name="name" placeholder="e.g. Chess Club" required minlength="3" maxlength="60">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please enter the club name (at least 3 letters).</div>
        </div></div>
        <div class="col-12 col-md-6"><div class="mb-3">
          <label for="newCategory" class="form-label">Category</label>
          <select class="form-select" id="newCategory" name="category" required><option value="">Choose...</option><option value="Academic">Academic</option><option value="Culture">Culture</option><option value="Sports">Sports</option><option value="Volunteering">Volunteering</option></select>
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please choose a category.</div>
        </div></div>
      </div>
      <div class="row">
        <div class="col-12 col-md-4"><div class="mb-3">
          <label for="newMeets" class="form-label">Meeting days</label>
          <input type="text" class="form-control" id="newMeets" name="meets" placeholder="e.g. Sunday" required>
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please enter the meeting days.</div>
        </div></div>
        <div class="col-6 col-md-4"><div class="mb-3">
          <label for="newMembers" class="form-label">Number of members</label>
          <input type="number" class="form-control" id="newMembers" name="members" placeholder="e.g. 20" required min="1" max="500">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Enter a number from 1 to 500.</div>
        </div></div>
        <div class="col-6 col-md-4"><div class="mb-3">
          <label for="newFee" class="form-label">Yearly fee (OMR)</label>
          <input type="number" class="form-control" id="newFee" name="fee" placeholder="e.g. 3" required min="0" max="50" step="0.5" value="0">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Enter a fee from 0 to 50.</div>
        </div></div>
      </div>
      <div class="mb-3">
        <label for="newDescription" class="form-label">Description</label>
        <textarea class="form-control" id="newDescription" name="description" rows="2" placeholder="What does the club do?" required maxlength="200"></textarea>
        <div class="valid-feedback">Looks good!</div>
        <div class="invalid-feedback">Please describe the club.</div>
      </div>
      <button type="submit" class="btn btn-success me-2">Add club</button>
      <button type="reset" class="btn btn-outline-secondary">Clear</button>
    </form>
  </div>
</div>

<h2 class="h3 text-primary">Club profiles</h2>
<div class="row g-3 mb-4">
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-coding.png" class="card-img-top" alt="Code brackets symbol for the Coding Club" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Coding Club</h3><p class="card-text">For students who like building things with code. Beginners are welcome.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Academic</li><li><strong>Meets:</strong> Sunday and Thursday</li></ul></div></div></div>
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-debate.png" class="card-img-top" alt="Two speech bubbles for the Debate Club" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Debate Club</h3><p class="card-text">Practise speaking with confidence and learn to build a strong argument.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Academic</li><li><strong>Meets:</strong> Monday</li></ul></div></div></div>
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-photography.png" class="card-img-top" alt="Camera symbol for the Photography Club" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Photography Club</h3><p class="card-text">Capture campus life through photos and short videos.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Culture</li><li><strong>Meets:</strong> Monday and Wednesday</li></ul></div></div></div>
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-art.png" class="card-img-top" alt="Painter palette symbol for the Art Club" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Art Club</h3><p class="card-text">A relaxed space to draw, paint and show your work.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Culture</li><li><strong>Meets:</strong> Tuesday</li></ul></div></div></div>
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-football.png" class="card-img-top" alt="Football symbol for the Football Club" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Football Club</h3><p class="card-text">Weekly training and friendly matches for all skill levels.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Sports</li><li><strong>Meets:</strong> Tuesday</li></ul></div></div></div>
  <div class="col-12 col-md-6 col-lg-4"><div class="card h-100">
    <img src="images/club-volunteer.png" class="card-img-top" alt="Heart symbol for the Volunteer Group" width="480" height="320">
    <div class="card-body"><h3 class="card-title h5">Volunteer Group</h3><p class="card-text">Give your time to help the campus and the community.</p>
    <ul class="list-unstyled mb-0 small"><li><strong>Category:</strong> Volunteering</li><li><strong>Meets:</strong> Wednesday and Thursday</li></ul></div></div></div>
</div>
<?php include "footer.php"; ?>
