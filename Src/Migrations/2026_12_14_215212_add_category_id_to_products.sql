ALTER TABLE `products`
    ADD `category_id` INT(10) UNSIGNED NULL COMMENT 'label:name',
    ADD FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
