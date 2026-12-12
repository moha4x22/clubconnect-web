<?php
/* ==========================================================
   classes.php - my PHP classes, arrays of objects and the
   functions that show them as tables.
   Class 1: Club        (one row of the table clubs)
   Class 2: ClubEvent   (one row of the table events)
   ========================================================== */

/* ---------- CLASS 1: Club ---------- */
class Club {
  // attributes (private, so I use the get and set methods to reach them)
  private $id;
  private $name;
  private $category;
  private $description;
  private $meets;
  private $members;
  private $fee;

  // constructor: it runs when I write new Club(...)
  function __construct($id, $name, $category, $description, $meets, $members, $fee) {
    $this->id = $id;
    $this->name = $name;
    $this->category = $category;
    $this->description = $description;
    $this->meets = $meets;
    $this->members = $members;
    $this->fee = $fee;
  }

  // get methods
  function getId()          { return $this->id; }
  function getName()        { return $this->name; }
  function getCategory()    { return $this->category; }
  function getDescription() { return $this->description; }
  function getMeets()       { return $this->meets; }
  function getMembers()     { return $this->members; }
  function getFee()         { return $this->fee; }

  // set methods (members and fee can change)
  function setMembers($members) { $this->members = $members; }
  function setFee($fee)         { $this->fee = $fee; }

  // other method: gives the Bootstrap colour of the category (I used switch)
  function getBadge() {
    switch ($this->category) {
      case "Academic":     return "bg-primary";
      case "Culture":      return "bg-info text-dark";
      case "Sports":       return "bg-success";
      case "Volunteering": return "bg-warning text-dark";
      default:             return "bg-secondary";
    }
  }
}

/* ---------- CLASS 2: ClubEvent ---------- */
class ClubEvent {
  private $id;
  private $title;
  private $date;      // for example 2026-11-01
  private $time;      // for example 16:00:00
  private $club;      // name of the club that makes the event
  private $place;
  private $seats;

  function __construct($id, $title, $date, $time, $club, $place, $seats) {
    $this->id = $id;
    $this->title = $title;
    $this->date = $date;
    $this->time = $time;
    $this->club = $club;
    $this->place = $place;
    $this->seats = $seats;
  }

  function getId()    { return $this->id; }
  function getDate()  { return $this->date; }
  function getTitle() { return $this->title; }
  function getClub()  { return $this->club; }
  function getPlace() { return $this->place; }
  function getSeats() { return $this->seats; }
  function setSeats($seats) { $this->seats = $seats; }

  // other methods: write the date and the time in a nicer way
  function getDateText() { return date("l d/m/Y", strtotime($this->date)); }   // Sunday 01/11/2026
  function getTimeText() { return date("g:i A", strtotime($this->time)); }     // 4:00 PM
}

/* ---------- ARRAY OF Club OBJECTS (filled from the database) ---------- */
// $text, $category and $maxFee come from the search form. If a value is empty I do not filter by it.
function loadClubs($conn, $text, $category, $maxFee) {
  // 3- specify SQL statement
  $sql = "SELECT id, name, category, description, meets, members, fee FROM clubs WHERE 1=1";
  if ($text != "") {
    $t = esc($conn, $text);
    $sql .= " AND (name LIKE '%$t%' OR description LIKE '%$t%' OR meets LIKE '%$t%')";
  }
  // the category must be one of the 4 allowed words
  if (in_array($category, array("Academic", "Culture", "Sports", "Volunteering"))) {
    $sql .= " AND category = '$category'";
  }
  if ($maxFee !== "") {
    $max = (float)$maxFee;
    $sql .= " AND fee <= $max";
  }
  $sql .= " ORDER BY id";

  // 4- execute query
  $result = runQuery($conn, $sql);

  // make one Club object for each row and put it in the array
  $clubs = array();
  while ($row = mysqli_fetch_assoc($result)) {
    $clubs[] = new Club($row["id"], $row["name"], $row["category"], $row["description"],
                        $row["meets"], $row["members"], $row["fee"]);
  }
  return $clubs;
}

/* ---------- ARRAY OF ClubEvent OBJECTS (filled from the database) ---------- */
// The events table only has club_id, so I use a JOIN to get the club name from the clubs table.
function loadEvents($conn, $text, $clubId) {
  $sql = "SELECT e.id, e.title, e.event_date, e.event_time, c.name AS club, e.place, e.seats ";
  $sql .= "FROM events e JOIN clubs c ON e.club_id = c.id WHERE 1=1";
  if ($text != "") {
    $t = esc($conn, $text);
    $sql .= " AND (e.title LIKE '%$t%' OR e.place LIKE '%$t%' OR c.name LIKE '%$t%')";
  }
  if ($clubId != "") {
    $id = (int)$clubId;
    $sql .= " AND e.club_id = $id";
  }
  $sql .= " ORDER BY e.event_date, e.event_time";

  $result = runQuery($conn, $sql);

  $events = array();
  while ($row = mysqli_fetch_assoc($result)) {
    $events[] = new ClubEvent($row["id"], $row["title"], $row["event_date"], $row["event_time"],
                              $row["club"], $row["place"], $row["seats"]);
  }
  return $events;
}

