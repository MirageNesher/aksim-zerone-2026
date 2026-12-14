# ER-диаграмма базы данных MebelShop (41 таблица)

Ниже представлена ER-диаграмма всех 41 предметных таблиц проекта (`users`, локации, каталог, товары, корзина и заказы, оплаты и доставка, склад, контент, системные таблицы).

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string email UK
        string phone
        string role
        boolean is_active
        int bonus_points
        int failed_login_attempts
        timestamp locked_until
        timestamp last_login_at
    }
    cities {
        bigint id PK
        string name
        string slug UK
        decimal delivery_base_price
        boolean is_active
    }
    districts {
        bigint id PK
        bigint city_id FK
        string name
        decimal delivery_surcharge
        boolean is_active
    }
    addresses {
        bigint id PK
        bigint user_id FK
        bigint city_id FK
        bigint district_id FK
        string street
        string building
        string apartment
        boolean is_default
    }

    categories {
        bigint id PK
        bigint parent_id FK
        string name
        string slug UK
        boolean is_active
    }
    colors {
        bigint id PK
        string name
        string slug UK
        string hex_code
    }
    materials {
        bigint id PK
        string name
        string slug UK
    }
    manufacturers {
        bigint id PK
        string name
        string slug UK
        string country
        boolean is_active
    }
    collections {
        bigint id PK
        string name
        string slug UK
        boolean is_active
    }
    rooms {
        bigint id PK
        string name
        string slug UK
        boolean is_active
    }
    attributes {
        bigint id PK
        string name
        string slug UK
        string type
        boolean is_filterable
    }
    category_attribute {
        bigint category_id FK
        bigint attribute_id FK
        boolean is_required
    }
    services {
        bigint id PK
        string name
        string slug UK
        decimal price
        boolean is_active
    }

    products {
        bigint id PK
        bigint category_id FK
        bigint manufacturer_id FK
        bigint collection_id FK
        string name
        string slug UK
        string sku UK
        decimal price
        decimal old_price
        string status
        boolean is_hit
        boolean is_new
        decimal rating_avg
        int reviews_count
    }
    product_variants {
        bigint id PK
        bigint product_id FK
        bigint color_id FK
        bigint material_id FK
        string name
        string sku UK
        decimal price
        boolean is_default
        boolean is_active
    }
    product_images {
        bigint id PK
        bigint product_id FK
        bigint product_variant_id FK
        string path
        boolean is_main
    }
    attribute_values {
        bigint id PK
        bigint product_id FK
        bigint attribute_id FK
        string value
    }
    product_room {
        bigint product_id FK
        bigint room_id FK
    }
    product_service {
        bigint product_id FK
        bigint service_id FK
        decimal price
        boolean is_required
    }

    promo_codes {
        bigint id PK
        string code UK
        string type
        decimal value
        decimal min_order_amount
        int usage_limit
        int used_count
        boolean is_active
    }
    carts {
        bigint id PK
        bigint user_id FK
        string session_id
        bigint promo_code_id FK
    }
    cart_items {
        bigint id PK
        bigint cart_id FK
        bigint product_id FK
        bigint product_variant_id FK
        int quantity
        json selected_services
    }
    favorites {
        bigint id PK
        bigint user_id FK
        bigint product_id FK
    }
    orders {
        bigint id PK
        string order_number UK
        bigint user_id FK
        bigint promo_code_id FK
        bigint city_id FK
        bigint district_id FK
        string status
        string payment_method
        string payment_status
        string delivery_method
        string delivery_status
        decimal subtotal
        decimal discount_amount
        decimal delivery_cost
        decimal services_cost
        decimal total
    }
    order_items {
        bigint id PK
        bigint order_id FK
        bigint product_id FK
        bigint product_variant_id FK
        string product_name
        decimal price
        int quantity
        decimal total
    }
    order_status_history {
        bigint id PK
        bigint order_id FK
        string from_status
        string to_status
        bigint changed_by FK
    }

    payments {
        bigint id PK
        bigint order_id FK
        string driver
        string transaction_id
        string status
        decimal amount
        int attempts
    }
    shipments {
        bigint id PK
        bigint order_id FK
        string provider
        string tracking_number
        string status
    }
    shipment_events {
        bigint id PK
        bigint shipment_id FK
        string status
        string description
        timestamp occurred_at
    }

    warehouses {
        bigint id PK
        bigint city_id FK
        string name
        string code UK
        boolean is_active
    }
    stocks {
        bigint id PK
        bigint warehouse_id FK
        bigint product_id FK
        bigint product_variant_id FK
        int quantity
        int reserved_quantity
    }
    stock_movements {
        bigint id PK
        bigint warehouse_id FK
        bigint product_id FK
        bigint product_variant_id FK
        bigint order_id FK
        bigint user_id FK
        string type
        int quantity
    }
    stock_subscriptions {
        bigint id PK
        bigint product_id FK
        bigint product_variant_id FK
        bigint user_id FK
        string email
        string status
    }

    reviews {
        bigint id PK
        bigint product_id FK
        bigint user_id FK
        bigint order_id FK
        bigint moderated_by FK
        int rating
        boolean is_verified_purchase
        string status
    }
    banners {
        bigint id PK
        string title
        string position
        string image
        boolean is_active
    }
    pages {
        bigint id PK
        string title
        string slug UK
        boolean is_active
    }
    posts {
        bigint id PK
        bigint author_id FK
        string title
        string slug UK
        boolean is_published
    }

    notifications {
        bigint id PK
        bigint user_id FK
        bigint order_id FK
        string channel
        string type
        string status
    }
    integration_logs {
        bigint id PK
        bigint order_id FK
        string service
        string action
        string status
    }
    activity_log {
        bigint id PK
        bigint user_id FK
        string action
        string subject_type
        bigint subject_id
    }
    settings {
        bigint id PK
        string group
        string key UK
        text value
    }

    cities ||--o{ districts : has
    cities ||--o{ addresses : used_in
    districts ||--o{ addresses : used_in
    users ||--o{ addresses : owns

    categories ||--o{ categories : parent
    categories ||--o{ category_attribute : has
    attributes ||--o{ category_attribute : in
    categories ||--o{ products : contains
    manufacturers ||--o{ products : produces
    collections ||--o{ products : groups

    products ||--o{ product_variants : has
    colors ||--o{ product_variants : colored
    materials ||--o{ product_variants : made_of
    products ||--o{ product_images : has
    product_variants ||--o{ product_images : has
    products ||--o{ attribute_values : has
    attributes ||--o{ attribute_values : defines
    products ||--o{ product_room : in
    rooms ||--o{ product_room : has
    products ||--o{ product_service : offers
    services ||--o{ product_service : attached_to

    users ||--o| carts : owns
    promo_codes ||--o{ carts : applied_to
    carts ||--o{ cart_items : contains
    products ||--o{ cart_items : referenced
    product_variants ||--o{ cart_items : referenced
    users ||--o{ favorites : saves
    products ||--o{ favorites : favorited

    users ||--o{ orders : places
    promo_codes ||--o{ orders : discounted_by
    cities ||--o{ orders : delivered_to
    districts ||--o{ orders : delivered_to
    orders ||--o{ order_items : contains
    products ||--o{ order_items : ordered
    product_variants ||--o{ order_items : ordered
    orders ||--o{ order_status_history : tracks
    users ||--o{ order_status_history : changes

    orders ||--o{ payments : paid_by
    orders ||--o{ shipments : shipped_via
    shipments ||--o{ shipment_events : logs

    cities ||--o{ warehouses : hosts
    warehouses ||--o{ stocks : holds
    products ||--o{ stocks : stocked
    product_variants ||--o{ stocks : stocked
    warehouses ||--o{ stock_movements : records
    products ||--o{ stock_movements : moves
    product_variants ||--o{ stock_movements : moves
    orders ||--o{ stock_movements : triggers
    users ||--o{ stock_movements : performs
    products ||--o{ stock_subscriptions : watched
    product_variants ||--o{ stock_subscriptions : watched
    users ||--o{ stock_subscriptions : subscribes

    products ||--o{ reviews : reviewed
    users ||--o{ reviews : writes
    orders ||--o{ reviews : verifies
    users ||--o{ reviews : moderates
    users ||--o{ posts : authors

    users ||--o{ notifications : receives
    orders ||--o{ notifications : about
    orders ||--o{ integration_logs : logs
    users ||--o{ activity_log : performs
```
