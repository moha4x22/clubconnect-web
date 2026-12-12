<?php
/* calculator.php - the cost calculator form. The clubs and the fees come from the
   database. The form goes to process_calculator.php, which calculates the bill. */
require "config.php";
require "classes.php";
$conn = connectDB();
$clubs = loadClubs($conn, "", "", "");
mysqli_close($conn);

$pageTitle = "Calculator";
$pageDescription = "Calculate your club fees and event tickets before you join.";
include "header.php";
?>
<h1 class="text-primary">Membership and event cost calculator</h1>
<p class="lead">Joining clubs and going to events costs a little money. This calculator shows your bill before you join, so you can plan your budget. The fees come from the database.</p>

<div class="row g-4">
  <div class="col-12 col-lg-6">
    <form action="process_calculator.php" method="post" novalidate onsubmit="return checkForm(event)" class="card card-body">
      <div class="row">
        <div class="col-6 mb-3">
          <label for="age" class="form-label">Your age</label>
          <input type="number" class="form-control" id="age" name="age" min="10" max="100" required placeholder="e.g. 20">
          <div class="invalid-feedback">Enter an age from 10 to 100.</div>
        </div>
        <div class="col-6 mb-3">
          <label for="memberType" class="form-label">You are a</label>
          <select class="form-select" id="memberType" name="member_type">
            <option value="student">SQU student</option>
            <option value="staff">SQU staff</option>
            <option value="guest">Guest</option>
          </select>
        </div>
      </div>
      <div class="mb-3">
        <div class="form-label">Clubs you want to join (yearly fee)</div>
<?php foreach ($clubs as $c) { ?>
        <div class="form-check"><input class="form-check-input" type="checkbox" name="clubs[]" id="club<?php echo $c->getId(); ?>" value="<?php echo $c->getId(); ?>"><label class="form-check-label" for="club<?php echo $c->getId(); ?>"><?php echo e($c->getName()); ?> - <?php echo number_format($c->getFee(), 0); ?> OMR</label></div>
<?php } ?>
      </div>
      <div class="mb-3">
        <label for="tickets" class="form-label">Event tickets (2 OMR each)</label>
        <input type="number" class="form-control" id="tickets" name="tickets" min="0" max="20" value="0" required>
        <div class="invalid-feedback">Enter a number from 0 to 20.</div>
      </div>
      <div class="form-check form-switch mb-3">
        <input class="form-check-input" type="checkbox" role="switch" id="tshirt" name="tshirt" value="yes">
        <label class="form-check-label" for="tshirt">Add a club T-shirt (4 OMR)</label>
      </div>
      <div><button type="submit" class="btn btn-success me-2">Calculate</button><button type="reset" class="btn btn-outline-secondary">Clear</button></div>
    </form>
  </div>
  <div class="col-12 col-lg-6">
    <div class="card">
      <div class="card-header bg-primary text-white fw-bold">How the bill is calculated</div>
      <div class="card-body">
        <p class="mb-2"><strong>Total = (club fees + tickets + T-shirt - free tickets - bundle discount) - senior discount + service fee</strong></p>
        <ul class="mb-0">
          <li>Club fees are multiplied by 1 for students, 1.5 for staff and 2 for guests.</li>
          <li>Every 4th ticket is free.</li>
          <li>Joining 3 or more clubs gives 15% off the club fees.</li>
          <li>Ages 60 and above get 10% off.</li>
          <li>Service fee is 5%, but it is free for students who join a club and for ages 60 and above.</li>
        </ul>
      </div>
    </div>
  </div>
</div>
<?php include "footer.php"; ?>
