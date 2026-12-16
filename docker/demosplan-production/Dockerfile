# due to BSI SYS.1.6.A6 we need to use excplicit versions
#
# Shared base for the build and fpm stages. Do not source PHP from packages.sury.org: its php-fpm
# has DNS telemetry compiled in (telemetry.sury.org:53) with no opt-out.
FROM php:8.4.28-fpm-bookworm AS php-base

# Extensions that are not already compiled into the base image.
COPY --link --from=mlocati/php-extension-installer:2.11.17 /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions \
        apcu excimer exif gd intl opcache pcntl pdo_mysql sockets zip \
    && rm -f /usr/local/bin/install-php-extensions \
# The base image ships only php.ini templates; without this display_errors defaults to On.
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
# client/fe/config/projectConfig.js spawns a hardcoded /usr/bin/php and exits 0 when that fails,
# silently producing an image without frontend assets.
    && ln -s /usr/local/bin/php /usr/bin/php

# Dependency installation, shared by the asset build and the SBOM generation.
FROM php-base AS deps

# Build dependencies; PHP comes from the base image
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt/lists,sharing=locked \
    apt-get update -y \
    && apt-get --no-install-recommends install acl bind9-host ca-certificates curl  \
    gettext-base npm unzip -y \
    && mkdir -p /opt/uploads
COPY --link --from=composer:2.10.3 /usr/bin/composer /usr/bin/composer

ARG PROJECT_NAME
ARG BUILD_MODE=prod
ARG COMMIT_SHA_CORE=""
ARG COMMIT_SHA_PROJECT=""
# ENV vars needs to be set to build the assets
ENV PROJECT_PREFIX=$PROJECT_NAME \
    EXTERNAL_LINK_DIPLAN_COCKPIT=http://temporary.de \
    EXTERNAL_LINK_DIPLAN_PORTAL=http://temporary.de \
    BUILD_MODE=$BUILD_MODE \
    TZ=Europe/Berlin

# Setup timezone
RUN ln -snf /usr/share/zoneinfo/"$TZ" /etc/localtime && echo "$TZ"> /etc/timezone
# Single conf.d for every SAPI; FPM-only overrides live in php-fpm_www.conf.
COPY --link zzz-dplan.ini /usr/local/etc/php/conf.d/zzz-dplan.ini

RUN --mount=type=cache,target=/root/.npm,sharing=locked \
    --mount=type=cache,target=/var/www/.cache,sharing=locked \
    npm install --ignore-scripts -g n && \
# Install specific node version first \
    n 24.22.1 && \
    npm install --ignore-scripts -g corepack && \
    corepack enable && yarn set version 4.2.2

WORKDIR /srv/www

RUN mkdir -p /opt/uploads && \
    mkdir /opt/config && \
    mkdir /srv/www/vendor && \
    mkdir -p /srv/www/client/js/generated && \
    mkdir -p /srv/www/tmp && \
    chown -R www-data:www-data /opt/uploads && \
    chown -R www-data:www-data /srv/www/client/js/generated && \
    chown -R www-data:www-data /opt/config && \
    chown -R www-data:www-data /srv/www && \
    mkdir -p /srv/www/projects/$PROJECT_NAME/app/config && \
# asset build only needs the parameters.yml without content \
    echo "parameters:" > /srv/www/projects/$PROJECT_NAME/app/config/parameters.yml

