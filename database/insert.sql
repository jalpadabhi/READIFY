USE bookstore;


--  This is category table

INSERT INTO categories (name) VALUES 
('Novel'),
('Fiction'),
('Horror'),
('Mystery');


-- ======================================
--  BOOKS (40)
-- ======================================

INSERT INTO books (category_id, title, category, author, price, image, rate, purchase_count) VALUES
(1,'Pride and Prejudice','Novel','Jane Austen',670,'../assets/images/pride-and-prejudice.png',4.7,48521),
(1,'To Kill a Mockingbird','Novel','Harper Lee',857,'../assets/images/mockingbird.webp',4.3,65321),
(1,'1984','Novel','George Orwell',729,'../assets/images/1984.png',4.8,67210),
(1,'The Great Gatsby','Novel','F. Scott Fitzgerald',840,'../assets/images/great_gatsby.jpg',4.5,46120),
(1,'Jane Eyre','Novel','Charlotte Brontë',530,'../assets/images/jane_eyre.jpg',4.1,23850),
(1,'Moby-Dick','Novel','Herman Melville',670,'../assets/images/moby_dick.jpg',4.6,49782),
(1,'War and Peace','Novel','Leo Tolstoy',747,'../assets/images/war-and-peace.jpg',4.0,65344),
(1,'The Catcher in the Rye','Novel','J.D. Salinger',810,'../assets/images/the_catcher_in_rye.jpg',4.9,66219),
(1,'Wuthering Heights','Novel','Emily Brontë',894,'../assets/images/wuthering_heights.jpg',4.4,45218),
(1,'Crime and Punishment','Novel','Fyodor Dostoevsky',790,'../assets/images/crime_panishment.webp',4.2,49754),

(2,'Don Quixote','Fiction','Miguel de Cervantes',720,'../assets/images/don_quixote.jpg',3.9,66851),
(2,'A Tale of Two Cities','Fiction','Charles Dickens',959,'../assets/images/two_cities.jpg',4.5,64920),
(2,'The Lord of the Rings','Fiction','J.R.R. Tolkien',806,'../assets/images/lord_of_ring_3.png',4.8,67110),
(2,'The Little Prince','Fiction','Antoine de Saint-Exupéry',729,'../assets/images/little_prince.jpg',4.6,45287),
(2,'Harry Potter and the Philosopher''s Stone','Fiction','J.K. Rowling',849,'../assets/images/harrypotter_2.jpg',4.7,66510),
(2,'And Then There Were None','Fiction','Agatha Christie',986,'../assets/images/then_there_were_none.jpg',4.3,47120),
(2,'Dream of the Red Chamber','Fiction','Cao Xueqin',830,'../assets/images/dreame_of_red_chamber.jpg',4.1,23840),
(2,'The Hobbit','Fiction','J.R.R. Tolkien',695,'../assets/images/the_hobbit.jpg',4.9,65120),
(2,'She: A History of Adventure','Fiction','H. Rider Haggard',930,'../assets/images/history_of_adventure.jpg',4.2,47218),
(2,'The Lion, the Witch and the Wardrobe','Fiction','C.S. Lewis',840,'../assets/images/lion_witch_wardrobe.jpg',4.0,31852),

(3,'Dracula','Horror','Bram Stoker',945,'../assets/images/dracula.jpg',3.8,46840),
(3,'Frankenstein','Horror','Mary Shelley',840,'../assets/images/frankenstein.jpg',4.4,65210),
(3,'The Shining','Horror','Stephen King',948,'../assets/images/the_shining.jpg',4.5,66420),
(3,'It','Horror','Stephen King',832,'../assets/images/it.jpg',4.6,65890),
(3,'Pet Sematary','Horror','Stephen King',777,'../assets/images/pet_sematary.jpg',4.7,47230),
(3,'The Exorcist','Horror','William Peter Blatty',821,'../assets/images/the_exorcist.jpg',4.3,43920),
(3,'Bird Box','Horror','Josh Malerman',893,'../assets/images/bird_box.jpg',4.1,31870),
(3,'The Haunting of Hill House','Horror','Shirley Jackson',875,'../assets/images/hunting_of_hill_house.jpg',4.8,23410),
(3,'Psycho','Horror','Robert Bloch',986,'../assets/images/psycho.webp',4.9,65580),
(3,'Hell House','Horror','Richard Matheson',940,'../assets/images/hell_house.jpg',4.2,39760),

