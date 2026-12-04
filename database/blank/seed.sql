-- Blank client database. Import schema.sql, then seed.sql.
-- Target must be an empty database. Never import this into b2c.
CREATE DATABASE IF NOT EXISTS `store` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `store`;
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

LOCK TABLES `attribute_value_dependencies` WRITE;
/*!40000 ALTER TABLE `attribute_value_dependencies` DISABLE KEYS */;
/*!40000 ALTER TABLE `attribute_value_dependencies` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `attribute_values` WRITE;
/*!40000 ALTER TABLE `attribute_values` DISABLE KEYS */;
/*!40000 ALTER TABLE `attribute_values` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `attributes` WRITE;
/*!40000 ALTER TABLE `attributes` DISABLE KEYS */;
/*!40000 ALTER TABLE `attributes` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `brands` WRITE;
/*!40000 ALTER TABLE `brands` DISABLE KEYS */;
INSERT INTO `brands` VALUES (1,'Bez brenda','bez-brenda',NULL,NULL,NULL,NULL,NULL,'active',NULL,NULL,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `brands` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,NULL,'Default Category',NULL,'product_category',1,NULL,'2026-12-04 09:17:35','2026-12-04 09:17:35',NULL);
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `category_custom_attributes` WRITE;
/*!40000 ALTER TABLE `category_custom_attributes` DISABLE KEYS */;
/*!40000 ALTER TABLE `category_custom_attributes` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `category_store` WRITE;
/*!40000 ALTER TABLE `category_store` DISABLE KEYS */;
INSERT INTO `category_store` VALUES (1,1,1,1,1,'default-category',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,NULL,NULL,NULL,'default','grid',3,1,NULL,NULL,NULL,0,1,1,NULL,0,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,'products_and_page','position',NULL,NULL,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `category_store` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blocks` WRITE;
/*!40000 ALTER TABLE `cms_blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blocks` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blog_categories` WRITE;
/*!40000 ALTER TABLE `cms_blog_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blog_categories` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blog_post_category` WRITE;
/*!40000 ALTER TABLE `cms_blog_post_category` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blog_post_category` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blog_post_tag` WRITE;
/*!40000 ALTER TABLE `cms_blog_post_tag` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blog_post_tag` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blog_posts` WRITE;
/*!40000 ALTER TABLE `cms_blog_posts` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blog_posts` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_blog_tags` WRITE;
/*!40000 ALTER TABLE `cms_blog_tags` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_blog_tags` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_menu_items` WRITE;
/*!40000 ALTER TABLE `cms_menu_items` DISABLE KEYS */;
INSERT INTO `cms_menu_items` VALUES (1,1,NULL,0,'custom','Home','/',NULL,NULL,0,NULL,0,0,0,'narrow',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `cms_menu_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_menus` WRITE;
/*!40000 ALTER TABLE `cms_menus` DISABLE KEYS */;
INSERT INTO `cms_menus` VALUES (1,1,'main-menu','Main menu',1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(2,1,'footer-menu','Footer menu',1,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `cms_menus` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_page_revisions` WRITE;
/*!40000 ALTER TABLE `cms_page_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_page_revisions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `cms_pages` WRITE;
/*!40000 ALTER TABLE `cms_pages` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_pages` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `composer_global_block_revisions` WRITE;
/*!40000 ALTER TABLE `composer_global_block_revisions` DISABLE KEYS */;
/*!40000 ALTER TABLE `composer_global_block_revisions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `composer_global_blocks` WRITE;
/*!40000 ALTER TABLE `composer_global_blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `composer_global_blocks` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `countries` WRITE;
/*!40000 ALTER TABLE `countries` DISABLE KEYS */;
INSERT INTO `countries` VALUES (1,'RS','SRB','Srbija','+381',1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(2,'HR','HRV','Hrvatska','+385',1,10,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(3,'BA','BIH','Bosna i Hercegovina','+387',1,11,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(4,'ME','MNE','Crna Gora','+382',1,12,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(5,'MK','MKD','Severna Makedonija','+389',1,13,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(6,'SI','SVN','Slovenija','+386',1,14,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(7,'RO','ROU','Rumunija','+40',1,20,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(8,'BG','BGR','Bugarska','+359',1,21,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(9,'HU','HUN','Mađarska','+36',1,22,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(10,'PL','POL','Poljska','+48',1,23,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(11,'CZ','CZE','Češka','+420',1,24,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(12,'SK','SVK','Slovačka','+421',1,25,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(13,'UA','UKR','Ukrajina','+380',1,26,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(14,'AT','AUT','Austrija','+43',1,30,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(15,'DE','DEU','Nemačka','+49',1,31,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(16,'CH','CHE','Švajcarska','+41',1,32,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(17,'IT','ITA','Italija','+39',1,33,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(18,'GR','GRC','Grčka','+30',1,34,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(19,'NL','NLD','Holandija','+31',1,35,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(20,'BE','BEL','Belgija','+32',1,36,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(21,'ES','ESP','Španija','+34',1,37,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(22,'PT','PRT','Portugal','+351',1,38,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(23,'SE','SWE','Švedska','+46',1,39,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(24,'NO','NOR','Norveška','+47',1,40,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(25,'DK','DNK','Danska','+45',1,41,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(26,'FI','FIN','Finska','+358',1,42,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(27,'IE','IRL','Irska','+353',1,43,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(28,'GB','GBR','Velika Britanija','+44',1,44,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(29,'FR','FRA','Francuska','+33',1,45,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(30,'TR','TUR','Turska','+90',1,46,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(31,'IL','ISR','Izrael','+972',1,47,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(32,'AE','ARE','Ujedinjeni Arapski Emirati','+971',1,48,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(33,'SA','SAU','Saudijska Arabija','+966',1,49,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(34,'EG','EGY','Egipat','+20',1,50,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(35,'US','USA','Sjedinjene Američke Države','+1',1,60,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(36,'CA','CAN','Kanada','+1',1,61,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(37,'MX','MEX','Meksiko','+52',1,62,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(38,'BR','BRA','Brazil','+55',1,63,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(39,'AR','ARG','Argentina','+54',1,64,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(40,'CL','CHL','Čile','+56',1,65,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(41,'CO','COL','Kolumbija','+57',1,66,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(42,'RU','RUS','Rusija','+7',1,70,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(43,'CN','CHN','Kina','+86',1,80,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(44,'JP','JPN','Japan','+81',1,81,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(45,'KR','KOR','Južna Koreja','+82',1,82,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(46,'IN','IND','Indija','+91',1,83,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(47,'ID','IDN','Indonezija','+62',1,84,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(48,'TH','THA','Tajland','+66',1,85,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(49,'VN','VNM','Vijetnam','+84',1,86,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(50,'PH','PHL','Filipini','+63',1,87,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(51,'MY','MYS','Malezija','+60',1,88,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(52,'SG','SGP','Singapur','+65',1,89,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(53,'HK','HKG','Hong Kong','+852',1,90,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(54,'AU','AUS','Australija','+61',1,100,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(55,'NZ','NZL','Novi Zeland','+64',1,101,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(56,'ZA','ZAF','Južna Afrika','+27',1,110,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(57,'NG','NGA','Nigerija','+234',1,111,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `countries` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `credit_memo_items` WRITE;
/*!40000 ALTER TABLE `credit_memo_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_memo_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `credit_memos` WRITE;
/*!40000 ALTER TABLE `credit_memos` DISABLE KEYS */;
/*!40000 ALTER TABLE `credit_memos` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `currencies` WRITE;
/*!40000 ALTER TABLE `currencies` DISABLE KEYS */;
INSERT INTO `currencies` VALUES (1,'RSD','Srpski dinar','дин',2,1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(2,'EUR','Evro','€',2,1,2,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(3,'USD','Američki dolar','$',2,1,3,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(4,'GBP','Britanska funta','£',2,1,4,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(5,'CHF','Švajcarski franak','CHF',2,1,5,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(6,'JPY','Japanski jen','¥',0,1,6,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(7,'CAD','Kanadski dolar','C$',2,1,7,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(8,'CNY','Kineski juan','¥',2,1,8,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(9,'AUD','Australijski dolar','A$',2,1,9,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(10,'BAM','Konvertibilna marka','KM',2,1,10,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(11,'MKD','Makedonski denar','ден',2,1,11,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(12,'RON','Rumunski leu','lei',2,1,12,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(13,'BGN','Bugarski lev','лв',2,1,13,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(14,'HUF','Mađarski forint','Ft',0,1,14,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(15,'PLN','Poljski zlot','zł',2,1,15,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(16,'CZK','Češka kruna','Kč',2,1,16,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(17,'SEK','Švedska kruna','kr',2,1,17,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(18,'NOK','Norveška kruna','kr',2,1,18,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(19,'DKK','Danska kruna','kr',2,1,19,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(20,'TRY','Turska lira','₺',2,1,20,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(21,'RUB','Ruska rublja','₽',2,1,21,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(22,'UAH','Ukrajinska hrivna','₴',2,1,22,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(23,'INR','Indijska rupija','₹',2,1,30,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(24,'KRW','Južnokorejski von','₩',0,1,31,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(25,'THB','Tajlandski bat','฿',2,1,32,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(26,'SGD','Singapurski dolar','S$',2,1,33,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(27,'HKD','Hongkonški dolar','HK$',2,1,34,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(28,'IDR','Indonezijska rupija','Rp',0,1,35,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(29,'MYR','Malezijski ringit','RM',2,1,36,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(30,'PHP','Filipinski peso','₱',2,1,37,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(31,'VND','Vijetnamski dong','₫',0,1,38,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(32,'AED','Dirham UAE','د.إ',2,1,40,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(33,'SAR','Saudijski rijal','﷼',2,1,41,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(34,'ILS','Izraelski šekel','₪',2,1,42,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(35,'EGP','Egipatska funta','E£',2,1,43,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(36,'MXN','Meksički peso','$',2,1,50,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(37,'BRL','Brazilski real','R$',2,1,51,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(38,'ARS','Argentinski peso','$',2,1,52,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(39,'CLP','Čileanski peso','$',0,1,53,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(40,'COP','Kolumbijski peso','$',0,1,54,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(41,'ZAR','Južnoafrički rand','R',2,1,60,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(42,'NGN','Nigerijska naira','₦',2,1,61,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(43,'NZD','Novozelandski dolar','NZ$',2,1,70,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(44,'HRK','Hrvatska kuna','kn',2,0,90,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `currencies` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `customer_addresses` WRITE;
/*!40000 ALTER TABLE `customer_addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_addresses` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `customer_groups` WRITE;
/*!40000 ALTER TABLE `customer_groups` DISABLE KEYS */;
INSERT INTO `customer_groups` VALUES (1,'General','general','2026-12-04 09:17:34','2026-12-04 09:17:34'),(2,'Wholesale','wholesale','2026-12-04 09:17:34','2026-12-04 09:17:34'),(3,'Retailer','retailer','2026-12-04 09:17:34','2026-12-04 09:17:34'),(4,'VIP','vip','2026-12-04 09:17:34','2026-12-04 09:17:34');
/*!40000 ALTER TABLE `customer_groups` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `customer_wishlist` WRITE;
/*!40000 ALTER TABLE `customer_wishlist` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_wishlist` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `ignored_duplicate_groups` WRITE;
/*!40000 ALTER TABLE `ignored_duplicate_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `ignored_duplicate_groups` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_adjustment_items` WRITE;
/*!40000 ALTER TABLE `inventory_adjustment_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_adjustment_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_adjustments` WRITE;
/*!40000 ALTER TABLE `inventory_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_movements` WRITE;
/*!40000 ALTER TABLE `inventory_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_movements` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_replenishment_order_items` WRITE;
/*!40000 ALTER TABLE `inventory_replenishment_order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_replenishment_order_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_replenishment_orders` WRITE;
/*!40000 ALTER TABLE `inventory_replenishment_orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_replenishment_orders` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_reservations` WRITE;
/*!40000 ALTER TABLE `inventory_reservations` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_reservations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_stocks` WRITE;
/*!40000 ALTER TABLE `inventory_stocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_stocks` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_transfer_items` WRITE;
/*!40000 ALTER TABLE `inventory_transfer_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_transfer_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `inventory_transfers` WRITE;
/*!40000 ALTER TABLE `inventory_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_transfers` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `local_landing_page_store_location` WRITE;
/*!40000 ALTER TABLE `local_landing_page_store_location` DISABLE KEYS */;
/*!40000 ALTER TABLE `local_landing_page_store_location` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `local_landing_pages` WRITE;
/*!40000 ALTER TABLE `local_landing_pages` DISABLE KEYS */;
/*!40000 ALTER TABLE `local_landing_pages` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `media` WRITE;
/*!40000 ALTER TABLE `media` DISABLE KEYS */;
/*!40000 ALTER TABLE `media` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `media_conversion_runs` WRITE;
/*!40000 ALTER TABLE `media_conversion_runs` DISABLE KEYS */;
/*!40000 ALTER TABLE `media_conversion_runs` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `media_folders` WRITE;
/*!40000 ALTER TABLE `media_folders` DISABLE KEYS */;
INSERT INTO `media_folders` VALUES (1,'Kategorije',NULL,1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(2,'Hero',1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(3,'Galerija',1,2,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(4,'Slika',1,3,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(5,'OG',1,4,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `media_folders` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `media_items` WRITE;
/*!40000 ALTER TABLE `media_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `media_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2014_10_12_000000_create_users_table',1),(2,'2014_10_12_100000_create_password_reset_tokens_table',1),(3,'2019_08_19_000000_create_failed_jobs_table',1),(4,'2019_12_14_000001_create_personal_access_tokens_table',1),(5,'2022_12_14_083707_create_settings_table',1),(6,'2026_02_02_212244_create_media_table',1),(7,'2026_02_02_212921_create_permission_tables',1),(8,'2026_02_02_213858_create_activity_log_table',1),(9,'2026_02_02_213859_add_event_column_to_activity_log_table',1),(10,'2026_02_02_213900_add_batch_uuid_column_to_activity_log_table',1),(11,'2026_02_04_210000_add_activity_log_read_at_to_users_table',1),(12,'2026_02_04_220000_seed_localization_settings_if_missing',1),(13,'2026_02_05_000000_remove_store_settings_from_database',1),(14,'2026_02_05_100000_add_first_name_last_name_to_users_table',1),(15,'2026_02_05_100000_refactor_localization_settings_keep_only_admin_default',1),(16,'2026_02_05_110000_remove_theme_settings_from_database',1),(17,'2026_02_05_120000_add_profile_fields_to_users_table',1),(18,'2026_02_05_120000_create_themes_table',1),(19,'2026_02_05_120003_seed_admin_theme_settings',1),(20,'2026_02_05_120004_seed_builtin_themes',1),(21,'2026_02_05_120500_update_theme_paths_for_subdirs',1),(22,'2026_02_05_121000_add_admin_simple_theme',1),(23,'2026_02_05_140000_add_country_to_users_table',1),(24,'2026_02_05_160000_add_notification_preferences_to_users_table',1),(25,'2026_02_06_100000_add_privacy_settings_to_users_table',1),(26,'2026_02_07_100000_create_user_sessions_table',1),(27,'2026_02_08_100000_add_two_factor_columns_to_users_table',1),(28,'2026_02_09_100000_add_avatar_to_users_table',1),(29,'2026_02_09_120000_remove_two_factor_secret_and_recovery_from_users',1),(30,'2026_02_09_140000_add_backup_email_to_users_table',1),(31,'2026_02_10_000000_ensure_users_table_with_cuid',1),(32,'2026_02_10_000001_ensure_password_reset_tokens_table',1),(33,'2026_02_10_000002_ensure_user_sessions_table',1),(34,'2026_02_10_000003_add_status_to_users_table',1),(35,'2026_02_10_000004_change_status_to_integer_in_users_table',1),(36,'2026_02_10_100000_remove_cuid_from_users_table',1),(37,'2026_02_10_200000_add_deleted_at_to_users_table',1),(38,'2026_02_12_000000_create_stores_table',1),(39,'2026_02_12_100000_create_currencies_table',1),(40,'2026_02_12_100001_create_countries_table',1),(41,'2026_02_12_110000_add_sort_order_to_currencies_and_countries',1),(42,'2026_02_13_100000_create_categories_table',1),(43,'2026_02_13_100001_create_brands_table',1),(44,'2026_02_13_100002_create_products_table',1),(45,'2026_02_13_100003_create_product_category_table',1),(46,'2026_02_13_120001_create_store_theme_settings_table',1),(47,'2026_02_13_120002_add_storefront_theme_to_stores_table',1),(48,'2026_02_15_100000_alter_brands_table_magento_style',1),(49,'2026_02_15_100000_move_orphan_categories_under_default',1),(50,'2026_02_15_100001_restore_root_categories',1),(51,'2026_02_16_100000_create_category_store_table',1),(52,'2026_02_16_100001_move_category_store_data',1),(53,'2026_02_17_100000_add_root_category_id_to_stores_table',1),(54,'2026_02_17_120000_fix_category_store_duplicates_and_add_unique',1),(55,'2026_02_17_130000_set_default_include_in_menu_for_category_store',1),(56,'2026_02_17_140000_create_url_rewrite_table',1),(57,'2026_02_17_140001_populate_url_rewrite_from_category_store',1),(58,'2026_02_18_100000_add_website_url_to_brands_table',1),(59,'2026_02_18_100000_create_media_items_table',1),(60,'2026_02_18_165044_add_type_and_parent_id_to_products_table',1),(61,'2026_02_18_165046_create_product_configurable_attributes_table',1),(62,'2026_02_18_165049_create_product_configurable_links_table',1),(63,'2026_02_18_165052_create_product_grouped_table',1),(64,'2026_02_18_165055_create_product_bundle_options_table',1),(65,'2026_02_18_165059_create_product_bundle_selections_table',1),(66,'2026_02_18_165102_create_product_downloadable_links_table',1),(67,'2026_02_18_175206_create_attributes_table',1),(68,'2026_02_18_175212_create_attribute_values_table',1),(69,'2026_02_18_175215_create_product_attribute_table',1),(70,'2026_02_18_232600_add_new_fields_to_attributes_table',1),(71,'2026_02_18_235548_change_name_to_string_in_attributes_table',1),(72,'2026_02_19_000553_change_value_to_string_in_attribute_values_table',1),(73,'2026_02_19_001200_fix_name_temp_column_in_attributes_table',1),(74,'2026_02_19_100000_create_media_folders_table',1),(75,'2026_02_19_100001_add_folder_id_to_media_items_table',1),(76,'2026_02_20_100000_add_product_fields',1),(77,'2026_02_20_100000_create_units_of_measure_table',1),(78,'2026_02_20_100001_create_product_store_table',1),(79,'2026_02_20_100002_create_product_related_table',1),(80,'2026_02_20_100003_create_product_upsell_table',1),(81,'2026_02_20_100004_create_product_crosssell_table',1),(82,'2026_02_20_100005_add_special_price_to_products_table',1),(83,'2026_02_20_100006_add_unit_of_measure_id_to_products_table',1),(84,'2026_02_21_100000_replace_product_status_with_enabled',1),(85,'2026_02_22_120000_set_default_sort_by_newest_for_category_store',1),(86,'2026_02_22_200000_add_product_columns_to_category_store',1),(87,'2026_02_22_200000_convert_json_to_plain_string_columns',1),(88,'2026_02_22_200001_ensure_product_description_accepts_html',1),(89,'2026_02_23_100000_convert_product_price_to_decimal',1),(90,'2026_02_23_100000_reorder_catalog_columns_professionally',1),(91,'2026_02_23_120000_create_suppliers_table',1),(92,'2026_02_23_120001_add_supplier_and_manufacturer_columns_to_products',1),(93,'2026_02_23_130000_add_supplier_id_to_brands_table',1),(94,'2026_02_24_100000_create_product_videos_table',1),(95,'2026_02_25_100000_add_deleted_at_to_categories_table',1),(96,'2026_02_25_100001_create_category_custom_attributes_table',1),(97,'2026_02_25_100002_create_url_redirect_audit_table',1),(98,'2026_02_25_120000_add_unique_sku_to_products',1),(99,'2026_02_25_140001_add_bundle_pricing_mode_to_products_table',1),(100,'2026_02_25_140002_add_min_max_to_product_bundle_options_table',1),(101,'2026_02_25_140003_add_price_delta_to_product_bundle_selections_table',1),(102,'2026_02_25_160000_add_description_to_product_bundle_options_table',1),(103,'2026_02_25_200000_add_availability_to_products_table',1),(104,'2026_02_26_100000_add_downloadable_rules_to_products_table',1),(105,'2026_02_26_100000_add_meta_robots_to_category_store',1),(106,'2026_02_26_100001_add_link_type_to_product_downloadable_links_table',1),(107,'2026_02_26_100001_add_seo_fields_to_category_store',1),(108,'2026_02_26_100002_create_ignored_duplicate_groups_table',1),(109,'2026_02_26_100002_create_order_downloads_table',1),(110,'2026_02_26_140000_move_product_slug_to_url_rewrite_and_drop_column',1),(111,'2026_02_26_150001_create_product_reviews_table',1),(112,'2026_02_26_150002_create_product_review_photos_table',1),(113,'2026_02_26_150003_create_product_review_votes_table',1),(114,'2026_02_26_150004_create_product_review_reports_table',1),(115,'2026_02_26_150005_create_product_review_aggregates_table',1),(116,'2026_02_26_160000_create_review_invitations_table',1),(117,'2026_02_26_180000_create_customers_table',1),(118,'2026_02_26_190000_create_customer_groups_table',1),(119,'2026_02_26_190001_add_magento_columns_to_customers_table',1),(120,'2026_02_27_100000_add_faq_items_to_category_store',1),(121,'2026_02_27_100000_create_cms_media_folders_table',1),(122,'2026_02_27_100001_create_cms_media_table',1),(123,'2026_02_27_100002_create_cms_pages_table',1),(124,'2026_02_27_100003_create_cms_page_revisions_table',1),(125,'2026_02_27_100004_create_cms_blocks_table',1),(126,'2026_02_27_100005_create_cms_menus_table',1),(127,'2026_02_27_100006_create_cms_menu_items_table',1),(128,'2026_02_27_100007_create_cms_redirects_table',1),(129,'2026_02_27_110000_add_category_store_extended_fields',1),(130,'2026_02_27_140000_add_menu_item_extra_options',1),(131,'2026_02_28_120000_add_hero_image_url_to_category_store',1),(132,'2026_02_28_120000_add_unique_identifier_to_cms_blocks',1),(133,'2026_02_28_120000_migrate_cms_redirects_to_url_rewrite_and_drop',1),(134,'2026_02_28_140000_create_attribute_value_dependencies_table',1),(135,'2026_02_28_140000_remove_cms_media',1),(136,'2026_02_28_150000_create_cms_blog_categories_table',1),(137,'2026_02_28_150001_create_cms_blog_tags_table',1),(138,'2026_02_28_150002_create_cms_blog_posts_table',1),(139,'2026_02_28_150003_create_cms_blog_post_category_table',1),(140,'2026_02_28_150004_create_cms_blog_post_tag_table',1),(141,'2026_02_28_160000_add_menu_item_attributes',1),(142,'2026_02_29_100000_add_og_image_media_id_to_category_store',1),(143,'2026_03_01_100000_create_product_variants_table',1),(144,'2026_03_01_100001_create_product_variant_attribute_table',1),(145,'2026_03_01_100002_add_product_variant_id_to_order_items_table',1),(146,'2026_03_01_100003_migrate_product_variants_data',1),(147,'2026_03_01_100010_add_media_model_collection_index',1),(148,'2026_03_02_100000_add_short_description_and_unit_to_product_variants',1),(149,'2026_03_02_100000_create_product_questions_table',1),(150,'2026_03_02_100000_create_warehouses_table',1),(151,'2026_03_02_100000_ensure_orders_table',1),(152,'2026_03_02_100001_create_inventory_stocks_table',1),(153,'2026_03_02_100001_ensure_order_items_table',1),(154,'2026_03_02_100002_create_inventory_reservations_table',1),(155,'2026_03_02_100002_create_order_addresses_table',1),(156,'2026_03_02_100003_create_inventory_movements_table',1),(157,'2026_03_02_100003_create_order_status_histories_table',1),(158,'2026_03_02_100004_create_inventory_transfers_table',1),(159,'2026_03_02_100004_create_invoices_table',1),(160,'2026_03_02_100005_create_inventory_transfer_items_table',1),(161,'2026_03_02_100005_create_invoice_items_table',1),(162,'2026_03_02_100006_create_inventory_adjustments_table',1),(163,'2026_03_02_100006_create_shipments_table',1),(164,'2026_03_02_100007_create_inventory_adjustment_items_table',1),(165,'2026_03_02_100007_create_shipment_items_table',1),(166,'2026_03_02_100008_add_default_warehouse_id_to_stores_table',1),(167,'2026_03_02_100008_create_shipment_events_table',1),(168,'2026_03_02_100009_add_customer_id_to_orders_table',1),(169,'2026_03_02_100010_add_source_to_orders_table',1),(170,'2026_03_02_100010_create_payments_table',1),(171,'2026_03_02_100011_add_hold_and_archived_to_orders_table',1),(172,'2026_03_02_100012_create_credit_memos_table',1),(173,'2026_03_02_100013_create_credit_memo_items_table',1),(174,'2026_03_02_100014_backfill_returned_status_for_refunded_orders',1),(175,'2026_03_02_100015_add_qty_credited_to_order_items',1),(176,'2026_03_02_100016_add_credit_memo_refactor_fields',1),(177,'2026_03_02_100020_create_rma_returns_table',1),(178,'2026_03_02_100021_create_rma_return_items_table',1),(179,'2026_03_02_140000_add_min_max_qty_to_products_table',1),(180,'2026_03_02_200000_create_inventory_replenishment_orders_table',1),(181,'2026_03_02_200001_create_inventory_replenishment_order_items_table',1),(182,'2026_03_02_210000_backfill_incoming_from_draft_replenishments',1),(183,'2026_03_02_220000_enterprise_replenishment_fields',1),(184,'2026_03_03_100000_add_source_to_replenishment_orders',1),(185,'2026_03_03_100001_backfill_source_auto_replenishments',1),(186,'2026_03_03_200000_rename_issue_to_sale_in_inventory_movements',1),(187,'2026_03_04_120000_reorder_credit_memo_numbers_sequential',1),(188,'2026_03_04_120000_seed_contact_settings_if_missing',1),(189,'2026_03_04_130000_sequential_numbers_orders_invoices_shipments',1),(190,'2026_03_04_130001_sequential_numbers_rma_returns',1),(191,'2026_03_04_140000_add_contact_settings_email_support_working_hours',1),(192,'2026_03_04_150000_add_credit_memo_workflow_fields',1),(193,'2026_03_04_160000_add_rma_return_id_to_credit_memos',1),(194,'2026_03_04_160001_add_credit_memo_id_to_rma_returns',1),(195,'2026_03_04_160002_add_store_credit_balance_to_customers',1),(196,'2026_03_05_100000_sync_qty_refunded_with_qty_credited',1),(197,'2026_03_09_100000_create_customer_wishlist_table',1),(198,'2026_03_09_100000_seed_page_assignment_settings',1),(199,'2026_03_09_150000_add_blog_page_id_to_page_assignment_settings',1),(200,'2026_03_11_100000_add_include_brand_and_filter_show_counts_to_category_store',1),(201,'2026_03_11_100000_create_user_search_history_table',1),(202,'2026_03_11_110000_enable_include_brand_where_filterable_attributes_set',1),(203,'2026_03_11_120000_add_deleted_at_to_user_search_history',1),(204,'2026_03_11_120000_add_per_page_to_category_store',1),(205,'2026_03_11_130000_add_show_subcategories_above_products_to_category_store',1),(206,'2026_03_11_160000_add_is_bestseller_to_products',1),(207,'2026_03_11_170000_add_is_featured_and_show_on_homepage_to_products',1),(208,'2026_03_12_100000_add_h1_and_featured_snippet_to_category_store',1),(209,'2026_03_18_100000_add_show_filter_sidebar_and_landing_cta_to_category_store',1),(210,'2026_03_19_100000_add_featured_products_columns_to_category_store',1),(211,'2026_03_20_120000_add_featured_products_heading_to_category_store',1),(212,'2026_04_08_100000_add_subcategories_above_heading_to_category_store',1),(213,'2026_07_13_140000_create_seo_ai_batch_histories_table',1),(214,'2026_07_13_150000_add_seo_data_to_products_table',1),(215,'2026_07_13_160000_add_seo_digest_settings',1),(216,'2026_07_13_160001_add_heartbeat_to_seo_ai_batch_histories',1),(217,'2026_07_13_170000_phase6_seo_opportunities_changelog_gsc_store',1),(218,'2026_07_13_180000_phase7_opportunity_workflow_fields',1),(219,'2026_07_13_190000_phase8_approvals_pagespeed_okr',1),(220,'2026_07_13_200000_phase9_404_hits',1),(221,'2026_07_14_120000_add_meta_engine_json_to_seo_settings',1),(222,'2026_07_17_100000_create_storefront_v2_commerce_tables',1),(223,'2026_07_17_120000_create_storefront_ai_search_interactions_table',1),(224,'2026_07_17_140000_create_storefront_uploads_table',1),(225,'2026_07_18_150000_create_product_stock_alerts_table',1),(226,'2026_07_18_203000_create_media_conversion_runs_table',1),(227,'2026_07_21_100000_add_external_key_to_categories_table',1),(228,'2026_07_21_150000_add_filter_layout_to_category_store',1),(229,'2026_07_21_160000_add_page_type_to_categories_table',1),(230,'2026_07_22_160000_create_store_locations_table',1),(231,'2026_07_22_170000_add_content_modules_to_category_store',1),(232,'2026_07_23_113000_add_hub_content_blocks_to_category_store',1),(233,'2026_07_24_110000_add_hub_subcategory_display_to_category_store',1),(234,'2026_07_24_113000_add_below_content_source_to_category_store',1),(235,'2026_07_25_150000_add_hub_blocks_and_landings_to_store_locations',1),(236,'2026_07_26_180000_create_local_landing_pages_table',1),(237,'2026_07_27_100000_add_gallery_and_below_content_to_local_landing_pages',1),(238,'2026_07_27_170000_add_content_blocks_to_cms_pages_and_blog_posts',1),(239,'2026_07_27_180000_add_content_blocks_to_products_table',1),(240,'2026_07_28_100000_create_composer_global_blocks_tables',1),(241,'2026_07_28_103000_add_hub_subcategories_enabled_to_category_store',1),(242,'2026_07_28_120000_add_hero_media_id_to_local_landing_pages',1),(243,'2026_07_28_160000_add_type_to_store_locations_table',1),(244,'2026_07_29_140000_add_schema_types_to_local_landing_pages',1),(245,'2026_07_30_140000_add_hero_settings_to_category_store',1),(246,'2026_07_31_150000_add_subcategory_placement_to_category_store',1),(247,'2026_08_12_110000_add_logik_fields_to_products_and_variants',1),(248,'2026_08_15_100000_add_primary_category_to_products_table',1),(249,'2026_12_04_100000_add_dashboard_analytics_indexes',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `model_has_permissions` WRITE;
/*!40000 ALTER TABLE `model_has_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `model_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `model_has_roles` WRITE;
/*!40000 ALTER TABLE `model_has_roles` DISABLE KEYS */;
INSERT INTO `model_has_roles` VALUES (1,'App\\Models\\User',1);
/*!40000 ALTER TABLE `model_has_roles` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `order_addresses` WRITE;
/*!40000 ALTER TABLE `order_addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_addresses` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `order_downloads` WRITE;
/*!40000 ALTER TABLE `order_downloads` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_downloads` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `order_status_histories` WRITE;
/*!40000 ALTER TABLE `order_status_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_status_histories` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'stores.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(2,'stores.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(3,'stores.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(4,'stores.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(5,'store-locations.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(6,'store-locations.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(7,'store-locations.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(8,'store-locations.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(9,'local-landings.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(10,'local-landings.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(11,'local-landings.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(12,'local-landings.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(13,'themes.manage','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(14,'catalog.categories.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(15,'catalog.categories.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(16,'catalog.categories.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(17,'catalog.categories.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(18,'catalog.categories.restore','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(19,'catalog.questions.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(20,'catalog.questions.answer','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(21,'cms.pages.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(22,'cms.pages.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(23,'cms.pages.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(24,'cms.pages.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(25,'cms.blocks.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(26,'cms.blocks.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(27,'cms.blocks.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(28,'cms.blocks.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(29,'cms.media.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(30,'cms.media.upload','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(31,'cms.media.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(32,'cms.menus.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(33,'cms.menus.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(34,'cms.menus.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(35,'cms.menus.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(36,'cms.blog.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(37,'cms.blog.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(38,'cms.blog.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(39,'cms.blog.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(40,'cms.blog.categories.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(41,'cms.blog.categories.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(42,'cms.blog.categories.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(43,'cms.blog.categories.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(44,'cms.blog.tags.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(45,'cms.blog.tags.create','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(46,'cms.blog.tags.update','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(47,'cms.blog.tags.delete','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(48,'seo.sitemap.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(49,'seo.sitemap.regenerate','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(50,'media.regenerate','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(51,'seo.dashboard.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(52,'seo.products.view','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(53,'seo.categories.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(54,'seo.brands.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(55,'seo.pages.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(56,'seo.images.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(57,'seo.audits.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(58,'seo.export','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(59,'seo.gsc.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(60,'seo.pagespeed.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(61,'seo.meta.generate','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(62,'seo.meta.apply','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(63,'seo.meta.export','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(64,'seo.meta.import','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(65,'inventory.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(66,'inventory.manage','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(67,'users.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(68,'users.create','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(69,'users.update','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(70,'users.delete','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(71,'admin_management.admin.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(72,'admin_management.admin.create','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(73,'admin_management.admin.update','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(74,'admin_management.admin.delete','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(75,'admin_management.super_admin.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(76,'admin_management.super_admin.create','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(77,'roles.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(78,'roles.create','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(79,'roles.update','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(80,'roles.delete','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(81,'permissions.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(82,'permissions.create','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(83,'permissions.update','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(84,'permissions.delete','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(85,'settings.payments.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(86,'settings.shipping.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(87,'settings.seo.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(88,'settings.notifications.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(89,'settings.localization.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(90,'settings.contact.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(91,'settings.page_assignment.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(92,'settings.redirects.*','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(93,'orders.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(94,'orders.manage','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(95,'orders.add_note','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(96,'customers.view','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(97,'customers.manage','web','2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_attribute` WRITE;
/*!40000 ALTER TABLE `product_attribute` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_attribute` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_bundle_options` WRITE;
/*!40000 ALTER TABLE `product_bundle_options` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_bundle_options` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_bundle_selections` WRITE;
/*!40000 ALTER TABLE `product_bundle_selections` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_bundle_selections` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_category` WRITE;
/*!40000 ALTER TABLE `product_category` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_category` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_configurable_attributes` WRITE;
/*!40000 ALTER TABLE `product_configurable_attributes` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_configurable_attributes` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_configurable_links` WRITE;
/*!40000 ALTER TABLE `product_configurable_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_configurable_links` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_crosssell` WRITE;
/*!40000 ALTER TABLE `product_crosssell` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_crosssell` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_downloadable_links` WRITE;
/*!40000 ALTER TABLE `product_downloadable_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_downloadable_links` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_grouped` WRITE;
/*!40000 ALTER TABLE `product_grouped` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_grouped` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_questions` WRITE;
/*!40000 ALTER TABLE `product_questions` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_questions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_related` WRITE;
/*!40000 ALTER TABLE `product_related` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_related` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_review_aggregates` WRITE;
/*!40000 ALTER TABLE `product_review_aggregates` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_review_aggregates` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_review_photos` WRITE;
/*!40000 ALTER TABLE `product_review_photos` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_review_photos` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_review_reports` WRITE;
/*!40000 ALTER TABLE `product_review_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_review_reports` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_review_votes` WRITE;
/*!40000 ALTER TABLE `product_review_votes` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_review_votes` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_reviews` WRITE;
/*!40000 ALTER TABLE `product_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_reviews` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_stock_alerts` WRITE;
/*!40000 ALTER TABLE `product_stock_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_stock_alerts` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_store` WRITE;
/*!40000 ALTER TABLE `product_store` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_store` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_upsell` WRITE;
/*!40000 ALTER TABLE `product_upsell` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_upsell` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_variant_attribute` WRITE;
/*!40000 ALTER TABLE `product_variant_attribute` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_variant_attribute` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_variants` WRITE;
/*!40000 ALTER TABLE `product_variants` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_variants` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `product_videos` WRITE;
/*!40000 ALTER TABLE `product_videos` DISABLE KEYS */;
/*!40000 ALTER TABLE `product_videos` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `review_invitations` WRITE;
/*!40000 ALTER TABLE `review_invitations` DISABLE KEYS */;
/*!40000 ALTER TABLE `review_invitations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `rma_return_items` WRITE;
/*!40000 ALTER TABLE `rma_return_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `rma_return_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `rma_returns` WRITE;
/*!40000 ALTER TABLE `rma_returns` DISABLE KEYS */;
/*!40000 ALTER TABLE `rma_returns` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `role_has_permissions` WRITE;
/*!40000 ALTER TABLE `role_has_permissions` DISABLE KEYS */;
INSERT INTO `role_has_permissions` VALUES (1,1),(2,1),(3,1),(4,1),(5,1),(6,1),(7,1),(8,1),(9,1),(10,1),(11,1),(12,1),(13,1),(14,1),(15,1),(16,1),(17,1),(18,1),(19,1),(20,1),(21,1),(22,1),(23,1),(24,1),(25,1),(26,1),(27,1),(28,1),(29,1),(30,1),(31,1),(32,1),(33,1),(34,1),(35,1),(36,1),(37,1),(38,1),(39,1),(40,1),(41,1),(42,1),(43,1),(44,1),(45,1),(46,1),(47,1),(48,1),(49,1),(50,1),(51,1),(52,1),(53,1),(54,1),(55,1),(56,1),(57,1),(58,1),(59,1),(60,1),(61,1),(62,1),(63,1),(64,1),(65,1),(66,1),(67,1),(68,1),(69,1),(70,1),(71,1),(72,1),(73,1),(74,1),(75,1),(76,1),(77,1),(78,1),(79,1),(80,1),(81,1),(82,1),(83,1),(84,1),(85,1),(86,1),(87,1),(88,1),(89,1),(90,1),(91,1),(92,1),(93,1),(94,1),(95,1),(96,1),(97,1),(1,2),(2,2),(3,2),(4,2),(5,2),(6,2),(7,2),(8,2),(9,2),(10,2),(11,2),(12,2),(13,2),(14,2),(15,2),(16,2),(17,2),(18,2),(21,2),(22,2),(23,2),(24,2),(25,2),(26,2),(27,2),(28,2),(29,2),(30,2),(31,2),(32,2),(33,2),(34,2),(35,2),(36,2),(37,2),(38,2),(39,2),(40,2),(41,2),(42,2),(43,2),(44,2),(45,2),(46,2),(47,2),(48,2),(49,2),(50,2),(65,2),(66,2),(67,2),(68,2),(69,2),(70,2),(77,2),(78,2),(79,2),(80,2),(81,2),(82,2),(83,2),(84,2),(85,2),(86,2),(87,2),(88,2),(89,2),(90,2),(91,2),(92,2),(93,2),(94,2),(95,2),(96,2),(97,2),(67,3);
/*!40000 ALTER TABLE `role_has_permissions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'Super Admin','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(2,'Admin','web','2026-12-04 09:17:34','2026-12-04 09:17:34'),(3,'Manager','web','2026-12-04 09:17:35','2026-12-04 09:17:35'),(4,'User','web','2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_404_hits` WRITE;
/*!40000 ALTER TABLE `seo_404_hits` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_404_hits` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_ai_approvals` WRITE;
/*!40000 ALTER TABLE `seo_ai_approvals` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_ai_approvals` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_ai_batch_histories` WRITE;
/*!40000 ALTER TABLE `seo_ai_batch_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_ai_batch_histories` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_change_logs` WRITE;
/*!40000 ALTER TABLE `seo_change_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_change_logs` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_gsc_opportunities` WRITE;
/*!40000 ALTER TABLE `seo_gsc_opportunities` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_gsc_opportunities` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_pagespeed_snapshots` WRITE;
/*!40000 ALTER TABLE `seo_pagespeed_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_pagespeed_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `seo_score_snapshots` WRITE;
/*!40000 ALTER TABLE `seo_score_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `seo_score_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES (1,'localization','admin_default_language',0,'\"en\"','2026-12-04 09:17:15','2026-12-04 09:17:15'),(2,'admin_appearance','admin_theme',0,'\"admin-default\"','2026-12-04 09:17:15','2026-12-04 09:17:15'),(3,'admin_appearance','admin_theme_settings',0,'{}','2026-12-04 09:17:15','2026-12-04 09:17:15'),(4,'contact','phone_mobile',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(5,'contact','phone_fixed',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(6,'contact','phone_fax',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(7,'contact','email',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(8,'contact','address',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(9,'contact','facebook_url',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(10,'contact','instagram_url',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(11,'contact','twitter_url',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(12,'contact','linkedin_url',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(13,'contact','youtube_url',0,'\"\"','2026-12-04 09:17:30','2026-12-04 09:17:30'),(14,'contact','email_support',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(15,'contact','working_hours',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(16,'page_assignment','homepage_page_id',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(17,'page_assignment','contact_page_id',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(18,'page_assignment','about_page_id',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(19,'page_assignment','blog_page_id',0,'null','2026-12-04 09:17:30','2026-12-04 09:17:30'),(20,'seo','digest_enabled',0,'false','2026-12-04 09:17:31','2026-12-04 09:17:31'),(21,'seo','digest_recipients',0,'\"\"','2026-12-04 09:17:31','2026-12-04 09:17:31'),(22,'seo','meta_engine_json',0,'\"\"','2026-12-04 09:17:32','2026-12-04 09:17:32'),(23,'notifications','email_notifications_enabled',0,'false','2026-12-04 09:17:34','2026-12-04 09:17:34'),(24,'notifications','email_from_address',0,'\"noreply@example.com\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(25,'notifications','email_from_name',0,'\"Store\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(26,'notifications','sms_notifications_enabled',0,'false','2026-12-04 09:17:34','2026-12-04 09:17:34'),(27,'notifications','sms_provider',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(28,'notifications','sms_api_key',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(29,'payments','stripe_enabled',0,'false','2026-12-04 09:17:34','2026-12-04 09:17:34'),(30,'payments','stripe_public_key',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(31,'payments','stripe_secret_key',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(32,'payments','paypal_enabled',0,'false','2026-12-04 09:17:34','2026-12-04 09:17:34'),(33,'payments','paypal_client_id',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(34,'payments','paypal_secret',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(35,'payments','cash_on_delivery_enabled',0,'true','2026-12-04 09:17:34','2026-12-04 09:17:34'),(36,'shipping','default_shipping_method',0,'\"flat_rate\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(37,'shipping','flat_rate_cost',0,'0','2026-12-04 09:17:34','2026-12-04 09:17:34'),(38,'shipping','free_shipping_minimum',0,'0','2026-12-04 09:17:34','2026-12-04 09:17:34'),(39,'shipping','courier_api_enabled',0,'false','2026-12-04 09:17:34','2026-12-04 09:17:34'),(40,'shipping','courier_api_endpoint',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34'),(41,'shipping','courier_api_key',0,'\"\"','2026-12-04 09:17:34','2026-12-04 09:17:34');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `shipment_events` WRITE;
/*!40000 ALTER TABLE `shipment_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipment_events` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `shipment_items` WRITE;
/*!40000 ALTER TABLE `shipment_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipment_items` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `shipments` WRITE;
/*!40000 ALTER TABLE `shipments` DISABLE KEYS */;
/*!40000 ALTER TABLE `shipments` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `store_location_landings` WRITE;
/*!40000 ALTER TABLE `store_location_landings` DISABLE KEYS */;
/*!40000 ALTER TABLE `store_location_landings` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `store_locations` WRITE;
/*!40000 ALTER TABLE `store_locations` DISABLE KEYS */;
/*!40000 ALTER TABLE `store_locations` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `store_theme_settings` WRITE;
/*!40000 ALTER TABLE `store_theme_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `store_theme_settings` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `storefront_ai_search_interactions` WRITE;
/*!40000 ALTER TABLE `storefront_ai_search_interactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `storefront_ai_search_interactions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `storefront_idempotency_keys` WRITE;
/*!40000 ALTER TABLE `storefront_idempotency_keys` DISABLE KEYS */;
/*!40000 ALTER TABLE `storefront_idempotency_keys` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `storefront_notifications` WRITE;
/*!40000 ALTER TABLE `storefront_notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `storefront_notifications` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `storefront_uploads` WRITE;
/*!40000 ALTER TABLE `storefront_uploads` DISABLE KEYS */;
/*!40000 ALTER TABLE `storefront_uploads` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `stores` WRITE;
/*!40000 ALTER TABLE `stores` DISABLE KEYS */;
INSERT INTO `stores` VALUES (1,'Demo','127.0.0.1',NULL,'DEFAULT','admin@admin.com',NULL,NULL,NULL,NULL,NULL,'RSD','din','Europe/Belgrade','sr','storefront-clasic',1,1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35',1);
/*!40000 ALTER TABLE `stores` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `suppliers` WRITE;
/*!40000 ALTER TABLE `suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `suppliers` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `themes` WRITE;
/*!40000 ALTER TABLE `themes` DISABLE KEYS */;
INSERT INTO `themes` VALUES (1,'storefront-clasic','Storefront Clasic','1.0.0',NULL,NULL,'storefront/storefront-clasic',NULL,'storefront','2026-12-04 09:17:15','2026-12-04 09:17:15'),(2,'admin-default','Admin Default','1.0.0',NULL,NULL,'admin/admin-default',NULL,'admin','2026-12-04 09:17:15','2026-12-04 09:17:15'),(3,'admin-simple','Admin Simple','1.0.0',NULL,'Simple Bootstrap 5 admin theme with dynamic sidebar menu','admin/admin-simple','screenshot.png','admin','2026-12-04 09:17:15','2026-12-04 09:17:15');
/*!40000 ALTER TABLE `themes` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `units_of_measure` WRITE;
/*!40000 ALTER TABLE `units_of_measure` DISABLE KEYS */;
INSERT INTO `units_of_measure` VALUES (1,'kg','Kilogram','kg','weight',1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(2,'g','Gram','g','weight',1,2,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(3,'dag','Dekagram','dag','weight',1,3,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(4,'hg','Hektogram','hg','weight',1,4,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(5,'t','Tona','t','weight',1,5,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(6,'lb','Pound','lb','weight',1,10,'2026-12-04 09:17:35','2026-12-04 09:17:35'),(7,'oz','Ounce','oz','weight',1,11,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `units_of_measure` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `url_redirect_audit` WRITE;
/*!40000 ALTER TABLE `url_redirect_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `url_redirect_audit` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `url_rewrite` WRITE;
/*!40000 ALTER TABLE `url_rewrite` DISABLE KEYS */;
/*!40000 ALTER TABLE `url_rewrite` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `user_search_history` WRITE;
/*!40000 ALTER TABLE `user_search_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_search_history` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `user_sessions` WRITE;
/*!40000 ALTER TABLE `user_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_sessions` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Super Admin','Super','Admin','admin@admin.com',NULL,'2026-12-04 09:17:35',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,1,1,NULL,0,0,'$2y$12$YEqZty.mAr.AdI9z7rAMMe2p12UBOs5oFwtAkX.4h3/0bAAUMEZXi',NULL,NULL,NULL,'2026-12-04 09:17:35','2026-12-04 09:17:35',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

LOCK TABLES `warehouses` WRITE;
/*!40000 ALTER TABLE `warehouses` DISABLE KEYS */;
INSERT INTO `warehouses` VALUES (1,1,'MAIN','Main Warehouse',NULL,1,1,'2026-12-04 09:17:35','2026-12-04 09:17:35');
/*!40000 ALTER TABLE `warehouses` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;


SET FOREIGN_KEY_CHECKS=1;
