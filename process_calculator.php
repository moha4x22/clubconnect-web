<?php
/* process_calculator.php - gets the Calculator form (POST). I read the fees of the chosen clubs
   from the database with SELECT, and then I calculate the bill with PHP. */
require "config.php";
require "classes.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
  header("Location: calculator.php");
  exit;
}
$conn = connectDB();            // connect to the database

// 1. read the inputs
$age     = (int)$_POST["age"];
$type    = $_POST["member_type"];                           // student, staff or guest
$tickets = (int)$_POST["tickets"];
$shirt   = isset($_POST["tshirt"]);                         // true or false
$chosen  = isset($_POST["clubs"]) ? $_POST["clubs"] : array();

$errors = array();
if ($age < 10 || $age > 100) {
  $errors[] = "The age must be from 10 to 100.";
}
if ($tickets < 0 || $tickets > 20) {
  $errors[] = "The number of tickets must be from 0 to 20.";
}
if ($type != "student" && $type != "staff" && $type != "guest") {
  $errors[] = "Please choose the member type.";
}

$pageTitle = "Your bill";
$pageDescription = "Your membership and event cost.";
include "header.php";
if (count($errors) > 0) {
  mysqli_close($conn);
  showErrors($errors, "calculator.php", "Back to the calculator");
}

// 2. read the fee of each chosen club from the database
$clubCount = 0;
$clubFees = 0;
$names = array();
foreach ($chosen as $id) {
  $id = (int)$id;
  $result = runQuery($conn, "SELECT name, fee FROM clubs WHERE id = $id");
  if (mysqli_num_rows($result) > 0) {
    $club = mysqli_fetch_assoc($result);
    $clubCount = $clubCount + 1;
    $clubFees = $clubFees + $club["fee"];
    $names[] = $club["name"];
  }
}
mysqli_close($conn);            // close DB connection

// 3. the price depends on the member type
switch ($type) {
  case "student": $clubFees = $clubFees * 1;   break;
  case "staff":   $clubFees = $clubFees * 1.5; break;
  default:        $clubFees = $clubFees * 2;
}

// 4. tickets cost 2 OMR, every 4th ticket is free
$freeTickets = floor($tickets / 4);
$ticketCost = $tickets * 2 - $freeTickets * 2;

// 5. T-shirt costs 4 OMR
$shirtCost = 0;
if ($shirt) {
  $shirtCost = 4;
}

// 6. discounts
$bundle = 0;
if ($clubCount >= 3) {                      // 3 or more clubs: 15% off the club fees
  $bundle = $clubFees * 0.15;
}
$total = $clubFees - $bundle + $ticketCost + $shirtCost;

$senior = 0;
if ($age >= 60) {                           // age 60 or more: 10% off the total
  $senior = $total * 0.10;
}
$total = $total - $senior;

// 7. service fee 5%, but free for (a student in a club) or (age 60 or more)
$service = $total * 0.05;
if (($type == "student" && $clubCount >= 1) || $age >= 60) {
  $service = 0;
}
$total = $total + $service;
?>
<h1 class="text-primary">Your bill</h1>
<?php if ($clubCount == 0 && $tickets == 0 && !$shirt) { ?>
<div class="alert alert-warning">Please choose a club, a ticket or a T-shirt.</div>
<a href="calculator.php" class="btn btn-primary">Back to the calculator</a>
<?php } else { ?>
<div class="row g-4">
  <div class="col-12 col-lg-6">
    <ul class="list-group mb-3">
      <li class="list-group-item">Member: <?php echo e(ucfirst($type)); ?>, age <?php echo $age; ?></li>
      <li class="list-group-item">Clubs (<?php echo $clubCount; ?>): <?php echo $clubCount == 0 ? "none" : e(implode(", ", $names)); ?></li>
      <li class="list-group-item">Club fees: <?php echo number_format($clubFees, 3); ?> OMR</li>
      <li class="list-group-item">Tickets (<?php echo $freeTickets; ?> free): <?php echo number_format($ticketCost, 3); ?> OMR</li>
      <li class="list-group-item">T-shirt: <?php echo number_format($shirtCost, 3); ?> OMR</li>
<?php if ($bundle > 0) { ?>
      <li class="list-group-item text-success">Bundle discount: -<?php echo number_format($bundle, 3); ?> OMR</li>
<?php } ?>
<?php if ($senior > 0) { ?>
      <li class="list-group-item text-success">Senior discount: -<?php echo number_format($senior, 3); ?> OMR</li>
<?php } ?>
      <li class="list-group-item">Service fee: <?php echo number_format($service, 3); ?> OMR</li>
      <li class="list-group-item active fw-bold">TOTAL: <?php echo number_format($total, 3); ?> OMR</li>
    </ul>
    <a href="calculator.php" class="btn btn-primary me-2">Calculate again</a><a href="join.php" class="btn btn-success">Join a club</a>
  </div>
</div>
<?php } ?>
<?php include "footer.php"; ?>
