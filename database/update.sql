
USE bookstore;

-- ALTER TABLE books ADD purchase_count INT DEFAULT 0;

-- ALTER TABLE books 
-- ADD COLUMN rate DECIMAL(3,1) DEFAULT NULL AFTER price;


-- UPDATE BOOK TABLE WITH RATE NAMED FIELD
-- Assign ratings for all 40 books

-- UPDATE books SET rate = 4.7 WHERE id = 1;
-- UPDATE books SET rate = 4.3 WHERE id = 2;
-- UPDATE books SET rate = 4.8 WHERE id = 3;
-- UPDATE books SET rate = 4.5 WHERE id = 4;
-- UPDATE books SET rate = 4.1 WHERE id = 5;
-- UPDATE books SET rate = 4.6 WHERE id = 6;
-- UPDATE books SET rate = 4.0 WHERE id = 7;
-- UPDATE books SET rate = 4.9 WHERE id = 8;
-- UPDATE books SET rate = 4.4 WHERE id = 9;
-- UPDATE books SET rate = 4.2 WHERE id = 10;

-- UPDATE books SET rate = 3.9 WHERE id = 11;
-- UPDATE books SET rate = 4.5 WHERE id = 12;
-- UPDATE books SET rate = 4.8 WHERE id = 13;
-- UPDATE books SET rate = 4.6 WHERE id = 14;
-- UPDATE books SET rate = 4.7 WHERE id = 15;
-- UPDATE books SET rate = 4.3 WHERE id = 16;
-- UPDATE books SET rate = 4.1 WHERE id = 17;
-- UPDATE books SET rate = 4.9 WHERE id = 18;
-- UPDATE books SET rate = 4.2 WHERE id = 19;
-- UPDATE books SET rate = 4.0 WHERE id = 20;

-- UPDATE books SET rate = 3.8 WHERE id = 21;
-- UPDATE books SET rate = 4.4 WHERE id = 22;
-- UPDATE books SET rate = 4.5 WHERE id = 23;
-- UPDATE books SET rate = 4.6 WHERE id = 24;
-- UPDATE books SET rate = 4.7 WHERE id = 25;
-- UPDATE books SET rate = 4.3 WHERE id = 26;
-- UPDATE books SET rate = 4.1 WHERE id = 27;
-- UPDATE books SET rate = 4.8 WHERE id = 28;
-- UPDATE books SET rate = 4.9 WHERE id = 29;
-- UPDATE books SET rate = 4.2 WHERE id = 30;

-- UPDATE books SET rate = 3.7 WHERE id = 31;
-- UPDATE books SET rate = 4.6 WHERE id = 32;
-- UPDATE books SET rate = 4.3 WHERE id = 33;
-- UPDATE books SET rate = 4.7 WHERE id = 34;
-- UPDATE books SET rate = 4.5 WHERE id = 35;
-- UPDATE books SET rate = 4.1 WHERE id = 36;
-- UPDATE books SET rate = 4.4 WHERE id = 37;
-- UPDATE books SET rate = 4.8 WHERE id = 38;
-- UPDATE books SET rate = 4.9 WHERE id = 39;
-- UPDATE books SET rate = 4.2 WHERE id = 40;

-- UPDATE books
-- SET price = ROUND(price * 73, 0);

-- ALTER TABLE books 
-- MODIFY price DECIMAL(10,2) NOT NULL;

-- ALTER TABLE books ADD COLUMN price_usd DECIMAL(10,2);

-- ALTER TABLE books 
-- MODIFY price INT NOT NULL;

-- DELETE FROM books;

-- ALTER TABLE books
-- DROP COLUMN price;

-- ALTER TABLE books
-- ADD COLUMN price DECIMAL(10,2) NOT NULL AFTER author;


UPDATE books SET pdf_file = '../assets/book_pdf/Pride and Prejudice.pdf' WHERE title = 'Pride and Prejudice';

UPDATE books SET pdf_file = '../assets/book_pdf/The Great Gatsby.pdf' WHERE title = 'The Great Gatsby';

