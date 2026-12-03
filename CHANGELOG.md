# Changelog

## 1.0.0 - 2026-12-26
- First release.
- Two new nullable columns on `sales_order_status_history`: `admin_user_id` and `admin_username`, filled for every history row created in the Magento admin (comments, status changes, payment and refund notes).
- Shows "by Name (username)" on each row in Notes for this Order and in the Comments History tab of the order view.
- Shows the admin name on invoice, credit memo and shipment comments, using the `user_id` column Magento 2.4.8 and later already fill.
- Optional notes (off by default) when an admin cancels, holds or unholds an order, including mass actions from the order grid.
- Separate Enabled switch for recording, display and notes. Errors go to `var/log/order_comment_author.log` and never stop an order save.
