#!/bin/bash
# Test WordPress + WooCommerce in podman, on 127.0.0.1 only. No email leaves: every message is written to a file.
# LAB: working directory. The plugin is read from $LAB/plugin.
set -eu; LAB="${LAB:-$PWD/.lab}"; mkdir -p "$LAB"; cd "$LAB"; umask 077
[ -f env ] || { echo "DBP=$(openssl rand -hex 16)"; echo "WPP=$(openssl rand -hex 12)"; } > env; . ./env
WPI=docker.io/library/wordpress:php${PHP:-8.3}-apache; CLI=docker.io/library/wordpress:cli-php${PHP:-8.3}; DBI=docker.io/library/mariadb:11
for i in $WPI $CLI $DBI; do podman image exists $i || podman pull -q $i; done
podman volume exists itcmsgr-nl-www || podman volume create itcmsgr-nl-www >/dev/null
podman container exists itcmsgr-nl-db || podman run -d --name itcmsgr-nl-db --network=host --memory=600m -e MARIADB_ROOT_PASSWORD=$DBP -e MARIADB_DATABASE=wp $DBI --bind-address=127.0.0.1 --port=3307 --innodb-buffer-pool-size=128M >/dev/null
for i in $(seq 60); do podman exec itcmsgr-nl-db mariadb -h127.0.0.1 -P3307 -uroot -p$DBP -e 'select 1' wp >/dev/null 2>&1 && break; sleep 1; done
mkdir -p plugin mu; chmod 755 $LAB/plugin mu
cat > mu/lab-mail.php <<'PHP'
<?php // Test site: no email leaves, all are written to a file
add_filter('pre_wp_mail', function ($n, $a) { if (get_option('lab_mail_fail')) return false; file_put_contents(WP_CONTENT_DIR . '/lab-mail.jsonl', json_encode($a + ['t' => time()], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND); return true; }, 10, 2);
PHP
chmod 644 mu/lab-mail.php
podman container exists itcmsgr-nl-wp || podman run -d --name itcmsgr-nl-wp --network=host --memory=700m --security-opt label=disable -v itcmsgr-nl-www:/var/www/html -v $LAB/plugin:/var/www/html/wp-content/plugins/itcms-wp-newsletter -v $LAB/mu:/var/www/html/wp-content/mu-plugins -e WORDPRESS_DB_HOST=127.0.0.1:3307 -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=$DBP -e WORDPRESS_DB_NAME=wp -e WORDPRESS_DEBUG=1 -e WORDPRESS_CONFIG_EXTRA="define('WP_DEBUG_LOG',true);define('WP_DEBUG_DISPLAY',false);define('DISABLE_WP_CRON',true);define('WP_MEMORY_LIMIT','256M');" --entrypoint bash $WPI -c "sed -i 's/^Listen 80$/Listen 127.0.0.1:8088/' /etc/apache2/ports.conf; sed -i 's/:80>/:8088>/' /etc/apache2/sites-available/000-default.conf; exec docker-entrypoint.sh apache2-foreground" >/dev/null
cat > wp <<'SH'
#!/bin/bash
. "$(dirname "$0")/env"
exec podman run --rm -i --network=host --security-opt label=disable --user 33:33 --volumes-from itcmsgr-nl-wp -e WORDPRESS_DB_HOST=127.0.0.1:3307 -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD=$DBP -e WORDPRESS_DB_NAME=wp -e HOME=/tmp -e WP_CLI_CACHE_DIR=/tmp/c docker.io/library/wordpress:cli-php${PHP:-8.3} php -d memory_limit=512M /usr/local/bin/wp "$@"
SH
chmod 700 wp
for i in $(seq 40); do curl -s -o /dev/null http://127.0.0.1:8088/ && break; sleep 1; done
./wp core is-installed 2>/dev/null || ./wp core install --url=http://127.0.0.1:8088 --title="Test Shop" --admin_user=labadmin --admin_password=$WPP --admin_email=admin@example.com --skip-email
./wp plugin is-installed woocommerce || ./wp plugin install woocommerce --activate
./wp rewrite structure '/%postname%/' --hard >/dev/null
echo "WP $(./wp core version) / WC $(./wp plugin get woocommerce --field=version)"; free -m | sed -n 2p; ss -ltnp | grep -E '3307|8088' | awk '{print $4}'
