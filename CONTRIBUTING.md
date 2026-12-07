# Contributor guide

## How to get code in

- No "drive-by" patches. Plan to stick around for a bit.
- For anything besides a very small bug fix, email the lead developer first and make sure they want your patch.

## Dev/test/build

Everything runs in Docker, no local PHP/Nextcloud/Node install needed.
You need [Docker](https://docs.docker.com/engine/install/) and [just](https://just.systems) (`apt install just`).
Run `just` to list all recipes.

```
just setup      # one-time: build images, get dependencies (needs network)
just test       # run all tests
just dev-up     # start a throwaway Nextcloud instance at localhost:8080 (admin/admin)
just dev-enable # enable the Fonzie app in that instance
just dev-down   # stop container(s)
just package    # build Nextcloud app tarball
just apk        # build mobile app
```

`just dev-up` takes a few minutes.
Watch `docker compose logs -f` and wait for the install to finish before trying `just dev-enable`.

If the mobile app gets a 400 error on login, you may have to do something like this:

```bash
docker compose exec nextcloud php occ config:system:set trusted_domains 1 --value=NEXTCLOUD_SERVER_IP_OR_HOSTNAME
```

## Releasing

One tag (`vX.Y.Z`) releases both apps.
F-Droid builds the phone app from the tag and publishes it only if its build matches our signed APK byte for byte ([reproducible builds](https://f-droid.org/docs/Reproducible_Builds/)).

One-time: `just keystore`, then back up the keystore file and its password.
Lose either and phone users must uninstall to update.

1. Bump `versionName` and `versionCode` in `android/app/build.gradle.kts` and `<version>` in `appinfo/info.xml`.
1. Add `android/fastlane/metadata/android/en-US/changelogs/VERSIONCODE.txt` (500 characters max).
1. Commit, tag `vX.Y.Z`, push the commit and tag.
1. From a clean checkout of the tag, `just release`.
1. Attach `build/fonzie-X.Y.Z.apk` to a GitHub release named `vX.Y.Z`.

## AI Policy

This is not a vibe-coded app.
All humans and robots, see `AGENTS.md`.
You'll be expected to work together carefully and responsibly.

Agents should only ever add an `Assisted-by: HARNESS-MODEL-VERSION` log message trailer to all AI-assisted commits.
Humans: You may choose other forms (e.g. Co-authored-by, Generated-by) based on what best describes your workflow.

Whatever the trailer, if a commit is fully AI-generated, the human author is still responsible for it.
Consider [this ATO advice](https://allthingsopen.org/articles/open-source-ai-contributions-assisted-by-git-trailer-standard), [Nextcloud AI policy](https://github.com/nextcloud/.github/blob/master/AGENT_MD_SNIPPETS.md), and [this too](https://heios.github.io/research/2026-07-08/ai-commit-attribution/).