USER www-data
WORKDIR /srv/www
# Install composer and yarn before copying the project files to make use of the docker cache.
# No --link: would rebase /srv/www to root:root and break the prior chown to www-data, so the
# yarn install in the next RUN cannot mkdir /srv/www/node_modules.
COPY composer.json composer.lock package.json yarn.lock .yarnrc.yml ./
# do not use --no-scripts, as we do not need all the aws stuff
RUN --mount=type=secret,id=ado,env=ADO_NPM_AUTH_IDENT,required=false \
    --mount=type=cache,target=/var/www/.composer/cache,uid=33,gid=33,sharing=locked \
    --mount=type=cache,target=/var/www/.yarn,uid=33,gid=33,sharing=locked \
    --mount=type=cache,target=/var/www/.cache,uid=33,gid=33,sharing=locked \
    if [ "$BUILD_MODE" = "dev" ]; then \
        composer install -o --prefer-dist --no-progress; \
    else \
        composer install -o --prefer-dist --no-dev --no-progress; \
    fi && \
    YARN_ENABLE_SCRIPTS=false yarn install --immutable && \
    yarn cache clean && \
    rm -rf /srv/www/.cache/*

# SBOM stages. The fpm stage pulls their output in with COPY --from, so buildkit regenerates them
# only when the lockfiles deps copied in change.
FROM deps AS sbom-php

# build.sh passes the image version; the context carries no .git for composer to derive one from.
ARG SBOM_MC_VERSION=0.0.0
# The generator is not a project dependency: installed globally it stays out of the vendor the SBOM
# describes. Pinned, so an upstream release cannot change the SBOM without a commit.
RUN --mount=type=cache,target=/var/www/.composer/cache,uid=33,gid=33,sharing=locked \
# composer global writes into COMPOSER_HOME, which the cache mount leaves owned by root \
    export COMPOSER_HOME=/tmp/composer-global \
        COMPOSER_CACHE_DIR=/var/www/.composer/cache && \
# sys_temp_dir from zzz-dplan.ini points into the source tree, which this stage does not carry \
    mkdir -p /srv/www/var/tmp /tmp/sbom && \
    composer global config --no-plugins allow-plugins.cyclonedx/cyclonedx-php-composer true && \
    composer global require --no-progress --no-scripts \
        cyclonedx/cyclonedx-php-composer:6.2.0 && \
    composer CycloneDX:make-sbom \
        --output-format=JSON \
        --output-file=/tmp/sbom/sbom-php.cdx.json \
        --spec-version=1.5 \
        --mc-version="$SBOM_MC_VERSION" \
        --omit=dev \
        --validate

FROM deps AS sbom-js

# package.json, yarn.lock and node_modules come from deps; only the filter is missing
COPY sbom-prod-filter.php ./
RUN --mount=type=cache,target=/var/www/.npm,uid=33,gid=33,sharing=locked \
    --mount=type=cache,target=/var/www/.cache,uid=33,gid=33,sharing=locked \
    mkdir -p /tmp/sbom && \
# cdxgen picks up every yarn.lock under the tree; this one is dropped from the image in the build stage \
    rm -f /srv/www/vendor/cebe/php-openapi/yarn.lock /srv/www/vendor/cebe/php-openapi/package.json && \
# npx resolves the dependency tree without a lockfile, so no install script gets to run \
    npx --yes --ignore-scripts @cyclonedx/cdxgen@12.8.4 \
        -t yarn \
        -o /tmp/sbom/sbom-js.cdx.json \
        --spec-version 1.5 \
        --validate && \
# cdxgen reports dev dependencies too, drop them to match the composer side \
    php sbom-prod-filter.php /tmp/sbom/sbom-js.cdx.json package.json

FROM deps AS build

USER root
# No --link: must preserve www-data ownership of /srv/www set above so subsequent www-data RUN
# steps can write into it.
COPY . /srv/www

# Remove app_dev.php in production mode
RUN if [ "$BUILD_MODE" = "prod" ]; then \
        rm -f /srv/www/public/app_dev.php; \
    fi

# set permissions needed during build
RUN mkdir -p /srv/www/public/js && \
    mkdir -p /srv/www/public/fonts && \
    mkdir -p /srv/www/public/img && \
    mkdir -p /srv/www/public/video && \
    mkdir -p /srv/www/var/cache && \
    mkdir -p /srv/www/var/log && \
    mkdir -p /srv/www/var/certs && \
    mkdir -p /srv/www/var/tmp && \
    mkdir -p /srv/www/client/css/generated && \
    chown -R www-data /srv/www/public && \
    chown -R www-data /srv/www/var/cache && \
    chown -R www-data /srv/www/var/log && \
    chown -R www-data /srv/www/var/certs && \
    chown -R www-data /srv/www/var/tmp && \
    chown -R www-data /srv/www/client/css/generated && \
    if [ -d /srv/www/addonZipsDeploy ]; then chown -R www-data /srv/www/addonZipsDeploy; fi && \
# define doctrine in memory database for the asset build \
    mv /srv/www/config/packages/doctrine.yaml /tmp/doctrine.yaml
# No --link: writes into /srv/www subpaths; --link would rebase /srv/www metadata and break
# www-data write access needed by the asset-build RUN below (e.g. rm -rf /srv/www/node_modules).
COPY doctrine_inmemory.yaml /srv/www/config/packages/doctrine.yaml
COPY parameters_build.yml /srv/www/projects/$PROJECT_NAME/app/config/parameters.yml

USER www-data
# mount .env.local as a secret to ensure that addons can be installed while keeping the layer clean.
# The install commands' exit codes are unreliable (cache removed mid-run, autoinstall always succeeds),
# so they are ignored and verify-addons.php checks the installed addons against addons.yml instead.
RUN --mount=type=secret,id=envlocal,target=/srv/www/.env.local,uid=33 \
    --mount=type=secret,id=ado,env=ADO_NPM_AUTH_IDENT,required=false \
    --mount=type=cache,target=/var/www/.composer/cache,uid=33,gid=33,sharing=locked \
    --mount=type=cache,target=/var/www/.yarn,uid=33,gid=33,sharing=locked \
    --mount=type=cache,target=/var/www/.cache,uid=33,gid=33,sharing=locked \
    if [ -d /srv/www/addonZipsDeploy ] && ls /srv/www/addonZipsDeploy/*.zip >/dev/null 2>&1; then \
        for zip in /srv/www/addonZipsDeploy/*.zip; do \
            ACTIVE_PROJECT=$PROJECT_NAME bin/console dplan:addon:install "$zip" -e ${BUILD_MODE} --no-debug --skip-frontend-build || true; \
        done; \
    else \
        ACTIVE_PROJECT=$PROJECT_NAME bin/console dplan:addon:autoinstall -e ${BUILD_MODE} --no-debug || true; \
        php verify-addons.php "$PROJECT_NAME"; \
    fi && \
    if [ "$BUILD_MODE" = "dev" ]; then \
        ./fe build $PROJECT_NAME; \
    else \
        ./fe build $PROJECT_NAME --prod; \
    fi && \
    rm -rf /srv/www/node_modules && \
    rm -rf /srv/www/addons/cache/*/node_modules && \
    rm -rf /srv/www/addonZips && \
    rm -rf /srv/www/addonZipsDeploy && \
    rm -rf /srv/www/.cache

