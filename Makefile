# SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
# SPDX-License-Identifier: AGPL-3.0-or-later

# The gold standard: if `make test` passes on your machine, the build is good.
# `make setup` needs the network once (docker pulls + composer/npm installs);
# after that, everything runs offline.

# Run containers as the host user so files written into the bind-mounted
# repo (composer/, node_modules/) aren't owned by root. HOME=/tmp gives
# psalm/npm a writable cache dir.
APP = fonzie

RUN = docker run --rm --user "$$(id -u):$$(id -g)" -e HOME=/tmp -v "$$PWD":/app -w /app

# Gradle's cache and the debug signing key live in android/.home so they
# survive between runs (and builds work offline). Java ignores $HOME, so
# each tool gets its own variable.
ANDROID_RUN = docker run --rm --user "$$(id -u):$$(id -g)" -v "$$PWD":/app -w /app/android \
	-e GRADLE_USER_HOME=/app/android/.home/gradle -e ANDROID_USER_HOME=/app/android/.home/android
GRADLE = $(ANDROID_RUN) $(APP)-android gradle --no-daemon --quiet

# The release key must outlive this repo checkout: losing it means users
# can't update without uninstalling. Back it up.
KEYSTORE ?= $(HOME)/.android/fonzie-release.jks
VERSION = $(shell sed -n 's/.*versionName = "\(.*\)"/\1/p' android/app/build.gradle.kts)

.PHONY: setup test test-php test-js test-android lint cs-fix assets package apk keystore release icon dev-up dev-down dev-enable

# Files/dirs that are only for dev/test/build, not needed to run the app.
PACKAGE_EXCLUDE = .git .gitignore .dockerignore .php-cs-fixer.cache \
	.php-cs-fixer.dist.php .phpunit.result.cache .local-creds.json \
	AGENTS.md Dockerfile Makefile android build composer docker-compose.yml \
	node_modules package-lock.json package.json phpunit.xml psalm.xml \
	src tests webpack.config.js *.swp

setup:
	docker build --target test -t $(APP)-test .
	$(RUN) $(APP)-test composer install
	docker build --target assets -t $(APP)-assets .
	$(RUN) $(APP)-assets npm clean-install
	docker build --target android -t $(APP)-android .
	$(GRADLE) assembleDebug

test: test-php test-js test-android

test-php:
	$(RUN) $(APP)-test composer/bin/phpunit

test-js:
	$(RUN) $(APP)-assets node --test 'tests/js/**/*.test.mjs'

test-android:
	$(GRADLE) testDebugUnitTest

# Debug-signed phone app. Install with: adb install -r <path below>
apk:
	$(GRADLE) assembleDebug
	@echo "APK written to android/app/build/outputs/apk/debug/app-debug.apk"

# One-time: create the release signing key (prompts for a password).
keystore:
	@test ! -e "$(KEYSTORE)" || { echo "$(KEYSTORE) already exists"; exit 1; }
	mkdir -p "$(dir $(KEYSTORE))"
	docker run --rm -it --user "$$(id -u):$$(id -g)" -v "$(dir $(KEYSTORE))":/keys $(APP)-android \
		keytool -genkeypair -keystore /keys/$(notdir $(KEYSTORE)) -alias fonzie \
		-keyalg RSA -keysize 4096 -validity 36500 -dname "CN=Fonzie"

# Signed phone app for publishing (F-Droid checks its own build matches this).
# Needs FONZIE_KEYSTORE_PASSWORD in the environment.
release:
	@test -f "$(KEYSTORE)" || { echo "No keystore at $(KEYSTORE). Run: make keystore"; exit 1; }
	@test -n "$$FONZIE_KEYSTORE_PASSWORD" || { echo "Set FONZIE_KEYSTORE_PASSWORD"; exit 1; }
	$(ANDROID_RUN) -v "$(KEYSTORE)":/keystore.jks:ro \
		-e FONZIE_KEYSTORE=/keystore.jks -e FONZIE_KEYSTORE_PASSWORD \
		$(APP)-android gradle --no-daemon --quiet assembleRelease
	mkdir -p build
	cp android/app/build/outputs/apk/release/app-release.apk build/$(APP)-$(VERSION).apk
	@echo "APK written to build/$(APP)-$(VERSION).apk"

# Store icon for F-Droid. Needs rsvg-convert (librsvg) on the host.
# Crops to the middle 72x72, the part an Android launcher shows.
icon:
	sed 's/viewBox="0 0 108 108"/viewBox="18 18 72 72"/' android/icon.svg \
		| rsvg-convert -w 512 -h 512 -o android/fastlane/metadata/android/en-US/images/icon.png

# cs = coding standards
lint:
	$(RUN) $(APP)-test composer lint:lint
	$(RUN) $(APP)-test composer cs:check
	$(RUN) $(APP)-test composer/bin/psalm.phar --threads=1 --no-diff

cs-fix:
	$(RUN) $(APP)-test composer cs:fix

assets:
	$(RUN) $(APP)-assets npm run build

# Builds an unsigned app tarball for manual install on a real Nextcloud
# server (Apps > upload). Vendors production-only PHP deps fresh (the repo's
# own composer/ has dev tooling like psalm/phpunit that shouldn't ship).
package: assets
	rm -rf build
	mkdir -p build/$(APP)
	rsync -a $(foreach x,$(PACKAGE_EXCLUDE),--exclude='$(x)') ./ build/$(APP)/
	docker build --target test -t $(APP)-test .
	docker run --rm --user "$$(id -u):$$(id -g)" -e HOME=/tmp -v "$$PWD/build/$(APP)":/app -w /app \
		$(APP)-test composer install --no-dev --optimize-autoloader --no-interaction
	tar -czf build/$(APP).tar.gz -C build $(APP)
	@echo "Package written to build/$(APP).tar.gz"

dev-up:
	docker compose up -d

dev-down:
	docker compose down

dev-enable:
	# Docker bind-mounts custom_apps/fonzie, which auto-creates the custom_apps/
	# parent dir as root -- that leaves www-data unable to install other apps
	# (e.g. Contacts) into it. Fix ownership of the dir itself (not -R: fonzie/
	# is our host bind mount and must keep host-user ownership).
	docker compose exec --user root nextcloud chown www-data:www-data /var/www/html/custom_apps
	docker compose exec --user www-data nextcloud php occ app:enable $(APP)
