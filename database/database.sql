-- Brothers Elevator Website & Admin Management System
-- MySQL 8.0+ / MariaDB 10.4+ Compatible Schema & Initial Seed Data
-- Encoding: utf8mb4 / utf8mb4_unicode_ci

SET NAMES utf8mb4;
SET time_zone = '+05:30';
SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- 1. Roles & Permissions
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `roles` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_roles_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `permissions` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(80) NOT NULL,
  `module` VARCHAR(60) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_permissions_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `role_permissions` (
  `role_id` INT UNSIGNED NOT NULL,
  `permission_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`role_id`, `permission_id`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_rp_permission` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `role_id` INT UNSIGNED NOT NULL,
  `username` VARCHAR(60) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `full_name` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `remember_token_hash` VARCHAR(255) DEFAULT NULL,
  `remember_expires_at` DATETIME DEFAULT NULL,
  `status` ENUM('active','disabled') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME DEFAULT NULL,
  `last_login_ip` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`),
  KEY `idx_admin_role` (`role_id`),
  KEY `idx_admin_status` (`status`),
  CONSTRAINT `fk_admin_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `identifier` VARCHAR(150) NOT NULL,
  `ip_address` VARCHAR(45) NOT NULL,
  `success` TINYINT(1) NOT NULL DEFAULT 0,
  `attempted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_login_ip_time` (`ip_address`, `attempted_at`),
  KEY `idx_login_ident_time` (`identifier`, `attempted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED NOT NULL,
  `token_hash` VARCHAR(255) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  `used_at` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pr_user` (`admin_user_id`),
  KEY `idx_pr_token` (`token_hash`),
  CONSTRAINT `fk_pr_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Products & Specifications
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `product_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_product_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `short_description` VARCHAR(500) NOT NULL,
  `full_description` LONGTEXT DEFAULT NULL,
  `key_features` TEXT DEFAULT NULL,
  `benefits` TEXT DEFAULT NULL,
  `applications` TEXT DEFAULT NULL,
  `faqs_json` LONGTEXT DEFAULT NULL,
  `main_image` VARCHAR(255) DEFAULT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `seo_title` VARCHAR(180) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_products_slug` (`slug`),
  KEY `idx_products_cat` (`category_id`),
  KEY `idx_products_status_order` (`status`, `display_order`),
  KEY `idx_products_featured` (`is_featured`),
  CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `product_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pimg_product` (`product_id`),
  CONSTRAINT `fk_pimg_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_specifications` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` INT UNSIGNED NOT NULL,
  `capacity` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `speed` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `number_of_floors` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `max_travel_height` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `cabin_dimensions` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `door_type` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `drive_system` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `power_requirements` VARCHAR(180) NOT NULL DEFAULT 'Contact us for specifications',
  `available_configurations` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pspec_product` (`product_id`),
  CONSTRAINT `fk_pspec_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Services & Industries
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `short_description` VARCHAR(500) NOT NULL,
  `overview` LONGTEXT DEFAULT NULL,
  `sections_json` LONGTEXT DEFAULT NULL,
  `main_image` VARCHAR(255) DEFAULT NULL,
  `icon_class` VARCHAR(80) DEFAULT 'bi-gear',
  `seo_title` VARCHAR(180) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_services_slug` (`slug`),
  KEY `idx_services_status_order` (`status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `industries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(160) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `short_description` VARCHAR(500) NOT NULL,
  `full_description` LONGTEXT DEFAULT NULL,
  `suitable_elevators` VARCHAR(500) DEFAULT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `icon_class` VARCHAR(80) DEFAULT 'bi-building',
  `display_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_industries_slug` (`slug`),
  KEY `idx_industries_status_order` (`status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Projects & Gallery
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `projects` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `industry_id` INT UNSIGNED DEFAULT NULL,
  `product_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(200) NOT NULL,
  `location` VARCHAR(150) NOT NULL DEFAULT 'Nashik, Maharashtra',
  `project_category` VARCHAR(120) DEFAULT NULL,
  `elevator_type` VARCHAR(120) DEFAULT NULL,
  `short_description` VARCHAR(500) DEFAULT NULL,
  `full_description` LONGTEXT DEFAULT NULL,
  `completion_year` VARCHAR(20) DEFAULT NULL,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `seo_title` VARCHAR(180) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword` VARCHAR(120) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_projects_slug` (`slug`),
  KEY `idx_projects_status` (`status`),
  KEY `idx_projects_industry` (`industry_id`),
  KEY `idx_projects_product` (`product_id`),
  CONSTRAINT `fk_projects_industry` FOREIGN KEY (`industry_id`) REFERENCES `industries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_projects_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `project_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `project_id` INT UNSIGNED NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `caption` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_projimg_project` (`project_id`),
  CONSTRAINT `fk_projimg_project` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `category` ENUM('Elevator Cabins','Installations','Machinery','Completed Projects','Team','Maintenance') NOT NULL DEFAULT 'Elevator Cabins',
  `image_path` VARCHAR(255) NOT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `display_order` INT NOT NULL DEFAULT 0,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_cat_status` (`category`, `status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Blog / SEO Content
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `blog_categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(120) NOT NULL,
  `slug` VARCHAR(140) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blog_cat_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blogs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED DEFAULT NULL,
  `author_id` INT UNSIGNED DEFAULT NULL,
  `author_name` VARCHAR(120) NOT NULL DEFAULT 'Brothers Elevator Editorial Team',
  `title` VARCHAR(220) NOT NULL,
  `slug` VARCHAR(240) NOT NULL,
  `excerpt` VARCHAR(500) DEFAULT NULL,
  `content` LONGTEXT DEFAULT NULL,
  `featured_image` VARCHAR(255) DEFAULT NULL,
  `published_at` DATETIME DEFAULT NULL,
  `seo_title` VARCHAR(180) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blogs_slug` (`slug`),
  KEY `idx_blogs_status_pub` (`status`, `published_at`),
  KEY `idx_blogs_cat` (`category_id`),
  CONSTRAINT `fk_blogs_category` FOREIGN KEY (`category_id`) REFERENCES `blog_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_blogs_author` FOREIGN KEY (`author_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_tags` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(80) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blog_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `blog_tag_relations` (
  `blog_id` INT UNSIGNED NOT NULL,
  `tag_id` INT UNSIGNED NOT NULL,
  PRIMARY KEY (`blog_id`, `tag_id`),
  CONSTRAINT `fk_btr_blog` FOREIGN KEY (`blog_id`) REFERENCES `blogs` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_btr_tag` FOREIGN KEY (`tag_id`) REFERENCES `blog_tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Testimonials, FAQs, CMS Pages
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `testimonials` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `client_name` VARCHAR(140) NOT NULL,
  `company_name` VARCHAR(160) DEFAULT NULL,
  `location` VARCHAR(120) DEFAULT 'Nashik, Maharashtra',
  `rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `quote` TEXT NOT NULL,
  `project_type` VARCHAR(120) DEFAULT NULL,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'draft',
  `display_order` INT NOT NULL DEFAULT 0,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_testimonials_status` (`status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `faqs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question` VARCHAR(300) NOT NULL,
  `answer` TEXT NOT NULL,
  `category` VARCHAR(80) NOT NULL DEFAULT 'General',
  `display_order` INT NOT NULL DEFAULT 0,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_faqs_status_order` (`status`, `display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `pages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `page_type` VARCHAR(60) NOT NULL DEFAULT 'custom',
  `hero_title` VARCHAR(220) DEFAULT NULL,
  `hero_subtitle` VARCHAR(320) DEFAULT NULL,
  `content_json` LONGTEXT DEFAULT NULL,
  `content_html` LONGTEXT DEFAULT NULL,
  `seo_title` VARCHAR(180) DEFAULT NULL,
  `meta_description` VARCHAR(320) DEFAULT NULL,
  `focus_keyword` VARCHAR(120) DEFAULT NULL,
  `status` ENUM('draft','published') NOT NULL DEFAULT 'published',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_pages_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Enquiries & Lead Management
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `enquiries` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `reference_id` VARCHAR(30) NOT NULL,
  `full_name` VARCHAR(140) NOT NULL,
  `mobile` VARCHAR(30) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `company_name` VARCHAR(160) DEFAULT NULL,
  `city` VARCHAR(100) NOT NULL DEFAULT 'Nashik',
  `product_id` INT UNSIGNED DEFAULT NULL,
  `service_id` INT UNSIGNED DEFAULT NULL,
  `enquiry_type` ENUM('contact','quote','service') NOT NULL DEFAULT 'contact',
  `building_type` VARCHAR(100) DEFAULT NULL,
  `number_of_floors` VARCHAR(40) DEFAULT NULL,
  `requirement_type` VARCHAR(80) DEFAULT NULL,
  `message` TEXT NOT NULL,
  `attachment_path` VARCHAR(255) DEFAULT NULL,
  `source_page` VARCHAR(120) DEFAULT 'contact-us',
  `status` ENUM('New','Contacted','Follow-up','Quotation Sent','Converted','Closed') NOT NULL DEFAULT 'New',
  `assigned_to` INT UNSIGNED DEFAULT NULL,
  `follow_up_date` DATE DEFAULT NULL,
  `consent_given` TINYINT(1) NOT NULL DEFAULT 1,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enquiries_ref` (`reference_id`),
  KEY `idx_enquiries_status` (`status`),
  KEY `idx_enquiries_created` (`created_at`),
  KEY `idx_enquiries_product` (`product_id`),
  KEY `idx_enquiries_service` (`service_id`),
  KEY `idx_enquiries_assigned` (`assigned_to`),
  CONSTRAINT `fk_enq_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_enq_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_enq_assigned` FOREIGN KEY (`assigned_to`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_notes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `admin_user_id` INT UNSIGNED DEFAULT NULL,
  `note` TEXT NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enq_notes_enq` (`enquiry_id`),
  CONSTRAINT `fk_enq_notes_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enq_notes_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `enquiry_activities` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `enquiry_id` INT UNSIGNED NOT NULL,
  `admin_user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `details` VARCHAR(500) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_enq_act_enq` (`enquiry_id`),
  CONSTRAINT `fk_enq_act_enq` FOREIGN KEY (`enquiry_id`) REFERENCES `enquiries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enq_act_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Media, Settings, Navigation, Emails, Logs
-- --------------------------------------------------------

CREATE TABLE IF NOT EXISTS `media_library` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `file_name` VARCHAR(255) NOT NULL,
  `file_path` VARCHAR(255) NOT NULL,
  `mime_type` VARCHAR(100) NOT NULL,
  `file_size` INT UNSIGNED NOT NULL DEFAULT 0,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `uploaded_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_media_uploader` (`uploaded_by`),
  CONSTRAINT `fk_media_uploader` FOREIGN KEY (`uploaded_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `website_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT DEFAULT NULL,
  `setting_group` VARCHAR(60) NOT NULL DEFAULT 'general',
  `is_encrypted` TINYINT(1) NOT NULL DEFAULT 0,
  `is_demo` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_web_setting_key` (`setting_key`),
  KEY `idx_web_setting_group` (`setting_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `seo_settings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `setting_key` VARCHAR(100) NOT NULL,
  `setting_value` LONGTEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_seo_setting_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `navigation_menus` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `location` VARCHAR(60) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_nav_location` (`location`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `navigation_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `menu_id` INT UNSIGNED NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `label` VARCHAR(100) NOT NULL,
  `url` VARCHAR(255) NOT NULL,
  `target` VARCHAR(20) NOT NULL DEFAULT '_self',
  `display_order` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_nav_menu_order` (`menu_id`, `display_order`),
  CONSTRAINT `fk_nav_menu` FOREIGN KEY (`menu_id`) REFERENCES `navigation_menus` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `email_templates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `template_key` VARCHAR(80) NOT NULL,
  `subject` VARCHAR(220) NOT NULL,
  `body_html` LONGTEXT NOT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email_tpl_key` (`template_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_logs` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `entity_type` VARCHAR(80) DEFAULT NULL,
  `entity_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_act_admin` (`admin_user_id`),
  KEY `idx_act_created` (`created_at`),
  CONSTRAINT `fk_act_admin` FOREIGN KEY (`admin_user_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ========================================================
-- INITIAL SEED DATA
-- ========================================================

-- Roles
INSERT INTO `roles` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Super Admin', 'super_admin', 'Full unrestricted access to all modules, settings, backups and admin users.'),
(2, 'Admin', 'admin', 'Website management across content, enquiries, SEO and general settings.'),
(3, 'Content Manager', 'content_manager', 'Manage pages, products, services, industries, projects, gallery and blog.'),
(4, 'Enquiry Manager', 'enquiry_manager', 'View, update, assign and export customer enquiries and leads.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Permissions
INSERT INTO `permissions` (`id`, `name`, `slug`, `module`) VALUES
(1, 'View Dashboard', 'view_dashboard', 'dashboard'),
(2, 'Manage Enquiries', 'manage_enquiries', 'enquiries'),
(3, 'Export Enquiries', 'export_enquiries', 'enquiries'),
(4, 'Manage Products', 'manage_products', 'products'),
(5, 'Manage Categories', 'manage_categories', 'categories'),
(6, 'Manage Services', 'manage_services', 'services'),
(7, 'Manage Industries', 'manage_industries', 'industries'),
(8, 'Manage Projects', 'manage_projects', 'projects'),
(9, 'Manage Gallery', 'manage_gallery', 'gallery'),
(10, 'Manage Blogs', 'manage_blogs', 'blogs'),
(11, 'Manage Testimonials', 'manage_testimonials', 'testimonials'),
(12, 'Manage FAQs', 'manage_faqs', 'faqs'),
(13, 'Manage Pages', 'manage_pages', 'pages'),
(14, 'Manage Media', 'manage_media', 'media'),
(15, 'Manage Navigation', 'manage_navigation', 'navigation'),
(16, 'Manage SEO', 'manage_seo', 'seo'),
(17, 'Manage Settings', 'manage_settings', 'settings'),
(18, 'Manage Users', 'manage_users', 'users'),
(19, 'View Activity Logs', 'view_logs', 'logs'),
(20, 'Manage Backups', 'manage_backups', 'backup')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Role Permissions
-- Super Admin gets all (1..20)
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 1, `id` FROM `permissions`;

-- Admin gets 1..17, 19
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 2, `id` FROM `permissions` WHERE `id` IN (1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,19);

-- Content Manager gets dashboard + content modules
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 3, `id` FROM `permissions` WHERE `id` IN (1,4,5,6,7,8,9,10,11,12,13,14);

-- Enquiry Manager gets dashboard + enquiry modules
INSERT IGNORE INTO `role_permissions` (`role_id`, `permission_id`)
SELECT 4, `id` FROM `permissions` WHERE `id` IN (1,2,3);

-- Product Categories
INSERT INTO `product_categories` (`id`, `name`, `slug`, `description`, `display_order`, `status`) VALUES
(1, 'Passenger & Residential Elevators', 'passenger-residential-elevators', 'Vertical mobility systems designed for apartment buildings, bungalows, offices and commercial spaces.', 1, 'active'),
(2, 'Commercial & Specialty Elevators', 'commercial-specialty-elevators', 'Architectural capsule, hospital and specialized vertical transport systems.', 2, 'active'),
(3, 'Industrial & Freight Lifts', 'industrial-freight-lifts', 'Heavy-duty goods, hydraulic and dumbwaiter lifts built for industrial and hospitality operations.', 3, 'active')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 7 Core Products
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `full_description`, `key_features`, `benefits`, `applications`, `faqs_json`, `main_image`, `alt_text`, `seo_title`, `meta_description`, `focus_keyword`, `status`, `is_featured`, `display_order`) VALUES
(1, 1, 'Passenger Elevator', 'passenger-elevator',
 'Smooth, reliable and energy-conscious passenger elevators engineered for residential apartments and commercial complexes.',
 '<p>Brothers Elevator manufactures and supplies customized Passenger Elevators tailored for modern residential apartments, office towers and mixed-use buildings across Nashik and Maharashtra.</p><p>Each system is planned around building shaft geometry, expected passenger flow and architectural finish preferences to ensure dependable everyday operation.</p>',
 'Customized cabin dimensions and finishes\nSmooth start and stop ride quality\nSafety-conscious door and interlock systems\nEmergency backup and alarm integration\nDesigned for residential and commercial traffic',
 'Enhances building accessibility for residents and visitors\nSupports long-term property value\nTailored configurations to match shaft availability\nBacked by responsive installation and AMC support',
 'Residential Apartments\nCommercial Office Buildings\nMixed-Use Developments\nInstitutional Campuses',
 '[{"q":"Can passenger elevator cabin finishes be customized?","a":"Yes, cabin panels, flooring and lighting options can be configured to suit your building interior."},{"q":"How do I get exact shaft and load specifications?","a":"Contact our engineering team with your number of floors and building layout for a customized specification sheet."}]',
 'assets/images/products/passenger-elevator.svg', 'Passenger Elevator by Brothers Elevator Nashik',
 'Passenger Elevator Manufacturer in Nashik | Brothers Elevator',
 'Customized passenger elevators for residential and commercial buildings in Nashik and Maharashtra by Brothers Elevator.',
 'Passenger elevator manufacturer', 'published', 1, 1),

(2, 1, 'Home Elevator', 'home-elevator',
 'Compact, quiet and space-efficient home elevators designed for independent bungalows, duplexes and villas.',
 '<p>Our Home Elevators bring effortless multi-floor accessibility to independent homes, villas and duplex residences. Designed with compact footprints and refined cabin aesthetics, they blend naturally into residential interiors.</p>',
 'Compact space-saving layouts\nQuiet operation suited for homes\nCustomizable glass or designer cabin interiors\nUser-friendly floor controls\nSafety sensors and emergency lowering support',
 'Improves convenience for senior family members\nIntegrates into new or existing residential floor plans\nLow visual footprint with modern finishes\nReliable local maintenance support in Nashik and Maharashtra',
 'Independent Bungalows\nDuplex Homes\nPrivate Villas\nRow Houses',
 '[{"q":"Can a home elevator be installed in an existing bungalow?","a":"Yes, depending on available space and structural feasibility, a site assessment determines the best configuration."}]',
 'assets/images/products/home-elevator.svg', 'Home Elevator for Bungalows and Villas',
 'Home Elevator Supplier in Nashik | Brothers Elevator',
 'Space-efficient and quiet home elevators for bungalows and villas in Nashik and Maharashtra.',
 'Home elevator supplier', 'published', 1, 2),

(3, 3, 'Goods / Freight Elevator', 'goods-freight-elevator',
 'Heavy-duty goods and freight elevators built for warehouses, factories, workshops and commercial stock movement.',
 '<p>Brothers Elevator builds rugged Goods and Freight Elevators engineered for safe vertical movement of raw materials, pallets, machinery components and commercial inventory.</p>',
 'Reinforced cabin floor and protective wall panels\nWide door opening options for easy loading\nHigh-durability mechanical components\nSafety interlocks and overload protection\nConfigurable platform sizes',
 'Improves material handling efficiency across floors\nReduces manual handling strain and workplace risk\nBuilt for demanding industrial environments\nSupported by planned preventive maintenance',
 'Factories & Manufacturing Units\nWarehouses & Logistics Hubs\nRetail Stockrooms\nCommercial Kitchens & Workshops',
 '[{"q":"Can the cabin size and door width be customized for pallets?","a":"Yes, platform dimensions and door configurations are tailored based on your load profile during site evaluation."}]',
 'assets/images/products/goods-elevator.svg', 'Goods and Freight Elevator for Industrial Use',
 'Goods Elevator Manufacturer in Nashik | Brothers Elevator',
 'Heavy-duty goods and freight elevators for factories, warehouses and commercial spaces in Nashik and Maharashtra.',
 'Goods elevator manufacturer', 'published', 1, 3),

(4, 2, 'Hospital Elevator', 'hospital-elevator',
 'Spacious, jerk-free hospital and stretcher elevators built for clinics, nursing homes and multi-specialty hospitals.',
 '<p>Hospital Elevators require exceptional ride smoothness, generous cabin depth for stretchers and medical equipment, and dependable uptime. Brothers Elevator configures medical-grade vertical transport aligned with healthcare facility workflows.</p>',
 'Stretcher-compatible deep cabin layout\nSmooth acceleration and precise floor leveling\nEasy-to-clean hygienic interior surfaces\nWide automatic doors for bed and trolley movement\nEmergency priority and backup readiness',
 'Safe and comfortable transport for patients and staff\nMinimal vibration during stretcher movement\nDependable uptime with structured AMC planning\nCustomized to hospital corridor and shaft dimensions',
 'Multi-Specialty Hospitals\nNursing Homes & Clinics\nDiagnostic Centers\nHealthcare Campuses',
 '[{"q":"Do hospital elevators support standard patient stretchers?","a":"Yes, cabin depth and door widths are planned specifically around stretcher and attendant space requirements."}]',
 'assets/images/products/hospital-elevator.svg', 'Hospital Stretcher Elevator by Brothers Elevator',
 'Hospital Elevator Supplier in Nashik | Brothers Elevator',
 'Reliable stretcher-compatible hospital elevators with smooth leveling for healthcare facilities in Nashik and Maharashtra.',
 'Hospital elevator supplier', 'published', 1, 4),

(5, 2, 'Capsule Elevator', 'capsule-elevator',
 'Architectural glass capsule elevators that elevate building aesthetics for malls, hotels and commercial facades.',
 '<p>Capsule Elevators combine vertical mobility with panoramic architectural presence. Featuring curved or multi-sided viewing glass and refined structural framing, they serve as visual highlights in modern commercial buildings.</p>',
 'Panoramic glass viewing panels\nModern architectural cabin styling\nSmooth and quiet travel experience\nCustom lighting and finish combinations\nSuitable for indoor atriums or exterior shafts',
 'Creates a striking architectural focal point\nEnhances visitor experience in hospitality and retail venues\nCustomizable geometry to match facade design\nEngineered for safety and visual appeal',
 'Hotels & Resorts\nShopping Malls\nCorporate Atriums\nCommercial Showrooms',
 '[{"q":"Can capsule elevators be installed in an external shaft?","a":"Yes, both indoor atrium and weather-protected external shaft configurations can be evaluated for your building."}]',
 'assets/images/products/capsule-elevator.svg', 'Architectural Glass Capsule Elevator',
 'Capsule Elevator Manufacturer in Maharashtra | Brothers Elevator',
 'Panoramic architectural glass capsule elevators for hotels, malls and commercial atriums in Nashik and Maharashtra.',
 'Capsule elevator manufacturer', 'published', 1, 5),

(6, 3, 'Hydraulic Elevator', 'hydraulic-elevator',
 'Versatile hydraulic elevator systems suitable for low-to-mid-rise buildings, homes and specialized load requirements.',
 '<p>Hydraulic Elevators provide flexible machine-room placement, smooth operation and dependable lifting capability for low-rise residential, commercial and industrial buildings.</p>',
 'Flexible machine unit placement\nSmooth hydraulic lifting performance\nNo heavy overhead load on roof structure\nManual emergency lowering provision\nSuitable for passenger or material applications',
 'Ideal where overhead headroom is limited\nCost-effective option for low-rise buildings\nAdaptable to retrofit and new projects\nEasy access for routine inspection',
 'Low-Rise Commercial Buildings\nPrivate Residences & Villas\nShowrooms & Workshops\nIndustrial Utility Lifts',
 '[{"q":"When is a hydraulic elevator preferred over traction?","a":"Hydraulic systems are often considered for low-rise buildings or sites with overhead clearance constraints. Our team helps assess the best fit."}]',
 'assets/images/products/hydraulic-elevator.svg', 'Hydraulic Elevator System',
 'Hydraulic Elevator Supplier in Nashik | Brothers Elevator',
 'Hydraulic elevator solutions for residential, showroom and industrial buildings in Nashik and Maharashtra.',
 'Hydraulic elevator supplier', 'published', 1, 6),

(7, 3, 'Dumbwaiter Lift', 'dumbwaiter-lift',
 'Compact service lifts engineered for efficient movement of food trays, files, linen and small goods between floors.',
 '<p>Dumbwaiter Lifts streamline daily vertical transfer of light cargo in restaurants, hotels, hospitals, offices and multi-level residences without occupying passenger elevator capacity.</p>',
 'Compact space-saving shaft requirement\nHygienic stainless steel cabin finish options\nBi-parting or vertical sliding service doors\nQuiet and rapid floor-to-floor delivery\nSafety door interlocks',
 'Speeds up kitchen-to-dining and service workflows\nReduces staff fatigue and stair carrying accidents\nKeeps passenger elevators free for guests\nMinimal structural modifications required',
 'Hotels & Restaurants\nHospitals & Labs\nCorporate Offices (File Movement)\nMulti-Level Homes',
 '[{"q":"What can a dumbwaiter lift carry?","a":"Dumbwaiters are designed strictly for light goods such as food, beverages, documents, laundry and small supplies—never passengers."}]',
 'assets/images/products/dumbwaiter-lift.svg', 'Dumbwaiter Service Lift',
 'Dumbwaiter Lift Supplier in Nashik | Brothers Elevator',
 'Compact stainless steel dumbwaiter service lifts for hotels, restaurants, hospitals and offices in Nashik.',
 'Dumbwaiter lift supplier', 'published', 1, 7)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Product Specifications (No invented numeric claims — editable placeholders)
INSERT INTO `product_specifications` (`product_id`, `capacity`, `speed`, `number_of_floors`, `max_travel_height`, `cabin_dimensions`, `door_type`, `drive_system`, `power_requirements`, `available_configurations`) VALUES
(1, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Customized to building shaft and passenger traffic requirements.'),
(2, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Customized for bungalow, villa and duplex layouts.'),
(3, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Customized platform load, cabin reinforcement and door width options.'),
(4, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Stretcher-compatible layouts customized to hospital shaft dimensions.'),
(5, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Panoramic glass cabin shapes customized to atrium or facade design.'),
(6, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Hydraulic Drive System (Configured per site)', 'Contact us for specifications', 'Low-rise passenger and utility configurations based on site survey.'),
(7, 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Contact us for specifications', 'Counter-height or floor-level service hatch configurations.')
ON DUPLICATE KEY UPDATE `product_id` = VALUES(`product_id`);

-- 3 Core Services
INSERT INTO `services` (`id`, `name`, `slug`, `short_description`, `overview`, `sections_json`, `main_image`, `icon_class`, `seo_title`, `meta_description`, `focus_keyword`, `status`, `display_order`) VALUES
(1, 'New Elevator Installation', 'new-elevator-installation',
 'End-to-end elevator consultation, shaft assessment, installation planning, testing and safe handover.',
 '<p>Brothers Elevator provides structured end-to-end installation for residential, commercial, hospital and industrial buildings in Nashik and across Maharashtra. From initial site assessment to final operational handover, our team coordinates every phase with transparency and safety discipline.</p>',
 '[{"title":"Site Assessment","body":"Our technical team evaluates the building shaft dimensions, pit depth, overhead clearance, power availability and structural readiness before finalizing the elevator configuration."},{"title":"Requirements & Configuration","body":"We help builders, architects and property owners align capacity, cabin finishes, door systems and control preferences with daily building usage and budget."},{"title":"Installation Planning","body":"A clear installation schedule is established with safety checkpoints, material staging and civil coordination details so site work proceeds smoothly."},{"title":"Project Coordination","body":"We work closely with your civil contractors, electrical engineers and site supervisors to minimize delays and ensure accurate alignment."},{"title":"Testing & Handover","body":"Prior to commissioning, each installation undergoes thorough mechanical, electrical and safety-interlock checks followed by operational orientation for building staff."}]',
 'assets/images/services/service-installation.svg', 'bi-tools',
 'Elevator Installation in Nashik | Brothers Elevator',
 'Complete new elevator installation services in Nashik and Maharashtra including site assessment, planning, coordination and testing.',
 'Elevator installation in Nashik', 'published', 1),

(2, 'Elevator Repair & Maintenance', 'elevator-repair-maintenance',
 'Responsive troubleshooting, component inspection and corrective repair services to keep your elevator safe and dependable.',
 '<p>Consistent mechanical and electrical attention keeps elevators running smoothly and prevents unexpected downtime. Brothers Elevator offers prompt diagnostic support, inspection and repair services tailored to your equipment condition.</p>',
 '[{"title":"Common Maintenance Requirements","body":"Addressing irregular leveling, door operation sluggishness, unusual vibration or noise, call-button faults and control panel alerts before they escalate."},{"title":"Thorough Inspection","body":"Systematic checking of door tracks, safety interlocks, guide rails, suspension elements, drive controls and emergency communication systems."},{"title":"Repair Support","body":"Targeted fault diagnosis and corrective repair performed by experienced technicians using appropriate replacement parts and safety procedures."},{"title":"Component-Related Maintenance","body":"Proactive attention to wear-prone mechanical and electrical assemblies to support smooth operation and extend equipment service life."}]',
 'assets/images/services/service-maintenance.svg', 'bi-wrench-adjustable',
 'Elevator Repair & Maintenance in Nashik | Brothers Elevator',
 'Dependable elevator repair, fault diagnostics and preventive maintenance services in Nashik and Maharashtra.',
 'Elevator repair and maintenance', 'published', 2),

(3, 'Annual Maintenance Contract (AMC)', 'annual-maintenance-contract-amc',
 'Structured scheduled servicing and priority support plans designed for year-round elevator safety and uptime.',
 '<p>An Annual Maintenance Contract (AMC) with Brothers Elevator gives housing societies, commercial buildings, hospitals and factories predictable preventive care and responsive technical support throughout the year.</p>',
 '[{"title":"AMC Introduction","body":"Our Annual Maintenance Contracts provide structured, scheduled preventive servicing to protect your elevator investment and minimize unplanned interruptions."},{"title":"Maintenance Benefits","body":"Regular lubrication, safety checks, early wear detection, improved ride comfort and priority breakdown attendance for peace of mind."},{"title":"Scheduled Servicing","body":"Periodic planned visits following a comprehensive inspection checklist covering doors, safety devices, drive systems, cabin controls and shaft equipment."},{"title":"Maintenance Planning","body":"Flexible AMC plans tailored to building usage intensity—from quiet residential apartments to high-traffic commercial and hospital installations."}]',
 'assets/images/services/service-amc.svg', 'bi-shield-check',
 'Elevator AMC Services in Nashik | Brothers Elevator',
 'Annual Maintenance Contract (AMC) plans for residential, commercial and hospital elevators in Nashik and Maharashtra.',
 'Elevator AMC services', 'published', 3)
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 8 Industries
INSERT INTO `industries` (`id`, `name`, `slug`, `short_description`, `full_description`, `suitable_elevators`, `image_path`, `icon_class`, `display_order`, `status`) VALUES
(1, 'Residential Buildings', 'residential-buildings',
 'Reliable, quiet and safe vertical mobility for apartment complexes and housing societies.',
 '<p>We partner with housing societies and residential complexes to deliver dependable daily passenger movement with low maintenance overhead and safety-focused controls.</p>',
 'Passenger Elevator, Hydraulic Elevator', 'assets/images/industries/industry-residential.svg', 'bi-buildings', 1, 'published'),

(2, 'Commercial Buildings', 'commercial-buildings',
 'Efficient passenger and service elevators tailored for offices, business hubs and retail spaces.',
 '<p>Commercial workplaces demand reliable uptime during peak office hours, refined cabin aesthetics and responsive maintenance support.</p>',
 'Passenger Elevator, Capsule Elevator, Dumbwaiter Lift', 'assets/images/industries/industry-commercial.svg', 'bi-briefcase', 2, 'published'),

(3, 'Builders & Developers', 'builders-developers',
 'Customized elevator packages, coordinated site schedules and cost-effective engineering for new developments.',
 '<p>We work alongside builders and developers from early shaft planning through final commissioning to help projects meet timelines and quality expectations.</p>',
 'Passenger Elevator, Home Elevator, Capsule Elevator, Goods Elevator', 'assets/images/industries/industry-builders.svg', 'bi-compass', 3, 'published'),

(4, 'Hospitals', 'hospitals',
 'Smooth, stretcher-friendly elevators engineered for patient safety and clinical efficiency.',
 '<p>Healthcare environments require wide doors, accurate floor leveling, hygienic finishes and dependable AMC backing.</p>',
 'Hospital Elevator, Passenger Elevator, Dumbwaiter Lift', 'assets/images/industries/industry-hospitals.svg', 'bi-hospital', 4, 'published'),

(5, 'Factories & Industries', 'factories-industries',
 'Rugged freight and hydraulic lifts designed for material handling and industrial workflows.',
 '<p>Industrial sites rely on durable vertical load handling to keep production floors, warehouses and dispatch bays moving smoothly.</p>',
 'Goods / Freight Elevator, Hydraulic Elevator', 'assets/images/industries/industry-factories.svg', 'bi-gear-wide-connected', 5, 'published'),

(6, 'Government Projects', 'government-projects',
 'Dependable accessibility solutions designed for public buildings and institutional infrastructure.',
 '<p>We supply accessible, compliant and durable elevator systems tailored for public offices, educational institutes and civic facilities.</p>',
 'Passenger Elevator, Hospital Elevator, Goods / Freight Elevator', 'assets/images/industries/industry-government.svg', 'bi-bank', 6, 'published'),

(7, 'Individual Homeowners', 'individual-homeowners',
 'Compact and elegant home lifts that enhance convenience and multi-generational comfort.',
 '<p>Our space-efficient home elevators make multi-storey living comfortable and future-ready for families and senior citizens.</p>',
 'Home Elevator, Hydraulic Elevator, Dumbwaiter Lift', 'assets/images/industries/industry-homeowners.svg', 'bi-house-heart', 7, 'published'),

(8, 'Hotels & Malls', 'hotels-malls',
 'Architectural capsule elevators, guest lifts and service dumbwaiters for hospitality and retail.',
 '<p>From panoramic atrium capsule lifts to discreet kitchen dumbwaiters, we support seamless guest and staff experiences.</p>',
 'Capsule Elevator, Passenger Elevator, Dumbwaiter Lift, Goods / Freight Elevator', 'assets/images/industries/industry-hotels.svg', 'bi-shop-window', 8, 'published')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- Demo Projects (Unpublished / Draft by default per anti-fabrication policy)
INSERT INTO `projects` (`id`, `industry_id`, `product_id`, `title`, `slug`, `location`, `project_category`, `elevator_type`, `short_description`, `full_description`, `completion_year`, `featured_image`, `is_demo`, `status`, `seo_title`, `meta_description`, `focus_keyword`) VALUES
(1, 1, 1, '[DEMO PLACEHOLDER] Residential Apartment Elevator Installation', 'demo-residential-apartment-installation', 'Nashik, Maharashtra', 'Residential Buildings', 'Passenger Elevator',
 'Sample unpublished placeholder record for admin preview. Replace with verified project photography and real project details before publishing.',
 '<p>This is an unpublished demo placeholder entry. Do not publish until actual verified client permission, location details and real site photographs are uploaded.</p>',
 'Pending', 'assets/images/products/passenger-elevator.svg', 1, 'draft',
 'Project Placeholder | Brothers Elevator', 'Demo placeholder project entry.', 'Elevator installation Nashik'),
(2, 2, 5, '[DEMO PLACEHOLDER] Commercial Atrium Capsule Lift', 'demo-commercial-atrium-capsule-lift', 'Nashik, Maharashtra', 'Commercial Buildings', 'Capsule Elevator',
 'Sample unpublished placeholder record for admin preview. Replace with verified project photography before publishing.',
 '<p>This is an unpublished demo placeholder entry. Replace with verified commercial project details and authentic site images before changing status to Published.</p>',
 'Pending', 'assets/images/products/capsule-elevator.svg', 1, 'draft',
 'Commercial Project Placeholder | Brothers Elevator', 'Demo placeholder project entry.', 'Capsule elevator Nashik')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Gallery Showcase Items (Architectural concept illustrations — clearly descriptive)
INSERT INTO `gallery` (`id`, `title`, `description`, `category`, `image_path`, `alt_text`, `display_order`, `is_demo`, `status`) VALUES
(1, 'Modern Passenger Cabin Design Concept', 'Architectural visualization of a brushed steel and warm accent passenger elevator cabin.', 'Elevator Cabins', 'assets/images/products/passenger-elevator.svg', 'Modern passenger elevator cabin concept', 1, 1, 'published'),
(2, 'Panoramic Capsule Elevator Concept', 'Glass-walled architectural capsule elevator concept for commercial atriums.', 'Elevator Cabins', 'assets/images/products/capsule-elevator.svg', 'Panoramic capsule elevator concept', 2, 1, 'published'),
(3, 'Home Elevator Interior Concept', 'Compact residential elevator design suited for modern bungalows and villas.', 'Elevator Cabins', 'assets/images/products/home-elevator.svg', 'Compact home elevator concept', 3, 1, 'published'),
(4, 'New Elevator Installation Process', 'Visual overview of structured shaft assessment, installation and testing workflow.', 'Installations', 'assets/images/services/service-installation.svg', 'Elevator installation workflow visual', 4, 1, 'published'),
(5, 'Hydraulic Drive & Machinery Concept', 'Clean engineering layout showing hydraulic lifting architecture for low-rise buildings.', 'Machinery', 'assets/images/products/hydraulic-elevator.svg', 'Hydraulic elevator machinery concept', 5, 1, 'published'),
(6, 'Preventive Maintenance & AMC Support', 'Scheduled inspection and preventive maintenance service visualization.', 'Maintenance', 'assets/images/services/service-amc.svg', 'Elevator AMC maintenance visual', 6, 1, 'published')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Blog Categories
INSERT INTO `blog_categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Buyer Guides', 'buyer-guides', 'Guidance for selecting the right elevator for residential, commercial and healthcare spaces.'),
(2, 'Maintenance & Safety', 'maintenance-safety', 'Educational articles on preventive elevator care, inspections and AMC planning.'),
(3, 'Elevator Types & Engineering', 'elevator-types-engineering', 'Comparisons and explanations of elevator drive systems and applications.')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 10 Initial Draft Blog Posts (All status='draft', no unsupported cost claims)
INSERT INTO `blogs` (`id`, `category_id`, `author_name`, `title`, `slug`, `excerpt`, `content`, `featured_image`, `seo_title`, `meta_description`, `focus_keyword`, `status`, `is_featured`) VALUES
(1, 1, 'Brothers Elevator Editorial Team', 'How to Choose the Right Elevator for Your Building', 'how-to-choose-the-right-elevator-for-your-building',
 'Key building, traffic and shaft considerations when planning a new elevator installation.',
 '<p><em>[Draft Editorial Outline — Review and expand with project-specific engineering notes before publishing.]</em></p><h2>Assess Building Usage & Traffic</h2><p>Start by identifying whether the building serves residential apartments, office staff, hospital stretchers or industrial cargo.</p><h2>Evaluate Shaft & Structural Readiness</h2><p>Confirm available shaft dimensions, pit depth and overhead clearance with your architect and elevator supplier early in construction.</p><h2>Plan Long-Term Maintenance</h2><p>Choose a supplier with accessible local service support and structured Annual Maintenance Contract (AMC) options.</p>',
 'assets/images/products/passenger-elevator.svg',
 'How to Choose the Right Elevator for Your Building | Brothers Elevator',
 'Learn the essential factors—building type, shaft dimensions, load needs and service support—for choosing the right elevator.',
 'how to choose an elevator', 'draft', 1),

(2, 1, 'Brothers Elevator Editorial Team', 'What Is the Cost of Installing an Elevator in Nashik?', 'what-is-the-cost-of-installing-an-elevator-in-nashik',
 'Understanding the key factors that influence elevator project budgeting without guesswork.',
 '<p><em>[Draft Editorial Outline — Do not add unverified pricing tables. Keep guidance focused on cost drivers and encourage site-specific quotations.]</em></p><h2>Why Elevator Quotes Vary by Building</h2><p>Elevator investment depends on number of floors, capacity, cabin finishes, door mechanism, drive type and site civil readiness.</p><h2>How to Get an Accurate Quote</h2><p>Share your floor count, shaft availability and application type with Brothers Elevator for a tailored estimate after a site evaluation.</p>',
 'assets/images/services/service-installation.svg',
 'Factors Affecting Elevator Installation Cost in Nashik | Brothers Elevator',
 'Discover what factors influence elevator installation costs in Nashik, from floor count and capacity to finishes and site readiness.',
 'elevator installation cost in Nashik', 'draft', 0),

(3, 3, 'Brothers Elevator Editorial Team', 'Home Elevator vs Passenger Elevator', 'home-elevator-vs-passenger-elevator',
 'Comparing residential bungalow lifts with multi-unit apartment passenger elevators.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Purpose & Footfall</h2><p>Home elevators are tailored for private family residences with compact footprints, while passenger elevators handle continuous multi-unit apartment and commercial traffic.</p><h2>Space & Customization</h2><p>Both options allow customized interior finishes aligned with your building layout.</p>',
 'assets/images/products/home-elevator.svg',
 'Home Elevator vs Passenger Elevator | Brothers Elevator',
 'Understand the practical differences between compact home elevators for bungalows and passenger elevators for apartments.',
 'home elevator vs passenger elevator', 'draft', 0),

(4, 1, 'Brothers Elevator Editorial Team', 'Benefits of Installing Elevators in Residential Buildings', 'benefits-of-installing-elevators-in-residential-buildings',
 'How thoughtful vertical mobility improves accessibility, comfort and property appeal.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Everyday Accessibility</h2><p>Elevators support comfortable daily movement for families, senior citizens and guests across multi-storey apartments and villas.</p><h2>Long-Term Building Value</h2><p>Well-maintained vertical transport adds convenience and lasting appeal to residential properties.</p>',
 'assets/images/industries/industry-residential.svg',
 'Benefits of Installing Elevators in Residential Buildings | Brothers Elevator',
 'Explore how residential elevators enhance accessibility, daily convenience and long-term usability for modern apartments and homes.',
 'residential building elevator benefits', 'draft', 0),

(5, 2, 'Brothers Elevator Editorial Team', 'Why Is Regular Elevator Maintenance Important?', 'why-is-regular-elevator-maintenance-important',
 'How planned preventive inspections help preserve safety, ride comfort and equipment reliability.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Safety & Early Fault Detection</h2><p>Routine checks help identify wear in door sensors, interlocks, suspension parts and control units before breakdowns occur.</p><h2>Consistent Ride Quality</h2><p>Lubrication, alignment checks and cleaning keep elevator travel smooth and quiet.</p>',
 'assets/images/services/service-maintenance.svg',
 'Why Regular Elevator Maintenance Is Important | Brothers Elevator',
 'Learn why scheduled elevator maintenance protects passenger safety, reduces downtime and extends equipment reliability.',
 'regular elevator maintenance', 'draft', 0),

(6, 2, 'Brothers Elevator Editorial Team', 'What Is an Annual Maintenance Contract?', 'what-is-an-annual-maintenance-contract',
 'An overview of how elevator AMC plans work for housing societies, offices and hospitals.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Structured Preventive Care</h2><p>An Annual Maintenance Contract (AMC) establishes scheduled service visits, safety inspections and priority breakdown support over a defined contract period.</p><h2>Choosing the Right Plan</h2><p>AMC coverage should match your building traffic, elevator age and operational hours.</p>',
 'assets/images/services/service-amc.svg',
 'What Is an Elevator Annual Maintenance Contract (AMC)? | Brothers Elevator',
 'Understand what an elevator AMC includes and how scheduled preventive servicing benefits residential and commercial buildings.',
 'elevator annual maintenance contract', 'draft', 0),

(7, 3, 'Brothers Elevator Editorial Team', 'Different Types of Elevators', 'different-types-of-elevators',
 'A practical guide to passenger, home, goods, hospital, capsule, hydraulic and dumbwaiter lifts.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><p>Buildings use different elevator designs depending on whether they transport people, stretchers, heavy freight, architectural sightseers or light service trays.</p>',
 'assets/images/products/capsule-elevator.svg',
 'Different Types of Elevators Explained | Brothers Elevator',
 'Explore the main types of elevators—passenger, home, goods, hospital, capsule, hydraulic and dumbwaiter—and where each fits best.',
 'different types of elevators', 'draft', 0),

(8, 1, 'Brothers Elevator Editorial Team', 'How to Choose an Elevator for a Hospital', 'how-to-choose-an-elevator-for-a-hospital',
 'Important considerations for stretcher space, smooth leveling and dependable healthcare uptime.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Stretcher & Equipment Clearance</h2><p>Hospital elevators require deep cabins and wide automatic doors so stretchers and medical staff can enter comfortably.</p><h2>Smoothness & Backup Planning</h2><p>Precise leveling and emergency readiness help keep patient transport safe and reliable.</p>',
 'assets/images/products/hospital-elevator.svg',
 'How to Choose an Elevator for a Hospital | Brothers Elevator',
 'Essential factors for selecting a hospital elevator including stretcher dimensions, smooth leveling and maintenance readiness.',
 'hospital elevator selection', 'draft', 0),

(9, 3, 'Brothers Elevator Editorial Team', 'Hydraulic vs Other Elevator Systems', 'hydraulic-vs-other-elevator-systems',
 'Comparing hydraulic elevator architecture with traction systems for low- and mid-rise buildings.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Understanding Hydraulic Systems</h2><p>Hydraulic elevators are commonly considered for low-rise sites and buildings where overhead clearance or machine-room placement requires flexibility.</p>',
 'assets/images/products/hydraulic-elevator.svg',
 'Hydraulic vs Other Elevator Systems | Brothers Elevator',
 'Compare hydraulic elevators and traction systems to understand which approach suits your building height and layout.',
 'hydraulic vs traction elevator', 'draft', 0),

(10, 1, 'Brothers Elevator Editorial Team', 'Things to Consider Before Installing a Goods Elevator', 'things-to-consider-before-installing-a-goods-elevator',
 'Planning load profile, cabin protection, door widths and structural needs for freight lifts.',
 '<p><em>[Draft Editorial Outline — Ready for editorial review before publishing.]</em></p><h2>Understand Your Cargo Profile</h2><p>Consider pallet dimensions, trolley weight, loading frequency and door opening requirements before finalizing specifications.</p>',
 'assets/images/products/goods-elevator.svg',
 'Things to Consider Before Installing a Goods Elevator | Brothers Elevator',
 'Key planning factors before installing a goods or freight elevator in factories, warehouses and commercial buildings.',
 'goods elevator installation guide', 'draft', 0)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Demo Testimonials (Unpublished / Draft by default)
INSERT INTO `testimonials` (`id`, `client_name`, `company_name`, `location`, `rating`, `quote`, `project_type`, `is_demo`, `status`, `display_order`) VALUES
(1, '[DEMO] Sample Client 1', 'Sample Housing Society', 'Nashik, Maharashtra', 5,
 'Demo placeholder testimonial. Replace with genuine verified customer feedback before publishing.',
 'Passenger Elevator', 1, 'draft', 1),
(2, '[DEMO] Sample Client 2', 'Sample Commercial Complex', 'Nashik, Maharashtra', 5,
 'Demo placeholder testimonial. Keep unpublished until verified customer approval is recorded.',
 'New Elevator Installation', 1, 'draft', 2),
(3, '[DEMO] Sample Client 3', 'Sample Healthcare Center', 'Maharashtra', 5,
 'Demo placeholder testimonial. Replace with verified AMC client review before publishing.',
 'Annual Maintenance Contract (AMC)', 1, 'draft', 3)
ON DUPLICATE KEY UPDATE `client_name` = VALUES(`client_name`);

-- 8 Initial Published FAQs
INSERT INTO `faqs` (`id`, `question`, `answer`, `category`, `display_order`, `status`) VALUES
(1, 'Which areas does Brothers Elevator serve?',
 'Brothers Elevator is based in Nashik, Maharashtra, and primarily serves clients across Nashik and Maharashtra. Contact our team to discuss project availability in nearby regions.',
 'General', 1, 'published'),
(2, 'What types of elevators do you manufacture and supply?',
 'We supply and install Passenger Elevators, Home Elevators, Goods / Freight Elevators, Hospital Elevators, Capsule Elevators, Hydraulic Elevators and Dumbwaiter Lifts.',
 'Products', 2, 'published'),
(3, 'Can elevators be customized for existing buildings or limited shaft spaces?',
 'Yes. Every building layout is different. Our team conducts a site assessment to recommend suitable cabin sizes, door styles and drive options based on your available space.',
 'Customization', 3, 'published'),
(4, 'Do you provide Annual Maintenance Contracts (AMC) for elevators?',
 'Yes. We offer structured Annual Maintenance Contracts (AMC) as well as on-call repair and inspection services for residential, commercial, hospital and industrial elevators.',
 'Services', 4, 'published'),
(5, 'How do I request a quotation for my building project?',
 'You can submit your building details through our Request a Quote page or Contact Us form, or reach out directly via phone or WhatsApp. Sharing floor count and building type helps us respond faster.',
 'Quotations', 5, 'published'),
(6, 'Do you assist builders and architects during early building planning?',
 'Yes, we coordinate with builders, developers and architects on shaft planning, pit and headroom requirements, and electrical provisions prior to installation.',
 'Installation', 6, 'published'),
(7, 'What safety features are included in your elevator solutions?',
 'Our elevator configurations incorporate essential safety mechanisms such as door interlocks, emergency alarm and backup provisions, overload protection and smooth leveling controls tailored to the selected system.',
 'Safety', 7, 'published'),
(8, 'How soon can your team inspect a site in Nashik?',
 'Once you submit an enquiry with your location and project details, our team schedules a site evaluation promptly based on mutual availability.',
 'General', 8, 'published')
ON DUPLICATE KEY UPDATE `question` = VALUES(`question`);

-- CMS Pages (Home, About Us, Privacy Policy, Terms & Conditions)
INSERT INTO `pages` (`id`, `title`, `slug`, `page_type`, `hero_title`, `hero_subtitle`, `content_json`, `content_html`, `seo_title`, `meta_description`, `focus_keyword`, `status`) VALUES
(1, 'Homepage', 'home', 'system',
 'Elevating Your World with Safety, Quality & Innovation.',
 'Reliable Elevator Solutions for Every Building.',
 '{"hero_description":"From residential spaces to commercial and industrial projects, Brothers Elevator delivers customized elevator solutions designed around your building\'s needs.","hero_primary_cta_text":"Explore Our Products","hero_primary_cta_url":"products","hero_secondary_cta_text":"Request a Free Quote","hero_secondary_cta_url":"request-quote","about_heading":"Your Trusted Partner in Vertical Mobility.","about_body":"Brothers Elevator is an elevator manufacturer and supplier based in Nashik, Maharashtra, with over 10 years of business experience.\\nWe provide elevator solutions for residential, commercial, industrial and institutional applications.\\nOur product range includes passenger elevators, home elevators, goods elevators, hospital elevators, capsule elevators, hydraulic elevators and dumbwaiter lifts.\\nWe focus on customized solutions, premium quality, affordable pricing and dependable customer support.","why_choose_us":[{"title":"10+ Years of Experience","desc":"Over a decade of practical industry experience delivering vertical mobility solutions across Nashik and Maharashtra.","icon":"bi-award"},{"title":"Premium Quality","desc":"Carefully engineered components and safety-conscious assemblies built for smooth everyday performance.","icon":"bi-gem"},{"title":"Customized Solutions","desc":"Tailored cabin dimensions, finishes, door styles and load configurations matched to your building.","icon":"bi-sliders"},{"title":"Affordable Pricing","desc":"Transparent, value-focused project proposals engineered to balance performance and budget.","icon":"bi-currency-rupee"},{"title":"Responsive Service","desc":"Prompt technical coordination during installation, inspections and maintenance visits.","icon":"bi-lightning-charge"},{"title":"Customer Support","desc":"Dedicated post-installation guidance and dependable Annual Maintenance Contract (AMC) care.","icon":"bi-headset"}],"quality_heading":"Our Commitment to Quality & Safety","quality_body":"At Brothers Elevator, every installation and maintenance assignment follows disciplined quality checks, careful component selection and safety-conscious engineering. Official ISO certification documentation is currently pending formal verification and upload in our portal.","final_cta_heading":"Looking for the Perfect Elevator for Your Building?","final_cta_body":"Let our team help you find the right elevator solution for your project."}',
 NULL,
 'Brothers Elevator | Elevator Manufacturer & Supplier in Nashik, Maharashtra',
 'Brothers Elevator is a trusted elevator manufacturer and supplier in Nashik, Maharashtra with 10+ years of experience in passenger, home, goods, hospital, capsule and hydraulic elevators.',
 'Elevator manufacturer in Nashik', 'published'),

(2, 'About Us', 'about-us', 'system',
 'Engineering Reliable Vertical Mobility for Over a Decade',
 'Based in Nashik, Maharashtra — serving residential, commercial, healthcare and industrial spaces.',
 '{"company_intro":"Brothers Elevator is an elevator manufacturer and supplier based in Nashik, Maharashtra, with over 10 years of business experience delivering customized vertical transportation solutions.","company_background":"Over the past decade, we have worked with homeowners, housing societies, builders, hospitals and industrial facilities to supply dependable elevator systems paired with attentive installation and maintenance support.","mission":"To provide reliable, affordable and quality-focused elevator solutions that improve accessibility, convenience and vertical transportation.","vision":"To become a trusted name in the elevator industry through innovation, customer satisfaction, quality and dependable service.","core_values":[{"title":"Quality","desc":"Consistent attention to material durability, ride comfort and installation precision."},{"title":"Reliability","desc":"Systems and service plans designed for steady day-to-day uptime."},{"title":"Customer Satisfaction","desc":"Responsive communication and solutions centered around client requirements."},{"title":"Transparency","desc":"Clear quotations, honest technical guidance and realistic project timelines."},{"title":"Innovation","desc":"Adopting practical modern controls and energy-conscious drive configurations."},{"title":"Safety-Conscious Engineering","desc":"Prioritizing interlocks, emergency readiness and thorough pre-handover testing."},{"title":"Long-Term Relationships","desc":"Supporting buildings well beyond handover through maintenance and AMC services."}],"commitment_to_quality":"We treat every elevator installation as a long-term responsibility. From initial shaft evaluation to scheduled maintenance, our focus remains on dependable performance and transparent service."}',
 NULL,
 'About Us | Brothers Elevator — Nashik, Maharashtra',
 'Learn about Brothers Elevator, an elevator manufacturer and supplier in Nashik with 10+ years of experience, our mission, vision and core values.',
 'Elevator company in Maharashtra', 'published'),

(3, 'Privacy Policy', 'privacy-policy', 'system',
 'Privacy Policy',
 'How Brothers Elevator collects, uses and protects your enquiry and contact information.',
 NULL,
 '<h2>1. Information We Collect</h2><p>When you submit a contact or quotation request on Brothers Elevator, we collect the details you provide, including your name, mobile number, email address, city, building details, project requirements and any optional architectural drawings you choose to upload.</p><h2>2. How We Use Your Information</h2><p>Your information is used strictly to evaluate your elevator requirements, prepare project quotations, coordinate site assessments and respond to service or AMC requests.</p><h2>3. Data Protection & Confidentiality</h2><p>We do not sell or rent customer enquiry information to third parties. Submitted enquiry records and attached project documents are accessible only to authorized Brothers Elevator personnel.</p><h2>4. Cookies & Technical Logs</h2><p>Our website uses essential session cookies for form security (such as CSRF protection) and basic technical logs to maintain site security and reliability.</p><h2>5. Contact Us Regarding Privacy</h2><p>If you wish to update or request deletion of your submitted enquiry details, please contact us at contact@brotherselevator.com.</p>',
 'Privacy Policy | Brothers Elevator',
 'Privacy Policy for Brothers Elevator website and customer enquiry portal.',
 'Brothers Elevator privacy policy', 'published'),

(4, 'Terms and Conditions', 'terms-and-conditions', 'system',
 'Terms and Conditions',
 'Website usage terms and general information guidelines for Brothers Elevator.',
 NULL,
 '<h2>1. Website Information</h2><p>The content on brotherselevator.com is provided for general informational and enquiry purposes regarding elevator products, installation, repair and AMC services.</p><h2>2. Specifications & Quotations</h2><p>Technical specifications, shaft dimensions and pricing vary according to site conditions, building structure and customer requirements. Final technical and commercial terms are confirmed only in formal written quotations issued after site evaluation.</p><h2>3. Intellectual Property</h2><p>All brand assets, text, graphics and layout elements on this website belong to Brothers Elevator unless otherwise stated and may not be reproduced without written permission.</p><h2>4. Limitation of Liability</h2><p>While we strive to keep website information accurate and updated, Brothers Elevator makes no warranties regarding completeness for specific architectural conditions prior to an on-site engineering assessment.</p><h2>5. Governing Jurisdiction</h2><p>These terms are governed by the applicable laws of India, with jurisdiction in Nashik, Maharashtra.</p>',
 'Terms and Conditions | Brothers Elevator',
 'Terms and Conditions governing use of the Brothers Elevator website.',
 'Brothers Elevator terms and conditions', 'published')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Website Settings (Demo flags marked clearly!)
INSERT INTO `website_settings` (`setting_key`, `setting_value`, `setting_group`, `is_encrypted`, `is_demo`) VALUES
('company_name', 'Brothers Elevator', 'general', 0, 0),
('website_url', 'https://brotherselevator.com', 'general', 0, 0),
('tagline', 'Elevating Standards. Moving Lives.', 'general', 0, 0),
('supporting_statement', 'Premium Elevator Solutions for Residential, Commercial & Industrial Spaces.', 'general', 0, 0),
('experience_years', '10+ Years', 'general', 0, 0),
('contact_email', 'contact@brotherselevator.com', 'general', 0, 0),
('contact_phone', '+91 8600000000', 'general', 0, 1),
('whatsapp_number', '918600000000', 'general', 0, 1),
('publish_phone_publicly', '1', 'general', 0, 1),
('office_address', 'Nashik, Maharashtra, India', 'general', 0, 0),
('service_locations', 'Nashik, Maharashtra, Pune, Thane, Mumbai, Aurangabad, Jalgaon, Ahmednagar', 'general', 0, 0),
('business_hours', 'Monday - Saturday: 9:30 AM - 6:30 PM', 'general', 0, 0),
('google_maps_embed_url', '', 'general', 0, 0),
('company_logo', 'assets/images/logo-brothers-elevator.svg', 'branding', 0, 0),
('company_logo_white', 'assets/images/logo-brothers-white.svg', 'branding', 0, 0),
('favicon_path', 'assets/images/favicon.svg', 'branding', 0, 0),
('footer_intro', 'Brothers Elevator is a Nashik-based elevator manufacturer and supplier with over 10 years of experience delivering customized residential, commercial, hospital and industrial vertical mobility solutions.', 'general', 0, 0),
('iso_verified', '0', 'certifications', 0, 0),
('iso_standard_name', '', 'certifications', 0, 0),
('iso_certificate_number', '', 'certifications', 0, 0),
('iso_certificate_file', '', 'certifications', 0, 0),
('social_facebook', '', 'social', 0, 0),
('social_instagram', '', 'social', 0, 0),
('social_linkedin', '', 'social', 0, 0),
('social_youtube', '', 'social', 0, 0),
('enquiry_recipient_email', 'contact@brotherselevator.com', 'email', 0, 0),
('smtp_enabled', '0', 'email', 0, 0),
('smtp_host', '', 'email', 0, 0),
('smtp_port', '587', 'email', 0, 0),
('smtp_username', '', 'email', 0, 0),
('smtp_password', '', 'email', 1, 0),
('smtp_encryption', 'tls', 'email', 0, 0),
('smtp_sender_name', 'Brothers Elevator', 'email', 0, 0),
('smtp_sender_email', 'contact@brotherselevator.com', 'email', 0, 0)
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);

-- SEO Settings
INSERT INTO `seo_settings` (`setting_key`, `setting_value`) VALUES
('default_meta_title', 'Brothers Elevator | Elevator Manufacturer & Supplier in Nashik, Maharashtra'),
('default_meta_description', 'Brothers Elevator offers customized passenger, home, goods, hospital, capsule, hydraulic and dumbwaiter elevators with installation and AMC services in Nashik and Maharashtra.'),
('google_analytics_id', ''),
('google_search_console_code', ''),
('robots_index', '1'),
('sitemap_enabled', '1'),
('enable_local_business_schema', '0'),
('enable_faq_schema', '1')
ON DUPLICATE KEY UPDATE `setting_key` = VALUES(`setting_key`);

-- Navigation Menus & Items
INSERT INTO `navigation_menus` (`id`, `name`, `location`) VALUES
(1, 'Primary Header Menu', 'header'),
(2, 'Footer Quick Links', 'footer_quick')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

INSERT INTO `navigation_items` (`id`, `menu_id`, `parent_id`, `label`, `url`, `target`, `display_order`, `is_active`) VALUES
(1, 1, NULL, 'Home', '', '_self', 1, 1),
(2, 1, NULL, 'About Us', 'about-us', '_self', 2, 1),
(3, 1, NULL, 'Products', 'products', '_self', 3, 1),
(4, 1, NULL, 'Services', 'services', '_self', 4, 1),
(5, 1, NULL, 'Industries', 'industries', '_self', 5, 1),
(6, 1, NULL, 'Projects', 'projects', '_self', 6, 1),
(7, 1, NULL, 'Gallery', 'gallery', '_self', 7, 1),
(8, 1, NULL, 'Blog', 'blog', '_self', 8, 1),
(9, 1, NULL, 'Contact Us', 'contact-us', '_self', 9, 1),
(10, 2, NULL, 'Home', '', '_self', 1, 1),
(11, 2, NULL, 'About Us', 'about-us', '_self', 2, 1),
(12, 2, NULL, 'Projects', 'projects', '_self', 3, 1),
(13, 2, NULL, 'Gallery', 'gallery', '_self', 4, 1),
(14, 2, NULL, 'Blog', 'blog', '_self', 5, 1),
(15, 2, NULL, 'Request a Quote', 'request-quote', '_self', 6, 1),
(16, 2, NULL, 'Contact Us', 'contact-us', '_self', 7, 1)
ON DUPLICATE KEY UPDATE `label` = VALUES(`label`);

-- Email Templates
INSERT INTO `email_templates` (`template_key`, `subject`, `body_html`) VALUES
('enquiry_admin_notification',
 'New Website Enquiry [{{reference_id}}] - {{full_name}}',
 '<h2>New Enquiry Received</h2><p><strong>Reference ID:</strong> {{reference_id}}</p><p><strong>Name:</strong> {{full_name}}</p><p><strong>Mobile:</strong> {{mobile}}</p><p><strong>Email:</strong> {{email}}</p><p><strong>City:</strong> {{city}}</p><p><strong>Product:</strong> {{product_name}}</p><p><strong>Service:</strong> {{service_name}}</p><p><strong>Message:</strong><br>{{message}}</p>'),
('enquiry_customer_confirmation',
 'Thank you for contacting Brothers Elevator [Ref: {{reference_id}}]',
 '<p>Dear {{full_name}},</p><p>Thank you for reaching out to <strong>Brothers Elevator</strong>. We have received your enquiry under reference ID <strong>{{reference_id}}</strong>.</p><p>Our team in Nashik will review your building requirements and get back to you shortly.</p><p>Best regards,<br>Brothers Elevator</p>')
ON DUPLICATE KEY UPDATE `subject` = VALUES(`subject`);

SET FOREIGN_KEY_CHECKS = 1;
