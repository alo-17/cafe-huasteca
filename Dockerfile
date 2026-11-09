# Café Huasteca · PHP 8.2 + Apache (mod_rewrite) · imagen de producción
FROM php:8.2-apache-bookworm

# Extensión PDO MySQL y módulos de Apache necesarios para .htaccess
RUN docker-php-ext-install pdo_mysql \
 && a2enmod rewrite headers deflate \
 && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf \
 && printf 'ServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-enabled/zz-seguridad.conf \
 && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
 && printf 'expose_php=Off\nsession.cookie_httponly=1\nsession.use_strict_mode=1\nupload_max_filesize=2M\n' > "$PHP_INI_DIR/conf.d/zz-cafe.ini"

WORKDIR /var/www/html
COPY --chown=www-data:www-data . .
RUN mkdir -p logs && chown -R www-data:www-data logs

# Configuración por variables de entorno (sin secretos en la imagen)
ENV CH_APP_ENV=production \
    CH_BASE_PATH=/

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --retries=3 CMD curl -fsS http://127.0.0.1/health || exit 1