/* ---------- FUNCTION: show an array of Club objects as a table ---------- */
function showClubsTable($clubs) {
  $totalMembers = 0;
  echo "<div class='table-responsive'>\n";
  echo "<table class='table table-striped table-bordered table-hover align-middle'>\n";
  echo "<caption class='caption-top fw-bold text-primary'>Table 1: Club directory (from the database)</caption>\n";
  echo "<thead class='table-dark'><tr><th>#</th><th>Club</th><th>Category</th><th>Description</th><th>Meets</th>";
  echo "<th class='text-end'>Members</th><th class='text-end'>Fee (OMR)</th><th>Action</th></tr></thead>\n<tbody>\n";

  if (count($clubs) == 0) {                                   // selection: no club found
    echo "<tr><td colspan='8' class='text-center text-danger fw-bold'>No clubs found.</td></tr>\n";
  } else {
    for ($i = 0; $i < count($clubs); $i++) {                  // loop: one row for each object
      $c = $clubs[$i];
      $totalMembers = $totalMembers + $c->getMembers();
      echo "<tr>";
      echo "<td>" . ($i + 1) . "</td>";
      echo "<td class='fw-bold'>" . e($c->getName()) . "</td>";
      echo "<td><span class='badge " . $c->getBadge() . "'>" . e($c->getCategory()) . "</span></td>";
      echo "<td>" . e($c->getDescription()) . "</td>";
      echo "<td>" . e($c->getMeets()) . "</td>";
      echo "<td class='text-end'>" . $c->getMembers() . "</td>";
      echo "<td class='text-end'>" . number_format($c->getFee(), 2) . "</td>";
      // Delete button: a small form that sends the id of the club to clubs.php
      echo "<td><form method='post' action='clubs.php' onsubmit=\"return confirm('Delete this club?')\">";
      echo "<input type='hidden' name='action' value='delete'>";
      echo "<input type='hidden' name='club_id' value='" . $c->getId() . "'>";
      echo "<button type='submit' class='btn btn-sm btn-outline-danger'>Delete</button></form></td>";
      echo "</tr>\n";
    }
  }
  echo "</tbody>\n<tfoot class='table-secondary'><tr><td colspan='5' class='fw-bold'>Total members shown</td>";
  echo "<td class='text-end fw-bold'>" . $totalMembers . "</td><td></td><td></td></tr></tfoot>\n";
  echo "</table>\n</div>\n";
}

/* ---------- FUNCTION: show an array of ClubEvent objects as a table ---------- */
function showEventsTable($events) {
  $totalSeats = 0;
  echo "<div class='table-responsive'>\n";
  echo "<table class='table table-striped table-bordered table-hover align-middle'>\n";
  echo "<caption class='caption-top fw-bold text-primary'>Table 2: Event calendar (from the database)</caption>\n";
  echo "<thead class='table-dark'><tr><th>Date</th><th>Time</th><th>Event</th><th>Club</th><th>Place</th><th class='text-end'>Seats</th></tr></thead>\n<tbody>\n";

  if (count($events) == 0) {
    echo "<tr><td colspan='6' class='text-center text-danger fw-bold'>No events found.</td></tr>\n";
  } else {
    foreach ($events as $ev) {
      $totalSeats = $totalSeats + $ev->getSeats();
      echo "<tr>";
      echo "<td>" . $ev->getDateText() . "</td>";
      echo "<td>" . $ev->getTimeText() . "</td>";
      echo "<td class='fw-bold'>" . e($ev->getTitle()) . "</td>";
      echo "<td>" . e($ev->getClub()) . "</td>";
      echo "<td>" . e($ev->getPlace()) . "</td>";
      echo "<td class='text-end'>" . $ev->getSeats() . "</td>";
      echo "</tr>\n";
    }
  }
  echo "</tbody>\n<tfoot class='table-secondary'><tr><td colspan='5' class='fw-bold'>Total seats shown</td>";
  echo "<td class='text-end fw-bold'>" . $totalSeats . "</td></tr></tfoot>\n";
  echo "</table>\n</div>\n";
}

/* ---------- FUNCTION: shows a green or red message box ---------- */
function showMessage($code) {
  $messages = array(
    "added"     => array("success", "The new record was saved in the database."),
    "deleted"   => array("success", "The record was deleted from the database."),
    "duplicate" => array("danger",  "This name already exists. Please choose another one."),
    "invalid"   => array("danger",  "Some values were not correct. Please check the form and try again.")
  );
  if (isset($messages[$code])) {
    echo "<div class='alert alert-" . $messages[$code][0] . "' role='alert'>" . $messages[$code][1] . "</div>\n";
  }
}

/* ---------- FUNCTION: show names and values as a table ---------- */
// $pairs is an associative array, for example array("Name" => "Aisha")
function showDetailsTable($caption, $pairs) {
  echo "<div class='table-responsive'>\n<table class='table table-bordered table-striped align-middle'>\n";
  echo "<caption class='caption-top fw-bold text-primary'>" . e($caption) . "</caption>\n<tbody>\n";
  foreach ($pairs as $label => $value) {
    echo "<tr><th scope='row' class='w-25 table-light'>" . e($label) . "</th><td>" . e($value) . "</td></tr>\n";
  }
  echo "</tbody>\n</table>\n</div>\n";
}

/* ---------- FUNCTION: show the errors that PHP found and stop ---------- */
// I call it after header.php, and it finishes the page.
function showErrors($errors, $backLink, $backText) {
  echo "<h1 class='text-danger'>Please correct the form</h1>\n";
  echo "<div class='alert alert-danger'><p class='mb-1'>The form could not be saved:</p><ul class='mb-0'>\n";
  foreach ($errors as $error) {
    echo "<li>" . e($error) . "</li>\n";
  }
  echo "</ul></div>\n";
  echo "<a href='" . $backLink . "' class='btn btn-primary'>" . e($backText) . "</a>\n";
  include "footer.php";
  exit;
}
?>
