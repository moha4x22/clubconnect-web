<?php
/* join.php - the Join a Club form. The club list comes from the database.
   validateJoinForm() (js/join.js) checks the form and then it goes to process_join.php. */
require "config.php";
require "classes.php";
$conn = connectDB();
$clubs = loadClubs($conn, "", "", "");        // array of Club objects for the drop-down list
mysqli_close($conn);

$pageTitle = "Join a Club";
$pageDescription = "Send a membership request to an SQU student club. The request is saved in the database.";
$extraScript = "join.js";
include "header.php";
?>
<h1 class="text-primary">Join a club</h1>
<p class="lead">Fill in the form to send a membership request. Your request is saved in the database.</p>
<div class="alert alert-warning">This is a prototype. Please do not type your real password. Use a made-up one such as <strong>Test1234</strong>.</div>

<form id="joinForm" action="process_join.php" method="post" novalidate onsubmit="return validateJoinForm(event)" class="card card-body mb-4">
  <h2 class="h5 text-primary">Personal details</h2>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jName" class="form-label">Full name</label>
      <input type="text" class="form-control" id="jName" name="full_name" placeholder="Your full name">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please enter your full name.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jId" class="form-label">Student ID</label>
      <input type="text" class="form-control" id="jId" name="student_id" placeholder="6 digits">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">The student ID must be 6 digits.</div>
    </div></div>
  </div>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jEmail" class="form-label">University email</label>
      <input type="text" class="form-control" id="jEmail" name="email" placeholder="s123456@student.squ.edu.om">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please enter your SQU e-mail.</div>
    </div></div>
    <div class="col-12 col-md-6"></div>
  </div>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jPass" class="form-label">Choose a password</label>
      <input type="password" class="form-control" id="jPass" name="password" placeholder="8 to 20 characters, letters and digits">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">The password needs 8 to 20 characters.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jConfirm" class="form-label">Confirm password</label>
      <input type="password" class="form-control" id="jConfirm" name="confirm_password" placeholder="Type the password again">
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">The two passwords are not the same.</div>
    </div></div>
  </div>

  <h2 class="h5 text-primary mt-2">Study details</h2>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jCollege" class="form-label">College</label>
      <select class="form-select" id="jCollege" name="college">
        <option value="">Choose...</option>
        <option value="College of Science">College of Science</option>
        <option value="College of Engineering">College of Engineering</option>
        <option value="College of Arts and Social Sciences">College of Arts and Social Sciences</option>
        <option value="College of Economics and Political Science">College of Economics and Political Science</option>
        <option value="College of Education">College of Education</option>
        <option value="College of Agricultural and Marine Sciences">College of Agricultural and Marine Sciences</option>
      </select>
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please choose your college.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3"><div class="form-label">Study level</div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="level" id="lev1" value="undergraduate" checked><label class="form-check-label" for="lev1">Undergraduate</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="radio" name="level" id="lev2" value="postgraduate"><label class="form-check-label" for="lev2">Postgraduate</label></div>
    </div></div>
  </div>

  <h2 class="h5 text-primary mt-2">Your club request</h2>
  <div class="row">
    <div class="col-12 col-md-6"><div class="mb-3">
      <label for="jClub" class="form-label">Club you want to join</label>
      <select class="form-select" id="jClub" name="club_id">
        <option value="">Choose...</option>
<?php foreach ($clubs as $c) { ?>
        <option value="<?php echo $c->getId(); ?>"><?php echo e($c->getName()); ?></option>
<?php } ?>
      </select>
      <div class="valid-feedback">Looks good!</div>
      <div class="invalid-feedback">Please choose a club.</div>
    </div></div>
    <div class="col-12 col-md-6"><div class="mb-3"><div class="form-label">Your interests</div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interest[]" id="int0" value="Workshops"><label class="form-check-label" for="int0">Workshops</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interest[]" id="int1" value="Competitions"><label class="form-check-label" for="int1">Competitions</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interest[]" id="int2" value="Trips"><label class="form-check-label" for="int2">Trips</label></div>
      <div class="form-check form-check-inline"><input class="form-check-input" type="checkbox" name="interest[]" id="int3" value="Community service"><label class="form-check-label" for="int3">Community service</label></div>
    </div></div>
  </div>
  <div class="mb-3">
    <label for="jWhy" class="form-label">Why do you want to join?</label>
    <textarea class="form-control" id="jWhy" name="motivation" rows="4" oninput="countWhy()"></textarea>
    <div class="valid-feedback">Looks good!</div>
    <div class="invalid-feedback">Please tell us why you want to join.</div>
    <div id="jWhyCount" class="form-text text-end">0 / 300</div>
  </div>
  <div class="form-check mb-3">
    <input class="form-check-input" type="checkbox" id="agree" name="agree_rules" value="yes">
    <label class="form-check-label" for="agree">I agree to follow the club rules.</label>
    <div class="invalid-feedback">You must agree before you continue.</div>
  </div>
  <div><button type="submit" class="btn btn-primary me-2">Send request</button><button type="button" class="btn btn-outline-secondary" onclick="resetJoinForm()">Clear form</button></div>
</form>
<?php include "footer.php"; ?>
