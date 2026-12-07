# 🦈 Fonzie

View, receive, and send SMS and MMS messages with an existing mobile phone+plan using Nextcloud.

> [!TIP]
> This works well, but it is clunky to install. Wait for it to enter app stores if you don't want to sideload / install by hand.

![](screenshot.webp)

*Fonzie: Because SMS jumped the shark long ago*

## Features

- Nextcloud app works with Mobile app.
- Mobile app is Android-only.
- One-way network traffic from Phone to Nextcloud for sending and receiving messages. Send: http post, receive: long poll.
- No dependency on Google (or other) services.
- Does not work with RCS.
- Android app is lightweight and battery-friendly.
- Supports group texts.
- Phone is source of truth for message data, including message read status.
- Nextcloud Contacts is source of truth for mapping names to phone numbers.
- Fonzie is a tool, not a source of truth.
- Reaction messages (`Joe Emphasized "thank you"`) are converted to emoji reaction icons.

## User guide

### Setup

#### Nextcloud app

This is developer-centric for now.
If this app is added to the [Nextcloud app store](https://apps.nextcloud.com), install & update will work like other apps in the store.

1. run `just package`
1. copy tarball to server
1. explode the tarball in a server app folder
1. on server, run `occ app:enable fonzie`

#### Mobile app

This is developer-centric for now.
If this app is added to F-Droid, install & update will work like other apps in F-Droid.

1. run `just apk`
1. sideload Fonzie android app on phone: `adb install -r android/app/build/outputs/apk/debug/app-debug.apk`
1. start Fonzie on phone, log in

### Usage

Open `https://NEXTCLOUD_SERVER/apps/fonzie/`.

Fonzie pulls messages from the phone while you have it open.

Conversations are labelled with a name from your Nextcloud contacts when a phone number matches.

### Update

#### Nextcloud app

1. run `just package`
1. copy tarball to server
1. delete exploded app folder on server if it exists
1. explode new-version tarball on server
1. run `occ upgrade`

#### Mobile app

Same as [Setup → Mobile app, above](#mobile-app).

## Copyright and license

Copyright ©2026 [Adam Monsen](https://adammonsen.com)

License: AGPL v3 or later (see COPYING).
