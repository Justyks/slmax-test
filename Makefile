COMPOSE = docker-compose
APP_CONTAINER = app

up:
	$(COMPOSE) up -d

deploy: 
	$(COMPOSE) up -d --build
	$(COMPOSE) exec -T $(APP_CONTAINER) npm run build
	$(COMPOSE) exec -T $(APP_CONTAINER) php artisan migrate:fresh --seed
	$(COMPOSE) exec -T $(APP_CONTAINER) php artisan storage:link

down:
	$(COMPOSE) down

rebuild: down
	$(COMPOSE) up -d --build

restart:
	$(COMPOSE) restart

.PHONY: up down rebuild deploy