(4,'And Then There Were None','Mystery','Agatha Christie',986,'../assets/images/then_there_were_none.jpg',3.7,65240),
(4,'The Da Vinci Code','Mystery','Dan Brown',648,'../assets/images/da_vonci_code.jpg',4.6,66530),
(4,'The Girl with the Dragon Tattoo','Mystery','Stieg Larsson',894,'../assets/images/girl_with_dragon.jpg',4.3,48920),
(4,'Gone Girl','Mystery','Gillian Flynn',893,'../assets/images/gone_girl.jpg',4.7,45810),
(4,'The Hound of the Baskervilles','Mystery','Arthur Conan Doyle',875,'../assets/images/hound_of_baskervilles.jpg',4.5,34950),
(4,'The Adventures of Sherlock Holmes','Mystery','Arthur Conan Doyle',703,'../assets/images/sherlock_4.jpg',4.1,23870),
(4,'The Murder of Roger Ackroyd','Mystery','Agatha Christie',946,'../assets/images/murder_of_roger.jpg',4.4,43180),
(4,'The Maltese Falcon','Mystery','Dashiell Hammett',859,'../assets/images/maltese_falcon.jpg',4.8,39240),
(4,'Shutter Island','Mystery','Dennis Lehane',967,'../assets/images/shutter_island.jpg',4.9,64820),
(4,'The Name of the Rose','Mystery','Umberto Eco',868,'../assets/images/name_of_rose.jpg',4.2,36750);




INSERT INTO book_info 
(book_id, category_id, publisher, language, pages, isbn, release_date, availability, full_description)
VALUES

(1,1,'Penguin Classics','English',432,'9780141439518','1813-01-28','In Stock',
'Pride and Prejudice is one of the most beloved novels in English literature written by Jane Austen. The story follows Elizabeth Bennet, an intelligent and independent young woman navigating the complexities of love, reputation, and social expectations in early 19th century England. When the wealthy yet reserved Mr. Darcy enters her life, misunderstandings and prejudice create tension between them. Over time, both characters grow and overcome their flaws, discovering the importance of humility, forgiveness, and genuine affection. The novel masterfully blends romance, wit, and social commentary while offering deep insights into class structures and gender roles of the era.'),

(2,1,'Harper Perennial','English',384,'9780061120084','1960-07-11','In Stock',
'To Kill a Mockingbird is a powerful novel written by Harper Lee that explores themes of racial injustice, morality, and compassion in the American South. The story is narrated by Scout Finch, a young girl whose father, Atticus Finch, is a lawyer defending a Black man falsely accused of a crime. Through the innocent eyes of Scout, readers witness the harsh realities of prejudice and discrimination. The novel beautifully captures childhood curiosity, courage, and the importance of standing up for justice even when society opposes it.'),

(3,1,'Signet Classics','English',328,'9780451524935','1949-06-08','In Stock',
'1984 by George Orwell is a dystopian novel that presents a terrifying vision of a totalitarian society where every action and thought is monitored by the government. The story follows Winston Smith, a man who secretly rebels against the oppressive regime led by the mysterious Big Brother. In a world filled with propaganda, surveillance, and manipulation of truth, Winston struggles to hold on to his individuality and humanity. The novel remains one of the most influential works of political fiction, warning readers about the dangers of authoritarian control.'),

(4,1,'Scribner','English',218,'9780743273565','1925-04-10','In Stock',
'The Great Gatsby by F. Scott Fitzgerald is a tragic story set during the roaring twenties in America. The novel follows Jay Gatsby, a mysterious millionaire who throws extravagant parties in hopes of reuniting with his lost love Daisy Buchanan. Narrated by Nick Carraway, the story explores themes of wealth, illusion, obsession, and the corruption hidden behind glamorous lifestyles. Fitzgerald’s writing captures the excitement and emptiness of the Jazz Age while exposing the dark side of the American Dream.'),

