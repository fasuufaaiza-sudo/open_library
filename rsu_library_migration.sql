-- RSU Library in-place migration for an existing Open Library MySQL database.
-- Run after selecting the existing open_library database in phpMyAdmin.
-- Preserves every existing user, book, and borrowing record. Safe to rerun.
SET @db_name = DATABASE();

-- Add student department only if it is missing.
SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE users ADD COLUMN department VARCHAR(120) NULL AFTER phone',
  'SELECT "users.department already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='users' AND COLUMN_NAME='department');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Add administrator usernames and account activation state.
SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE users ADD COLUMN username VARCHAR(80) NULL AFTER role',
  'SELECT "users.username already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='users' AND COLUMN_NAME='username');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role',
  'SELECT "users.is_active already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='users' AND COLUMN_NAME='is_active');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE users ADD UNIQUE INDEX users_username_unique (username)',
  'SELECT "users.username index already exists"')
  FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='users' AND INDEX_NAME='users_username_unique');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Mark newly registered students as needing an initial password change.
SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE users ADD COLUMN must_change_password TINYINT(1) NOT NULL DEFAULT 0 AFTER department',
  'SELECT "users.must_change_password already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='users' AND COLUMN_NAME='must_change_password');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Add borrowing duration and guarantor fields independently so partial migrations can be rerun.
SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE borrowings ADD COLUMN duration_days TINYINT UNSIGNED NOT NULL DEFAULT 14',
  'SELECT "borrowings.duration_days already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='borrowings' AND COLUMN_NAME='duration_days');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE borrowings ADD COLUMN guarantor_name VARCHAR(150) NULL',
  'SELECT "borrowings.guarantor_name already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='borrowings' AND COLUMN_NAME='guarantor_name');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE borrowings ADD COLUMN guarantor_position ENUM(''Dean'',''Lecturer'',''Senior Staff'') NULL',
  'SELECT "borrowings.guarantor_position already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='borrowings' AND COLUMN_NAME='guarantor_position');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE borrowings ADD COLUMN guarantor_phone VARCHAR(40) NULL',
  'SELECT "borrowings.guarantor_phone already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='borrowings' AND COLUMN_NAME='guarantor_phone');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(COUNT(*)=0,
  'ALTER TABLE borrowings ADD COLUMN guarantor_department VARCHAR(120) NULL',
  'SELECT "borrowings.guarantor_department already exists"')
  FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@db_name AND TABLE_NAME='borrowings' AND COLUMN_NAME='guarantor_department');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- A student-requested return remains checked out until an administrator confirms it.
ALTER TABLE borrowings MODIFY status
  ENUM('Pending','Approved','Borrowed','Return Requested','Returned','Overdue','Rejected')
  NOT NULL DEFAULT 'Pending';

UPDATE books b
SET available=CASE
  WHEN (SELECT COUNT(*) FROM borrowings r WHERE r.book_id=b.id AND r.status IN ('Approved','Borrowed','Overdue','Return Requested')) >= b.quantity THEN 0
  ELSE b.quantity-(SELECT COUNT(*) FROM borrowings r WHERE r.book_id=b.id AND r.status IN ('Approved','Borrowed','Overdue','Return Requested'))
END;

INSERT IGNORE INTO categories(name,description) VALUES
('Economics','Economic systems, policy, markets, and development'),
('Banking','Banking, financial services, and monetary systems'),
('Business','Management, leadership, entrepreneurship, and finance'),
('IT','Information technology, networks, and digital systems'),
('Information Technology (IT)','Information systems, networks, and digital technology'),
('Computer Science','Programming, algorithms, and computing'),
('Health Science','Public health, medicine, and health education'),
('Education','Learning, teaching, and educational practice'),
('General Knowledge','General knowledge, personal development, and educational reading');

