-- MealDash schema for XAMPP. Creates the food_products database; does not modify the previous database.
-- Import this file in phpMyAdmin. It creates/uses food_products; no DROP statements are used.
CREATE DATABASE IF NOT EXISTS food_products CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE food_products;

-- Shared session storage for hosted deployments. Local XAMPP keeps PHP's default file sessions.
CREATE TABLE IF NOT EXISTS app_sessions (
    session_id VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
    session_data MEDIUMBLOB NOT NULL,
    expires_at DATETIME NOT NULL,
    INDEX idx_app_sessions_expires_at (expires_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS roles (
    RoleID INT AUTO_INCREMENT PRIMARY KEY,
    RoleName VARCHAR(40) NOT NULL UNIQUE
) ENGINE = InnoDB;

INSERT IGNORE INTO
    roles (RoleID, RoleName)
VALUES
    (1, 'Admin'),
    (2, 'Customer'),
    (3, 'Restaurant'),
    (4, 'Driver');

CREATE TABLE IF NOT EXISTS users (
    UserID INT AUTO_INCREMENT PRIMARY KEY,
    FullName VARCHAR(120) NOT NULL DEFAULT '',
    UserName VARCHAR(60) NOT NULL UNIQUE,
    Password VARCHAR(255) NOT NULL,
    PhoneNumber VARCHAR(30) NULL,
    Avatar VARCHAR(255) NULL,
    Email VARCHAR(190) NOT NULL UNIQUE,
    RoleID INT NOT NULL DEFAULT 2,
    IsActive TINYINT(1) NOT NULL DEFAULT 1,
    CreatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_role FOREIGN KEY (RoleID) REFERENCES roles (RoleID)
) ENGINE = InnoDB;

-- Safe additions for the original users table, which already has the listed account columns.
SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE users ADD COLUMN FullName VARCHAR(120) NOT NULL DEFAULT '''' AFTER UserID',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'FullName'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE users ADD COLUMN PhoneNumber VARCHAR(30) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'PhoneNumber'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE users ADD COLUMN Avatar VARCHAR(255) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'Avatar'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

ALTER TABLE users
MODIFY COLUMN Password VARCHAR(255) NOT NULL;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE users ADD COLUMN IsActive TINYINT(1) NOT NULL DEFAULT 1',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'users'
            AND COLUMN_NAME = 'IsActive'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipient_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address_line VARCHAR(255) NOT NULL,
    label VARCHAR(40) NOT NULL DEFAULT 'Home',
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (UserID) ON DELETE CASCADE,
    INDEX idx_addresses_user (user_id, is_default)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL UNIQUE,
    slug VARCHAR(90) NOT NULL UNIQUE
) ENGINE = InnoDB;

INSERT IGNORE INTO
    categories (name, slug)
VALUES
    ('Popular', 'popular'),
    ('Burgers', 'burgers'),
    ('Pizza', 'pizza'),
    ('Asian', 'asian'),
    ('Healthy', 'healthy'),
    ('Desserts', 'desserts');

CREATE TABLE IF NOT EXISTS restaurants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    owner_user_id INT NULL,
    name VARCHAR(140) NOT NULL,
    description TEXT,
    cuisine VARCHAR(100) NOT NULL DEFAULT 'Local favorites',
    address VARCHAR(255) NOT NULL DEFAULT '',
    delivery_fee DECIMAL(10, 2) NOT NULL DEFAULT 0,
    rating DECIMAL(2, 1) NOT NULL DEFAULT 4.5,
    image_url VARCHAR(500) NULL,
    is_open TINYINT(1) NOT NULL DEFAULT 1,
    phone VARCHAR(30) NULL,
    opening_time TIME NULL,
    closing_time TIME NULL,
    approval_status ENUM('Pending', 'Approved', 'Rejected', 'Suspended') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_user_id) REFERENCES users (UserID) ON DELETE SET NULL
) ENGINE = InnoDB;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE restaurants ADD COLUMN phone VARCHAR(30) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'restaurants'
            AND COLUMN_NAME = 'phone'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE restaurants ADD COLUMN opening_time TIME NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'restaurants'
            AND COLUMN_NAME = 'opening_time'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE restaurants ADD COLUMN closing_time TIME NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'restaurants'
            AND COLUMN_NAME = 'closing_time'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE restaurants ADD COLUMN approval_status ENUM(''Pending'',''Approved'',''Rejected'',''Suspended'') NOT NULL DEFAULT ''Approved''',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'restaurants'
            AND COLUMN_NAME = 'approval_status'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    category_id INT NULL,
    name VARCHAR(140) NOT NULL,
    description TEXT,
    price DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    image_url VARCHAR(500) NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants (id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    driver_id INT NULL,
    status ENUM(
        'Placed',
        'Accepted',
        'Preparing',
        'Ready for pickup',
        'Picked up',
        'On the way',
        'Delivered',
        'Cancelled'
    ) NOT NULL DEFAULT 'Placed',
    subtotal DECIMAL(10, 2) NOT NULL,
    delivery_fee DECIMAL(10, 2) NOT NULL DEFAULT 0,
    total DECIMAL(10, 2) NOT NULL,
    payment_method ENUM('Cash', 'VNPAY', 'Sandbox') NOT NULL DEFAULT 'Cash',
    payment_status ENUM(
        'Pending',
        'Paid',
        'Sandbox approved',
        'Failed',
        'Cash due'
    ) NOT NULL DEFAULT 'Pending',
    delivery_address VARCHAR(255) NOT NULL,
    recipient_name VARCHAR(120) NULL,
    recipient_phone VARCHAR(30) NULL,
    address_id INT NULL,
    cancellation_reason VARCHAR(255) NULL,
    customer_note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES users (UserID),
    FOREIGN KEY (restaurant_id) REFERENCES restaurants (id),
    FOREIGN KEY (driver_id) REFERENCES users (UserID) ON DELETE SET NULL,
    INDEX idx_orders_customer (customer_id, created_at),
    INDEX idx_orders_status (status)
) ENGINE = InnoDB;

ALTER TABLE orders
    MODIFY COLUMN payment_method ENUM('Cash', 'VNPAY', 'Sandbox') NOT NULL DEFAULT 'Cash',
    MODIFY COLUMN payment_status ENUM('Pending', 'Paid', 'Sandbox approved', 'Failed', 'Cash due', 'Refund pending') NOT NULL DEFAULT 'Pending';

CREATE TABLE IF NOT EXISTS payment_transactions (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    provider ENUM('VNPAY') NOT NULL DEFAULT 'VNPAY',
    txn_ref VARCHAR(100) NOT NULL UNIQUE,
    amount BIGINT NOT NULL,
    status ENUM('Initiated', 'Paid', 'Failed') NOT NULL DEFAULT 'Initiated',
    provider_transaction_no VARCHAR(50) NULL,
    response_code VARCHAR(10) NULL,
    transaction_status VARCHAR(10) NULL,
    bank_code VARCHAR(30) NULL,
    pay_date VARCHAR(20) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    INDEX idx_payment_order (order_id, created_at),
    UNIQUE KEY uq_payment_provider_transaction (provider, provider_transaction_no)
) ENGINE = InnoDB;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE orders ADD COLUMN recipient_name VARCHAR(120) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'orders'
            AND COLUMN_NAME = 'recipient_name'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE orders ADD COLUMN recipient_phone VARCHAR(30) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'orders'
            AND COLUMN_NAME = 'recipient_phone'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE orders ADD COLUMN address_id INT NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'orders'
            AND COLUMN_NAME = 'address_id'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE orders ADD CONSTRAINT fk_orders_address FOREIGN KEY(address_id) REFERENCES user_addresses(id) ON DELETE SET NULL',
                'SELECT 1'
            )
        FROM
            information_schema.TABLE_CONSTRAINTS
        WHERE
            CONSTRAINT_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'orders'
            AND CONSTRAINT_NAME = 'fk_orders_address'
            AND CONSTRAINT_TYPE = 'FOREIGN KEY'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

SET
    @q = (
        SELECT
            IF (
                COUNT(*) = 0,
                'ALTER TABLE orders ADD COLUMN cancellation_reason VARCHAR(255) NULL',
                'SELECT 1'
            )
        FROM
            information_schema.COLUMNS
        WHERE
            TABLE_SCHEMA = DATABASE ()
            AND TABLE_NAME = 'orders'
            AND COLUMN_NAME = 'cancellation_reason'
    );

PREPARE s
FROM
    @q;

EXECUTE s;

DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS order_items (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    menu_item_id INT NULL,
    item_name VARCHAR(140) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    item_preferences VARCHAR(500) NULL,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items (id) ON DELETE SET NULL
) ENGINE = InnoDB;

SET @q = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE order_items ADD COLUMN item_preferences VARCHAR(500) NULL',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE ()
        AND TABLE_NAME = 'order_items'
        AND COLUMN_NAME = 'item_preferences'
);
PREPARE s FROM @q;
EXECUTE s;
DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS order_status_history (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    status VARCHAR(40) NOT NULL,
    changed_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (changed_by) REFERENCES users (UserID) ON DELETE SET NULL
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS delivery_locations (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    driver_id INT NOT NULL,
    latitude DECIMAL(10, 7) NOT NULL,
    longitude DECIMAL(10, 7) NOT NULL,
    recorded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users (UserID) ON DELETE CASCADE,
    INDEX idx_location_order (order_id, recorded_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS cart_items (
    user_id INT NOT NULL,
    menu_item_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    item_preferences VARCHAR(500) NULL,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, menu_item_id),
    FOREIGN KEY (user_id) REFERENCES users (UserID) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items (id) ON DELETE CASCADE
) ENGINE = InnoDB;

SET @q = (
    SELECT IF(
        COUNT(*) = 0,
        'ALTER TABLE cart_items ADD COLUMN item_preferences VARCHAR(500) NULL',
        'SELECT 1'
    )
    FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE ()
        AND TABLE_NAME = 'cart_items'
        AND COLUMN_NAME = 'item_preferences'
);
PREPARE s FROM @q;
EXECUTE s;
DEALLOCATE PREPARE s;

CREATE TABLE IF NOT EXISTS favorites (
    user_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, restaurant_id),
    FOREIGN KEY (user_id) REFERENCES users (UserID) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants (id) ON DELETE CASCADE
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    customer_id INT NOT NULL,
    restaurant_id INT NOT NULL,
    rating TINYINT NOT NULL,
    comment VARCHAR(1000) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_review_order (order_id),
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES users (UserID) ON DELETE CASCADE,
    FOREIGN KEY (restaurant_id) REFERENCES restaurants (id) ON DELETE CASCADE,
    CHECK (rating BETWEEN 1 AND 5)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS delivery_assignments (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    order_id BIGINT NOT NULL,
    driver_id INT NOT NULL,
    action ENUM('Claimed', 'Released') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE,
    FOREIGN KEY (driver_id) REFERENCES users (UserID) ON DELETE CASCADE,
    INDEX idx_assignment_order (order_id, created_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS restaurant_applications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(140) NOT NULL,
    cuisine VARCHAR(100) NOT NULL,
    description TEXT NULL,
    address VARCHAR(255) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    status ENUM('Pending', 'Approved', 'Rejected') NOT NULL DEFAULT 'Pending',
    reviewed_by INT NULL,
    reviewed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (UserID) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by) REFERENCES users (UserID) ON DELETE SET NULL,
    INDEX idx_application_status (status, created_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(140) NOT NULL,
    message VARCHAR(500) NOT NULL,
    link VARCHAR(255) NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users (UserID) ON DELETE CASCADE,
    INDEX idx_notifications_user (user_id, is_read, created_at)
) ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS admin_activity_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    admin_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    entity_type VARCHAR(60) NOT NULL,
    entity_id VARCHAR(80) NOT NULL,
    details VARCHAR(1000) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (admin_id) REFERENCES users (UserID),
    INDEX idx_admin_activity (created_at)
) ENGINE = InnoDB;

-- Optional sample content. Existing stores/items are not deleted or overwritten.
INSERT INTO
    restaurants (
        name,
        description,
        cuisine,
        address,
        delivery_fee,
        image_url,
        approval_status
    )
SELECT
    'Saigon Kitchen',
    'Fresh Vietnamese favorites made to order.',
    'Vietnamese',
    'District 1',
    15000,
    'https://images.unsplash.com/photo-1555939594-58d7cb561ad1?w=900',
    'Approved'
WHERE
    NOT EXISTS (
        SELECT
            1
        FROM
            restaurants
        WHERE
            name = 'Saigon Kitchen'
    );

INSERT INTO
    restaurants (
        name,
        description,
        cuisine,
        address,
        delivery_fee,
        image_url,
        approval_status
    )
SELECT
    'Little Oven Pizza',
    'Hand-stretched pizza and baked sides.',
    'Pizza',
    'District 3',
    20000,
    'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=900',
    'Approved'
WHERE
    NOT EXISTS (
        SELECT
            1
        FROM
            restaurants
        WHERE
            name = 'Little Oven Pizza'
    );

INSERT INTO
    menu_items (
        restaurant_id,
        category_id,
        name,
        description,
        price,
        stock,
        image_url
    )
SELECT
    r.id,
    c.id,
    'Grilled pork rice bowl',
    'Char-grilled pork, pickles, herbs and jasmine rice.',
    59000,
    30,
    'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=700'
FROM
    restaurants r
    JOIN categories c ON c.slug = 'popular'
WHERE
    r.name = 'Saigon Kitchen'
    AND NOT EXISTS (
        SELECT
            1
        FROM
            menu_items m
        WHERE
            m.restaurant_id = r.id
            AND m.name = 'Grilled pork rice bowl'
    );

INSERT INTO
    menu_items (
        restaurant_id,
        category_id,
        name,
        description,
        price,
        stock,
        image_url
    )
SELECT
    r.id,
    c.id,
    'Margherita pizza',
    'Tomato, mozzarella, basil and olive oil.',
    129000,
    20,
    'https://images.unsplash.com/photo-1574071318508-1cdbab80d002?w=700'
FROM
    restaurants r
    JOIN categories c ON c.slug = 'pizza'
WHERE
    r.name = 'Little Oven Pizza'
    AND NOT EXISTS (
        SELECT
            1
        FROM
            menu_items m
        WHERE
            m.restaurant_id = r.id
            AND m.name = 'Margherita pizza'
    );

-- Additional demo restaurants and menus. Seeds are idempotent and never replace owner data.
INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status) SELECT 'Lantern Noodle House','Slow-simmered Vietnamese noodle soups and wok favorites.','Vietnamese','District 5',18000,'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=900',1,'Approved' WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Lantern Noodle House');INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status) SELECT 'Lotus Garden Kitchen','Bright, balanced bowls, salads and fresh juices.','Healthy','District 2',16000,'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=900',1,'Approved' WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Lotus Garden Kitchen');INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status) SELECT 'Street Burger Co.','Smash burgers, crispy chicken and loaded sides.','Burgers','District 10',18000,'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=900',1,'Approved' WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Street Burger Co.');INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status) SELECT 'Sweet Corner Cafe','Small-batch desserts, coffee and afternoon treats.','Desserts','District 3',15000,'https://images.unsplash.com/photo-1551024506-0bccd828d307?w=900',1,'Approved' WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Sweet Corner Cafe');
INSERT INTO menu_items (restaurant_id,category_id,name,description,price,stock,image_url)
SELECT r.id,c.id,seed.item_name,seed.description,seed.price,30,CONCAT('https://images.unsplash.com/',seed.image_id,'?w=700') FROM (SELECT 'Saigon Kitchen' restaurant_name,'Beef pho' item_name,'Aromatic beef broth, rice noodles, herbs and sliced beef.' description,79000 price,'popular' category_slug,'photo-1569718212165-3a8278d5f624' image_id
UNION ALL
SELECT 'Saigon Kitchen' restaurant_name,'Chicken pho' item_name,'Ginger chicken broth, rice noodles and fresh herbs.' description,69000 price,'asian' category_slug,'photo-1569058242253-92a9c755a0ec' image_id
UNION ALL
SELECT 'Saigon Kitchen' restaurant_name,'Banh mi pork baguette' item_name,'Crisp baguette with grilled pork, pickles and cilantro.' description,45000 price,'popular' category_slug,'photo-1601050690597-df0568f70950' image_id
UNION ALL
SELECT 'Saigon Kitchen' restaurant_name,'Fresh spring rolls' item_name,'Rice paper rolls with shrimp, greens and peanut dip.' description,49000 price,'healthy' category_slug,'photo-1547592180-85f173990554' image_id
UNION ALL
SELECT 'Saigon Kitchen' restaurant_name,'Vietnamese iced coffee' item_name,'Strong Vietnamese coffee served over ice with milk.' description,35000 price,'desserts' category_slug,'photo-1461023058943-07fcbe16d735' image_id
UNION ALL
SELECT 'Little Oven Pizza' restaurant_name,'Pepperoni pizza' item_name,'Stone-baked pizza with mozzarella and pepperoni.' description,149000 price,'pizza' category_slug,'photo-1628840042765-356cda07504e' image_id
UNION ALL
SELECT 'Little Oven Pizza' restaurant_name,'BBQ chicken pizza' item_name,'Roast chicken, barbecue sauce, onion and mozzarella.' description,155000 price,'pizza' category_slug,'photo-1513104890138-7c749659a591' image_id
UNION ALL
SELECT 'Little Oven Pizza' restaurant_name,'Four cheese pizza' item_name,'Mozzarella, parmesan, gorgonzola and ricotta.' description,159000 price,'pizza' category_slug,'photo-1574071318508-1cdbab80d002' image_id
UNION ALL
SELECT 'Little Oven Pizza' restaurant_name,'Garlic bread' item_name,'Toasted bread with garlic butter and herbs.' description,49000 price,'popular' category_slug,'photo-1619531040576-f9416740661b' image_id
UNION ALL
SELECT 'Little Oven Pizza' restaurant_name,'Chocolate brownie' item_name,'Warm chocolate brownie with a crisp top.' description,45000 price,'desserts' category_slug,'photo-1606313564200-e75d5e30476c' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Bun bo Hue' item_name,'Spicy beef and pork noodle soup with lemongrass.' description,79000 price,'asian' category_slug,'photo-1569718212165-3a8278d5f624' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Wok garlic noodles' item_name,'Egg noodles tossed with garlic, greens and soy.' description,69000 price,'asian' category_slug,'photo-1569718212165-3a8278d5f624' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Pork and chive dumplings' item_name,'Pan-seared dumplings with ginger dipping sauce.' description,59000 price,'popular' category_slug,'photo-1563245372-f21724e3856d' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Chicken fried rice' item_name,'Wok-fried rice with chicken, egg and vegetables.' description,65000 price,'asian' category_slug,'photo-1603133872878-684f208fb84b' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Vegetable ramen' item_name,'Miso broth, noodles, mushrooms and seasonal greens.' description,85000 price,'healthy' category_slug,'photo-1569718212165-3a8278d5f624' image_id
UNION ALL
SELECT 'Lantern Noodle House' restaurant_name,'Crispy spring rolls' item_name,'Golden vegetable rolls with sweet chili dip.' description,45000 price,'popular' category_slug,'photo-1547592180-85f173990554' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Grilled salmon salad' item_name,'Salmon, greens, avocado and citrus dressing.' description,129000 price,'healthy' category_slug,'photo-1512621776951-a57141f2eefd' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Tofu grain bowl' item_name,'Brown rice, tofu, broccoli and sesame dressing.' description,89000 price,'healthy' category_slug,'photo-1512621776951-a57141f2eefd' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Quinoa avocado bowl' item_name,'Quinoa, avocado, tomato and lemon herb sauce.' description,95000 price,'healthy' category_slug,'photo-1512621776951-a57141f2eefd' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Roasted pumpkin salad' item_name,'Roasted pumpkin, greens, seeds and feta.' description,79000 price,'healthy' category_slug,'photo-1512621776951-a57141f2eefd' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Mango green smoothie' item_name,'Mango, spinach, banana and oat milk.' description,55000 price,'healthy' category_slug,'photo-1505252585461-04db1eb84625' image_id
UNION ALL
SELECT 'Lotus Garden Kitchen' restaurant_name,'Chicken lemongrass bowl' item_name,'Lemongrass chicken, rice and crunchy vegetables.' description,99000 price,'popular' category_slug,'photo-1512621776951-a57141f2eefd' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Classic smash burger' item_name,'Beef patty, cheddar, lettuce and house sauce.' description,89000 price,'burgers' category_slug,'photo-1568901346375-23c9450c58cd' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Double cheese burger' item_name,'Two smashed beef patties with double cheddar.' description,119000 price,'burgers' category_slug,'photo-1550547660-d9450f859349' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Crispy chicken burger' item_name,'Crispy chicken, slaw and pepper mayo.' description,99000 price,'burgers' category_slug,'photo-1606755962773-d324e0a13086' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Mushroom Swiss burger' item_name,'Beef, sauteed mushrooms and Swiss cheese.' description,109000 price,'burgers' category_slug,'photo-1550547660-d9450f859349' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Loaded cheese fries' item_name,'Crispy fries with cheese sauce and spring onion.' description,59000 price,'popular' category_slug,'photo-1573080496219-bb080dd4f877' image_id
UNION ALL
SELECT 'Street Burger Co.' restaurant_name,'Onion rings' item_name,'Golden battered onion rings with ranch dip.' description,49000 price,'popular' category_slug,'photo-1639024471283-03518883512d' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'Classic tiramisu' item_name,'Espresso-soaked sponge layered with mascarpone.' description,69000 price,'desserts' category_slug,'photo-1571877227200-a0d98ea607e9' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'New York cheesecake' item_name,'Creamy baked cheesecake with berry sauce.' description,75000 price,'desserts' category_slug,'photo-1533134242443-d4fd215305ad' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'Fudge brownie' item_name,'Rich chocolate brownie baked in small batches.' description,49000 price,'desserts' category_slug,'photo-1606313564200-e75d5e30476c' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'Mango sticky rice' item_name,'Sweet coconut rice with fresh ripe mango.' description,65000 price,'desserts' category_slug,'photo-1563805042-7684c019e1cb' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'Raspberry macarons' item_name,'Almond meringue shells with raspberry filling.' description,59000 price,'desserts' category_slug,'photo-1558326567-98ae2405596b' image_id
UNION ALL
SELECT 'Sweet Corner Cafe' restaurant_name,'Vanilla iced latte' item_name,'Double espresso, milk and vanilla over ice.' description,55000 price,'popular' category_slug,'photo-1461023058943-07fcbe16d735' image_id
) AS seed JOIN restaurants r ON r.name=seed.restaurant_name JOIN categories c ON c.slug=seed.category_slug WHERE NOT EXISTS (SELECT 1 FROM menu_items m WHERE m.restaurant_id=r.id AND m.name=seed.item_name);

