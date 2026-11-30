# other stuff

## TO DO

- [ ] simplify/automate contacts handling
- [ ] improve UI. make it more like Files/etc. w/rounded main content area and collapsible left nav
- [ ] add buttons/menus in lower left, like Files/etc.
- [ ] nextcloud notifications for new messages
- [ ] simplify initial config: add a personal/user settings page where user can enter secrets (and guide/redirect them to it)
- [ ] auto-delete messages... some/all manually? all but most recent *n* messages? all older than last *n* days?
- [ ] ensure `app:disable` cleans up leftover detritus (stuff stored in db, user contacts cache, webhook)
- [ ] display sent message status (delivered/read, if/as available) -- check marks in lower-right, right of message timestamp
- [ ] review [tutorials/best practices](https://nextcloud.com/developer/#tutorials)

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
