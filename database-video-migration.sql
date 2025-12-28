-- Add video embed columns to customers table
ALTER TABLE `customers` 
ADD COLUMN `video_dashboard` TEXT DEFAULT NULL COMMENT 'HTML embed code for customer dashboard' AFTER `updated_at`,
ADD COLUMN `video_products` TEXT DEFAULT NULL COMMENT 'HTML embed code for products page' AFTER `video_dashboard`,
ADD COLUMN `video_checkout` TEXT DEFAULT NULL COMMENT 'HTML embed code for checkout page' AFTER `video_products`;

-- Update existing customers with null values (already null by default)
UPDATE `customers` SET 
  `video_dashboard` = NULL,
  `video_products` = NULL,
  `video_checkout` = NULL
WHERE `video_dashboard` IS NULL;