INSERT IGNORE INTO authors(name) VALUES
('James Clear'),('Robert T. Kiyosaki'),('Napoleon Hill'),('Stephen R. Covey'),('Dale Carnegie'),
('Morgan Housel'),('Peter Lynch'),('N. Gregory Mankiw'),('Paul Krugman'),('Frederic S. Mishkin'),
('Philip Kotler'),('Eric Ries'),('Andrew S. Tanenbaum'),('Abraham Silberschatz'),('Brian W. Kernighan'),
('Robert C. Martin'),('Thomas H. Cormen'),('Jon Duckett'),('Stuart Russell'),('K. S. Park'),
('K. Park'),('Barbara Oakley'),('John Hattie'),('Norman Vincent Peale'),('Viktor E. Frankl'),
('Yuval Noah Harari'),('Hans Rosling'),('Charles Duhigg'),('Cal Newport'),('Carol S. Dweck'),
('Tim Harford'),('Adam Smith'),('Peter S. Rose'),('Ron Chernow'),('Benjamin Graham'),('Jim Collins'),
('James F. Kurose'),('Thomas A. Limoncelli'),('Efraim Turban'),('Gene Kim'),('J. Glenn Brookshear'),
('Bernard J. Turnock'),('Michael Marmot'),('David Werner'),('Carl I. Fertman'),('Susan A. Ambrose'),('Peter C. Brown');

-- Reassign existing books in the old category set to General Knowledge while retaining
-- their book rows and their previous category rows. Newly requested categories stay intact.
UPDATE books b JOIN categories oldc ON oldc.id=b.category_id
JOIN categories generalc ON generalc.name='General Knowledge'
SET b.category_id=generalc.id
WHERE oldc.name NOT IN ('Economics','Banking','Business','IT','Information Technology (IT)','Computer Science','Health Science','Education','General Knowledge');

-- Insert if title + author is not already in the collection. Null ISBNs avoid collisions
-- with existing copies; cover links use ISBN endpoints where available.
INSERT IGNORE INTO books(title,author_id,category_id,description,isbn,cover_image,quantity,available)
SELECT x.title,a.id,c.id,x.description,x.isbn,
       IF(x.isbn IS NULL,NULL,CONCAT('https://covers.openlibrary.org/b/isbn/',x.isbn,'-L.jpg')),3,3
