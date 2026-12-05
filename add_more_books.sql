USE open_library;

-- Safe to run on an existing installation: adds only missing subject tags,
-- authors, and sample titles. It does not drop or modify existing records.
INSERT IGNORE INTO categories(name,description) VALUES
('Fantasy','Magical worlds, quests and imaginative fiction'),
('Mystery','Puzzles, investigations and suspense'),
('Education','Learning, teaching and practical knowledge'),
('Psychology','How people think, feel and behave'),
('Art & Design','Visual culture, creativity and design'),
('Travel','Places, journeys and cultures');

INSERT IGNORE INTO authors(name) VALUES
('J.R.R. Tolkien'),('J.K. Rowling'),('Frank Herbert'),('Andy Weir'),
('Tara Westover'),('F. Scott Fitzgerald'),('Jane Austen'),('Harper Lee'),
('Markus Zusak'),('Paulo Coelho'),('Daniel Kahneman'),('Stephen Hawking'),
('Don Norman'),('Morgan Housel'),('Antoine de Saint-Exupéry'),('Sun Tzu');

INSERT IGNORE INTO books(title,author_id,category_id,description,isbn,published_on,cover_image,quantity,available) VALUES
('The Hobbit',(SELECT id FROM authors WHERE name='J.R.R. Tolkien'),(SELECT id FROM categories WHERE name='Fantasy'),'A quiet homebody is swept into a remarkable adventure across Middle-earth.','9780547928227','1937-09-21','https://covers.openlibrary.org/b/isbn/9780547928227-L.jpg',4,4),
('Harry Potter and the Sorcerer’s Stone',(SELECT id FROM authors WHERE name='J.K. Rowling'),(SELECT id FROM categories WHERE name='Fantasy'),'A young wizard discovers a hidden world of friendship, courage and magic.','9780590353427','1997-06-26','https://covers.openlibrary.org/b/isbn/9780590353427-L.jpg',5,5),
('Dune',(SELECT id FROM authors WHERE name='Frank Herbert'),(SELECT id FROM categories WHERE name='Science & Technology'),'An epic science fiction story of power, ecology and survival on a desert planet.','9780441172719','1965-08-01','https://covers.openlibrary.org/b/isbn/9780441172719-L.jpg',3,3),
('The Martian',(SELECT id FROM authors WHERE name='Andy Weir'),(SELECT id FROM categories WHERE name='Science & Technology'),'An astronaut uses ingenuity and science to survive alone on Mars.','9780553418026','2011-09-27','https://covers.openlibrary.org/b/isbn/9780553418026-L.jpg',4,4),
('Educated',(SELECT id FROM authors WHERE name='Tara Westover'),(SELECT id FROM categories WHERE name='Education'),'A memoir about family, self-invention and the transformative power of education.','9780399590504','2018-02-20','https://covers.openlibrary.org/b/isbn/9780399590504-L.jpg',3,3),
('The Great Gatsby',(SELECT id FROM authors WHERE name='F. Scott Fitzgerald'),(SELECT id FROM categories WHERE name='Literature'),'A vivid portrait of ambition, longing and the Jazz Age.','9780743273565','1925-04-10','https://covers.openlibrary.org/b/isbn/9780743273565-L.jpg',4,4),
('Pride and Prejudice',(SELECT id FROM authors WHERE name='Jane Austen'),(SELECT id FROM categories WHERE name='Literature'),'A beloved comedy of manners, family and unexpected affection.','9780141439518','1813-01-28','https://covers.openlibrary.org/b/isbn/9780141439518-L.jpg',4,4),
('To Kill a Mockingbird',(SELECT id FROM authors WHERE name='Harper Lee'),(SELECT id FROM categories WHERE name='Literature'),'A moving story of justice, childhood and moral courage in the American South.','9780060935467','1960-07-11','https://covers.openlibrary.org/b/isbn/9780060935467-L.jpg',5,5),
('The Book Thief',(SELECT id FROM authors WHERE name='Markus Zusak'),(SELECT id FROM categories WHERE name='History'),'A powerful story of words, compassion and survival in wartime Germany.','9780375842207','2005-03-14','https://covers.openlibrary.org/b/isbn/9780375842207-L.jpg',3,3),
('The Alchemist',(SELECT id FROM authors WHERE name='Paulo Coelho'),(SELECT id FROM categories WHERE name='Literature'),'A young shepherd follows a journey in search of purpose and a hidden treasure.','9780061122415','1988-01-01','https://covers.openlibrary.org/b/isbn/9780061122415-L.jpg',4,4),
('Thinking, Fast and Slow',(SELECT id FROM authors WHERE name='Daniel Kahneman'),(SELECT id FROM categories WHERE name='Psychology'),'A fascinating guide to the two systems that shape how we think and decide.','9780374533557','2011-10-25','https://covers.openlibrary.org/b/isbn/9780374533557-L.jpg',3,3),
('A Brief History of Time',(SELECT id FROM authors WHERE name='Stephen Hawking'),(SELECT id FROM categories WHERE name='Science & Technology'),'An accessible journey through the origins and structure of the universe.','9780553380163','1988-04-01','https://covers.openlibrary.org/b/isbn/9780553380163-L.jpg',3,3),
('The Design of Everyday Things',(SELECT id FROM authors WHERE name='Don Norman'),(SELECT id FROM categories WHERE name='Art & Design'),'A classic guide to making everyday products easier and more intuitive to use.','9780465050659','1988-01-01','https://covers.openlibrary.org/b/isbn/9780465050659-L.jpg',2,2),
('The Psychology of Money',(SELECT id FROM authors WHERE name='Morgan Housel'),(SELECT id FROM categories WHERE name='Business'),'Timeless lessons on wealth, behavior and making better financial decisions.','9780857197689','2020-09-08','https://covers.openlibrary.org/b/isbn/9780857197689-L.jpg',4,4),
('The Little Prince',(SELECT id FROM authors WHERE name='Antoine de Saint-Exupéry'),(SELECT id FROM categories WHERE name='Literature'),'A poetic fable about friendship, imagination and seeing with the heart.','9780156012195','1943-04-06','https://covers.openlibrary.org/b/isbn/9780156012195-L.jpg',4,4),
('The Art of War',(SELECT id FROM authors WHERE name='Sun Tzu'),(SELECT id FROM categories WHERE name='History'),'A concise ancient classic on strategy, leadership and careful preparation.','9781590302255',NULL,'https://covers.openlibrary.org/b/isbn/9781590302255-L.jpg',2,2);
