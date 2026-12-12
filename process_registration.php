<?php
/* process_registration.php - gets the Register for an event form (POST), saves it in the table
   registrations and shows the result that I read with SELECT. */
require "config.php";
require "classes.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  header("Location: events.php#register");
  exit;
}
$conn = connectDB();            // connect to the database

// read the values from the form
$name       = trim($_POST["reg_name"]);
$email      = trim($_POST["reg_email"]);
$studentId  = trim($_POST["reg_id"]);
$eventId    = (int)$_POST["event_id"];
$attendance = $_POST["attendance"];
$guests     = (int)$_POST["guests"];
$reminder   = isset($_POST["reminder"]) ? implode(", ", $_POST["reminder"]) : "";
$needs      = trim($_POST["needs"]);

// check the values again in PHP
$errors = array();
if ($name == "" || strlen($name) > 80) {
  $errors[] = "Please enter your full name.";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $errors[] = "Please enter a valid e-mail address.";
}
if (!preg_match("/^[0-9]{6}$/", $studentId)) {
  $errors[] = "The student ID must be exactly 6 digits.";
}
if ($attendance != "participant" && $attendance != "helper" && $attendance != "visitor") {
  $errors[] = "Please choose how you will attend.";
}
if ($guests < 0 || $guests > 3) {
  $errors[] = "The number of guests must be from 0 to 3.";
}
if (strlen($needs) > 200) {
  $errors[] = "The comments must be 200 characters or less.";
}

// the event must be in the events table
$result = runQuery($conn, "SELECT id FROM events WHERE id = $eventId");
if (mysqli_num_rows($result) != 1) {
  $errors[] = "Please choose an event from the list.";
}

$pageTitle = "Registration saved";
$pageDescription = "Result of the event registration.";
include "header.php";
if (count($errors) > 0) {
  mysqli_close($conn);
  showErrors($errors, "events.php#register", "Back to the form");
}

// INSERT
$nameSql = esc($conn, $name);
$emailSql = esc($conn, $email);
$reminderSql = esc($conn, $reminder);
$needsSql = esc($conn, $needs);
// 3- specify SQL statement
$sql = "INSERT INTO registrations (event_id, full_name, email, student_id, attendance, guests, reminder, needs) ";
$sql .= "VALUES ($eventId, '$nameSql', '$emailSql', '$studentId', '$attendance', $guests, '$reminderSql', '$needsSql');";
// 4- execute query
runQuery($conn, $sql);
$newId = mysqli_insert_id($conn);

// SELECT the saved registration with the event and the club (a JOIN of 3 tables)
$sql = "SELECT r.full_name, r.email, r.student_id, e.title, e.event_date, e.event_time, e.place, c.name AS club, ";
$sql .= "r.attendance, r.guests, r.reminder, r.needs, r.created_at ";
$sql .= "FROM registrations r JOIN events e ON r.event_id = e.id JOIN clubs c ON e.club_id = c.id WHERE r.id = $newId";
$result = runQuery($conn, $sql);
$row = mysqli_fetch_assoc($result);

// SELECT how many places are used in this event (every registration is 1 person + his guests)
$sql = "SELECT e.seats, COUNT(r.id) AS people, COALESCE(SUM(r.guests), 0) AS guests ";
$sql .= "FROM events e LEFT JOIN registrations r ON r.event_id = e.id WHERE e.id = $eventId GROUP BY e.id";
$result = runQuery($conn, $sql);
$count = mysqli_fetch_assoc($result);
mysqli_close($conn);            // 5- close DB connection

$used = $count["people"] + $count["guests"];
$left = $count["seats"] - $used;
?>
<h1 class="text-success">Registration saved</h1>
<p class="lead">Thank you, <strong><?php echo e($row["full_name"]); ?></strong>. You are registered for <strong><?php echo e($row["title"]); ?></strong>.</p>
<?php
showDetailsTable("Table 1: Your registration (read back from the database)", array(
  "Full name"   => $row["full_name"],
  "E-mail"      => $row["email"],
  "Student ID"  => $row["student_id"],
  "Event"       => $row["title"],
  "Organised by" => $row["club"],
  "Date and time" => date("l d/m/Y", strtotime($row["event_date"])) . " at " . date("g:i A", strtotime($row["event_time"])),
  "Place"       => $row["place"],
  "You attend as" => ucfirst($row["attendance"]),
  "Guests"      => $row["guests"],
  "Reminder by" => $row["reminder"] == "" ? "No reminder" : $row["reminder"],
  "Comments"    => $row["needs"] == "" ? "None" : $row["needs"]
));
showDetailsTable("Table 2: Places for this event", array(
  "Total seats"      => $count["seats"],
  "Places used (people and guests)" => $used,
  "Places left"      => $left < 0 ? "0 (the event is full)" : $left
));
?>
<a href="events.php#register" class="btn btn-primary me-2">Register for another event</a><a href="events.php" class="btn btn-outline-secondary">Back to the events</a>
<?php include "footer.php"; ?>
