<?php
/* ==========================================================
   events.php - the event calendar connected to MySQL
   SEARCH (GET), INSERT (POST) and the registration form
   (the registration form sends POST to process_registration.php)
   ========================================================== */
require "config.php";
require "classes.php";
$conn = connectDB();            // connect to the database

/* ---------- INSERT a new event ---------- */
if ($_SERVER["REQUEST_METHOD"] == "POST") {
  $title  = trim($_POST["title"]);
  $date   = $_POST["date"];
  $time   = $_POST["time"];
  $clubId = (int)$_POST["club_id"];
  $place  = trim($_POST["place"]);
  $seats  = (int)$_POST["seats"];

  // the club must be in the clubs table
  $result = runQuery($conn, "SELECT id FROM clubs WHERE id = $clubId");
  $clubExists = (mysqli_num_rows($result) == 1);

  // check the date (2026-11-30) and the time (17:30)
  $validDate = false;
  if (preg_match("/^\d{4}-\d{2}-\d{2}$/", $date)) {
    $parts = explode("-", $date);
    $validDate = checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0]);
  }
  $validTime = (preg_match("/^([01]\d|2[0-3]):[0-5]\d$/", $time) == 1);

  if (strlen($title) < 3 || strlen($title) > 100 || !$validDate || !$validTime ||
      !$clubExists || $place == "" || strlen($place) > 60 || $seats < 1 || $seats > 500) {
    mysqli_close($conn);
    header("Location: events.php?msg=invalid#add");
    exit;
  }

  $titleSql = esc($conn, $title);
  $placeSql = esc($conn, $place);
  $time = $time . ":00";

  // 3- specify SQL statement
  $sql = "INSERT INTO events (title, event_date, event_time, club_id, place, seats) ";
  $sql .= "VALUES ('$titleSql', '$date', '$time', $clubId, '$placeSql', $seats);";
  // 4- execute query
  runQuery($conn, $sql);
  // 5- close DB connection
  mysqli_close($conn);
  header("Location: events.php?msg=added");
  exit;
}

/* ---------- SEARCH (SELECT) ---------- */
$text   = isset($_GET["q"]) ? trim($_GET["q"]) : "";
$clubId = isset($_GET["club_id"]) ? $_GET["club_id"] : "";
$msg    = isset($_GET["msg"]) ? $_GET["msg"] : "";

$events    = loadEvents($conn, $text, $clubId);     // array of ClubEvent objects (the result of the search)
$allEvents = loadEvents($conn, "", "");             // all the events
$clubs     = loadClubs($conn, "", "", "");          // for the drop-down lists
mysqli_close($conn);                                // close DB connection

$pageTitle = "Events";
$pageDescription = "Upcoming student club events read from a MySQL database, with search, add and registration.";
include "header.php";
?>
<h1 class="text-primary">Upcoming events</h1>
<p class="lead">These events are organised by the student clubs. The table is read from the MySQL database by PHP. You can search it, add an event and register. Dates, places and seats are sample data.</p>

<?php showMessage($msg); ?>

<div class="card mb-3"><div class="card-body">
  <form method="get" action="events.php">
    <div class="row g-2 align-items-end">
      <div class="col-12 col-md-5">
        <label for="eventSearch" class="form-label fw-bold">Search events</label>
        <input type="text" class="form-control" id="eventSearch" name="q" value="<?php echo e($text); ?>" placeholder="Event name, club or place">
      </div>
      <div class="col-12 col-md-3">
        <label for="eventClub" class="form-label fw-bold">Club</label>
        <select class="form-select" id="eventClub" name="club_id">
          <option value="">All clubs</option>
<?php foreach ($clubs as $c) { ?>
          <option value="<?php echo $c->getId(); ?>"<?php if ($clubId == $c->getId()) { echo " selected"; } ?>><?php echo e($c->getName()); ?></option>
<?php } ?>
        </select>
      </div>
      <div class="col-6 col-md-2 d-grid"><button type="submit" class="btn btn-primary">Search</button></div>
      <div class="col-6 col-md-2 d-grid"><a href="events.php" class="btn btn-outline-secondary">Show all</a></div>
    </div>
  </form>
</div></div>

<p class="text-muted">Showing <?php echo count($events); ?> of <?php echo count($allEvents); ?> events</p>
<?php showEventsTable($events); ?>

<div class="card my-4" id="add">
  <div class="card-header bg-success text-white fw-bold">Add a new event</div>
  <div class="card-body">
    <form method="post" action="events.php" novalidate onsubmit="return checkForm(event)">
      <div class="row">
        <div class="col-12 col-md-6"><div class="mb-3">
          <label for="evTitle" class="form-label">Event name</label>
          <input type="text" class="form-control" id="evTitle" name="title" placeholder="e.g. Chess Tournament" required minlength="3" maxlength="100">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please enter the event name.</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="mb-3">
          <label for="evDate" class="form-label">Date</label>
          <input type="date" class="form-control" id="evDate" name="date" required>
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please choose a date.</div>
        </div></div>
        <div class="col-6 col-md-3"><div class="mb-3">
          <label for="evTime" class="form-label">Time</label>
          <input type="time" class="form-control" id="evTime" name="time" required>
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please choose a time.</div>
        </div></div>
      </div>
      <div class="row">
        <div class="col-12 col-md-4"><div class="mb-3">
          <label for="evClub" class="form-label">Club</label>
          <select class="form-select" id="evClub" name="club_id" required>
            <option value="">Choose...</option>
