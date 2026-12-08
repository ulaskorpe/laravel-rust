# laravel-rust gelistirme ortami

- `laravel/` : Laravel 13 projesi (nginx bunu sunar -> http://localhost:8100)
- `rust/`    : Rust projeleri (cargo new rust/<isim>)
- MySQL: mevcut `fotec_infra-mysql-1` container'i (ag: fotec_infra_cloud_network, host: fotec_infra-mysql-1, port 3306)

## Kurulum
    docker compose up -d --build
    docker compose exec -u dev app composer create-project laravel/laravel .
    docker compose exec -u dev app php artisan migrate

## Kisayollar
    docker compose exec -u dev app bash          # container icinde shell
    docker compose exec -u dev -w /var/www/rust app cargo new ornek
