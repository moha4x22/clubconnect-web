-- ClubConnect database (COMP3700 Part 4)
-- Student: Mohammed Abdulrahman Alazri (ID 138949)
-- Import this file in phpMyAdmin (Import tab) inside your empty database.
-- It creates 6 tables and inserts sample records (5 or more in each table).

DROP TABLE IF EXISTS registrations;
DROP TABLE IF EXISTS members;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS clubs;

-- ---------------------------------------------------------------
-- Table 1: clubs  (the JavaScript object Club from Part III)
-- ---------------------------------------------------------------
CREATE TABLE clubs (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(60)  NOT NULL UNIQUE,
  category    ENUM('Academic','Culture','Sports','Volunteering') NOT NULL,
  description VARCHAR(200) NOT NULL,
  meets       VARCHAR(60)  NOT NULL,
  members     INT          NOT NULL DEFAULT 0,
  fee         DECIMAL(5,2) NOT NULL DEFAULT 0,
  CONSTRAINT chk_club_members CHECK (members BETWEEN 0 AND 500),
  CONSTRAINT chk_club_fee     CHECK (fee >= 0)
);

INSERT INTO clubs (name, category, description, meets, members, fee) VALUES
('Coding Club',      'Academic',     'Workshops on programming and web development', 'Sunday and Thursday',    48, 5.00),
('Debate Club',      'Academic',     'Public speaking and debate practice',          'Monday',                 32, 3.00),
('Photography Club', 'Culture',      'Photography and video activities',             'Monday and Wednesday',   41, 6.00),
('Art Club',         'Culture',      'Drawing, painting and exhibitions',            'Tuesday',                27, 4.00),
('Football Club',    'Sports',       'Weekly matches and training',                  'Tuesday',                60, 8.00),
('Volunteer Group',  'Volunteering', 'Community and campus service activities',      'Wednesday and Thursday', 55, 0.00);

-- ---------------------------------------------------------------
-- Table 2: events  (the JavaScript object ClubEvent from Part III)
-- club_id is a foreign key to the clubs table
-- ---------------------------------------------------------------
CREATE TABLE events (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  title      VARCHAR(100) NOT NULL,
  event_date DATE         NOT NULL,
  event_time TIME         NOT NULL,
  club_id    INT          NOT NULL,
  place      VARCHAR(60)  NOT NULL,
  seats      INT          NOT NULL,
  CONSTRAINT chk_event_seats CHECK (seats BETWEEN 1 AND 500),
  CONSTRAINT fk_event_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
);

INSERT INTO events (title, event_date, event_time, club_id, place, seats) VALUES
('Photo Walk',                        '2026-11-01', '16:00:00', 3, 'Library Square', 30),
('Intro to Web Development Workshop', '2026-11-02', '17:00:00', 1, 'Computer Lab',   25),
('Public Speaking Night',             '2026-11-02', '19:00:00', 2, 'Main Hall',      60),
('Friendly Football Match',           '2026-11-04', '16:30:00', 5, 'Campus Field',   40),
('Campus Clean-up Day',               '2026-11-05', '15:00:00', 6, 'Main Campus',    50),
('Art Exhibition Opening',            '2026-11-08', '18:00:00', 4, 'Student Center', 80);

-- ---------------------------------------------------------------
-- Table 3: members  (a student who sends a request on the Join page)
-- ---------------------------------------------------------------
CREATE TABLE members (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  full_name     VARCHAR(80)  NOT NULL,
  student_id    CHAR(6)      NOT NULL UNIQUE,
  email         VARCHAR(100) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  college       VARCHAR(60)  NOT NULL,
  level         ENUM('undergraduate','postgraduate') NOT NULL DEFAULT 'undergraduate',
  club_id       INT          NOT NULL,
  interests     VARCHAR(120) NULL,
  motivation    TEXT         NOT NULL,
  joined_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_member_club FOREIGN KEY (club_id) REFERENCES clubs(id) ON DELETE CASCADE
);

-- The password of all sample members is Test1234 (stored as a hash, never as plain text)
INSERT INTO members (full_name, student_id, email, password_hash, college, level, club_id, interests, motivation, joined_at) VALUES
('Aisha Al Balushi',  '134501', 's134501@student.squ.edu.om', '$2y$10$Yt4iMpxgnLoMkLEFkZ9Ni.dRZh275PkOXDSd/aPBjoRbcERPcaYyO', 'College of Science',       'undergraduate', 1, 'Workshops, Competitions', 'I want to learn web development and meet other students who like coding.', '2026-11-02 10:15:00'),
('Salim Al Harthi',   '135212', 's135212@student.squ.edu.om', '$2y$10$Yt4iMpxgnLoMkLEFkZ9Ni.dRZh275PkOXDSd/aPBjoRbcERPcaYyO', 'College of Engineering',   'undergraduate', 5, 'Trips, Competitions',     'I play football every week and I would like to join a team on campus.',      '2026-11-03 14:40:00'),
('Maryam Al Hinai',   '136020', 's136020@student.squ.edu.om', '$2y$10$Yt4iMpxgnLoMkLEFkZ9Ni.dRZh275PkOXDSd/aPBjoRbcERPcaYyO', 'College of Arts and Social Sciences', 'postgraduate', 3, 'Workshops',  'Photography is my hobby and I want to learn from other photographers.',        '2026-11-05 09:05:00'),
('Khalid Al Rawahi',  '137788', 's137788@student.squ.edu.om', '$2y$10$Yt4iMpxgnLoMkLEFkZ9Ni.dRZh275PkOXDSd/aPBjoRbcERPcaYyO', 'College of Education',     'undergraduate', 6, 'Community service',       'I would like to give some of my time to help the campus and the community.', '2026-11-09 16:30:00'),
('Fatma Al Siyabi',   '138102', 's138102@student.squ.edu.om', '$2y$10$Yt4iMpxgnLoMkLEFkZ9Ni.dRZh275PkOXDSd/aPBjoRbcERPcaYyO', 'College of Economics and Political Science', 'undergraduate', 2, 'Competitions, Workshops', 'I want to improve my public speaking and take part in debates.', '2026-11-12 12:20:00');