<?php foreach ($clubs as $c) { ?>
            <option value="<?php echo $c->getId(); ?>"><?php echo e($c->getName()); ?></option>
<?php } ?>
          </select>
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please choose a club.</div>
        </div></div>
        <div class="col-6 col-md-4"><div class="mb-3">
          <label for="evPlace" class="form-label">Place</label>
          <input type="text" class="form-control" id="evPlace" name="place" placeholder="e.g. Main Hall" required maxlength="60">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Please enter the place.</div>
        </div></div>
        <div class="col-6 col-md-4"><div class="mb-3">
          <label for="evSeats" class="form-label">Seats</label>
          <input type="number" class="form-control" id="evSeats" name="seats" placeholder="e.g. 30" required min="1" max="500">
          <div class="valid-feedback">Looks good!</div>
          <div class="invalid-feedback">Enter a number from 1 to 500.</div>
        </div></div>
      </div>
      <button type="submit" class="btn btn-success me-2">Add event</button>
      <button type="reset" class="btn btn-outline-secondary">Clear</button>
    </form>
  </div>
</div>

<h2 class="h3 text-primary mt-4">Weekly schedule</h2>
<div class="table-responsive">
<table class="table table-bordered text-center align-middle">
  <caption class="caption-top fw-bold text-primary">Table 3: Weekly meeting schedule (sample data)</caption>
  <thead class="table-dark">
    <tr><th rowspan="2" class="align-middle">Day</th><th colspan="3">Meeting time</th></tr>
    <tr><th>4:00 - 5:00 PM</th><th>5:00 - 6:00 PM</th><th>6:00 - 7:00 PM</th></tr>
  </thead>
  <tbody>
    <tr><th>Sunday</th><td colspan="2" class="table-primary">Coding Club</td><td class="table-light text-muted fst-italic">No meeting</td></tr>
    <tr><th>Monday</th><td class="table-info">Photography Club</td><td colspan="2" class="table-primary">Debate Club</td></tr>
    <tr><th>Tuesday</th><td colspan="2" class="table-success">Football Club</td><td class="table-info">Art Club</td></tr>
    <tr><th>Wednesday</th><td class="table-info">Photography Club</td><td rowspan="2" class="table-warning">Volunteer Group (Wednesday and Thursday)</td><td class="table-light text-muted fst-italic">No meeting</td></tr>
    <tr><th>Thursday</th><td class="table-primary">Coding workshop</td><td class="table-light text-muted fst-italic">No meeting</td></tr>
  </tbody>
  <tfoot class="table-secondary"><tr><td colspan="4">Meetings are held on the main campus.</td></tr></tfoot>
</table>
</div>

<h2 class="h3 text-primary mt-4" id="register">Register for an event</h2>
<p>Choose an event and tell us how you will attend. Your answers are saved in the database.</p>
<form action="process_registration.php" method="post" novalidate onsubmit="return checkForm(event)" class="card card-body mb-4">
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="regName" class="form-label">Full name</label>
      <input type="text" class="form-control" id="regName" name="reg_name" placeholder="Your full name" required maxlength="80">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please enter your full name.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="regEmail" class="form-label">University email</label>
      <input type="email" class="form-control" id="regEmail" name="reg_email" placeholder="s123456@student.squ.edu.om" required>
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please enter a valid email address.</div>
    </div></div>
  </div>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="regId" class="form-label">Student ID</label>
      <input type="text" class="form-control" id="regId" name="reg_id" placeholder="6 digits" required pattern="[0-9]{6}">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">The student ID must be 6 digits.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="regEvent" class="form-label">Event</label>
      <select class="form-select" id="regEvent" name="event_id" required>
        <option value="">Choose...</option>
<?php foreach ($allEvents as $ev) { ?>
        <option value="<?php echo $ev->getId(); ?>"><?php echo e($ev->getTitle()); ?> (<?php echo date("d/m/Y", strtotime($ev->getDate())); ?>)</option>
<?php } ?>
      </select>
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please choose an event.</div>
    </div></div>
  </div>
  <div class="mb-3"><div class="form-label">How will you attend?</div>
    <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="attendance" id="att1" value="participant" checked><label class="form-check-label" for="att1">Participant</label></div>
    <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="attendance" id="att2" value="helper"><label class="form-check-label" for="att2">Helper</label></div>
    <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="attendance" id="att3" value="visitor"><label class="form-check-label" for="att3">Visitor</label></div>
  </div>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="regGuests" class="form-label">Number of guests (0 to 3)</label>
      <input type="number" class="form-control" id="regGuests" name="guests" placeholder="0" required min="0" max="3" value="0">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Enter a number from 0 to 3.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3"><div class="form-label">Send me a reminder by</div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="reminder[]" id="rem0" value="email"><label class="form-check-label" for="rem0">Email</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="reminder[]" id="rem1" value="sms"><label class="form-check-label" for="rem1">SMS</label></div>
    </div></div>
  </div>
  <div class="mb-3">
    <label for="regNeeds" class="form-label">Special needs or comments (optional)</label>
    <textarea class="form-control" id="regNeeds" name="needs" rows="3" maxlength="200"></textarea>
  </div>
  <div><button type="submit" class="btn btn-primary me-2">Register</button><button type="reset" class="btn btn-outline-secondary">Clear form</button></div>
</form>

<?php include "footer.php"; ?>