UPDATE books SET pdf_file = '../assets/book_pdf/Jane Eyre.pdf' WHERE title = 'Jane Eyre';

UPDATE books SET pdf_file = '../assets/book_pdf/Moby-Dick.pdf' WHERE title = 'Moby-Dick';

UPDATE books SET pdf_file = '../assets/book_pdf/War and Peace.pdf' WHERE title = 'War and Peace';

UPDATE books SET pdf_file = '../assets/book_pdf/Wuthering Heights.pdf' WHERE title = 'Wuthering Heights';

UPDATE books SET pdf_file = '../assets/book_pdf/Crime and Punishment.pdf' WHERE title = 'Crime and Punishment';

UPDATE books SET pdf_file = '../assets/book_pdf/Don Quixote.pdf' WHERE title = 'Don Quixote';

UPDATE books SET pdf_file = '../assets/book_pdf/A Tale of Two Cities.pdf' WHERE title = 'A Tale of Two Cities';

UPDATE books SET pdf_file = '../assets/book_pdf/The Little Prince.pdf' WHERE title = 'The Little Prince';

UPDATE books SET pdf_file = '../assets/book_pdf/She A History of Adventure.pdf' WHERE title = 'She: A History of Adventure';

UPDATE books SET pdf_file = '../assets/book_pdf/The Hound of the Baskervilles.pdf' WHERE title = 'The Hound of the Baskervilles';

UPDATE books SET pdf_file = '../assets/book_pdf/The Adventures of Sherlock Holmes.pdf' WHERE title = 'The Adventures of Sherlock Holmes';

UPDATE books SET pdf_file = '../assets/book_pdf/Dracula.pdf' WHERE title = 'Dracula';

UPDATE books SET pdf_file = '../assets/book_pdf/Frankenstein.pdf' WHERE title = 'Frankenstein';

UPDATE books SET pdf_file = '../assets/book_pdf/To Kill a Mockingbird.pdf' WHERE title = 'To Kill a Mockingbird';

UPDATE books SET pdf_file = '../assets/book_pdf/1984.pdf' WHERE title = '1984';

UPDATE books SET pdf_file = '../assets/book_pdf/The Catcher in the Rye.pdf' WHERE title = 'The Catcher in the Rye';


-- NOVEL BOOKS
-- UPDATE books SET price = 670 WHERE title = 'Pride and Prejudice';
-- UPDATE books SET price = 857 WHERE title = 'To Kill a Mockingbird';
-- UPDATE books SET price = 729 WHERE title = '1984';
-- UPDATE books SET price = 840 WHERE title = 'The Great Gatsby';
-- UPDATE books SET price = 530 WHERE title = 'Jane Eyre';
-- UPDATE books SET price = 670 WHERE title = 'Moby-Dick';
-- UPDATE books SET price = 747 WHERE title = 'War and Peace';
-- UPDATE books SET price = 810 WHERE title = 'The Catcher in the Rye';
-- UPDATE books SET price = 894 WHERE title = 'Wuthering Heights';
-- UPDATE books SET price = 790 WHERE title = 'Crime and Punishment';

-- FICTION BOOKS
-- UPDATE books SET price = 720 WHERE title = 'Don Quixote';
-- UPDATE books SET price = 959 WHERE title = 'A Tale of Two Cities';
-- UPDATE books SET price = 806 WHERE title = 'The Lord of the Rings';
-- UPDATE books SET price = 729 WHERE title = 'The Little Prince';
-- UPDATE books SET price = 849 WHERE title = 'Harry Potter and the Philosopher''s Stone';
-- UPDATE books SET price = 967 WHERE title = 'And Then There Were None';
-- UPDATE books SET price = 830 WHERE title = 'Dream of the Red Chamber';
-- UPDATE books SET price = 695 WHERE title = 'The Hobbit';
-- UPDATE books SET price = 930 WHERE title = 'She: A History of Adventure';
-- UPDATE books SET price = 840 WHERE title = 'The Lion, the Witch and the Wardrobe';

