# SABY database server (MySQL 8.4)
FROM mysql:8.4
COPY my.cnf /etc/mysql/conf.d/saby.cnf
ENV MYSQL_DATABASE=saby \
    TZ=Africa/Tripoli
HEALTHCHECK --interval=5s --timeout=5s --retries=30 \
    CMD mysqladmin ping -h 127.0.0.1 --silent || exit 1
EXPOSE 3306
