# Lab image: PHP-FPM + ImageMagick + Imagick + Ghostscript on a distribution with a published fix.
ARG PHP_IMAGE=php:8.4-fpm-trixie
FROM ${PHP_IMAGE}

RUN apt-get update && apt-get install -y --no-install-recommends \
        imagemagick libmagickwand-dev ghostscript file strace ca-certificates \
        $PHPIZE_DEPS \
    && printf '\n' | pecl install imagick \
    && docker-php-ext-enable imagick \
    && apt-get purge -y --auto-remove $PHPIZE_DEPS \
    && rm -rf /var/lib/apt/lists/* /tmp/pear

# App code lives apart from writable data. Uploads/thumbs/markers are tmpfs mounts (see compose).
COPY app/    /srv/app/
COPY poc/    /srv/poc/
COPY tests/  /srv/tests/
COPY poc/simulation/ /opt/lab/sim/
COPY lab/imagemagick-policy.xml            /opt/lab/policy/hardened.xml
COPY lab/imagemagick-policy-permissive.xml /opt/lab/policy/permissive.xml

ARG IM_POLICY=hardened
# Policy location differs by ImageMagick major version; install the hardened one at whichever exists.
RUN for d in /etc/ImageMagick-7 /etc/ImageMagick-6; do \
      [ -d "$d" ] && cp /opt/lab/policy/${IM_POLICY}.xml "$d/policy.xml"; \
    done; \
    chmod 0755 /opt/lab/sim/*.sh /srv/poc/*.sh /srv/tests/*/*.sh 2>/dev/null || true; \
    mkdir -p /var/log/lab && chown 33:33 /var/log/lab

RUN bash /srv/poc/simulation/make_fixtures.sh /srv/fixtures >/dev/null && chmod -R a+rX /srv/fixtures

USER 33:33
WORKDIR /srv/app
