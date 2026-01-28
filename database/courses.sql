CREATE DATABASE coursera_ai;
USE coursera_ai;

CREATE TABLE courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(100),
    category VARCHAR(50),
    level VARCHAR(50),
    description TEXT
);

INSERT INTO courses (title, category, level, description) VALUES
('Web Development Basics', 'Development', 'Beginner', 'Learn HTML, CSS, and basics of web development'),
('PHP for Beginners', 'Development', 'Beginner', 'Learn PHP programming from scratch'),
('Advanced JavaScript', 'Development', 'Advanced', 'Deep dive into JavaScript concepts'),
('Data Science Intro', 'Data Science', 'Beginner', 'Learn basics of data science');