(5,1,'Penguin Classics','English',507,'9780142437209','1847-10-16','In Stock',
'Jane Eyre is a classic gothic romance novel written by Charlotte Brontë. It tells the story of an orphaned girl who grows up facing hardship and injustice but eventually becomes a strong and independent woman. Jane finds employment as a governess at Thornfield Hall, where she meets the mysterious Mr. Rochester. As their relationship develops, secrets hidden within the mansion begin to surface. The novel explores themes of morality, equality, love, and personal integrity, making it one of the most enduring works of Victorian literature.'),

(6,1,'Penguin Classics','English',585,'9780142437247','1851-11-14','In Stock',
'Moby-Dick by Herman Melville is an epic tale of obsession and revenge. The novel follows the journey of Ishmael, a sailor who joins the whaling ship Pequod commanded by the relentless Captain Ahab. Ahab is determined to hunt down the legendary white whale known as Moby Dick. As the voyage continues, the crew faces dangerous seas, philosophical reflections, and the destructive nature of obsession. The novel combines adventure with deep symbolism and remains a masterpiece of American literature.'),

(7,1,'Oxford Classics','English',1225,'9780199232765','1869-01-01','In Stock',
'War and Peace by Leo Tolstoy is one of the greatest novels ever written, combining historical events with deeply personal stories. Set during the Napoleonic wars, the novel follows the lives of several Russian families as they experience love, loss, war, and personal transformation. Tolstoy blends philosophy, politics, and human emotion into a sweeping narrative that captures the complexity of life and society.'),

(8,1,'Little Brown','English',277,'9780316769488','1951-07-16','In Stock',
'The Catcher in the Rye is a coming-of-age novel written by J.D. Salinger. The story follows Holden Caulfield, a rebellious teenager wandering through New York City after being expelled from school. Through his sarcastic and reflective narration, Holden expresses his struggles with loneliness, hypocrisy, and the loss of innocence. The novel remains an iconic exploration of teenage identity and alienation.'),

(9,1,'Penguin Classics','English',416,'9780141439556','1847-12-01','In Stock',
'Wuthering Heights by Emily Brontë is a dark and passionate story of love, revenge, and tragedy set on the wild Yorkshire moors. The novel centers on the intense and destructive relationship between Heathcliff and Catherine Earnshaw. Their emotional bond transcends social boundaries but ultimately leads to heartbreak and suffering for everyone around them.'),

(10,1,'Vintage Classics','English',671,'9780679734505','1866-01-01','In Stock',
'Crime and Punishment by Fyodor Dostoevsky is a psychological masterpiece that explores guilt, morality, and redemption. The novel follows Rodion Raskolnikov, a poor student who commits a murder believing himself intellectually superior to ordinary people. As he struggles with overwhelming guilt and paranoia, the story delves into the complexity of human conscience and justice.'),

(11,2,'Harper Collins','Spanish',992,'9780060934347','1605-01-16','In Stock',
'Don Quixote by Miguel de Cervantes is widely regarded as one of the greatest works of fiction ever written. The novel follows Alonso Quixano, a man who becomes so obsessed with tales of chivalry that he renames himself Don Quixote and sets out on a series of adventurous quests. Accompanied by his loyal squire Sancho Panza, he battles imaginary enemies and mistakes windmills for giants. Through humor, satire, and deep insight into human nature, Cervantes explores the thin line between reality and imagination.'),

(12,2,'Penguin Classics','English',489,'9780141439600','1859-04-30','In Stock',
'A Tale of Two Cities by Charles Dickens is a historical novel set during the turbulent years of the French Revolution. The story moves between London and Paris, depicting the lives of several interconnected characters caught in the chaos of political upheaval. Through themes of sacrifice, love, and redemption, Dickens portrays the brutality of revolution while emphasizing the power of personal transformation.'),

