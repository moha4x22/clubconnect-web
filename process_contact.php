<?php
/* process_contact.php - gets the Contact form (POST) and saves it in the table messages. */
require "config.php";
require "classes.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  header("Location: contact.html");
  exit;
}
$conn = connectDB();            // connect to the database

$name    = trim($_POST["name"]);
$email   = trim($_POST["email"]);
$subject = $_POST["subject"];
$message = trim($_POST["message"]);

// check the values again in PHP
$errors = array();
if ($name == "" || strlen($name) > 80) {
  $errors[] = "Please enter your name (80 characters or less).";
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  $errors[] = "Please enter a valid e-mail address.";
}
// the subjects: the key is the value of the drop-down list, the value is the text to show
$subjects = array("question" => "A question", "problem" => "Report a problem",
                  "suggestion" => "A suggestion", "club" => "Add my club");
if (!isset($subjects[$subject])) {
  $errors[] = "Please choose a subject.";
}
if ($message == "" || strlen($message) > 1000) {
  $errors[] = "Please write your message (1000 characters or less).";
}

$pageTitle = "Message sent";
$pageDescription = "Result of the contact form.";
include "header.php";
if (count($errors) > 0) {
  mysqli_close($conn);
  showErrors($errors, "contact.html", "Back to the form");
}

// INSERT
$nameSql = esc($conn, $name);
$emailSql = esc($conn, $email);
$messageSql = esc($conn, $message);
// 3- specify SQL statement
$sql = "INSERT INTO messages (name, email, subject, message) ";
$sql .= "VALUES ('$nameSql', '$emailSql', '$subject', '$messageSql');";
// 4- execute query
runQuery($conn, $sql);
$newId = mysqli_insert_id($conn);

// SELECT the saved message
$result = runQuery($conn, "SELECT name, email, subject, message, created_at FROM messages WHERE id = $newId");
$row = mysqli_fetch_assoc($result);
mysqli_close($conn);            // 5- close DB connection
?>
<h1 class="text-success">Message sent</h1>
<p class="lead">Thank you, <strong><?php echo e($row["name"]); ?></strong>. We received your message and saved it in the database.</p>
<?php
showDetailsTable("Table 1: Your message (read back from the database)", array(
  "Name"    => $row["name"],
  "E-mail"  => $row["email"],
  "Subject" => $subjects[$row["subject"]],
  "Message" => $row["message"],
  "Sent on" => $row["created_at"]
));
?>
<a href="contact.html" class="btn btn-primary me-2">Send another message</a><a href="index.html" class="btn btn-outline-secondary">Home</a>
<?php include "footer.php"; ?>
