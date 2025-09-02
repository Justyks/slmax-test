# Развертывание проекта
```bash
docker-compose up -d --build
docker-compose exec -T app npm run build
docker-compose exec -T app php artisan migrate:fresh --seed
docker-compose exec -T app php artisan storage:link
```

Сид создаст двух пользователей test1 и test2 с паролем 123456
