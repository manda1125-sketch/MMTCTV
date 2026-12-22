FROM php:8.2-apache

# Install ekstensi PHP yang dibutuhkan (pdo_mysql; pdo, curl, mbstring, json, session sudah aktif di base image)
RUN docker-php-ext-install pdo_mysql

# Aktifkan Apache mod_rewrite
RUN a2enmod rewrite

WORKDIR /var/www/html

# Salin seluruh source code project
COPY . /var/www/html

# Pastikan folder uploads/sop ada dan memiliki izin tulis untuk www-data
RUN mkdir -p /var/www/html/uploads/sop \
    && chown -R www-data:www-data /var/www/html/uploads \
    && chmod -R 775 /var/www/html/uploads

# Blokir akses publik ke file/folder sensitif dan file backup
RUN printf '<Directory /var/www/html>\n\
    AllowOverride All\n\
</Directory>\n\
<FilesMatch "^(\\.env|\\.git|.*\\.sql|.*\\.md|.*_backup.*\\.php)">\n\
    Require all denied\n\
</FilesMatch>\n\
RedirectMatch 403 ^/(\\.git|config|includes|database|tests)(/|$)\n' > /etc/apache2/conf-available/security-mmtctv.conf \
    && a2enconf security-mmtctv

# Sesuaikan port Apache dengan environment variable PORT dari Railway (default 80)
CMD ["sh", "-c", "PORT=${PORT:-80}; sed -i \"s/Listen 80/Listen ${PORT}/g\" /etc/apache2/ports.conf; sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf; apache2-foreground"]
