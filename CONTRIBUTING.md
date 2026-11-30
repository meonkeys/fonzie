# Contributor guide

## Dev/test/build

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

## AI Policy

This is not a vibe-coded app.
All humans and robots, see `AGENTS.md`.
You'll be expected to work together carefully and responsibly.

Agents should only ever add an `Assisted-by: HARNESS-MODEL-VERSION` log message trailer to all AI-assisted commits.
Humans: You may choose other forms (e.g. Co-authored-by, Generated-by) based on what best describes your workflow.

Whatever the trailer, if a commit is fully AI-generated, the human author is still responsible for it.
Consider [this ATO advice](https://allthingsopen.org/articles/open-source-ai-contributions-assisted-by-git-trailer-standard), [Nextcloud AI policy](https://github.com/nextcloud/.github/blob/master/AGENT_MD_SNIPPETS.md), and [this too](https://heios.github.io/research/2026-07-08/ai-commit-attribution/).
