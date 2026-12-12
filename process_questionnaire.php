<?php
/* process_questionnaire.php - gets the Questionnaire form (POST), saves it in the table feedback
   and shows the answer and some statistics that I read with SELECT. */
require "config.php";
require "classes.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  header("Location: questionnaire.html");
  exit;
}
$conn = connectDB();            // connect to the database

// read the values from the form
$name      = trim($_POST["full_name"]);
$email     = trim($_POST["email"]);
$phone     = trim($_POST["phone"]);
$club      = $_POST["favourite_club"];
$rating    = isset($_POST["rating"]) ? (int)$_POST["rating"] : 0;
$interests = isset($_POST["interest"]) ? implode(", ", $_POST["interest"]) : "";
$comment   = trim($_POST["comment"]);
$news      = isset($_POST["news"]) ? 1 : 0;

// check the values again in PHP
$errors = array();
if (!preg_match("/^[A-Za-z\x{0600}-\x{06FF}]{2,}(?:[ '\-][A-Za-z\x{0600}-\x{06FF}]{2,})+$/u", $name)) {
  $errors[] = "The full name must be at least two words with letters only.";
}
if (!preg_match("/^[a-z0-9._%+-]+@(student\.)?squ\.edu\.om$/i", $email)) {
  $errors[] = "The e-mail must be an SQU e-mail.";
}
if (!preg_match("/^(\+968[ -]?)?[79]\d{3}[ -]?\d{4}$/", $phone)) {
  $errors[] = "The phone must be an Omani mobile number.";
}
$clubNames = array("Coding Club", "Debate Club", "Photography Club", "Art Club", "Football Club", "Volunteer Group");
if (!in_array($club, $clubNames)) {
  $errors[] = "Please choose your favourite club.";
}
if ($rating < 1 || $rating > 5) {
  $errors[] = "Please choose a rating from 1 to 5.";
}
if ($interests == "") {
  $errors[] = "Please tick at least one interest.";
}
if (strlen($comment) < 20 || strlen($comment) > 300) {
  $errors[] = "The comment must have 20 to 300 characters.";
}

$pageTitle = "Thank you";
$pageDescription = "Result of the questionnaire.";
include "header.php";
if (count($errors) > 0) {
  mysqli_close($conn);
  showErrors($errors, "questionnaire.html", "Back to the questionnaire");
}

// INSERT
$nameSql = esc($conn, $name);
$emailSql = esc($conn, $email);
$phoneSql = esc($conn, $phone);
$interestsSql = esc($conn, $interests);
$commentSql = esc($conn, $comment);

// 3- specify SQL statement
$sql = "INSERT INTO feedback (full_name, email, phone, favourite_club, rating, interests, comment, news) ";
$sql .= "VALUES ('$nameSql', '$emailSql', '$phoneSql', '$club', $rating, '$interestsSql', '$commentSql', $news);";
// 4- execute query
runQuery($conn, $sql);
$newId = mysqli_insert_id($conn);

// SELECT the saved answer
$sql = "SELECT full_name, email, phone, favourite_club, rating, interests, comment, news, created_at FROM feedback WHERE id = $newId";
$result = runQuery($conn, $sql);
$row = mysqli_fetch_assoc($result);

// SELECT the statistics of all the answers (COUNT and AVG)
$result = runQuery($conn, "SELECT COUNT(*) AS total, AVG(rating) AS average FROM feedback");
$stats = mysqli_fetch_assoc($result);
mysqli_close($conn);            // 5- close DB connection
?>
<h1 class="text-success">Thank you for your feedback!</h1>
<p class="lead">Thank you, <strong><?php echo e($row["full_name"]); ?></strong>. Your answers were saved in the database.</p>
<?php
showDetailsTable("Table 1: Your answers (read back from the database)", array(
  "Full name"       => $row["full_name"],
  "SQU e-mail"      => $row["email"],
  "Mobile number"   => $row["phone"],
  "Favourite club"  => $row["favourite_club"],
  "Satisfaction"    => $row["rating"] . " out of 5",
  "Interests"       => $row["interests"],
  "Comment"         => $row["comment"],
  "Send me news"    => $row["news"] == 1 ? "Yes" : "No",
  "Sent on"         => $row["created_at"]
));
showDetailsTable("Table 2: What all students said so far", array(
  "Number of answers"    => $stats["total"],
  "Average satisfaction" => number_format($stats["average"], 1) . " out of 5"
));
?>
<a href="questionnaire.html" class="btn btn-primary me-2">Send another answer</a><a href="index.html" class="btn btn-outline-secondary">Home</a>
<?php include "footer.php"; ?>
