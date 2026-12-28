FROM php:8.3-apache
ENV APACHE_DOCUMENT_ROOT=/var/www/app/public DEMO=1 PORT=10000
RUN sed -ri 's!/var/www/html!/var/www/app/public!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!Listen 80$!Listen ${PORT}!' /etc/apache2/ports.conf \
 && sed -ri 's!:80>!:${PORT}>!' /etc/apache2/sites-available/000-default.conf \
 && echo '<Directory /var/www/app/public>\nRequire all granted\n</Directory>' > /etc/apache2/conf-enabled/app.conf
COPY . /var/www/app
RUN chown -R www-data:www-data /var/www/app/data