-- ---------------------------------------------------------------
-- Table 4: registrations  (the Register for an event form)
-- ---------------------------------------------------------------
CREATE TABLE registrations (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  event_id   INT          NOT NULL,
  full_name  VARCHAR(80)  NOT NULL,
  email      VARCHAR(100) NOT NULL,
  student_id CHAR(6)      NOT NULL,
  attendance ENUM('participant','helper','visitor') NOT NULL DEFAULT 'participant',
  guests     TINYINT      NOT NULL DEFAULT 0,
  reminder   VARCHAR(30)  NULL,
  needs      VARCHAR(200) NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_reg_guests CHECK (guests BETWEEN 0 AND 3),
  CONSTRAINT fk_reg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
);

INSERT INTO registrations (event_id, full_name, email, student_id, attendance, guests, reminder, needs, created_at) VALUES
(1, 'Aisha Al Balushi', 's134501@student.squ.edu.om', '134501', 'participant', 1, 'email', NULL,                      '2026-10-25 11:00:00'),
(2, 'Salim Al Harthi',  's135212@student.squ.edu.om', '135212', 'participant', 0, 'sms',   NULL,                      '2026-10-26 13:30:00'),
(5, 'Khalid Al Rawahi', 's137788@student.squ.edu.om', '137788', 'helper',      2, 'email', 'I can bring gloves',      '2026-10-27 09:45:00'),
(6, 'Maryam Al Hinai',  's136020@student.squ.edu.om', '136020', 'visitor',     3, 'email', 'Wheelchair access please', '2026-10-28 15:10:00'),
(3, 'Fatma Al Siyabi',  's138102@student.squ.edu.om', '138102', 'participant', 0, NULL,    NULL,                      '2026-10-29 17:25:00');

-- ---------------------------------------------------------------
-- Table 5: feedback  (the Questionnaire form)
-- ---------------------------------------------------------------
CREATE TABLE feedback (
  id             INT AUTO_INCREMENT PRIMARY KEY,
  full_name      VARCHAR(80)  NOT NULL,
  email          VARCHAR(100) NOT NULL,
  phone          VARCHAR(20)  NOT NULL,
  favourite_club VARCHAR(60)  NOT NULL,
  rating         TINYINT      NOT NULL,
  interests      VARCHAR(120) NOT NULL,
  comment        VARCHAR(300) NOT NULL,
  news           TINYINT(1)   NOT NULL DEFAULT 0,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_fb_rating CHECK (rating BETWEEN 1 AND 5)
);

INSERT INTO feedback (full_name, email, phone, favourite_club, rating, interests, comment, news, created_at) VALUES
('Aisha Al Balushi', 's134501@student.squ.edu.om', '9123 4567', 'Coding Club',      5, 'Workshops, Competitions', 'The website is clear and it was easy to find the clubs I like.',   1, '2026-11-02 10:30:00'),
('Salim Al Harthi',  's135212@student.squ.edu.om', '9234 5678', 'Football Club',    4, 'Trips',                   'Nice design. Please add more sports events to the calendar.',        0, '2026-11-03 15:00:00'),
('Maryam Al Hinai',  's136020@student.squ.edu.om', '7123 4567', 'Photography Club', 5, 'Workshops, Trips',        'I like the photo gallery on the home page. It looks very good.',     1, '2026-11-05 09:30:00'),
('Khalid Al Rawahi', 's137788@student.squ.edu.om', '9345 6789', 'Volunteer Group',  3, 'Community service',       'It works well but I would like to see more news about volunteers.',  0, '2026-11-09 17:00:00'),
('Fatma Al Siyabi',  's138102@student.squ.edu.om', '9456 7890', 'Debate Club',      4, 'Competitions',            'The cost calculator is a good idea. It helped me plan my budget.',   1, '2026-11-12 12:45:00');

-- ---------------------------------------------------------------
-- Table 6: messages  (the Contact Us form)
-- ---------------------------------------------------------------
CREATE TABLE messages (
  id         INT AUTO_INCREMENT PRIMARY KEY,
  name       VARCHAR(80)  NOT NULL,
  email      VARCHAR(100) NOT NULL,
  subject    VARCHAR(30)  NOT NULL,
  message    TEXT         NOT NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO messages (name, email, subject, message, created_at) VALUES
('Aisha Al Balushi', 's134501@student.squ.edu.om', 'question',   'What time does the Coding Club workshop start on Thursday?',        '2026-11-01 09:00:00'),
('Salim Al Harthi',  's135212@student.squ.edu.om', 'suggestion', 'Can you add a page with the football match results?',                '2026-11-02 18:20:00'),
('Maryam Al Hinai',  's136020@student.squ.edu.om', 'problem',    'The picture of the Art Club does not load on my phone.',            '2026-11-04 11:10:00'),
('Hamad Al Kindi',   's137001@student.squ.edu.om', 'club',       'I would like to add a Chess Club to the website.',                  '2026-11-06 14:00:00'),
('Fatma Al Siyabi',  's138102@student.squ.edu.om', 'question',   'Is the yearly fee paid once or every semester?',                    '2026-11-10 10:05:00');
