# Production Management System for F&B SMEs

The production management module I worked on as part of a two-person team for my thesis was developed using Scrum over four sprints. The sales and raw material inventory modules were developed by a teammate and are not included here; the raw material data in this repository was populated with dummy seeders.

![Dashboard](public/images/dashboard.png)

## Background

This MSME faces three challenges in managing production:

- Production recording is still manual, so data is often poorly recorded and difficult to manage.
- Raw material usage varies in each production process because banana conditions vary, making it difficult to calculate the COGS for each production run.
- Product inventory monitoring is still manual, so production planning is less than optimal.

## Masalah dan Solusi

| Problem | Feature |
|---|---|
| Production data is not recorded properly | Production batch recording |
| COGS is difficult to calculate because raw materials used vary | Calculation of COGS per batch |
| Product stock is monitored manually | Minimum stock limit (Min-Max) with red badge alert |
| Production planning is less than optimal | Recommended production quantities |

## Feature

### Production Batch Recording

Each production is recorded as a single batch, so production activities are documented.

### Calculation of COGS per batch

Actual COGS is calculated from the actual material usage and production output in each batch. A single batch can produce multiple products from the same material, so the material cost is divided among each product accordingly.

**Steps:**

1. **Actual material cost** = quantity of material actually used × unit price.
2. **Divide among each product** according to the recipe requirements (recipe requirements per unit × actual yield).
3. **Material cost per unit** = product material cost ÷ actual yield of that product.
4. **Actual COGS per unit** is calculated from three components:

| Component | Calculation Method |
|---|---|
| Raw materials | from step 3 |
| Labor | estimated labor cost per unit |
| Overhead | overhead percentage × material cost per unit |

```
Actual COGS per unit = raw materials + labor + overhead
```

### Minimum stock limits and alerts (Min-Max)

The Min-Max algorithm sets minimum and maximum stock limits for finished products. When stock reaches low levels, a red badge appears in the app.

```
d = total sales in 30 days ÷ 30
d_max = average of the 3 highest sales days in 30 days
SS = (d_max − d) × LT
Min (ROP) = d × LT + SS
Max = d × T + SS
```

### Production Recommendations

The system recommends the production quantity.


```
Q_rec     = Max − stok       (only if stock < Min, rounded up)
Prioritas = stok ÷ d         (the lower the number, the higher the priority)
```

Products are sorted by priority, then production capacity is allocated sequentially. Products with insufficient capacity are placed on a waiting list.

### Users

Two roles: **owner** and **admin**.

## Development Methodology

Developed using Scrum over four sprints, structured based on priority and dependencies between features.


## Technologies

PHP, Laravel, MySQL, DaisyUI (Tailwind CSS)

## CHow to Run

Prerequisites: PHP 8.3.10, Composer, MySQL, Node.js.

```bash
git clone https://github.com/[username]/[nama-repo].git
cd [repo-name]
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database, fill in `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` in `.env`, then:

```bash
php artisan migrate --seed
npm install && npm run dev
php artisan serve
```

## Demo Account

Created by a seeder with dummy data. **Real business data is not included in this repository.**

| Role | Email | Password |
|---|---|---|
| Owner | owner@example.com | password |
| Admin | admin@example.com | password |

## Tim

- **Aliya Zhafira Wastuyana**: application framework (login, layout), production management module, production database, CDM/PDM, flowchart | [Portofolio](https://aliyaportofolio.framer.website/) | [LinkedIn](https://linkedin.com/in/aliya-wastuyana)
- **Shafira Ramadiani Herliza**: sales and raw material inventory module (not included in this repository)