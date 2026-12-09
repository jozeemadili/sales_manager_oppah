-- Mbao stock requests: a transfer to another store, or a stock edit (name,
-- prices, quantity), is now a REQUEST. Nothing changes until an admin
-- approves it (an admin's own request is approved at once).
--
-- Safe on live data: only adds columns (and lets transfer quantities have
-- decimals). Old rows keep working: a NULL request_status means a row
-- written by the old code. Run ONCE.

-- Stock edit requests. The existing columns (product_name, qty, category,
-- prices, unit) keep holding the figures BEFORE the edit; the new_* columns
-- hold what is asked for.
ALTER TABLE `edited_products`
    ADD COLUMN `request_status` VARCHAR(20) NULL DEFAULT NULL AFTER `date_edited`,
    ADD COLUMN `store_id` INT(11) NULL DEFAULT NULL AFTER `request_status`,
    ADD COLUMN `new_product_name` VARCHAR(200) NULL DEFAULT NULL AFTER `store_id`,
    ADD COLUMN `new_category` INT(11) NULL DEFAULT NULL AFTER `new_product_name`,
    ADD COLUMN `new_purchasing_price` DOUBLE NULL DEFAULT NULL AFTER `new_category`,
    ADD COLUMN `new_selling_price` DOUBLE NULL DEFAULT NULL AFTER `new_purchasing_price`,
    ADD COLUMN `new_unit` VARCHAR(200) NULL DEFAULT NULL AFTER `new_selling_price`,
    ADD COLUMN `stock_before` DOUBLE NULL DEFAULT NULL AFTER `new_unit`,
    ADD COLUMN `stock_counted` DOUBLE NULL DEFAULT NULL AFTER `stock_before`,
    ADD COLUMN `decided_by` INT(11) NULL DEFAULT NULL AFTER `stock_counted`,
    ADD COLUMN `decided_at` DATETIME NULL DEFAULT NULL AFTER `decided_by`,
    ADD COLUMN `decision_note` VARCHAR(500) NULL DEFAULT NULL AFTER `decided_at`,
    ADD KEY `request_status` (`request_status`);

-- Transfer requests: status 'Pending' until decided; the product that
-- received the stock is now saved (it used to be guessed).
ALTER TABLE `product_transfer_details`
    MODIFY `quantity_transfered` DOUBLE NULL DEFAULT NULL,
    MODIFY `quantity_remained` DOUBLE NULL DEFAULT NULL,
    ADD COLUMN `dest_product_id` INT(11) NULL DEFAULT NULL AFTER `to_store`,
    ADD COLUMN `decided_by` INT(11) NULL DEFAULT NULL AFTER `date_transfared`,
    ADD COLUMN `decided_at` DATETIME NULL DEFAULT NULL AFTER `decided_by`,
    ADD COLUMN `decision_note` VARCHAR(500) NULL DEFAULT NULL AFTER `decided_at`,
    ADD KEY `status` (`status`);
