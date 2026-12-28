-- Lost & Found Hub — demo seed data (import AFTER lost_and_found_db.sql)
-- Contains hashed demo passwords only. Change passwords before real use.
SET NAMES utf8mb4;
INSERT INTO `users` (`user_id`, `full_name`, `email`, `student_id`, `password_hash`) VALUES (1,'Arifin Rupom','arifin.cs2405006@niter.edu.bd','CS 2405006','$2y$12$OviAzZw07xlBYkRidc1hveaQSK7l4c8hhT3kvRAF188EcZBXNHDtG'),
(2,'Biprojit Saha','biprojit.cs2405007@niter.edu.bd','CS 2405007','$2y$12$5c3EjEDQ713hJ.u.LywQl.bxczrfkD4D2Y9bibpFY.OGkJoPi5tLe'),
(3,'Protiva Datta','protiva.cs2405025@niter.edu.bd','CS 2405025','$2y$12$cCLwMeuFBHbsS7MDCC935ed97U/nsUi2vU4wb8r1PpWqZ.9CxJrVm');
INSERT INTO `admins` (`admin_id`, `full_name`, `email`, `password_hash`) VALUES (4,'Campus Admin Officer','admin.lostfound@niter.edu.bd','$2y$12$VlqXPOuMtjcXj3SkuY2bdeCRDRsV5TzNf4Id1lWSS7h.6aOaROzSq'),
(5,'Lab Instructor CSE','instructor.cse@niter.edu.bd','$2y$12$UIXOxTFK3CQzV9fJc/zduO689kt4ULXFYr1IA/xPOUb4kMcff/39a');
INSERT INTO `categories` (`category_id`, `category_name`) VALUES (5,'Bags'),
(4,'Books & Notebooks'),
(7,'Electronics'),
(6,'Keys'),
(2,'Mobile Phones'),
(8,'Other Belongings'),
(1,'Student ID Cards'),
(3,'Wallets');
INSERT INTO `locations` (`location_id`, `location_name`) VALUES (3,'Admin Block'),
(2,'Cafeteria'),
(4,'Lab 3'),
(1,'Library'),
(5,'Main Gate'),
(6,'Room 204');
INSERT INTO `lost_items` (`lost_id`, `user_id`, `category_id`, `location_id`, `item_name`, `lost_date`, `status`) VALUES (2,2,2,2,'Mobile Phone','2026-12-06','Open'),
(4,1,6,4,'Keys','2026-12-07','Open'),
(6,3,4,6,'Notebook','2026-12-08','Open');
INSERT INTO `found_items` (`found_id`, `user_id`, `category_id`, `location_id`, `item_name`, `found_date`, `status`) VALUES (1,1,1,1,'Student ID Card','2026-12-05','Open'),
(3,3,3,3,'Black Wallet','2026-12-07','Matched'),
(5,2,5,5,'Backpack','2026-12-08','Returned');
INSERT INTO `item_images` (`image_id`, `lost_id`, `found_id`, `image_path`) VALUES (1,NULL,1,'uploads/id_card.jpg'),
(2,2,NULL,'uploads/phone.jpg'),
(3,NULL,3,'uploads/black_wallet.jpg'),
(4,4,NULL,'uploads/keys.jpg'),
(5,NULL,5,'uploads/backpack.jpg'),
(6,6,NULL,'uploads/notebook.jpg');
INSERT INTO `claims` (`claim_id`, `found_id`, `user_id`, `admin_id`, `proof_details`, `claim_status`) VALUES (1,3,1,4,'Black leather wallet containing a student metro pass and 500 BDT note.','Approved'),
(2,5,3,4,'Navy blue backpack with a scientific calculator inside the front zip.','Approved'),
(3,1,2,4,'Claiming student ID card with batch CS 24.','Rejected');
INSERT INTO `notifications` (`notif_id`, `user_id`, `message`, `is_read`) VALUES (1,1,'Your claim for Black Wallet is currently Pending Review by Admin.',0),
(2,3,'Your claim for Backpack has been approved and marked as Returned.',1),
(3,2,'A Mobile Phone matching your description was recently reported.',0);