(13,2,'Houghton Mifflin','English',1178,'9780618640157','1954-07-29','In Stock',
'The Lord of the Rings by J.R.R. Tolkien is an epic fantasy saga that follows Frodo Baggins and his companions on a perilous journey to destroy the One Ring. Set in the richly imagined world of Middle-earth, the story explores courage, friendship, and the eternal battle between good and evil. Tolkien’s work has influenced generations of fantasy writers and remains a cornerstone of modern literature.'),

(14,2,'Wordsworth Editions','French',96,'9781853261589','1943-04-06','In Stock',
'The Little Prince by Antoine de Saint-Exupéry is a poetic and philosophical tale about a young prince who travels from planet to planet meeting unusual characters. Through these encounters, the story explores themes of love, loneliness, friendship, and the meaning of life. Though written as a children’s story, it carries profound messages that resonate deeply with adult readers.'),

(15,2,'Bloomsbury','English',309,'9780747532699','1997-06-26','In Stock',
'Harry Potter and the Philosopher’s Stone introduces readers to Harry Potter, an orphaned boy who discovers on his eleventh birthday that he is a wizard. Invited to attend Hogwarts School of Witchcraft and Wizardry, Harry forms lasting friendships while uncovering the mystery behind his parents’ deaths. The novel blends magic, adventure, and mystery, launching one of the most successful fantasy series in literary history.'),

(16,2,'Collins Crime Club','English',272,'9780007136834','1939-11-06','In Stock',
'And Then There Were None by Agatha Christie is considered one of the greatest mystery novels ever written. Ten strangers are invited to a secluded island, each hiding a dark secret from their past. As they begin to die one by one according to the verses of a mysterious nursery rhyme, paranoia and suspicion grow among the survivors.'),

(17,2,'Foreign Languages Press','Chinese',756,'9787119016627','1791-01-01','In Stock',
'Dream of the Red Chamber by Cao Xueqin is one of the Four Great Classical Novels of Chinese literature. The novel portrays the rise and fall of the Jia family and offers a vivid depiction of 18th-century Chinese society. Through romance, poetry, and tragedy, it explores themes of destiny, love, and the impermanence of wealth and power.'),

(18,2,'HarperCollins','English',310,'9780261102217','1937-09-21','In Stock',
'The Hobbit by J.R.R. Tolkien is a charming fantasy adventure about Bilbo Baggins, a quiet hobbit who is unexpectedly recruited to join a group of dwarves on a quest to reclaim their stolen treasure from the dragon Smaug. Along the journey, Bilbo discovers courage and resourcefulness he never knew he possessed.'),

(19,2,'Oxford Press','English',368,'9780192839633','1887-01-01','In Stock',
'She: A History of Adventure by H. Rider Haggard is a Victorian adventure novel that tells the story of an expedition into the unexplored regions of Africa. The explorers encounter a mysterious immortal queen known as Ayesha, whose beauty and power captivate everyone who meets her.'),

(20,2,'Geoffrey Bles','English',208,'9780064404990','1950-10-16','In Stock',
'The Lion, the Witch and the Wardrobe by C.S. Lewis tells the story of four siblings who discover a magical land called Narnia through an old wardrobe. Ruled by the evil White Witch, the land awaits the return of the noble lion Aslan who will restore peace and freedom.'),

(21,3,'Archibald Constable','English',418,'9780486411095','1897-05-26','In Stock',
'Dracula by Bram Stoker is a gothic horror novel that introduced the iconic vampire Count Dracula. Told through letters and diary entries, the story follows a group of people attempting to stop Dracula’s dark plans.'),

(22,3,'Penguin Classics','English',280,'9780143131847','1818-01-01','In Stock',
'Frankenstein by Mary Shelley tells the tragic story of Victor Frankenstein, a scientist who creates life through an unnatural experiment. The creature he brings to life seeks acceptance but faces rejection from society.'),

