.PHONY: all tidy copy-gomod build test

PHP_SRC ?= ./php-src
BREW_LIB_PATH ?= /home/linuxbrew/.linuxbrew/lib/

CGO_CFLAGS := -D_GNU_SOURCE $(shell php-config --includes)
CGO_LDFLAGS := $(shell php-config --ldflags) $(shell php-config --libs) -L$(BREW_LIB_PATH) -L/usr/lib -Wl,-rpath,$(BREW_LIB_PATH)

all: build

tidy:
	go mod tidy

gen-stubs:
	GEN_STUB_SCRIPT=$(PHP_SRC)/build/gen_stub.php frankenphp extension-init qrcode.go

build: tidy copy-gomod
	CGO_ENABLED=1 \
	XCADDY_GO_BUILD_FLAGS="-tags=nobadger,nomysql,nopgx" \
	CGO_CFLAGS="$(CGO_CFLAGS)" \
	CGO_LDFLAGS="$(CGO_LDFLAGS)" \
	xcaddy build \
		--output frankenphp \
		--with github.com/ueffel/caddy-brotli \
		--with github.com/dunglas/frankenphp/caddy \
		--with github.com/soyuka/php-go-qrcode=.

test:
	./frankenphp php-cli ./vendor/bin/phpunit Tests/QrCodeTest.php