-- Four more sample restaurants bring the catalog to ten. These inserts are repeatable.
INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status)
SELECT 'Saigon Street Wok','Vietnamese noodle soups, rice plates and wok favorites.','Vietnamese','District 4',18000,'https://images.unsplash.com/photo-1512058564366-18510be2db19?w=900',1,'Approved'
WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Saigon Street Wok');

INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status)
SELECT 'Bep Nha Family Kitchen','Comforting home-style Vietnamese meals made fresh.','Vietnamese','District 7',17000,'https://images.unsplash.com/photo-1547592180-85f173990554?w=900',1,'Approved'
WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Bep Nha Family Kitchen');

INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status)
SELECT 'Tokyo Bento House','Japanese bento boxes, noodles and small plates.','Japanese','District 1',22000,'https://images.unsplash.com/photo-1579871494447-9811cf80d66c?w=900',1,'Approved'
WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Tokyo Bento House');

INSERT INTO restaurants (name,description,cuisine,address,delivery_fee,image_url,is_open,approval_status)
SELECT 'Crispy Bird Chicken','Crispy fried chicken, sandwiches and shareable sides.','Chicken','District 10',19000,'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=900',1,'Approved'
WHERE NOT EXISTS (SELECT 1 FROM restaurants WHERE name='Crispy Bird Chicken');

