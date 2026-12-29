-- Creates the database for the drink shop and adds a few example products.
-- Import it with phpMyAdmin or: mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS drink CHARACTER SET utf8mb4;
USE drink;

CREATE TABLE `User` (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  firstName VARCHAR(255),
  lastName VARCHAR(255),
  company VARCHAR(255),
  street VARCHAR(255),
  postcode VARCHAR(255),
  city VARCHAR(255),
  country VARCHAR(255),
  telefone VARCHAR(255)
);

CREATE TABLE `Product` (
  id INT AUTO_INCREMENT PRIMARY KEY,
  productName VARCHAR(255) NOT NULL,
  productTitle VARCHAR(40),
  description VARCHAR(1000),
  ingredient VARCHAR(200),
  price DECIMAL(10,2) NOT NULL,
  image VARCHAR(255),
  splashStyle VARCHAR(512)
);

-- An order without an orderDate is still a cart. Guests are found by sessionId, customers by userId.
CREATE TABLE `Order` (
  id INT AUTO_INCREMENT PRIMARY KEY,
  userId INT,
  sessionId VARCHAR(255),
  orderDate DATETIME,
  paidAt DATETIME,
  FOREIGN KEY (userId) REFERENCES `User`(id)
);

CREATE TABLE `OrderDetail` (
  orderId INT NOT NULL,
  productId INT NOT NULL,
  amount INT NOT NULL,
  PRIMARY KEY (orderId, productId),
  FOREIGN KEY (orderId) REFERENCES `Order`(id),
  FOREIGN KEY (productId) REFERENCES `Product`(id)
);

INSERT INTO `Product` (productName, ingredient, price, image, splashStyle) VALUES
  ('Lemon', 'Sparkling water, lemon juice', 1.50, 'lemon.svg', 'color: #e8b500;'),
  ('Grapefruit', 'Sparkling water, grapefruit juice', 1.50, 'grapefruit.svg', 'color: #e8705a;'),
  ('Lime', 'Sparkling water, lime juice', 1.50, 'lime.svg', 'color: #6fae3a;'),
  ('Raspberry', 'Sparkling water, raspberry juice', 1.80, 'raspberry.svg', 'color: #c93a68;');
