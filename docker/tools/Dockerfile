# Gate tooling that is not a PHP or Node package: the two scanners that ship
# as standalone binaries. Everything else a gate needs already lives in a
# container — PHP tools in `app` via composer, JS tools in `web` via pnpm.
#
# Built FROM the app's own base image so the PHP here is byte-identical to the
# PHP that serves the app. A scanner is allowed to disagree with the app; a
# type checker is not, and this image is where `bin/exercise.sh` and the PHP
# gates would drift if the base ever forked.
FROM dunglas/frankenphp:1.12-php8.4-alpine

# git: betterleaks scans history and the staged index, so it shells out to git.
# curl/tar: fetching the two binaries below, at build time rather than at run
# time, so a gate never depends on GitHub being reachable.
RUN apk add --no-cache git curl tar

# Both are pinned. Bump deliberately, never with a floating tag: a scanner that
# silently changes its rule set changes what the build refuses to accept.
ARG BETTERLEAKS_VERSION=1.8.1
ARG OPENGREP_VERSION=v1.27.1

# TARGETARCH comes from BuildKit and is amd64 or arm64. The two projects spell
# architectures differently, hence the mapping rather than a shared variable.
# Opengrep's musllinux build is the one that runs here: the manylinux asset is
# linked against glibc and dies on Alpine.
ARG TARGETARCH
RUN set -eux; \
    case "$TARGETARCH" in \
      amd64) betterleaks_arch=linux_x64;   opengrep_arch=x86 ;; \
      arm64) betterleaks_arch=linux_arm64; opengrep_arch=aarch64 ;; \
      *) echo "unsupported architecture: $TARGETARCH" >&2; exit 1 ;; \
    esac; \
    curl -fsSL "https://github.com/betterleaks/betterleaks/releases/download/v${BETTERLEAKS_VERSION}/betterleaks_${BETTERLEAKS_VERSION}_${betterleaks_arch}.tar.gz" \
      | tar -xz -C /usr/local/bin betterleaks; \
    curl -fsSL -o /usr/local/bin/opengrep \
      "https://github.com/opengrep/opengrep/releases/download/${OPENGREP_VERSION}/opengrep_musllinux_${opengrep_arch}"; \
    chmod +x /usr/local/bin/betterleaks /usr/local/bin/opengrep; \
    betterleaks version; \
    opengrep --version

WORKDIR /var/www/repo
