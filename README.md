# MealDash setup and user guide

MealDash is a PHP and MySQL food delivery website for local development with XAMPP. This guide explains how to install it, open it in a browser, and use the customer, restaurant, courier, and administrator areas.

## 1. What you need

- Windows with XAMPP installed (PHP 8 or newer, Apache, and MySQL/MariaDB).
- This project folder placed under XAMPP's `htdocs` directory.
- A web browser.

The default project path used in this guide is `D:\xampp\htdocs\milk_products`. If your XAMPP or folder location is different, use your actual path in the commands and URLs below.

## 2. Install and start the website

1. Copy or clone the project into `D:\xampp\htdocs\milk_products`. The folder should contain `schema.sql`, `.htaccess`, `routes`, `includes`, and `customer`.
2. Open **XAMPP Control Panel**.
3. Click **Start** beside **Apache** and **MySQL**. Wait until both show as running.
4. Open phpMyAdmin at [http://localhost/phpmyadmin/](http://localhost/phpmyadmin/).
5. Before importing, export/backup any existing `food_products` database that you need to preserve.
6. In phpMyAdmin, choose **Import**, select the `schema.sql` file in this project folder, then click **Import** at the bottom of the page. The script creates or updates the `food_products` database and inserts starter restaurants and dishes. It does not drop or truncate tables.
7. Open [http://localhost/milk_products/](http://localhost/milk_products/) in your browser. You should see the MealDash storefront.

If the browser shows a database error, check that MySQL is running and that the schema import completed. The app's default local database connection is host `localhost`, port `3306`, username `root`, empty password, and database `food_products`.

### If your folder has a different name

The URL uses the folder name inside `htdocs`. For example, if the project is in `D:\xampp\htdocs\mealdash`, open `http://localhost/mealdash/` instead. Apache's rewrite rules in `.htaccess` keep the familiar URLs (such as `index.php` and `orders.php`) while the PHP route files live under `routes/`.

## 3. Create the first administrator

Public registration always creates a Customer account. To make your own account the first Admin:

1. Open the website and choose **Create account**.
2. Register using an account you control, then sign in once to confirm it works.
3. Open phpMyAdmin, select the `food_products` database, and open the **SQL** tab.
4. Replace `YOUR_USERNAME` below with the username you registered, then run:

   ```sql
   USE food_products;

   UPDATE users
   SET RoleID = (
       SELECT RoleID
       FROM roles
       WHERE RoleName = 'Admin'
   )
   WHERE UserName = 'YOUR_USERNAME';
   ```

5. Sign out of MealDash and sign in again. The administrator pages are available from the Admin navigation, or at [http://localhost/milk_products/admin/](http://localhost/milk_products/admin/).

Do not leave the example username in the SQL. Only assign Admin to accounts you trust.

## 4. How to use MealDash

The Customer storefront keeps its ordering help collapsed until requested. Restaurant, Courier, and Admin dashboards include role-specific workflow panels.

### Customer

1. Create an account or sign in.
2. On **Discover**, search for a restaurant or dish, browse food categories, and open a restaurant to see its menu.
3. Choose a quantity from 1 to 99 (up to the available stock) and add food. A cart can contain dishes from one restaurant at a time. Enter dish preferences such as “less spicy” or “no onions” in the cart.
4. Open **Cart**, confirm quantities, enter recipient name, phone, delivery address and delivery note, then choose **Cash on Delivery** or configured **VNPay**.
5. Cash orders are placed immediately. VNPay orders open hosted checkout and reach the restaurant after a signed payment result is confirmed. Follow order progress from **My orders**.
6. When a courier is assigned and the order is active, its page refreshes GPS coordinates every 10 seconds and offers the latest position in Google Maps. A customer may cancel a cash order while it is waiting for the restaurant; give a reason of at least five characters.
7. After delivery, open the restaurant page to leave a rating and review. Use **Account** to update your profile, save addresses and manage favorite restaurants.

### Restaurant owner

1. Register or sign in with a Customer account, open **Account**, and submit **Apply to join** with real restaurant details. An Admin reviews the partner application.
2. After approval, sign out and back in to use **Restaurant Studio**. Update your restaurant name, cuisine, address, phone, opening hours and open/closed switch.
3. Create and maintain your menu: use accurate item names/descriptions, positive prices, a category, and stock counts. Mark unavailable items accurately; zero stock prevents ordering.
4. Review the full order, delivery note and per-dish preferences before accepting. Advance accepted orders in order: **Accepted → Preparing → Ready for pickup**. Couriers can claim them when ready.
5. If rejecting an order while it is still eligible for cancellation, provide a reason of at least five characters. Orders cannot be cancelled from the merchant flow after they are ready for pickup.
6. Keep food handling and delivery packaging safe and sealed, and keep hours, availability and stock current. Check low-stock alerts, delivered revenue, best sellers and the seven-day sales chart; export delivered sales to CSV.

### Courier / Driver

An Admin assigns the Driver role from **Users**. The driver signs out and back in, then opens **Deliveries**.

1. Accept a delivery marked Ready for pickup. Customer contact and delivery details are shown only after the assignment is yours.
2. Confirm pickup, then advance **Picked up → On the way → Delivered** in order. Only the assigned courier can update that delivery.
3. For an active trip, choose **Start live GPS sharing** and allow browser location permission. Updates are sent while the page is open, at most once every 10 seconds. Choose Stop to end sharing. GPS requires HTTPS outside localhost; customers see the latest point on their active order page.
4. Deliver to the address and follow the customer’s delivery note. Mark an order Delivered only after handoff is complete.

### Administrator

Use the Admin navigation to:

- Review partner applications and verify their restaurant details before approval. Suspend or reject partners when needed.
- Assign Restaurant and Driver roles only to the people who should receive those permissions. Registration creates Customer accounts only.
- Search orders, investigate status and payment details, and use an override only with a clear reason.
- For a cancelled paid VNPay order, issue any required refund through the provider portal and reconcile the marked Refund pending status.
- View platform metrics and download date-filtered CSV files under **Reports**.

For a restaurant partner, prefer the application and approval flow. For a courier, an Admin can change that user's role to **Driver** from **Users**.

## 5. Features and limits

- Customers browse while signed out; adding to cart and checkout require a signed-in Customer. The cart supports quantities 1–99 up to available stock, item preferences, and one restaurant at a time.
- Restaurant accounts can manage their restaurant menu, stock, open status, and order workflow after approval.
- Couriers can claim ready orders, update delivery status, and opt in to browser GPS sharing while an active-delivery page is open. Customers see updated coordinates on the order page.
- The cart stores per-dish preference notes with the order. Restaurant owners see those notes alongside the delivery note.
- Restaurant owners see delivered revenue, seven-day sales, best sellers, low-stock counts, incoming orders, and a scoped sales CSV export.
- The starter schema seeds ten approved demo restaurants with at least six menu items each. They are browse/order demo listings without owner accounts; use partner onboarding to create an owner-managed restaurant.
- Cash on Delivery is available by default. VNPay hosted sandbox checkout is implemented and requires merchant credentials plus a publicly reachable HTTPS IPN callback before end-to-end payment testing.
- Live GPS requires the courier page to stay open and location permission. This local version does not provide background tracking, turn-by-turn routing, or delivery ETAs.
- Notifications are in-app only. Email, SMS, and push delivery are not configured.
- Starter catalog photos use remote Unsplash URLs. Replace these with images you have permission to use. Restaurant menu uploads are stored in `uploads/`.


- Guest visitors can browse but cannot add food or retain a guest cart. A signed-in Customer role is required at both the UI and server boundary.
- Each dish quantity is 1–99 and cannot exceed available stock. Price, stock, restaurant hours and open status are revalidated during checkout. One cart can contain one restaurant at a time.
- Restaurants can only manage their own menu and orders. Dish prices must be positive; stock cannot be negative. Order transitions follow the workflow above, and cancellation requires a meaningful reason.
- The additive starter seed includes ten sample restaurants with at least six dishes each. Sample restaurants have no login owner; a partner must apply and be approved before managing their own restaurant dashboard.

## VNPay sandbox setup

Cash on Delivery works without external credentials. VNPay is optional and its checkout option appears only after credentials are configured.

1. Request a **VNPay sandbox merchant account** and test credentials from VNPay. The project uses VNPay's hosted gateway and never handles card or bank credentials itself.
2. Copy `config/config.local.example.php` to `config.local.php` in the project root. Fill in `VNPAY_TMN_CODE` and `VNPAY_HASH_SECRET` using your sandbox values. Keep the sandbox payment URL while testing.
3. Set `VNPAY_RETURN_URL` to the public browser-return URL for this project. Local XAMPP default: `http://localhost/milk_products/vnpay_return.php`.
4. Configure the VNPay merchant IPN/notification URL as `https://YOUR_PUBLIC_HOST/vnpay_ipn.php`. VNPay must reach this URL directly; localhost is not reachable from VNPay. For local sandbox tests, use a temporary HTTPS tunnel and set the return URL and IPN URL to the tunnel address. Recreate the tunnel URL if it changes.
5. Start Apache and MySQL, then place a VNPay test order. The app checks the callback signature, merchant code, transaction reference and exact amount before updating payment state. The IPN endpoint should receive a public HTTPS URL.
6. For production, use the live credentials and live payment URL provided by VNPay. Do not expose credentials in source control or browser code.

The default gateway endpoint is VNPay sandbox. The customer can select the payment method offered by VNPay (for example QR, domestic bank payment, or supported cards) on the hosted page. Which methods are available depends on the merchant configuration. A VNPay payment that arrives after an admin has cancelled its order is marked **Refund pending**; an administrator must issue and record that refund in the VNPay merchant portal. The app does not call a refund API.

## Deploy on Vercel

Vercel deployment uses the included `Dockerfile` and FrankenPHP. Vercel does not provide this project with a persistent MySQL server, so provision an internet-accessible MySQL database separately before deploying. Do not point a public deployment at your local XAMPP database.

### Free MySQL database on Railway (recommended for a class demo)

Railway's Free plan currently includes MySQL, a 0.5 GB volume, and $1 of monthly usage credit without requiring a credit card. Free services can sleep while idle and stop if the monthly credit runs out, so treat it as a demo database and keep a backup. Railway's current plan limits and behavior are listed in its [Free plan guide](https://docs.railway.com/pricing/free-plan).

1. Open [Railway](https://railway.com/) and sign in.
2. From the Railway dashboard, choose **New Project**. In the project canvas, click **+ New** and choose **Database → MySQL**. Wait for the MySQL service to finish deploying.
3. Click the MySQL service, open its **Settings** tab, find **Networking**, and enable **Public Access** / **TCP Proxy** for MySQL's port `3306`. This is needed because the app will run on Vercel, outside Railway. Railway creates a public host and port; public database traffic can use network credit.
4. In the MySQL service, open **Variables** and note `MYSQLUSER`, `MYSQLPASSWORD`, and `MYSQLDATABASE`. Use Railway's generated `MYSQL_PUBLIC_URL` to get the public host and public port. Keep the password private.
5. Import the schema from MySQL Workbench: create a connection using the public host, public port, `MYSQLUSER`, and `MYSQLPASSWORD`; connect, open `schema.sql` with **File → Open SQL Script**, and run it with the lightning-bolt button. The script creates/uses `food_products` and inserts the sample catalog. If you already have important data in a database called `food_products`, back it up first.
6. Keep the Railway host, port, username, and password ready for the Vercel import steps below. Use the public host/port (not Railway's private host/port).

Railway documents its [MySQL service setup](https://docs.railway.com/databases/mysql) and [public TCP connection](https://docs.railway.com/networking/tcp-proxy). Its built-in database view is for looking at tables and rows; MySQL Workbench is the straightforward way to run this project's full SQL setup file.

### Deploy the GitHub project to Vercel

1. Open [Vercel's New Project page](https://vercel.com/new) and sign in with GitHub.
2. If Vercel asks to connect GitHub, approve access to `Cuoqqum11/SDLC-shi`. Find that repository in the list and click **Import**.
3. On **Configure Project**, leave **Root Directory** as `./`. Set **Framework Preset** to **Container** (Vercel may choose this automatically because the repository has a root `Dockerfile`). Do not add a build command or output folder. Add the Railway connection fields from step 6 and set `FOOD_DB_NAME` to `food_products`, `FOOD_SESSION_DRIVER` to `mysql`, then click **Deploy**. Add the VNPay variables too only if you already have merchant credentials.
4. After the deployment finishes, open the generated `*.vercel.app` link. Add `/health` to the end; the page should show `ok`. Test registration, sign-in, and a Cash on Delivery order.
5. To add or change environment variables later: open the project in Vercel → **Settings** → **Environment Variables**. Save, then redeploy so the new values take effect.

Vercel builds the Docker image in its cloud deployment system; Docker Desktop does not need to run on your laptop to deploy from the connected GitHub repository. The local Docker build is only an optional local check. See Vercel's [Git repository import guide](https://vercel.com/docs/git) and [container deployment guide](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker).

Add these Vercel environment variables for **Production** and any Preview environments you use:

   | Variable | Value |
   | --- | --- |
   | `FOOD_DB_HOST` | Hosted MySQL hostname |
   | `FOOD_DB_PORT` | Hosted MySQL port, usually `3306` |
   | `FOOD_DB_USER` | A dedicated app database user |
   | `FOOD_DB_PASSWORD` | The app user's database password |
   | `FOOD_DB_NAME` | The hosted database name, normally `food_products` |
   | `FOOD_SESSION_DRIVER` | `mysql` |
   | `VNPAY_TMN_CODE` | Optional VNPay merchant code |
   | `VNPAY_HASH_SECRET` | Optional VNPay secret; store only in Vercel settings |
   | `VNPAY_RETURN_URL` | Optional `https://<your-domain>/vnpay_return.php` |
   | `VNPAY_PAYMENT_URL` | Optional sandbox or production URL from VNPay |

For VNPay, configure the provider's IPN callback as `https://<your-domain>/vnpay_ipn.php`; sandbox credentials and merchant-side callback setup are needed to test online payments. Attach a custom domain in Vercel only after the generated deployment URL works, then change `VNPAY_RETURN_URL` and the IPN callback to that domain.

The MySQL session table is included in `schema.sql`; set `FOOD_SESSION_DRIVER=mysql` so logins can be shared across container instances. The app's default PHP file sessions remain in use for local XAMPP. Menu-image uploads are deliberately rejected on Vercel until persistent object storage (such as an S3-compatible bucket) is configured; uploaded files on a container's temporary disk can disappear after a restart. Seed images continue to work because they use public image URLs. Never put database or payment secrets in this repository, Dockerfile, or browser code.

Vercel container hosting is documented at [Vercel's PHP container guide](https://vercel.com/kb/guide/deploy-php-on-vercel-with-docker). The PHP runtime shown here is FrankenPHP; the community PHP function runtime is maintained separately from Vercel itself.

## 6. Database and existing data

`schema.sql` is the import script and database definition for `food_products`. It creates the roles, users, categories, restaurants, menu items, saved addresses, carts, favorites, orders, delivery data, reviews, notifications, applications, and admin activity tables. It also applies guarded additive columns needed when updating an older MealDash schema and repeatably inserts the ten demo restaurants and their menus.

The script does not copy data from a separate `milk_products` database. Keep the old database and take a backup before any manual migration. Existing `food_products` rows are kept, but you should still back up first and review the schema before importing it into a database that contains important data.

The database connection can be changed with these environment variables when needed: `FOOD_DB_HOST`, `FOOD_DB_PORT`, `FOOD_DB_USER`, `FOOD_DB_PASSWORD`, and `FOOD_DB_NAME`. XAMPP defaults are used when they are not set. Never commit real passwords or secrets.

## Troubleshooting recent fixes

- **Opening `/admin/` returns Forbidden:** `.htaccess` sets `DirectoryIndex routes/index.php index.php`. The storefront uses the first entry, while existing feature folders such as `admin/` can fall back to their own `index.php`. Keep `Options -Indexes` enabled; it prevents directory listings and should not prevent a directory with an index file from loading.
- **Sign out reports that `app.php` cannot be found:** `auth/logout.php` loads `includes/db.php` using a path based on the file's own directory. That shared bootstrap starts the session and loads `includes/app.php` before logout clears the session and redirects to `login.php`.
- **Cart reports `Unknown column ci.item_preferences`:** the database is missing the cart-preference field expected by the current code. Back up the database, then import the current `schema.sql` into `food_products`. Its guarded `ALTER TABLE` adds the missing field without dropping cart rows; the seed inserts are repeatable.

MySQL data-directory recovery, database backups/imports, and changing a particular person's role are machine-specific administrative actions. They are not performed by the website code or by importing the standard setup script; back up the database before doing local recovery or data changes.

## 7. Run the automated checks (optional)

The tests require XAMPP MySQL/MariaDB and PHP. **Do not run them against a database with real data.** Make a temporary copy of `schema.sql`, replace its database name `food_products` with `food_products_phase2_test`, and import that temporary copy in phpMyAdmin. Keep the original `schema.sql` unchanged. Then open PowerShell in the project folder.

Set the test database name for the current PowerShell window and create the test accounts:

```powershell
$env:FOOD_DB_NAME = 'food_products_phase2_test'
& 'D:\xampp\php\php.exe' 'tests\seed_fixtures.php'
```

Start the local PHP test server in that PowerShell window:

```powershell
& 'D:\xampp\php\php.exe' -S 127.0.0.1:8765 -t 'D:\xampp\htdocs\milk_products' 'D:\xampp\htdocs\milk_products\routes\router.php'
```

Open a second PowerShell window in the project folder and run:

```powershell
$env:FOOD_DB_NAME = 'food_products_phase2_test'
& 'D:\xampp\php\php.exe' 'tests\run.php'
& '.\tests\http-smoke.ps1'
```

The fixture command prints test-only login information. Use it only with the isolated test database. The workflow tests create accounts and orders there. For a clean repeat, create a new isolated database and import `schema.sql` again.

To check PHP syntax without running the workflows:

```powershell
Get-ChildItem -Recurse -Filter *.php | ForEach-Object {
    & 'D:\xampp\php\php.exe' -l $_.FullName
}
```

## 8. Where to find the project files

| Folder or file | What it contains |
| --- | --- |
| `routes/` | Public PHP entry points; `.htaccess` maps the existing URLs to these files |
| `config/` | Safe example configuration files (copy secrets to ignored root `config.local.php`) |
| `auth/` | Login, registration, and logout implementation |
| `customer/` | Storefront, restaurant details, cart/checkout, account, and order pages |
| `restaurant/` | Restaurant owner dashboard |
| `courier/` | Courier delivery dashboard |
| `admin/` | Admin dashboard, users, restaurants, orders, and reports |
| `includes/` | Shared PHP functions and database connection |
| `assets/` | Site CSS and JavaScript |
| `uploads/` | Restaurant menu images uploaded through the app |
| `tests/` | Automated checks and isolated test fixtures |
| `schema.sql` | Database setup and starter content for `food_products` |

The short public route wrappers are in `routes/`. In the browser, Apache continues to serve familiar URLs such as `/index.php`, `/login.php`, and `/orders.php`; `.htaccess` sends those requests to the matching route file. Edit the implementation in its feature folder, not the wrapper.

## 9. Code walkthrough: follow each role from file to file

Start at the URL entry point, then follow the `require` into the feature page. The URL `/index.php` is mapped by `.htaccess` to `routes/index.php`, which requires `customer/storefront.php`. Most of the business rules are shared in `includes/app.php`; `includes/db.php` creates the database connection and loads those helpers. `require_role()` is the server-side access gate. The role workflow cards are presentation only and are rendered by `includes/workflows.php`.

### Shared foundation

1. Public URLs such as `/index.php`, `/login.php`, and `/register.php` map to `routes/index.php`, `routes/login.php`, and `routes/register.php`. Those wrappers require `customer/storefront.php`, `auth/login.php`, and `auth/register.php` respectively.
2. Those pages use `includes/db.php`, which connects to MySQL and loads `includes/app.php`.
3. In `includes/app.php`, start with `user()` and `require_role()` to see how the signed-in account and allowed role are checked. Continue to the cart helpers (`cart_add()`, cart updates/removal) and then `transition_order()` for the shared order state rules and notifications.
4. `schema.sql` defines the records those flows read and write: `users`/`roles`, `restaurants`, `menu_items`, `cart_items`, `orders`/`order_items`, `payment_transactions`, `delivery_locations`, `restaurant_applications`, `notifications`, and `admin_activity_log`.

### Customer: browse → cart → checkout → track → review

1. Start at `index.php` → `customer/storefront.php`. It queries approved restaurants and available dishes. The add-to-cart POST is role-checked there and calls `cart_add()` in `includes/app.php`.
2. Open `restaurant_detail.php` → `customer/restaurant_detail.php` to inspect a restaurant menu, add dishes, favorite the restaurant, or submit a review after ordering.
3. Open `orders.php` → `customer/orders.php`. This page displays the cart and order list. Its checkout handler validates the Customer role and delivery details, rechecks opening status and stock, then creates the order and order items and decrements stock in a database transaction.
4. For Cash on Delivery, follow the redirect back to the order list. For VNPay, checkout calls `includes/vnpay.php` to create the hosted payment URL; `vnpay_return.php` handles the browser return and `vnpay_ipn.php` handles the server callback. Both callbacks use the shared signature/amount validation in `includes/vnpay.php` before updating payment state.
5. Open `order_detail.php` → `customer/order_detail.php` to see the order lifecycle and latest courier position. Its browser refresh requests go to `delivery_location.php`; only the owning customer can read an active delivery's coordinates.

### Restaurant owner: apply → approval → menu and orders → sales

1. Begin at `account.php` → `customer/account.php`, then use the partner application link `restaurant_apply.php` → `customer/restaurant_apply.php`. This writes a pending `restaurant_applications` record.
2. Admin approval happens in `admin/restaurants.php`: approval creates the restaurant record and grants the Restaurant role. After signing in again, the owner opens `restaurant.php` → `restaurant/dashboard.php`.
3. In `restaurant/dashboard.php`, follow the POST `action` handlers: `add_item` and `edit_item` manage menu/stock, `settings` updates the owner's own restaurant, and `order_status` advances its orders. The page scopes all of these operations to the signed-in owner's restaurant.
4. The accepted/preparing/ready rules are enforced by `transition_order()` in `includes/app.php`, called from the dashboard. That shared helper updates status, writes order history, and sends in-app notifications.
5. The dashboard's analytics use the same restaurant ID. Its sales download goes to `restaurant/export.php`, which independently checks the role and owner before streaming CSV.

### Courier: claim → pickup → transit/GPS → delivered

1. Admin assigns the Driver role in `admin/users.php`; the courier signs in and opens `courier.php` → `courier/dashboard.php`.
2. `courier/dashboard.php` lists unassigned orders that are Ready for pickup and the signed-in driver's own deliveries. Its actions claim a delivery and request the next legal delivery status through `transition_order()` in `includes/app.php`.
3. The dashboard's browser GPS code POSTs coordinates to `delivery_location.php`. That endpoint checks the Driver role and CSRF token, then calls `record_driver_location()` in `includes/app.php`; the helper only saves a point for the driver assigned to an active delivery.
4. The customer-facing `customer/order_detail.php` polls the GET form of `delivery_location.php`, which checks order ownership and active status before returning the latest point from `delivery_locations`.

### Admin: onboard partners → assign access → oversee → report

1. Start at `admin/index.php` for platform totals and recent activity. It requires the Admin role before reading dashboard data.
2. `admin/restaurants.php` reviews partner applications, creates approved restaurant records, and can suspend or restore listings. `admin/users.php` assigns roles and enables/disables accounts.
3. `admin/orders.php` searches and filters orders. Overrides call `transition_order()` in `includes/app.php`, require a reason, and are written to `admin_activity_log`.
4. `admin/reports.php` links to `admin/export.php` for date-filtered platform CSV files. The restaurant owner's separate CSV endpoint is `restaurant/export.php`.
5. For payments, trace from `includes/vnpay.php` to the root callback routes `vnpay_return.php` and `vnpay_ipn.php`. Refunds for paid, cancelled VNPay orders still have to be issued by an administrator in the VNPay merchant portal.

### Fastest files to read first

For a compact tour, read these in order: `routes/index.php`, `includes/db.php`, `includes/app.php` (role checks, cart, order transitions, GPS), `customer/orders.php` (checkout), `restaurant/dashboard.php`, `courier/dashboard.php`, `admin/restaurants.php`, `admin/orders.php`, then `schema.sql` to see the stored data model.


## Workflow references

MealDash uses established food-delivery patterns: customers sign in before checkout, menus show stock and availability, merchants keep one queue for new and in-progress orders, and a customer can track a courier after assignment. Reference material: [Uber Eats customer ordering](https://help.uber.com/en/ubereats/restaurants/article/how-do-i-order-uber-eats----?nodeId=509d1b2f-087c-4dac-9e94-6ab248e87491), [Uber merchant order workflow](https://help.uber.com/en-GB/merchants-and-restaurants/article/uber-eats-orders-user-guide?nodeId=cf66954d-a1c7-4148-a011-3c2bee00a6ad), and [Uber food safety and packaging recommendations](https://help.uber.com/en/merchants-and-restaurants/article/health-and-food-safety-tips?nodeId=ddceaadd-0437-455d-b109-48e9bcba7414).