INSERT INTO menu_items (restaurant_id,category_id,name,description,price,stock,image_url)
SELECT r.id,c.id,seed.item_name,seed.description,seed.price,30,CONCAT('https://images.unsplash.com/',seed.image_id,'?w=700')
FROM (
    SELECT 'Saigon Street Wok' restaurant_name,'Caramelized pork rice plate' item_name,'Slow-braised pork served with jasmine rice and pickles.' description,69000 price,'popular' category_slug,'photo-1512058564366-18510be2db19' image_id
    UNION ALL SELECT 'Saigon Street Wok','Chicken pho bowl','Ginger chicken broth, rice noodles and fresh herbs.',69000,'asian','photo-1569058242253-92a9c755a0ec'
    UNION ALL SELECT 'Saigon Street Wok','Beef lemongrass vermicelli','Grilled lemongrass beef, noodles, greens and fish sauce.',79000,'asian','photo-1569718212165-3a8278d5f624'
    UNION ALL SELECT 'Saigon Street Wok','Garlic morning glory','Wok-tossed greens with garlic and a light savory sauce.',45000,'healthy','photo-1512621776951-a57141f2eefd'
    UNION ALL SELECT 'Saigon Street Wok','Crispy shrimp spring rolls','Golden shrimp rolls with fresh herbs and dipping sauce.',59000,'popular','photo-1547592180-85f173990554'
    UNION ALL SELECT 'Saigon Street Wok','Vietnamese egg coffee','Rich iced coffee topped with whipped egg cream.',45000,'desserts','photo-1461023058943-07fcbe16d735'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Pork clay pot with pepper','Caramelized pork simmered with pepper and served with rice.',79000,'popular','photo-1512058564366-18510be2db19'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Catfish clay pot','Catfish braised in a savory sauce with steamed rice.',85000,'asian','photo-1547592180-85f173990554'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Grilled lemongrass chicken','Grilled chicken, rice, cucumber and pickled vegetables.',75000,'popular','photo-1604908176997-125f25cc6f3d'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Crab spring rolls','Crisp rolls filled with crab, pork and vegetables.',65000,'popular','photo-1547592180-85f173990554'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Sour fish soup','Tamarind broth with fish, tomato, pineapple and herbs.',69000,'healthy','photo-1569718212165-3a8278d5f624'
    UNION ALL SELECT 'Bep Nha Family Kitchen','Pandan coconut flan','Silky pandan custard with caramel and coconut cream.',39000,'desserts','photo-1551024506-0bccd828d307'
    UNION ALL SELECT 'Tokyo Bento House','Chicken katsu bento','Panko chicken, rice, slaw and house tonkatsu sauce.',119000,'asian','photo-1604908176997-125f25cc6f3d'
    UNION ALL SELECT 'Tokyo Bento House','Salmon teriyaki bento','Teriyaki salmon, rice and seasonal vegetables.',149000,'healthy','photo-1579871494447-9811cf80d66c'
    UNION ALL SELECT 'Tokyo Bento House','Spicy tuna maki','Tuna, cucumber and spicy mayo rolled with seasoned rice.',99000,'asian','photo-1579871494447-9811cf80d66c'
    UNION ALL SELECT 'Tokyo Bento House','Vegetable tempura','Crisp seasonal vegetables with tentsuyu dipping sauce.',79000,'healthy','photo-1547592180-85f173990554'
    UNION ALL SELECT 'Tokyo Bento House','Miso ramen','Noodles in miso broth with egg, corn and mushrooms.',125000,'asian','photo-1569718212165-3a8278d5f624'
    UNION ALL SELECT 'Tokyo Bento House','Matcha cheesecake','Creamy baked cheesecake with Japanese green tea.',69000,'desserts','photo-1533134242443-d4fd215305ad'
    UNION ALL SELECT 'Crispy Bird Chicken','Classic crispy chicken meal','Crispy chicken pieces served with fries and slaw.',99000,'popular','photo-1626082927389-6cd097cdc6ec'
    UNION ALL SELECT 'Crispy Bird Chicken','Spicy glazed wings','Crispy wings tossed in a sweet and spicy glaze.',89000,'popular','photo-1567620832903-9fc6debc209f'
    UNION ALL SELECT 'Crispy Bird Chicken','Crispy chicken sandwich','Crispy chicken, lettuce and pepper mayo on a toasted bun.',85000,'burgers','photo-1606755962773-d324e0a13086'
    UNION ALL SELECT 'Crispy Bird Chicken','Chicken tenders','Golden chicken strips with your choice of dipping sauce.',79000,'popular','photo-1626082927389-6cd097cdc6ec'
    UNION ALL SELECT 'Crispy Bird Chicken','Creamy cabbage slaw','Crunchy cabbage and carrot tossed in a light dressing.',35000,'healthy','photo-1512621776951-a57141f2eefd'
    UNION ALL SELECT 'Crispy Bird Chicken','Seasoned waffle fries','Crispy waffle-cut potatoes with house seasoning.',39000,'popular','photo-1573080496219-bb080dd4f877'
) AS seed
JOIN restaurants r ON r.name=seed.restaurant_name
JOIN categories c ON c.slug=seed.category_slug
WHERE NOT EXISTS (
    SELECT 1 FROM menu_items m
    WHERE m.restaurant_id=r.id AND m.name=seed.item_name
);
