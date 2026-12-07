# SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
# SPDX-License-Identifier: AGPL-3.0-or-later

# The gold standard: if `just test` passes on your machine, the build is good.
# `just setup` needs the network once (docker pulls + composer/npm installs);
# after that, everything runs offline.

app := "fonzie"

# Run containers as the host user so files written into the bind-mounted
# repo (composer/, node_modules/) aren't owned by root. HOME=/tmp gives
# psalm/npm a writable cache dir.
run := 'docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD":/app -w /app/nextcloud'

# Gradle's cache and the debug signing key live in android/.home so they
# survive between runs (and builds work offline). Java ignores $HOME, so
# each tool gets its own variable.
android_run := 'docker run --rm --user "$(id -u):$(id -g)" -v "$PWD":/app -w /app/android -e GRADLE_USER_HOME=/app/android/.home/gradle -e ANDROID_USER_HOME=/app/android/.home/android'
gradle := android_run + " " + app + "-android gradle --no-daemon --quiet"

# The release key must outlive this repo checkout: losing it means users
# can't update without uninstalling. Back it up.
keystore := env("KEYSTORE", home_directory() / ".android/fonzie-release.jks")

# Both apps share one version. Each keeps it in its native file (F-Droid and
# Nextcloud read those directly); `just bump` changes both, `just test` checks.
version := `sed -n 's/.*versionName = "\(.*\)"/\1/p' android/app/build.gradle.kts`
version_code := `sed -n 's/.*versionCode = \([0-9]*\).*/\1/p' android/app/build.gradle.kts`
nextcloud_version := `sed -n 's|.*<version>\(.*\)</version>.*|\1|p' nextcloud/appinfo/info.xml`

# List recipes
default:
    @just --list --unsorted

# One-time: build images, get dependencies (needs network)
setup:
    docker build --target test -t {{app}}-test .
    {{run}} {{app}}-test composer install
    docker build --target assets -t {{app}}-assets .
    {{run}} {{app}}-assets npm clean-install
    docker build --target android -t {{app}}-android .
    {{gradle}} assembleDebug

# Run all tests
test: test-version test-php test-js test-android

test-version:
    @test "{{version}}" = "{{nextcloud_version}}" || { echo "Version mismatch: android {{version}}, nextcloud {{nextcloud_version}}"; exit 1; }

test-php:
    {{run}} {{app}}-test composer/bin/phpunit

test-js:
    {{run}} {{app}}-assets node --test 'tests/js/**/*.test.mjs'

test-android:
    {{gradle}} testDebugUnitTest

# cs = coding standards
# Check syntax, coding standards, and types
lint:
    {{run}} {{app}}-test composer lint:lint
    {{run}} {{app}}-test composer cs:check
    {{run}} {{app}}-test composer/bin/psalm.phar --threads=1 --no-diff

# Fix coding standards violations
cs-fix:
    {{run}} {{app}}-test composer cs:fix

# Build the web UI
assets:
    {{run}} {{app}}-assets npm run build

# Builds an unsigned app tarball for manual install on a real Nextcloud
# server (Apps > upload). Vendors production-only PHP deps fresh (the repo's
# own composer/ has dev tooling like psalm/phpunit that shouldn't ship).
# Build Nextcloud app tarball
package: assets
    rm -rf build/{{app}} build/{{app}}.tar.gz
    mkdir -p build/{{app}}
    cd nextcloud && cp -r appinfo img js lib templates composer.json composer.lock ../build/{{app}}/
    cp COPYING build/{{app}}/
    docker build --target test -t {{app}}-test .
    docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$PWD/build/{{app}}":/app -w /app \
        {{app}}-test composer install --no-dev --optimize-autoloader --no-interaction
    tar -czf build/{{app}}.tar.gz -C build {{app}}
    @echo "Package written to build/{{app}}.tar.gz"

# Build debug-signed mobile app
apk:
    {{gradle}} assembleDebug
    @echo "APK written to android/app/build/outputs/apk/debug/app-debug.apk"
    @echo "Install with: adb install -r android/app/build/outputs/apk/debug/app-debug.apk"

# Set both apps' version and increment Android's versionCode
bump new_version:
    sed -i 's|<version>.*</version>|<version>{{new_version}}</version>|' nextcloud/appinfo/info.xml
    sed -i 's/versionName = ".*"/versionName = "{{new_version}}"/' android/app/build.gradle.kts
    sed -i "s/versionCode = {{version_code}}/versionCode = $(( {{version_code}} + 1 ))/" android/app/build.gradle.kts
    @echo "Now write android/fastlane/metadata/android/en-US/changelogs/$(( {{version_code}} + 1 )).txt"

# One-time: create the release signing key (prompts for a password)
keystore:
    @test ! -e "{{keystore}}" || { echo "{{keystore}} already exists"; exit 1; }
    mkdir -p "{{parent_directory(keystore)}}"
    docker run --rm -it --user "$(id -u):$(id -g)" -v "{{parent_directory(keystore)}}":/keys {{app}}-android \
        keytool -genkeypair -keystore /keys/{{file_name(keystore)}} -alias fonzie \
        -keyalg RSA -keysize 4096 -validity 36500 -dname "CN=Fonzie"

# Signed phone app for publishing (F-Droid checks its own build matches this).
# Needs FONZIE_KEYSTORE_PASSWORD in the environment.
# Build signed mobile app for publishing
release:
    @test -f "{{keystore}}" || { echo "No keystore at {{keystore}}. Run: just keystore"; exit 1; }
    @printenv FONZIE_KEYSTORE_PASSWORD > /dev/null || { echo "Set FONZIE_KEYSTORE_PASSWORD"; exit 1; }
    {{android_run}} -v "{{keystore}}":/keystore.jks:ro \
        -e FONZIE_KEYSTORE=/keystore.jks -e FONZIE_KEYSTORE_PASSWORD \
        {{app}}-android gradle --no-daemon --quiet assembleRelease
    mkdir -p build
    cp android/app/build/outputs/apk/release/app-release.apk build/{{app}}-{{version}}.apk
    @echo "APK written to build/{{app}}-{{version}}.apk"

# Needs python3 and rsvg-convert (librsvg) on the host.
# Regenerate launcher + F-Droid store icons from android/icon.svg
icon:
    python3 android/icon.py \
        | rsvg-convert -w 512 -h 512 -o android/fastlane/metadata/android/en-US/images/icon.png

# Start a throwaway Nextcloud at localhost:8080 (admin/admin)
dev-up:
    docker compose up -d

# Stop the dev Nextcloud
dev-down:
    docker compose down

# Docker bind-mounts custom_apps/fonzie, which auto-creates the custom_apps/
# parent dir as root -- that leaves www-data unable to install other apps
# (e.g. Contacts) into it. Fix ownership of the dir itself (not -R: fonzie/
# is our host bind mount and must keep host-user ownership).
# Enable Fonzie in the dev Nextcloud
dev-enable:
    docker compose exec --user root nextcloud chown www-data:www-data /var/www/html/custom_apps
    docker compose exec --user www-data nextcloud php occ app:enable {{app}}
