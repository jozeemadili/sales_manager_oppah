-- Excess: goods a customer paid for but has not collected yet (Mbao).
--
-- invoice_items.qty_uncollected: how many of the line are still in the yard
-- waiting for the customer. 0 (the default) = all collected, so every old
-- invoice stays as it was. Stock still leaves at Confirm, as before.
--
-- invoice_goods_moves: history of every change: qty > 0 = left behind
-- (held), qty < 0 = given to the customer (released).
--
-- Safe on live data: only adds a column and a table. Run ONCE, before the
-- git pull.

ALTER TABLE `invoice_items`
    ADD COLUMN `qty_uncollected` DOUBLE NOT NULL DEFAULT 0 AFTER `qty`;

CREATE TABLE `invoice_goods_moves` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `invoice_id` INT(11) NOT NULL,
    `invoice_item_id` INT(11) NOT NULL,
    `product_id` INT(11) NULL DEFAULT NULL,
    `store_id` INT(11) NULL DEFAULT NULL,
    `qty` DOUBLE NOT NULL,
    `price` DOUBLE NOT NULL DEFAULT 0,
    `user_id` INT(11) NULL DEFAULT NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id`),
    KEY `invoice_id` (`invoice_id`),
    KEY `store_created` (`store_id`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