(23,3,'Doubleday','English',659,'9780385121675','1977-01-28','In Stock',
'The Shining by Stephen King is a psychological horror novel about Jack Torrance, who becomes winter caretaker of the isolated Overlook Hotel.'),

(24,3,'Viking Press','English',1138,'9780670813025','1986-09-15','In Stock',
'It by Stephen King follows a group of children who are terrorized by a shape-shifting entity often appearing as Pennywise the clown.'),

(25,3,'Anchor Books','English',374,'9780385121682','1983-11-14','In Stock',
'Pet Sematary is one of Stephen King’s most disturbing novels about a burial ground capable of bringing the dead back to life.'),

(26,3,'Harper & Row','English',340,'9780061007229','1971-01-01','In Stock',
'The Exorcist tells the terrifying story of a young girl possessed by a demonic spirit and the priests who attempt to save her.'),

(27,3,'Ecco','English',304,'9780062259658','2014-05-13','In Stock',
'Bird Box is a post-apocalyptic horror novel where mysterious creatures drive anyone who looks at them insane.'),

(28,3,'Penguin Classics','English',246,'9780143039983','1959-10-16','In Stock',
'The Haunting of Hill House follows a group of investigators exploring one of the most haunted houses ever recorded.'),

(29,3,'Simon & Schuster','English',192,'9780679756606','1959-01-01','In Stock',
'Psycho is the chilling psychological thriller about Norman Bates and the dark secrets of the Bates Motel.'),

(30,3,'Tor Books','English',384,'9780312868857','1971-01-01','In Stock',
'Hell House follows a group of researchers investigating the Belasco House, considered the most haunted house in the world.'),

(31,4,'Collins Crime Club','English',272,'9780007136834','1939-11-06','In Stock',
'And Then There Were None is a brilliant mystery novel where ten strangers are invited to a remote island and murdered one by one.'),

(32,4,'Doubleday','English',689,'9780385504201','2003-03-18','In Stock',
'The Da Vinci Code by Dan Brown is a fast-paced thriller blending art, religion, and secret societies.'),

(33,4,'Norstedts','Swedish',672,'9780307269751','2005-08-01','In Stock',
'The Girl with the Dragon Tattoo follows journalist Mikael Blomkvist and hacker Lisbeth Salander.'),

(34,4,'Crown Publishing','English',432,'9780307588364','2012-06-05','In Stock',
'Gone Girl is a psychological thriller about the mysterious disappearance of Amy Dunne.'),

(35,4,'George Newnes','English',256,'9780141034324','1902-04-01','In Stock',
'The Hound of the Baskervilles is one of Sherlock Holmes’s most famous investigations.'),

(36,4,'George Newnes','English',307,'9780140439076','1892-10-14','In Stock',
'The Adventures of Sherlock Holmes is a collection of twelve detective stories.'),

(37,4,'Collins Crime Club','English',312,'9780007527526','1926-06-01','In Stock',
'The Murder of Roger Ackroyd is one of Agatha Christie’s most celebrated detective novels.'),

(38,4,'Alfred A. Knopf','English',217,'9780679722649','1930-02-14','In Stock',
'The Maltese Falcon is a classic detective novel featuring private investigator Sam Spade.'),

(39,4,'William Morrow','English',369,'9780061288673','2003-04-15','In Stock',
'Shutter Island follows U.S. Marshal Teddy Daniels investigating the disappearance of a patient from an isolated mental hospital.'),

(40,4,'Harcourt','Italian',536,'9780156001311','1980-01-01','In Stock',
'The Name of the Rose is a historical mystery set in a medieval monastery where a series of murders occurs.');


-- this is for team mate table

