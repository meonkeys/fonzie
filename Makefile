# The gold standard: if `make test` passes on your machine, the build is good.
# `make setup` needs the network once (docker pulls + composer/npm installs);
# after that, everything runs offline.

# Run containers as the host user so files written into the bind-mounted
# repo (composer/, node_modules/) aren't owned by root.
RUN = docker run --rm --user "$$(id -u):$$(id -g)" -v "$$PWD":/app -w /app

.PHONY: setup test assets dev-up dev-down dev-enable

setup:
	docker build --target test -t nct-test .
	$(RUN) nct-test composer install
	docker build --target assets -t nct-assets .
	$(RUN) nct-assets npm ci

test:
	$(RUN) nct-test composer/bin/phpunit

assets:
	$(RUN) nct-assets npm run build

dev-up:
	docker compose up -d

dev-down:
	docker compose down

dev-enable:
	docker compose exec --user www-data nextcloud php occ app:enable nct
