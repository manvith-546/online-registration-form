# For hosting the PHP version on Render (or any Docker host)
FROM php:8.2-apache
COPY . /var/www/html/
RUN rm -f /var/www/html/index.html && chown -R www-data:www-data /var/www/html
EXPOSE 80
