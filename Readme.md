# 🦈 Fonzie

View, receive, and send SMS and MMS messages with an existing mobile phone+plan using Nextcloud.

> [!CAUTION]
> This is pre-alpha software. It might work or it might break. You may lose data.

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

## User guide

### Setup

#### Nextcloud app

This is developer-centric for now (during pre-alpha).
If this app is added to the [Nextcloud app store](https://apps.nextcloud.com), install & update will work like other apps in the store.

1. run `make package`
1. copy tarball to server
1. explode the tarball in a server app folder
1. on server, run `occ app:enable fonzie`

#### Mobile app

This is developer-centric for now (during pre-alpha).
If this app is added to F-Droid, install & update will work like other apps in F-Droid.

1. run `make apk`
1. sideload Fonzie android app on phone: `adb install -r android/app/build/outputs/apk/debug/app-debug.apk`
1. start Fonzie on phone, log in

### Usage

Open `https://NEXTCLOUD_SERVER/apps/fonzie/`.

Fonzie pulls messages from the phone while you have it open.

Conversations are labelled with a contact name if one matches, via a cache you refresh on demand (it won't pick up contact changes on its own):
```
occ fonzie:refresh-contacts <nextcloud-username>
```
To check what's actually cached (the value is lazy-loaded, so `occ config:app:get`/`user:setting` can't see it):
```
occ fonzie:inspect-contacts-cache <nextcloud-username>
```

### Update

#### Nextcloud app

1. run `make package`
1. copy tarball to server
1. delete exploded app folder on server if it exists
1. explode new-version tarball on server
1. run `occ upgrade`

#### Mobile app

Same as [Setup → Mobile app, above](#mobile-app).

## Copyright and license

Copyright ©2026 [Adam Monsen](https://adammonsen.com)

License: AGPL v3 or later (see COPYING).
