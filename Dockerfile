FROM php:8.2-apache

# Cài extension cần thiết
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Bật mod_rewrite cho .htaccess
RUN a2enmod rewrite

# Cấu hình Apache cho phép .htaccess
RUN sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

# Cấu hình upload
RUN echo "upload_max_filesize=10M" > /usr/local/etc/php/conf.d/uploads.ini \
 && echo "post_max_size=12M" >> /usr/local/etc/php/conf.d/uploads.ini \
 && echo "memory_limit=128M" >> /usr/local/etc/php/conf.d/uploads.ini \
 && echo "max_execution_time=60" >> /usr/local/etc/php/conf.d/uploads.ini

# Copy toàn bộ source vào web root
COPY . /var/www/html/

# Phân quyền thư mục upload
RUN chown -R www-data:www-data /var/www/html/assets/uploads \
 && chmod -R 775 /var/www/html/assets/uploads

EXPOSE 80