USER root
RUN mv /tmp/doctrine.yaml /srv/www/config/packages/doctrine.yaml
# No --link: keep consistent with other COPY-into-prepared-dirs in this stage; /opt/config was
# chown'd to www-data above and --link would flip it back to root:root.
COPY projects/$PROJECT_NAME/app/config/parameters_docker.yml /opt/config/parameters.yml

RUN rm /srv/www/projects/$PROJECT_NAME/app/config/parameters.yml && \
    ln -s /opt/config/parameters.yml /srv/www/projects/$PROJECT_NAME/app/config/parameters.yml && \
    touch /opt/config/.env.local && \
    ln -s /opt/config/.env.local /srv/www/.env.local && \
    mkdir -p /srv/www/public/uploads/files && \
    chmod -R 775 /srv/www/public/uploads && \
    mkdir -p /opt/uploads && \
# Code PHP-FPM loads (vendor, addons, ...) must not be writable by the worker user; the fpm stage
# re-grants var/ and tmp/. dompdf writes font metrics (JSON) into its font dir at runtime. \
    chown -R root:root /srv/www && \
    chown -R www-data /srv/www/vendor/dompdf/dompdf/lib/fonts && \
    chown -R www-data /opt/uploads && \
    chown -R www-data /srv/www/public/uploads && \
# build-time only scripts (sbom-js stage, addon install check) \
    rm -f /srv/www/sbom-prod-filter.php /srv/www/verify-addons.php && \
# the package's own Swagger UI tooling lockfile (dompurify 1.0.11); never loaded at runtime \
    rm -f /srv/www/vendor/cebe/php-openapi/yarn.lock /srv/www/vendor/cebe/php-openapi/package.json

