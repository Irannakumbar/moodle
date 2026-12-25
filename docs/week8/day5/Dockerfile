# Production Dockerfile for Moodle 5.2+ (MOODLE_502_STABLE)
FROM php:8.3-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    libicu-dev libzip-dev libpng-dev libjpeg-dev libfreetype6-dev \
    libxml2-dev libpq-dev libsodium-dev libcurl4-openssl-dev \
    cron unzip \
  && docker-php-ext-configure gd --with-freetype --with-jpeg \
  && docker-php-ext-install -j$(nproc) \
       intl zip gd exif soap opcache pgsql pdo_pgsql sodium \
  && a2enmod rewrite headers \
  && rm -rf /var/lib/apt/lists/*

# Recommended Moodle PHP settings
RUN { \
      echo "memory_limit=512M"; \
      echo "max_execution_time=300"; \
      echo "max_input_vars=5000"; \
      echo "upload_max_filesize=100M"; \
      echo "post_max_size=100M"; \
      echo "opcache.enable=1"; \
      echo "zend.exception_ignore_args=1"; \
    } > /usr/local/etc/php/conf.d/moodle.ini

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri -e 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf

WORKDIR /var/www/html
COPY . /var/www/html

RUN mkdir -p /var/moodledata \
 && chown -R www-data:www-data /var/moodledata \
 && chmod 0750 /var/moodledata

EXPOSE 80
CMD ["apache2-foreground"]
