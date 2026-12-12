<?php
/* header.php - the top part of every PHP page (head and menu).
   Each page sets $pageTitle and $pageDescription before it includes this file. */
if (!isset($pageTitle)) { $pageTitle = "ClubConnect"; }
if (!isset($pageDescription)) { $pageDescription = "ClubConnect student club management website."; }
$current = basename($_SERVER["PHP_SELF"]);   // the name of the open page

// the same menu as the HTML pages. The link of the open page gets the class "active".
$menu = array(
  "index.html" => "Home", "clubs.php" => "Clubs", "events.php" => "Events",
  "join.php" => "Join a Club", "questionnaire.html" => "Questionnaire",
  "calculator.php" => "Calculator", "funpage.html" => "Fun Page",
  "about.html" => "About Us", "contact.html" => "Contact Us"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="description" content="<?php echo e($pageDescription); ?>">
<meta name="author" content="Mohammed Abdulrahman Alazri">
<title><?php echo e($pageTitle); ?> - ClubConnect</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-xl navbar-dark bg-dark sticky-top">
  <div class="container-fluid">
    <a class="navbar-brand d-flex align-items-center" href="index.html">
      <img src="images/logo.png" alt="ClubConnect logo" width="56" height="31" class="me-2 rounded">
      <span class="fw-bold text-warning">ClubConnect</span>
    </a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Show or hide the menu">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto">
<?php foreach ($menu as $link => $label) { ?>
<?php if ($link == $current) { ?>
        <li class="nav-item"><a class="nav-link active" aria-current="page" href="<?php echo $link; ?>"><?php echo $label; ?></a></li>
<?php } else { ?>
        <li class="nav-item"><a class="nav-link" href="<?php echo $link; ?>"><?php echo $label; ?></a></li>
<?php } ?>
<?php } ?>
      </ul>
    </div>
  </div>
</nav>

<main class="container my-4">
