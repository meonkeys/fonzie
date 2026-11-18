# 🫧 NCT - nextcloud text

Receive and send SMS and MMS messages with your Android phone using Nextcloud.

Requires [🚀 SMS Gateway for Android™](https://docs.sms-gate.app) installed on an Android phone.

## User guide

### Setup

1. install [SMSGate](https://github.com/capcom6/android-sms-gateway) on phone
1. in SMSGate app
    1. touch "START SERVICE" so app will start capturing SMS messages
    1. toggle "Local server" on for easy local API access (⚠️ warning: **unencrypted**)
1. add secrets to Nextcloud:
    ```
    occ config:app:set nct gateway_url --value="http://<phone-ip>:8080"
    occ config:app:set nct gateway_login --value="<login>"
    occ config:app:set nct gateway_password --value="<password>"
    ```
1. install NCT on Nextcloud server

### Usage

1. open NCT app
1. send & receive messages

## Developer guide

### Dev/test/build

Everything runs in Docker, no local PHP/Nextcloud/Node install needed.

```
make setup      # one-time: build images, composer install, npm ci (needs network)
make test       # run phpunit
make assets     # build the Vue UI (webpack)
make dev-up     # start a throwaway Nextcloud instance at localhost:8080 (admin/admin)
make dev-enable # enable the nct app in that instance
make dev-down   # stop it
```

Then set the gateway secrets (see Setup above) and open `http://localhost:8080/apps/nct/`.

### Philosophy

This is not a vibe-coded app.
See `AGENTS.md` -- this is for humans too.

If/when using AI, add an `Assisted-By: HARNESS-MODEL-VERSION` commit log message trailer. Other forms are OK as appropriate--your call as to what best describes your workflow. If it is fully AI-generated, you (a human) are still responsible for it! Consider [this ATO advice](https://allthingsopen.org/articles/open-source-ai-contributions-assisted-by-git-trailer-standard) and [this too](https://heios.github.io/research/2026-07-08/ai-commit-attribution/).

## To do

- [x] MVP: working example of receiving & sending texts through Nextcloud web ui, via phone
    - [x] Android
        - [x] use [existing gateway app](https://github.com/capcom6/android-sms-gateway/)
            - [x] confirm project health/safety - looks ok
            - [x] choose: on-device API (local server). Don't use: sms-gate.app's server & FCS (public cloud server), self-hosted (private server)
        - [x] ~~new, android app (SMS/MMS/RCS looks complex)~~
    - [x] Nextcloud
        - [x] backend
        - [x] vue UI
        - [x] read SMS (no MMS/group yet)
        - [x] send SMS (no MMS/group yet)
- [ ] implement send message
- [ ] display sent messages
- [ ] MMS support
- [ ] group messages
- [ ] normalize/smart-match phone numbers
- [ ] match phone numbers with nextcloud contacts

## Copyright and license

Copyright ©2026 [Adam Monsen](https://adammonsen.com)

License: AGPL v3 or later (see COPYING).

## Similar / previous / related work

- https://apps.nextcloud.com/apps/sms_relentless - requires an SMS/MMS enabled phone number acquired from Telnyx, Plivo, Twilio
- https://github.com/nerzhul/ncsms-android - dead for years
    - https://f-droid.org/packages/fr.unix_experience.owncloud_sms/ - v2.0.5 added Dec 23, 2018
- https://github.com/nextcloud/ocsms - dead for years
- https://github.com/eblah/nextcloud-messagevault - dead for years
- https://github.com/capcom6/android-sms-gateway/ - active, complex?, depends on their API server and FCM in some modes