-- HORROR BOOKS
-- UPDATE books SET price = 945 WHERE title = 'Dracula';
-- UPDATE books SET price = 840 WHERE title = 'Frankenstein';
-- UPDATE books SET price = 948 WHERE title = 'The Shining';
-- UPDATE books SET price = 832 WHERE title = 'It';
-- UPDATE books SET price = 777 WHERE title = 'Pet Sematary';
-- UPDATE books SET price = 821 WHERE title = 'The Exorcist';
-- UPDATE books SET price = 893 WHERE title = 'Bird Box';
-- UPDATE books SET price = 875 WHERE title = 'The Haunting of Hill House';
-- UPDATE books SET price = 986 WHERE title = 'Psycho';
-- UPDATE books SET price = 940 WHERE title = 'Hell House';

-- MYSTERY BOOKS
-- UPDATE books SET price = 986 WHERE title = 'And Then There Were None';
-- UPDATE books SET price = 648 WHERE title = 'The Da Vinci Code';
-- UPDATE books SET price = 894 WHERE title = 'The Girl with the Dragon Tattoo';
-- UPDATE books SET price = 893 WHERE title = 'Gone Girl';
-- UPDATE books SET price = 875 WHERE title = 'The Hound of the Baskervilles';
-- UPDATE books SET price = 703 WHERE title = 'The Adventures of Sherlock Holmes';
-- UPDATE books SET price = 946 WHERE title = 'The Murder of Roger Ackroyd';
-- UPDATE books SET price = 859 WHERE title = 'The Maltese Falcon';
-- UPDATE books SET price = 967 WHERE title = 'Shutter Island';
-- UPDATE books SET price = 868 WHERE title = 'The Name of the Rose';




-- Order table
ALTER TABLE orders
ADD COLUMN customer_id INT NOT NULL AFTER user_id,
ADD FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE;

-- Cart table
ALTER TABLE cart
ADD COLUMN price DECIMAL(10,2) NOT NULL AFTER quantity;


-- user_logs table
ALTER TABLE user_logs
ADD COLUMN email VARCHAR(255) NOT NULL AFTER user_id;


-- user table
ALTER TABLE users
ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user';



-- books table
ALTER TABLE books 
ADD COLUMN category_id INT AFTER id;

ALTER TABLE books
ADD CONSTRAINT fk_books_category
FOREIGN KEY (category_id) REFERENCES categories(id)
ON DELETE CASCADE           --jo category delete thase to automatically related books pan delete thase.
ON UPDATE CASCADE;          --jo category id update thase to books ma pan update thase.


-- books table

-- NOVEL BOOKS
UPDATE books SET category_id = 1 WHERE title IN (
    'Pride and Prejudice',
    'To Kill a Mockingbird',
    '1984',
    'The Great Gatsby',
    'Jane Eyre',
    'Moby-Dick',
    'War and Peace',
    'The Catcher in the Rye',
    'Wuthering Heights',
    'Crime and Punishment'
);

-- FICTION BOOKS
UPDATE books SET category_id = 2 WHERE title IN (
    'Don Quixote',
    'A Tale of Two Cities',
    'The Lord of the Rings',
    'The Little Prince',
    'Harry Potter and the Philosopher''s Stone',
    'And Then There Were None',
    'Dream of the Red Chamber',
    'The Hobbit',
    'She: A History of Adventure',
    'The Lion, the Witch and the Wardrobe'
);

-- HORROR BOOKS
UPDATE books SET category_id = 3 WHERE title IN (
    'Dracula',
    'Frankenstein',
    'The Shining',
    'It',
    'Pet Sematary',
    'The Exorcist',
    'Bird Box',
    'The Haunting of Hill House',
    'Psycho',
    'Hell House'
);

-- MYSTERY BOOKS
UPDATE books SET category_id = 4 WHERE title IN (
    'And Then There Were None',
    'The Da Vinci Code',
    'The Girl with the Dragon Tattoo',
    'Gone Girl',
    'The Hound of the Baskervilles',
    'The Adventures of Sherlock Holmes',
    'The Murder of Roger Ackroyd',
    'The Maltese Falcon',
    'Shutter Island',
    'The Name of the Rose'
);