INSERT INTO team_members (full_name, role, contact_email, phone_number, description, social_links, profile_image, status)
VALUES
('John Doe', 'Founder & Storyteller','john_doe@readify.com','9876543210', 'John Doe started Readify with a dream of helping future writers share their stories without barriers. As a writer himself, he knows the struggles and joys of turning ideas into books.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/john-doe.jpg', 'active'),
('Jane Smith', 'Editor & Writing Coach','janesmith12@readify.com','9876543211', 'Jane Smith works closely with aspiring authors, helping them refine their drafts and prepare their books for readers. He believes every story deserves to be told beautifully.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/jane_smith.jpg', 'active'),
('Michael Lee', 'Reader Community Manager','michael_675@readify.com','9876543212', 'Michael Lee builds bridges between readers and writers. He organizes reading events, book clubs, and ensures new voices are heard by the community.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/Michael_Lee.jpg', 'active'),
('Emily Brown', 'Platform Developer','emilybrown398@readify.com','9876543213', 'Emily Brown develops the tools that let writers publish easily and readers enjoy books online. She ensures Readify is smooth, fast, and accessible to all.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/emily_brown.jpg', 'active'),
('David Wilson', 'Creative Mentor','david_wilson@readify.com','9876543214' , 'David Wilson inspires young writers through workshops, writing challenges, and mentorship. He motivates future storytellers to bring their imagination to life.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/david_wilson.jpg', 'active'),
('Sophia Martinez', 'Book Curator','sophiamartinez509@readify.com','9876543215', 'Sophia Martinez selects and recommends books, making sure readers always discover high-quality stories, from classics to fresh voices.', 
'{"instagram":"#","twitter":"#","snapchat":"#"}', '../assets/images/sophia.jpg', 'active');



-- this is writers table

INSERT INTO writers 
(name, role, stars, image_path, recommended_book_name, recommended_book_image, quote, twitter_link, instagram_link, email) VALUES
('Jane Austen', 'UK | Novelist', 5, '../assets/images/Jane-Austen.avif', 'Pride and Prejudice', '../assets/images/pride-and-prejudice.png', 'Jane Austen’s novels explore love, social class, and human nature with sharp wit and keen insight. Her characters are complex, relatable, and timeless, making her work enduringly popular. A must-read for those who appreciate classic romantic storytelling.', 'https://twitter.com/janeausten', 'https://www.instagram.com/janeausten', 'contact@janeausten.com'),
('Harper Lee', 'USA | Novelist', 4, '../assets/images/Harper-Lee.webp', 'To Kill a Mockingbird', '../assets/images/mockingbird.webp', 'Harper Lee’s writing captures the innocence of childhood alongside the harsh realities of society. She teaches moral growth, empathy, and courage through her unforgettable characters. Her work continues to resonate worldwide.', 'https://twitter.com/harperlee', 'https://www.instagram.com/harperlee', 'contact@harperlee.com'),
('George Orwell', 'UK | Fiction & Dystopian', 5, '../assets/images/george_orwell.webp', '1984', '../assets/images/1984.png', 'George Orwell’s works are sharp critiques of power and society. His storytelling warns of authoritarianism and explores morality, freedom, and truth. A thought-provoking read for those who love political fiction.', 'https://twitter.com/georgeorwell', 'https://www.instagram.com/georgeorwell', 'contact@georgeorwell.com'),
('F. Scott Fitzgerald', 'USA | Novelist', 4, '../assets/images/f-scott-fitzgerald.webp', 'The Great Gatsby', '../assets/images/great_gatsby.jpg', 'F. Scott Fitzgerald captures the glamour and decay of the Jazz Age. His novels explore ambition, love, and the pursuit of dreams. The Great Gatsby remains an iconic masterpiece of American literature.', 'https://twitter.com/fscottfitz', 'https://www.instagram.com/fscottfitz', 'contact@fscottfitz.com'),
('Charlotte Brontë', 'UK | Gothic Novelist', 4, '../assets/images/charlotte_bronte.jpg', 'Jane Eyre', '../assets/images/jane_eyre.jpg', 'Charlotte Brontë blends gothic romance with themes of independence and morality. Her heroines are strong, intelligent, and inspiring. Jane Eyre continues to captivate readers with its passion and resilience.', 'https://twitter.com/charlottebronte', 'https://www.instagram.com/charlottebronte', 'contact@charlottebronte.com'),
('J.R.R. Tolkien', 'UK | Fantasy Novelist', 5, '../assets/images/J.R.R.-Tolkien.webp', 'The Lord of the Rings', '../assets/images/lord_of_ring_3.png', 'Tolkien’s epic tales of Middle-earth are legendary. His storytelling weaves rich worlds, heroic quests, and timeless themes of friendship and courage. Essential reading for fantasy lovers.', 'https://twitter.com/jrrtolkien', 'https://www.instagram.com/jrrtolkien', 'contact@jrrtolkien.com'),
('J.K. Rowling', 'UK | Fantasy Author', 5, '../assets/images/j.k.rowlling.jpg', 'Harry Potter', '../assets/images/harrypotter_2.jpg', 'J.K. Rowling created a magical universe that inspires imagination and bravery. Her stories combine adventure, friendship, and moral lessons. Harry Potter remains beloved by readers of all ages.', 'https://twitter.com/jkrowling', 'https://www.instagram.com/jkrowling', 'contact@jkrowling.com'),
('Agatha Christie', 'UK | Mystery Novelist', 4, '../assets/images/agatha-christie.jpg', 'And Then There Were None', '../assets/images/then_there_were_none.jpg', 'Agatha Christie’s mysteries are ingenious and suspenseful. Her plots twist and turn, keeping readers guessing until the final page. A must-read for mystery enthusiasts.', 'https://twitter.com/agathachristie', 'https://www.instagram.com/agathachristie', 'contact@agathachristie.com'),
('Stephen King', 'USA | Horror Novelist', 5, '../assets/images/stephen_king.jpg', 'The Shining', '../assets/images/the_shining.jpg', 'Stephen King is a master of horror and suspense. His novels explore fear, human psychology, and the supernatural. The Shining is a chilling masterpiece of modern horror.', 'https://twitter.com/stephenking', 'https://www.instagram.com/stephenking', 'contact@stephenking.com'),
('C.S. Lewis', 'UK | Fantasy & Fiction', 4, '../assets/images/CS-Lewis_1.jpg', 'The Lion, the Witch & Wardrobe', '../assets/images/lion_witch_wardrobe.jpg', 'C.S. Lewis creates imaginative worlds that teach values and wonder. His stories combine fantasy with moral lessons. The Chronicles of Narnia continue to inspire generations.', 'https://twitter.com/cslewis', 'https://www.instagram.com/cslewis', 'contact@cslewis.com');


