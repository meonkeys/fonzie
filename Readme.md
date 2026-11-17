# 🫧 NCT - nextcloud text

Receive and send SMS and MMS messages with your phone using Nextcloud.

## User guide

tbd - easy end-user setup instructions

## Developer guide

tbd - local build, code conventions, etc.

## To do

- [ ] MVP: working example of receiving & sending texts through Nextcloud web ui, via phone
    - [x] Android
        - [x] use [existing gateway app](https://github.com/capcom6/android-sms-gateway/)
            - [x] confirm project health/safety - looks ok
            - [x] choose: on-device API (local server). Don't use: sms-gate.app's server & FCS (public cloud server), self-hosted (private server)
        - [x] ~~new, android app (SMS/MMS/RCS looks complex)~~
    - [ ] Nextcloud
        - [ ] backend
        - [ ] vue UI
        - [ ] read (SMS/MMS/group) message
        - [ ] send (SMS/MMS/group) message
- [ ] normalize/smart-match phone numbers
- [ ] gracefully 

## Similar / previous / related work

- https://apps.nextcloud.com/apps/sms_relentless - requires an SMS/MMS enabled phone number acquired from Telnyx, Plivo, Twilio
- https://github.com/nerzhul/ncsms-android - dead for years
    - https://f-droid.org/packages/fr.unix_experience.owncloud_sms/ - v2.0.5 added Dec 23, 2018
- https://github.com/nextcloud/ocsms - dead for years
- https://github.com/eblah/nextcloud-messagevault - dead for years
- https://github.com/capcom6/android-sms-gateway/ - active, complex?, depends on their API server and FCM in some modes