# Runtime OS + PHP, without build tools (Node.js, npm, composer, compiler)
FROM php-base AS runtime-base

ENV TZ=Europe/Berlin

# The php image keeps its compiler toolchain ($PHPIZE_DEPS, listed below), PHP headers and source tarball installed.
# install-php-extensions marks gcc-12 & co. manual, so autoremove alone keeps them: list them explicitly
# and fail if a compiler survives (e.g. a base image on a newer gcc).
RUN --mount=type=cache,target=/var/cache/apt,sharing=locked \
    --mount=type=cache,target=/var/lib/apt/lists,sharing=locked \
    apt-get update -y \
    && apt-get --no-install-recommends install acl bind9-host ca-certificates curl \
       default-mysql-client gettext-base libfcgi-bin lnav unzip vim-tiny -y \
    && apt-get purge -y --auto-remove autoconf dpkg-dev file g++ gcc libc-dev make pkg-config re2c \
       binutils cpp-12 g++-12 gcc-12 libc6-dev libgcc-12-dev libstdc++-12-dev linux-libc-dev \
    && test ! -e /usr/lib/gcc \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/* /usr/src/php.tar.xz* /usr/local/include/php \
    && mkdir -p /opt/uploads \
    && ln -snf /usr/share/zoneinfo/"$TZ" /etc/localtime && echo "$TZ"> /etc/timezone

# Runtime stage. Flattened, otherwise the purged toolchain still ships in the php image's layers.
FROM scratch AS fpm
COPY --from=runtime-base / /

ARG PROJECT_NAME
ARG BUILD_MODE=prod

LABEL org.opencontainers.image.source="https://github.com/demos-europe/demosplan-core"

# PATH, PHP_INI_DIR, STOPSIGNAL and ENTRYPOINT as set by the php image
ENV PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin \
    PHP_INI_DIR=/usr/local/etc/php \
    PROJECT_PREFIX=$PROJECT_NAME \
    EXTERNAL_LINK_DIPLAN_COCKPIT=http://temporary.de \
    EXTERNAL_LINK_DIPLAN_PORTAL=http://temporary.de \
    APP_ENV=$BUILD_MODE \
    TZ=Europe/Berlin
STOPSIGNAL SIGQUIT
ENTRYPOINT ["docker-php-entrypoint"]
EXPOSE 9000

# Copy PHP configuration. --link lets these layers stay independent from each other so
# touching one ini file doesn't invalidate the rest.
# Settings that must differ between CLI and FPM are php_admin_value entries in php-fpm_www.conf.
COPY --link zzz-dplan.ini /usr/local/etc/php/conf.d/zzz-dplan.ini
COPY --link php-fpm_www.conf /usr/local/etc/php-fpm.d/zzz-www.conf
COPY --link php-fpm.conf /usr/local/etc/php-fpm.conf

WORKDIR /srv/www

# Copy only built artifacts from build stage (no build tools, no node_modules history)
COPY --link --from=build /srv/www /srv/www
COPY --link --from=build /opt/config/parameters.yml /opt/config/parameters.yml
# Straight from the SBOM stages, so they never enter the build context
COPY --link --from=sbom-php /tmp/sbom/sbom-php.cdx.json /srv/www/sbom/
COPY --link --from=sbom-js /tmp/sbom/sbom-js.cdx.json /srv/www/sbom/

# Setup directories and permissions
RUN rm -rf /srv/www/var/cache/* && \
    rm -rf /srv/www/var/log/* && \
    rm -rf /srv/www/projects/$PROJECT_NAME/{files,fonts,images,js,video,img,pdf} && \
    mkdir -p /opt/config && \
    chown -R www-data:www-data /opt/config && \
    # ensure tmp directory exists and is writable for Symfony XML schema validation \
    mkdir -p /srv/www/tmp && \
    chown -R www-data:www-data /srv/www/tmp && \
    # sys_get_temp_dir() points here (see sys_temp_dir in zzz-dplan.ini) \
    mkdir -p /srv/www/var/tmp && \
    chown -R www-data:www-data /srv/www/var && \
    # link the custom squid root ca to the system that is mounted as a secret \
    # use a dummy file during link creation to prevent the error if the secret is not mounted \
    touch /srv/www/var/certs/ca.crt && \
    ln -s /srv/www/var/certs/ca.crt /usr/local/share/ca-certificates/ca.crt && \
    # avoid conflict with the default www.conf \
    rm -f /usr/local/etc/php-fpm.d/www.conf /usr/local/etc/php-fpm.d/www.conf.default && \
    # the k8s deployment args reference this path \
    ln -s /usr/local/sbin/php-fpm /usr/sbin/php-fpm8.4

# Strip setuid/setgid bits — defense-in-depth against privilege escalation from a compromised
# runtime.
RUN find / -perm /6000 -type f -exec chmod a-s {} + 2>/dev/null || true

# Commit SHA labels at end to avoid busting layer cache for apt-get
ARG COMMIT_SHA_CORE=""
ARG COMMIT_SHA_PROJECT=""
LABEL de.demos.core.revision=$COMMIT_SHA_CORE
LABEL de.demos.project.revision=$COMMIT_SHA_PROJECT

# run as rootless container
USER www-data
CMD ["php-fpm", "-F"]

FROM nginx:1.30.7-alpine3.24-slim AS nginx

# Same adjustments as nginxinc/nginx-unprivileged: port 8080, no user directive,
# pid and temp paths in /tmp, run as uid 101.
RUN sed -i 's,listen       80;,listen       8080;,' /etc/nginx/conf.d/default.conf \
 && sed -i '/user  nginx;/d' /etc/nginx/nginx.conf \
 && sed -i 's,/run/nginx.pid,/tmp/nginx.pid,' /etc/nginx/nginx.conf \
 && sed -i "/^http {/a \    proxy_temp_path /tmp/proxy_temp;\n    client_body_temp_path /tmp/client_temp;\n    fastcgi_temp_path /tmp/fastcgi_temp;\n    uwsgi_temp_path /tmp/uwsgi_temp;\n    scgi_temp_path /tmp/scgi_temp;\n" /etc/nginx/nginx.conf \
 && chown -R 101:0 /var/cache/nginx /etc/nginx \
 && chmod -R g+w /var/cache/nginx /etc/nginx

ARG PROJECT_NAME
ARG BUILD_MODE=prod

LABEL org.opencontainers.image.source="https://github.com/demos-europe/demosplan-core"

ENV PHP_FPM_BETEILIGUNG_SERVICE=beteiligung \
    BUILD_MODE=$BUILD_MODE

# Copy nginx config templates to context. No --link: COPY --link rebases /tmp metadata to
# root:root 0755 and strips the 1777 sticky bit the unprivileged nginx image needs at runtime
# (its default proxy_temp_path is /tmp/proxy_temp), causing
# "mkdir() \"/tmp/proxy_temp\" failed (13: Permission denied)" on container start.
COPY nginx.conf.template /tmp/nginx.conf.template
COPY nginx.conf.template-dev /tmp/nginx.conf.template-dev

# Use appropriate template based on build mode
RUN mkdir -p /etc/nginx/templates && \
    if [ "$BUILD_MODE" = "dev" ] && [ -f /tmp/nginx.conf.template-dev ]; then \
      cp /tmp/nginx.conf.template-dev /etc/nginx/templates/default.conf.template; \
    else \
      cp /tmp/nginx.conf.template /etc/nginx/templates/default.conf.template; \
    fi

WORKDIR /srv/www
# only webfolder with frontcontroller and static files is needed for nginx
COPY --link --from=build /srv/www/public /srv/www/public

# Ensure text/csv is defined in mime.types
RUN sed -i '/^}/i\    text/csv csv;' /etc/nginx/mime.types

# Commit SHA labels at end to avoid busting layer cache
ARG COMMIT_SHA_CORE=""
ARG COMMIT_SHA_PROJECT=""
LABEL de.demos.core.revision=$COMMIT_SHA_CORE
LABEL de.demos.project.revision=$COMMIT_SHA_PROJECT

USER 101
