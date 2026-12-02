# Infrastructure & Local Services

REZELLA uses **MySQL 8.0+ / 8.4 LTS (InnoDB, `utf8mb4`)** as its primary database.

## Local Development (Laragon MySQL 8.4 LTS)

1. Start MySQL 8.4 LTS in Laragon (`127.0.0.1:3306`).
2. Create the local application and test databases:
   ```sql
   CREATE DATABASE IF NOT EXISTS rezella CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   CREATE DATABASE IF NOT EXISTS rezella_test CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   ```
3. Copy `backend/.env.example` to `backend/.env` and set your local database credentials (never commit `.env`).
4. Run migrations and tests from `backend/`:
   ```powershell
   php artisan key:generate
   php artisan migrate
   php artisan test
   ```