-- -- ======================================
-- -- HORROR BOOKS (10)
-- -- ======================================
-- INSERT INTO books (category_id, title, category_name, author, price, description, image, rate) VALUES
-- (3, 'Dracula', 'Horror', 'Bram Stoker', 945, 'A gothic horror classic introducing Count Dracula, exploring themes of fear, superstition, and the clash between modern science and ancient evil.', '../assets/images/dracula.jpg', 3.8),
-- (3, 'Frankenstein', 'Horror', 'Mary Shelley', 840, 'A groundbreaking novel where Victor Frankenstein creates a living being, only to face tragic consequences as the creature seeks revenge.', '../assets/images/frankenstein.jpg', 4.4),
-- (3, 'The Shining', 'Horror', 'Stephen King', 948, 'A chilling story about Jack Torrance, who becomes caretaker of the haunted Overlook Hotel, where malevolent forces drive him to madness.', '../assets/images/the_shining.jpg', 4.5),
-- (3, 'It', 'Horror', 'Stephen King', 832, 'An epic horror novel about a group of children confronting a shape-shifting evil that often appears as Pennywise the clown.', '../assets/images/it.jpg', 4.6),
-- (3, 'Pet Sematary', 'Horror', 'Stephen King', 777, 'A terrifying tale where a burial ground with dark powers brings the dead back to life, but at a horrifying cost.', '../assets/images/pet_sematary.jpg', 4.7),
-- (3, 'The Exorcist', 'Horror', 'William Peter Blatty', 821, 'Inspired by a real exorcism case, this novel tells the story of a young girl possessed by a demonic entity and the priests who fight to save her.', '../assets/images/the_exorcist.jpg', 4.3),
-- (3, 'Bird Box', 'Horror', 'Josh Malerman', 893, 'A post-apocalyptic horror story where unseen creatures cause madness and death, forcing survivors to navigate the world blindfolded.', '../assets/images/bird_box.jpg', 4.1),
-- (3, 'The Haunting of Hill House', 'Horror', 'Shirley Jackson', 875, 'A psychological horror classic about four people exploring a haunted mansion with a dark, malevolent history.', '../assets/images/hunting_of_hill_house.jpg', 4.8),
-- (3, 'Psycho', 'Horror', 'Robert Bloch', 986, 'The chilling novel that inspired Hitchcock’s masterpiece, following Norman Bates and the terrifying secrets of the Bates Motel.', '../assets/images/psycho.webp', 4.9),
-- (3, 'Hell House', 'Horror', 'Richard Matheson', 940, 'A gripping haunted house story where a group of investigators confront the terrifying supernatural forces of the Belasco House.', '../assets/images/hell_house.jpg', 4.2);


