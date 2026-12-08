# Fleur Integrated Flower Shop Prototype

A student-scale, local prototype of the Fleur system described in the IEEE project proposal. It provides three connected interfaces:

1. **Customer website** (`index.php`) for remote browsing, bouquet selection, checkout, and order tracking.
2. **Customer self-service kiosk** (`kiosk.php`) for walk-in customers using a touchscreen. It uses a guest flow and clears customer input after inactivity.
3. **Shop administration portal** (`admin/`) for reviewing orders and managing prices, product availability, and inventory.

All three interfaces use the same PHP REST-style API and one MySQL database. The browser does not connect directly to MySQL.

## Technology

- PHP 8.1 or later
- MySQL / MariaDB (XAMPP is suitable)
- PDO MySQL extension
- HTML, CSS, Bootstrap 5.3, and JavaScript
- JSON request and response bodies for API operations

Bootstrap and Google Fonts are loaded from public CDNs, so internet access is needed for the same visual styling. The local app and database still run on XAMPP.

## Setup in XAMPP

1. Copy the `Fleur_Prototype` folder into `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/phpmyadmin`.
4. Select **Import**, choose `database/fleur.sql`, and import it. The script creates `fleur_db` and inserts demo products and an administrator account.
5. Check `config/config.php`. The default settings are for a common XAMPP setup:
   - database: `fleur_db`
   - user: `root`
   - password: blank
   - base URL: `/Fleur_Prototype`
6. Visit `http://localhost/Fleur_Prototype/`.

If you rename the project folder, update `BASE_URL` in `config/config.php` to match it.

## Demo links

- Customer website: `http://localhost/Fleur_Prototype/`
- Self-service kiosk: `http://localhost/Fleur_Prototype/kiosk.php`
- Admin login: `http://localhost/Fleur_Prototype/admin/login.php`

**Demo admin credentials**

- Email: `admin@fleur.local`
- Password: `FleurDemo123!`

Change this password before any deployment beyond a classroom demonstration. Do not use real customer information in this prototype.

## Implemented prototype flows

### Customer website and kiosk

- Retrieve the shared catalog from `GET /api/v1/products.php`.
- Browse ready-made bouquets, individual flowers, wrapping, ribbons, and decorations.
- Add products to a shared cart and adjust quantities.
- Request a server-calculated quotation from `POST /api/v1/quotes.php`.
- Optionally compare the selection total with a customer-entered budget.
- Load date- and fulfillment-specific time windows from `GET /api/v1/schedules.php`; each window has a demo capacity of six orders.
- Submit pickup or delivery orders to `POST /api/v1/orders.php`; the API reserves both inventory and a schedule slot transactionally.
- Record the order source as `website` or `kiosk`.
- Reserve inventory within a MySQL transaction and write stock/order history records.
- Track an order using `GET /api/v1/order-status.php?code=...`.
- Kiosk uses guest checkout, start-over control, and inactivity reset.

### Administration

- View order summaries from both channels.
- Progress order statuses through the configured workflow.
- Reject an order and release the reserved inventory.
- Update product prices, activate/deactivate catalog items, and adjust stock.
- Record manual stock changes in the inventory movement table.

## API operations

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/products.php` | Retrieve active catalog; optional `?category=flower` |
| GET | `/api/v1/options.php` | Retrieve wrapping, ribbon, and decoration options |
| POST | `/api/v1/quotes.php` | Validate selected products and calculate a server-side quotation |
| GET | `/api/v1/schedules.php?date=YYYY-MM-DD&fulfillment=pickup` | Retrieve available time windows for pickup or delivery |
| POST | `/api/v1/orders.php` | Submit an order and reserve stock and schedule capacity transactionally |
| GET | `/api/v1/order-status.php?code=...` | Retrieve a public order status summary |
| GET | `/api/v1/admin/inventory.php` | Staff-only inventory list |
| PATCH | `/api/v1/admin/products.php` | Staff-only price, activation, and optional stock adjustment; requires CSRF header |
| POST | `/api/v1/admin/stock-movements.php` | Staff-only inventory adjustment ledger endpoint; requires CSRF header |
| PATCH | `/api/v1/admin/order-status.php` | Staff-only order status update; requires admin session and CSRF header |

## Test/demo checklist

1. Open the customer website and kiosk in separate browser tabs.
2. Add the same flower in each tab and confirm the catalog/price comes from the same API.
3. Submit a test order from the website.
4. Sign in to the admin portal and confirm the website order appears.
5. Update a flower's price or inventory in the admin portal, then refresh both customer channels and confirm the change is shared.
6. Submit an order from the kiosk and confirm its source is labeled `kiosk` in admin orders.
7. Track an order using the order reference returned at checkout.
8. Reject a pending order and confirm the reserved stock is released.
9. Try ordering more units than available; the API should reject the request.
10. Try a negative stock result in the admin portal; the update should be rejected.

## Demo limitations and boundaries

- No real payment gateway is connected. The prototype stores order details and totals only; payment is arranged with the shop.
- Delivery scheduling records the selected address and date/time. The prototype provides five fixed time windows with a demo capacity of six orders per fulfillment type and window. It does not connect to a courier, optimize routes, or provide GPS tracking.
- The bouquet preview is illustrative and emoji-based, not photorealistic or AR.
- Initial catalog and stock values are sample data. The shop must replace them with actual product details and stock units.
- The kiosk is simulated as a browser page. Production deployment would require a touchscreen device, locked-down kiosk browser, physical placement, and maintenance.
- Customer accounts, saved order history, reviews, email/SMS notifications, and advanced analytics are not part of this first working prototype.
- The demo currently supports one shop location and depends on an active connection to the shared backend.

## Important security note

This is a classroom prototype, not a production-ready e-commerce platform. Before public deployment, add production HTTPS and domain configuration, stronger account administration and password reset, deployment secrets outside the web root, rate limiting, backups, monitoring, privacy notices, retention rules, and a professional security review. Avoid storing sensitive real customer information in the demo.
