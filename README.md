# Magento 2 Order Comment Author

Free Magento 2 module from M-Connect Media. It shows which admin user wrote each order comment or changed the order status, right in the order view, and can add a note with the admin's name when someone cancels, holds or unholds an order.

- Product page: [mconnectmedia.com/magento-2-order-comment-author.html](https://www.mconnectmedia.com/magento-2-order-comment-author.html)
- Background and manual checks: [See which admin wrote a Magento order comment](https://www.mconnectmedia.com/blog/magento-order-comment-admin-name/)

## The problem

Open any order in the Magento admin and scroll to Notes for this Order. Every row has a date, a time, a status and the comment. None of them say who wrote it. On a store with three or more people in the admin, nobody can tell who promised the customer a refund, who changed the status to Complete, or who cancelled the order.

It gets worse for Cancel, Hold and Unhold. Magento usually writes no history row for these buttons, so the order only shows its new status. The exception is canceling an order with a payment authorization that Magento voids online. The table behind order history, `sales_order_status_history`, has no column for the admin user.

Magento 2.4.8 and later do store the admin user ID on invoice, credit memo and shipment comments, but only to decide who may edit a comment. The admin never shows it.

## What this module does

- Adds two nullable columns to `sales_order_status_history`: `admin_user_id` and `admin_username`.
- Fills them for every history row created while an admin is signed in: comments from the order view, status changes, and the notes Magento writes when an admin creates an invoice or a credit memo ("Captured amount of...", "We refunded...").
- Shows **by Jane Smith (jsmith)** on each row in Notes for this Order and in the Comments History tab. If the admin user was deleted later, the stored username still shows.
- Shows the admin name on invoice, credit memo and shipment comments, on their own view pages and in the Comments History tab, using the `user_id` column Magento already fills on 2.4.8 and later.
- **Notes for cancel, hold and unhold** (off by default). When switched on, the module adds "Order canceled.", "Order put on hold." or "Hold released." to the order history with the admin's name. When Magento writes its own row for a cancel ("Canceled order online"), the module puts the admin's name on that row and adds no second one. This also works for the Cancel, Hold and Unhold mass actions in the order grid. The note is not visible on the storefront and sends no email.
- Every hook is wrapped so that an error is written to `var/log/order_comment_author.log` and never stops an order from saving.

<!-- mcm-screenshots:start -->
## Video guide

[![Order Comment Author for Magento 2 video guide](docs/guide-poster.jpg)](docs/guide.mp4)

Click the image to watch the video guide (MP4).

## Screenshots

![Order Comment Author for Magento 2: The author on every order note](docs/order-notes-author.png)
*The author on every order note* Each new note under Notes for this Order shows which admin wrote it. Notes added before the module was installed stay as they were, without a name.

![Order Comment Author for Magento 2: Names in the Comments History tab](docs/comments-history-tab.png)
*Names in the Comments History tab* The Comments History tab shows the same names next to status changes and invoice comments, so you can follow who did what on one order.

![Order Comment Author for Magento 2: Hold and unhold get their own notes](docs/hold-unhold-notes.png)
*Hold and unhold get their own notes* Magento adds no history row when an order is put on hold or released. With action notes switched on, each hold and unhold gets a short private note with the admin's name.

![Order Comment Author for Magento 2: Credit memo comments show the author too](docs/credit-memo-comment-author.png)
*Credit memo comments show the author too* Comments on invoices, credit memos and shipments also show who wrote them, for example who added the Damaged item note to this refund.

![Order Comment Author for Magento 2: Three switches, two on by default](docs/settings.png)
*Three switches, two on by default* Recording and showing the author are on after install. Notes for cancel, hold and unhold are off by default because they add rows to order history.

![Order Comment Author for Magento 2, step by step](docs/flow.gif)

<!-- mcm-screenshots:end -->

## What it does not do

- Rows written before you install the module stay without a name. There is no data to recover them from.
- Only rows created in the Magento admin are stamped. Comments added through REST (`POST /V1/orders/{id}/comments`), GraphQL, cron jobs, CLI scripts and order imports stay as they are.
- The name is shown only in the admin. Customers never see it, on the storefront or in emails.
- It does not list every action of an admin across the store. For that, use an admin action log.
- On Magento releases older than 2.4.8, the invoice, credit memo and shipment comment tables have no `user_id` column, so only order history rows get a name.
- The name is added to the rendered HTML of the core blocks without copying their templates. If a theme or another module rewrites those templates with different markup, the module leaves the page unchanged instead of guessing.
- It sends nothing to any outside server.

## Settings

Stores > Configuration > M-Connect Media > Order Comment Author. All settings are global (default scope).

| Setting | Config path | Default |
|---|---|---|
| Record Comment Author: Enabled | `mconnect_order_comment_author/record/enabled` | `1` |
| Show Comment Author: Enabled | `mconnect_order_comment_author/display/enabled` | `1` |
| Notes for Cancel, Hold and Unhold: Enabled | `mconnect_order_comment_author/action_notes/enabled` | `0` |

Recording only fills the two new columns on rows Magento is already writing, so it is on by default. The cancel, hold and unhold notes add new rows to order history, so they are off until you switch them on. With all three set to No, the module changes nothing.

## Requirements

| | |
|---|---|
| Magento | Open Source or Adobe Commerce 2.4.4 or later |
| Tested on | 2.4.8 and 2.4.9 |
| PHP | 7.4 or later (any version your Magento release supports) |
| Modules | `Magento_Sales`, `Magento_Backend`, `Magento_User`, `Magento_Authorization`, `Magento_Config` |

## Install with Composer

```bash
composer config repositories.magento2-order-comment-author vcs https://github.com/mcsventures/magento2-order-comment-author
composer require mconnect/module-order-comment-author:^1.0
bin/magento module:enable Mconnect_OrderCommentAuthor
bin/magento setup:upgrade
bin/magento setup:di:compile        # production mode only
bin/magento cache:flush
```

## Install manually

Copy the repository contents to `app/code/Mconnect/OrderCommentAuthor`, then run the same `bin/magento` commands as above.

## Check that it works

1. Confirm the module and the new columns:

```bash
bin/magento module:status Mconnect_OrderCommentAuthor
mysql -e "SHOW COLUMNS FROM sales_order_status_history LIKE 'admin_%'" your_database
```

2. Open any order under **Sales > Orders**, type a comment in Notes for this Order and click **Submit Comment**. The new row shows "by" and your name. Open the **Comments History** tab and the same row shows your name next to the status.

3. Read it from the database:

```bash
mysql -e "SELECT parent_id, status, admin_username, created_at, LEFT(comment, 60) FROM sales_order_status_history ORDER BY entity_id DESC LIMIT 10" your_database
```

4. To test the notes, set **Notes for Cancel, Hold and Unhold** to Yes, open an order that can be held and click **Hold**. A row "Order put on hold." appears with your name. Click **Unhold** for "Hold released.".

Errors, if any, are in `var/log/order_comment_author.log`.

## Uninstall

```bash
bin/magento module:disable Mconnect_OrderCommentAuthor
composer remove mconnect/module-order-comment-author
bin/magento setup:upgrade
bin/magento cache:flush
```

Export the stored names before you start if you want to keep a record, because `setup:upgrade` can drop the module's columns through Magento's declarative schema:

```bash
mysql -e "SELECT entity_id, parent_id, admin_user_id, admin_username FROM sales_order_status_history WHERE admin_user_id IS NOT NULL" your_database > order_comment_authors.tsv
```

If the columns are still there afterwards and you do not need them, remove them:

```sql
ALTER TABLE sales_order_status_history DROP INDEX SALES_ORDER_STATUS_HISTORY_ADMIN_USER_ID, DROP COLUMN admin_user_id, DROP COLUMN admin_username;
```

Notes added for cancel, hold and unhold are ordinary history rows and stay in place.

## Need help with your store?

This module is free under the MIT license and comes without warranty. Report problems in [GitHub issues](https://github.com/mcsventures/magento2-order-comment-author/issues).

M-Connect Media builds and maintains Magento 2 stores and extensions. If you want our team to review who can do what in your admin, or to look after the store month to month, see our [Magento security audit](https://www.mconnectmedia.com/magento-security-audit), [Magento support services](https://www.mconnectmedia.com/magento-support-services) or [contact us](https://www.mconnectmedia.com/contact).

Need the admin name in an order export, a report or a Slack message? Our [Magento module development](https://www.mconnectmedia.com/magento-module-development) team can add that.

## More free extensions from M-Connect Media

- Payflow Guard: [GitHub](https://github.com/mcsventures/magento2-payflow-guard), [product page](https://www.mconnectmedia.com/magento-2-payflow-guard.html)
- Admin Login Alert: [GitHub](https://github.com/mcsventures/magento2-admin-login-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-login-alert.html)
- Admin Account Alert: [GitHub](https://github.com/mcsventures/magento2-admin-account-alert), [product page](https://www.mconnectmedia.com/magento-2-admin-account-alert.html)
- Admin Action Log: [GitHub](https://github.com/mcsventures/magento2-admin-action-log), [product page](https://www.mconnectmedia.com/magento-2-admin-action-log.html)
- Admin Session Manager: [GitHub](https://github.com/mcsventures/magento2-admin-session-manager), [product page](https://www.mconnectmedia.com/magento-2-admin-session-manager.html)
- Order Fraud Hold: [GitHub](https://github.com/mcsventures/magento2-order-fraud-hold), [product page](https://www.mconnectmedia.com/magento-2-order-fraud-hold.html)

- Group Minimum Order: [GitHub](https://github.com/mcsventures/magento2-group-minimum-order) | [Product page](https://www.mconnectmedia.com/magento-2-group-minimum-order.html)

- Salable Qty Fixer: [GitHub](https://github.com/mcsventures/magento2-salable-qty-fixer) | [Product page](https://www.mconnectmedia.com/magento-2-salable-qty-fixer.html)

- Promo Mass Actions: [GitHub](https://github.com/mcsventures/magento2-promo-mass-actions) | [Product page](https://www.mconnectmedia.com/magento-2-promo-mass-actions.html)

All our Magento 2 extensions: [https://www.mconnectmedia.com/magento-2-extensions.html](https://www.mconnectmedia.com/magento-2-extensions.html)

## License

MIT. See [LICENSE](LICENSE).
