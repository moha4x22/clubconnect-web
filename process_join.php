<?php
/* process_join.php - gets the Join form (POST), checks it, saves it in the table members (INSERT)
   and shows the saved record (SELECT with a JOIN). */
require "config.php";
require "classes.php";

// if somebody opens this page without sending the form, send him back to the form
if ($_SERVER["REQUEST_METHOD"] != "POST") {
  header("Location: join.php");
  exit;
}
$conn = connectDB();            // 1- and 2- connect to the database

// read the values from the form
$name       = trim($_POST["full_name"]);
$studentId  = trim($_POST["student_id"]);
$email      = trim($_POST["email"]);
$password   = $_POST["password"];
$confirm    = $_POST["confirm_password"];
$college    = trim($_POST["college"]);
$level      = $_POST["level"];
$clubId     = (int)$_POST["club_id"];
$interests  = isset($_POST["interest"]) ? implode(", ", $_POST["interest"]) : "";   // implode: array to text
$motivation = trim($_POST["motivation"]);
$agree      = isset($_POST["agree_rules"]);

// check the values again in PHP (the same rules as join.js)
$errors = array();
if (!preg_match("/^[A-Za-z\x{0600}-\x{06FF}]{2,}(?:[ '\-][A-Za-z\x{0600}-\x{06FF}]{2,})+$/u", $name)) {
  $errors[] = "The full name must be at least two words with letters only.";
}
if (!preg_match("/^[0-9]{6}$/", $studentId)) {
  $errors[] = "The student ID must be exactly 6 digits.";
}
if (!preg_match("/^[a-z0-9._%+-]+@(student\.)?squ\.edu\.om$/i", $email)) {
  $errors[] = "The e-mail must be an SQU e-mail.";
}
if (!preg_match("/^(?=.*[A-Za-z])(?=.*\d).{8,20}$/", $password)) {
  $errors[] = "The password must have 8 to 20 characters with at least one letter and one digit.";
}
if ($password != $confirm) {
  $errors[] = "The two passwords are not the same.";
}
if ($college == "" || strlen($college) > 60) {
  $errors[] = "Please choose a college.";
}
if ($level != "undergraduate" && $level != "postgraduate") {
  $errors[] = "Please choose a study level.";
}
if (strlen($motivation) < 20 || strlen($motivation) > 300) {
  $errors[] = "The reason must have 20 to 300 characters.";
}
if (!$agree) {
  $errors[] = "You must agree to follow the club rules.";
}

// the club must be in the clubs table
$result = runQuery($conn, "SELECT id FROM clubs WHERE id = $clubId");
if (mysqli_num_rows($result) != 1) {
  $errors[] = "Please choose a club from the list.";
}

// the student ID and the e-mail must be new, so I search for them first
$idSql = esc($conn, $studentId);
$emailSql = esc($conn, $email);
$result = runQuery($conn, "SELECT id FROM members WHERE student_id = '$idSql' OR email = '$emailSql'");
if (mysqli_num_rows($result) > 0) {
  $errors[] = "This student ID or e-mail has already sent a request.";
}

$pageTitle = "Request sent";
$pageDescription = "Result of the membership request.";
include "header.php";
if (count($errors) > 0) {
  mysqli_close($conn);
  showErrors($errors, "join.php", "Back to the form");
}

// INSERT the new member. I save the password as a hash, not as plain text.
$hash = password_hash($password, PASSWORD_DEFAULT);
$nameSql = esc($conn, $name);
$collegeSql = esc($conn, $college);
$interestsSql = esc($conn, $interests);
$motivationSql = esc($conn, $motivation);

// 3- specify SQL statement
$sql = "INSERT INTO members (full_name, student_id, email, password_hash, college, level, club_id, interests, motivation) ";
$sql .= "VALUES ('$nameSql', '$idSql', '$emailSql', '$hash', '$collegeSql', '$level', $clubId, '$interestsSql', '$motivationSql');";
// 4- execute query
runQuery($conn, $sql);
$newId = mysqli_insert_id($conn);       // the id that MySQL gave to the new row

// SELECT the saved record (the JOIN gets the club name from the clubs table)
$sql = "SELECT m.full_name, m.student_id, m.email, m.college, m.level, c.name AS club, m.interests, m.motivation, m.joined_at ";
$sql .= "FROM members m JOIN clubs c ON m.club_id = c.id WHERE m.id = $newId";
$result = runQuery($conn, $sql);
$row = mysqli_fetch_assoc($result);
?>
<h1 class="text-success">Request sent</h1>
<p class="lead">Thank you, <strong><?php echo e($row["full_name"]); ?></strong>. Your request was saved in the database.</p>

<?php
showDetailsTable("Table 1: Your request (read back from the database)", array(
  "Full name"  => $row["full_name"],
  "Student ID" => $row["student_id"],
  "E-mail"     => $row["email"],
  "College"    => $row["college"],
  "Study level" => ucfirst($row["level"]),
  "Club"       => $row["club"],
  "Interests"  => $row["interests"] == "" ? "None chosen" : $row["interests"],
  "Reason"     => $row["motivation"],
  "Sent on"    => $row["joined_at"],
  "Password"   => "Saved as a hash (hidden)"
));

// SELECT the latest 5 requests and show them in a second table
$sql = "SELECT m.full_name, c.name AS club, m.level, m.joined_at FROM members m ";
$sql .= "JOIN clubs c ON m.club_id = c.id ORDER BY m.joined_at DESC, m.id DESC LIMIT 5";
$result = runQuery($conn, $sql);
mysqli_close($conn);                    // 5- close DB connection
?>
<div class="table-responsive">
<table class="table table-striped table-bordered">
  <caption class="caption-top fw-bold text-primary">Table 2: The latest 5 membership requests</caption>
  <thead class="table-dark"><tr><th>#</th><th>Name</th><th>Club</th><th>Level</th><th>Sent on</th></tr></thead>
  <tbody>
<?php $n = 1; while ($r = mysqli_fetch_assoc($result)) { ?>
    <tr><td><?php echo $n++; ?></td><td><?php echo e($r["full_name"]); ?></td><td><?php echo e($r["club"]); ?></td><td><?php echo e(ucfirst($r["level"])); ?></td><td><?php echo e($r["joined_at"]); ?></td></tr>
<?php } ?>
  </tbody>
</table>
</div>
<a href="join.php" class="btn btn-primary me-2">Send another request</a><a href="clubs.php" class="btn btn-outline-secondary">Back to the clubs</a>
<?php include "footer.php"; ?>
