# 📬 Fonzie - because SMS jumped the shark long ago

View, receive, and send SMS and MMS messages with an existing Android phone+plan using Nextcloud.

Fonzie requires 1-way access from your phone to your Nextcloud.

![](screenshot.webp)

## User guide

### Setup

1. run `make package`
1. copy tarball to server
1. explode the tarball in a server app folder
1. on server, run `occ app:enable fonzie`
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

### Update Fonzie app on Nextcloud server

1. run `make package`
1. copy tarball to server
1. delete exploded app folder on server if it exists
1. explode new-version tarball on server
1. run `occ upgrade`

This is developer-centric for now.
If this app is added to the [Nextcloud app store](https://apps.nextcloud.com), install & update will work like other apps in the store.

## Developer guide

### Dev/test/build

Everything runs in Docker, no local PHP/Nextcloud/Node install needed.

```
make setup      # one-time: build images, get dependencies (needs network)
make test       # run all tests
make dev-up     # start a throwaway Nextcloud instance at localhost:8080 (admin/admin)
make dev-enable # enable the Fonzie app in that instance
make dev-down   # stop container(s)
make package    # build Nextcloud app tarball
make apk        # build mobile app
```

### AI Policy

This is not a vibe-coded app.
All humans and robots, see `AGENTS.md`.
You'll be expected to work together carefully and responsibly.

Agents should only ever add an `Assisted-by: HARNESS-MODEL-VERSION` log message trailer to all AI-assisted commits.
Humans: You may choose other forms (e.g. Co-authored-by, Generated-by) based on what best describes your workflow.

Whatever the trailer, if a commit is fully AI-generated, the human author is still responsible for it.
Consider [this ATO advice](https://allthingsopen.org/articles/open-source-ai-contributions-assisted-by-git-trailer-standard), [Nextcloud AI policy](https://github.com/nextcloud/.github/blob/master/AGENT_MD_SNIPPETS.md), and [this too](https://heios.github.io/research/2026-07-08/ai-commit-attribution/).

## To do

- [ ] simplify/automate contacts handling
- [ ] improve UI. make it more like Files/etc. w/rounded main content area and collapsible left nav
- [ ] add buttons/menus in lower left, like Files/etc.
- [ ] nextcloud notifications for new messages
- [ ] simplify initial config: add a personal/user settings page where user can enter secrets (and guide/redirect them to it)
- [ ] auto-delete messages... some/all manually? all but most recent *n* messages? all older than last *n* days?
- [ ] ensure `app:disable` cleans up leftover detritus (stuff stored in db, user contacts cache, webhook)
- [ ] display sent message status (delivered/read, if/as available) -- check marks in lower-right, right of message timestamp
- [ ] review [tutorials/best practices](https://nextcloud.com/developer/#tutorials)

## Copyright and license

Copyright ©2026 [Adam Monsen](https://adammonsen.com)

License: AGPL v3 or later (see COPYING).

## Other stuff to check out / ideas

- Related work
    - https://apps.nextcloud.com/apps/sms_relentless - requires an SMS/MMS enabled phone number acquired from Telnyx, Plivo, Twilio
    - https://github.com/nerzhul/ncsms-android - abandoned
        - https://f-droid.org/packages/fr.unix_experience.owncloud_sms/ - v2.0.5 added Dec 23, 2018
    - https://github.com/nextcloud/ocsms - abandoned
    - https://github.com/eblah/nextcloud-messagevault - abandoned
    - https://github.com/bogkonstantin/android_income_sms_gateway_webhook - abandoned?
        - https://f-droid.org/packages/tech.bogomolov.incomingsmsgateway/ - v2.4.0 added Jun 11, 2026
- [patch: SMSGate without Firebase Cloud Messaging](https://github.com/capcom6/android-sms-gateway/pull/481) (WIP as of 2026-11-18)
- [issue: get SMSGate on F-Droid](https://github.com/capcom6/android-sms-gateway/issues/165) (WIP as of 2026-11-18)
- [discussion: SMSGate sync sent messages](https://github.com/capcom6/android-sms-gateway/discussions/497) (will accept PR)
- [discussion: SMSGate group chat support](https://github.com/capcom6/android-sms-gateway/discussions/496) (no plans to implement)
- if you just want to be able to write text messages with a keyboard, consider pairing a bluetooth keyboard with your phone
- Instead of having its own UI, maybe this app should instead integrate with Nextcloud Talk. It could add a new chat for every SMS/MMS conversation.
