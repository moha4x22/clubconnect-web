<?php
/* config.php - the database settings and the connect function.
   CHANGE THE 4 VALUES BELOW to the ones from my InfinityFree control panel (MySQL Databases). */
mysqli_report(MYSQLI_REPORT_OFF);   // like in the slides: mysqli functions return false when there is a problem

$DB_HOST = "sql211.infinityfree.com";   // host name
$DB_USER = "if0_43296643";              // user name
$DB_PASS = "c1ZZKmUYrssq1e";        // password
$DB_NAME = "if0_43296643_clubconnect";  // database name

// connect to the database (steps 1 and 2 of the slides)
function connectDB() {
  global $DB_HOST, $DB_USER, $DB_PASS, $DB_NAME;
  // 1- Create DB connection
  $conn = mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
  // 2- Check connection
  if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
  }
  mysqli_set_charset($conn, "utf8mb4");   // so Arabic letters work
  return $conn;
}

// steps 3 and 4: run the SQL statement and stop if there is an error
function runQuery($conn, $sql) {
  $result = mysqli_query($conn, $sql);
  if (!$result) {
    die("SQL error: " . mysqli_error($conn));
  }
  return $result;
}

// clean a text before I put it inside an SQL statement (stops SQL injection)
function esc($conn, $text) {
  return mysqli_real_escape_string($conn, trim($text));
}

// print a text safely inside HTML (short name for htmlspecialchars)
function e($text) {
  return htmlspecialchars((string)$text, ENT_QUOTES, "UTF-8");
}
?>
