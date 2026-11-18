# The gold standard: if `make test` passes on your machine, the build is good.
# `make setup` needs the network once (docker pulls + composer/npm installs);
# after that, everything runs offline.

# Run containers as the host user so files written into the bind-mounted
# repo (composer/, node_modules/) aren't owned by root. HOME=/tmp gives
# psalm/npm a writable cache dir.
RUN = docker run --rm --user "$$(id -u):$$(id -g)" -e HOME=/tmp -v "$$PWD":/app -w /app

.PHONY: setup test lint cs-fix assets dev-up dev-down dev-enable

setup:
	docker build --target test -t nct-test .
	$(RUN) nct-test composer install
	docker build --target assets -t nct-assets .
	$(RUN) nct-assets npm clean-install

test:
	$(RUN) nct-test composer/bin/phpunit

lint:
	$(RUN) nct-test composer lint:lint
	$(RUN) nct-test composer cs:check
	$(RUN) nct-test composer/bin/psalm.phar --threads=1 --no-diff

cs-fix:
	$(RUN) nct-test composer cs:fix

assets:
	$(RUN) nct-assets npm run build

dev-up:
	docker compose up -d

dev-down:
	docker compose down

dev-enable:
	# Docker bind-mounts custom_apps/nct, which auto-creates the custom_apps/
	# parent dir as root -- that leaves www-data unable to install other apps
	# (e.g. Contacts) into it. Fix ownership of the dir itself (not -R: nct/
	# is our host bind mount and must keep host-user ownership).
	docker compose exec --user root nextcloud chown www-data:www-data /var/www/html/custom_apps
	docker compose exec --user www-data nextcloud php occ app:enable nct