FROM (
 SELECT 'Principles of Economics' title,'N. Gregory Mankiw' author,'Economics' category,'An accessible introduction to how households, firms, markets, and public policy shape economic outcomes.' description,'9780357133484' isbn UNION ALL
 SELECT 'Economics','Paul Krugman','Economics','A broad introduction to economic choices, markets, growth, and public policy.','9781319245382'
 UNION ALL SELECT 'The Undercover Economist','Tim Harford','Economics','Everyday examples reveal the incentives and systems behind economic decisions.','9780345494016'
 UNION ALL SELECT 'The Wealth of Nations','Adam Smith','Economics','A foundational work exploring markets, specialization, and the sources of national prosperity.','9780140432084'
 UNION ALL SELECT 'The Economics of Money, Banking, and Financial Markets','Frederic S. Mishkin','Banking','An introduction to financial markets, central banking, monetary policy, and banking institutions.','9780134733823'
 UNION ALL SELECT 'Bank Management and Financial Services','Peter S. Rose','Banking','A practical overview of bank operations, risk management, and financial services.','9780073382430'
 UNION ALL SELECT 'The House of Morgan','Ron Chernow','Banking','A history of modern finance and the institutions that shaped global banking.','9780802144652'
 UNION ALL SELECT 'The Intelligent Investor','Benjamin Graham','Banking','A classic guide to investment principles, valuation, and financial discipline.','9780060555665'
 UNION ALL SELECT 'The Lean Startup','Eric Ries','Business','A method for testing ideas, learning from customers, and building sustainable businesses.','9780307887894'
 UNION ALL SELECT 'Marketing Management','Philip Kotler','Business','A widely used guide to understanding customers and developing effective marketing strategy.','9780133856460'
 UNION ALL SELECT 'Good to Great','Jim Collins','Business','Research on how organizations build lasting performance and strong leadership.','9780066620992'
 UNION ALL SELECT 'The Psychology of Money','Morgan Housel','Business','Short stories and lessons about behavior, risk, and personal finance.','9780857197689'
 UNION ALL SELECT 'Computer Networking: A Top-Down Approach','James F. Kurose','Information Technology (IT)','A layered introduction to networking concepts, protocols, and internet applications.','9780133594140'
 UNION ALL SELECT 'The Practice of System and Network Administration','Thomas A. Limoncelli','Information Technology (IT)','Practical guidance for reliable, secure, and maintainable IT services.','9780321919168'
 UNION ALL SELECT 'Information Technology for Management','Efraim Turban','Information Technology (IT)','An overview of how digital systems support organizations and decision making.','9781118890790'
 UNION ALL SELECT 'The Phoenix Project','Gene Kim','Information Technology (IT)','A business novel introducing IT operations, collaboration, and continuous delivery.','9781942788294'
 UNION ALL SELECT 'Computer Science: An Overview','J. Glenn Brookshear','Computer Science','A broad introduction to the core ideas and applications of computer science.','9780134875460'
 UNION ALL SELECT 'Operating System Concepts','Abraham Silberschatz','Computer Science','A foundational text on operating systems, processes, memory, and storage.','9781119800361'
 UNION ALL SELECT 'The C Programming Language','Brian W. Kernighan','Computer Science','A concise introduction to programming in C and core programming concepts.','9780131103627'
 UNION ALL SELECT 'Introduction to Algorithms','Thomas H. Cormen','Computer Science','A comprehensive reference to algorithms, data structures, and computational analysis.','9780262046305'
 UNION ALL SELECT 'Essentials of Public Health','Bernard J. Turnock','Health Science','An introduction to public health practice, prevention, and population wellbeing.','9781284230383'
 UNION ALL SELECT 'The Social Determinants of Health','Michael Marmot','Health Science','Research and perspectives on social conditions that shape health outcomes.','9780198565895'
 UNION ALL SELECT 'Where There Is No Doctor','David Werner','Health Science','A community-focused guide to health education and basic care.','9780942364156'
 UNION ALL SELECT 'Health Promotion Programs','Carl I. Fertman','Health Science','A practical guide to planning and evaluating health education programs.','9781118455294'
 UNION ALL SELECT 'How Learning Works','Susan A. Ambrose','Education','Research-based principles for designing effective teaching and learning.','9780470484104'
 UNION ALL SELECT 'Visible Learning','John Hattie','Education','A synthesis of research on teaching practices and student achievement.','9780415476188'
 UNION ALL SELECT 'Make It Stick','Peter C. Brown','Education','Evidence-based strategies for learning and retaining knowledge.','9780674729018'
 UNION ALL SELECT 'A Mind for Numbers','Barbara Oakley','Education','Practical approaches to learning mathematics, science, and challenging subjects.','9780399165245'
 UNION ALL SELECT 'Atomic Habits','James Clear','General Knowledge','A practical guide to building lasting habits through small, consistent improvements.','9780735211292'
 UNION ALL SELECT 'Rich Dad Poor Dad','Robert T. Kiyosaki','General Knowledge','Personal finance lessons presented through contrasting approaches to money and work.','9781612680194'
 UNION ALL SELECT 'Think and Grow Rich','Napoleon Hill','General Knowledge','A classic personal development book on goals, persistence, and achievement.','9781585424337'
 UNION ALL SELECT 'The 7 Habits of Highly Effective People','Stephen R. Covey','General Knowledge','A framework for personal effectiveness, relationships, and principled leadership.','9781982137274'
 UNION ALL SELECT 'How to Win Friends and Influence People','Dale Carnegie','General Knowledge','Practical advice on communication, listening, and working well with others.','9780671027032'
 UNION ALL SELECT 'The Power of Habit','Charles Duhigg','General Knowledge','An exploration of how habits form and how routines can be changed.','9780812981605'
 UNION ALL SELECT 'Deep Work','Cal Newport','General Knowledge','A case for focused work and practical strategies for protecting attention.','9781455586691'
 UNION ALL SELECT 'Manâ€™s Search for Meaning','Viktor E. Frankl','General Knowledge','Reflections on purpose, resilience, and finding meaning through hardship.','9780807014295'
 UNION ALL SELECT 'Factfulness','Hans Rosling','General Knowledge','A data-informed guide to understanding global trends and correcting common assumptions.','9781250107817'
 UNION ALL SELECT 'Sapiens','Yuval Noah Harari','General Knowledge','A wide-ranging account of human history and the forces that shaped societies.','9780062316097'
) x
JOIN authors a ON a.name=x.author
JOIN categories c ON c.name=x.category
WHERE NOT EXISTS(SELECT 1 FROM books existing LEFT JOIN authors ea ON ea.id=existing.author_id WHERE existing.title=x.title AND ea.name=x.author)
  AND (x.isbn IS NULL OR NOT EXISTS(SELECT 1 FROM books isbn_match WHERE isbn_match.isbn=x.isbn));