-- -- ======================================
-- -- MYSTERY BOOKS (10)
-- -- ======================================
-- INSERT INTO books (category_id, title, category_name, author, price, description, image, rate) VALUES
-- (4, 'And Then There Were None', 'Mystery', 'Agatha Christie', 986, 'A classic mystery where ten strangers are invited to an isolated island, only to be killed one by one in a chilling sequence.', '../assets/images/then_there_were_none.jpg', 3.7),
-- (4, 'The Da Vinci Code', 'Mystery', 'Dan Brown', 648, 'A fast-paced thriller combining art, religion, and secret societies, following Robert Langdon as he unravels a conspiracy within the Catholic Church.', '../assets/images/da_vonci_code.jpg', 4.6),
-- (4, 'The Girl with the Dragon Tattoo', 'Mystery', 'Stieg Larsson', 894, 'A gripping novel about journalist Mikael Blomkvist and hacker Lisbeth Salander investigating a decades-old disappearance within a wealthy family.', '../assets/images/girl_with_dragon.jpg', 4.3),
-- (4, 'Gone Girl', 'Mystery', 'Gillian Flynn', 893, 'A psychological thriller about the disappearance of Amy Dunne and the dark secrets of her marriage to Nick.', '../assets/images/gone_girl.jpg', 4.7),
-- (4, 'The Hound of the Baskervilles', 'Mystery', 'Arthur Conan Doyle', 875, 'Sherlock Holmes and Dr. Watson investigate the legend of a supernatural hound haunting the Baskerville family.', '../assets/images/hound_of_baskervilles.jpg', 4.5),
-- (4, 'The Adventures of Sherlock Holmes', 'Mystery', 'Arthur Conan Doyle', 703, 'A collection of twelve short stories featuring the brilliant detective Sherlock Holmes and his loyal companion Dr. Watson.', '../assets/images/sherlock_4.jpg', 4.1),
-- (4, 'The Murder of Roger Ackroyd', 'Mystery', 'Agatha Christie', 946, 'One of Christie’s most famous detective novels, featuring Hercule Poirot solving the mysterious murder of Roger Ackroyd.', '../assets/images/murder_of_roger.jpg', 4.4),
-- (4, 'The Maltese Falcon', 'Mystery', 'Dashiell Hammett', 859, 'A hard-boiled detective story featuring Sam Spade, who becomes entangled in a dangerous hunt for a priceless statuette.', '../assets/images/maltese_falcon.jpg', 4.8),
-- (4, 'Shutter Island', 'Mystery', 'Dennis Lehane', 967, 'U.S. Marshal Teddy Daniels investigates the disappearance of a patient from a psychiatric facility, uncovering shocking truths.', '../assets/images/shutter_island.jpg', 4.9),
-- (4, 'The Name of the Rose', 'Mystery', 'Umberto Eco', 868, 'A historical murder mystery set in a 14th-century Italian monastery, blending philosophy, theology, and crime investigation.', '../assets/images/name_of_rose.jpg', 4.2);

