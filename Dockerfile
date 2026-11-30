# SPDX-FileCopyrightText: 2026 Adam Monsen <haircut@gmail.com>
# SPDX-License-Identifier: AGPL-3.0-or-later

# Same PHP version/extensions Nextcloud itself needs, so there is no second
# PHP version to keep in sync.
FROM nextcloud:34 AS test
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /app
ENTRYPOINT []

FROM node:24 AS assets
WORKDIR /app

# Gradle is installed here (not via the usual wrapper) so no wrapper jar needs
# to live in the repo. The SDK is read-only at runtime: everything a build
# needs must be installed now.
FROM eclipse-temurin:25-jdk AS android
ARG CMDLINE_TOOLS=16111833
ARG GRADLE=9.9.3
ENV ANDROID_HOME=/opt/android-sdk
ENV PATH=/opt/gradle/bin:$ANDROID_HOME/cmdline-tools/latest/bin:$PATH
RUN apt-get update && apt-get install -y --no-install-recommends unzip curl && rm -rf /var/lib/apt/lists/* \
	&& curl -fsSL -o /tmp/tools.zip https://dl.google.com/android/repository/commandlinetools-linux-${CMDLINE_TOOLS}_latest.zip \
	&& mkdir -p $ANDROID_HOME/cmdline-tools && unzip -q /tmp/tools.zip -d $ANDROID_HOME/cmdline-tools \
	&& mv $ANDROID_HOME/cmdline-tools/cmdline-tools $ANDROID_HOME/cmdline-tools/latest \
	&& curl -fsSL -o /tmp/gradle.zip https://services.gradle.org/distributions/gradle-${GRADLE}-bin.zip \
	&& unzip -q /tmp/gradle.zip -d /opt && mv /opt/gradle-${GRADLE} /opt/gradle \
	&& rm /tmp/*.zip \
	&& yes | sdkmanager --licenses > /dev/null \
	&& sdkmanager "platforms;android-36" "build-tools;36.0.0" "platform-tools"
WORKDIR /app
