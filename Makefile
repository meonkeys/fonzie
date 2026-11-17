# The gold standard: if `make test` passes on your machine, the build is good.
# `make setup` needs the network once; after that, everything runs offline.
# FIXME ^ confirm

.PHONY: setup test

setup:
	composer install

test:
	composer test
