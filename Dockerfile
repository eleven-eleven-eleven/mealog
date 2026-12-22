# mealog の実行イメージ(Render本番・ローカル開発で共通)
#   Render  ：リポジトリ直下のこのDockerfileをそのままビルド。ソースはイメージに含める
#   ローカル：docker/docker-compose.yml からビルドし、htdocs をボリュームで上書きしてリアルタイム反映
FROM php:8.3-apache

# PostgreSQL接続用のPDOドライバ
RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo_pgsql \
    && rm -rf /var/lib/apt/lists/*

COPY docker/docker/php/php.ini /usr/local/etc/php/

# 公開フォルダは htdocs/public だけ(.env・src・views・app.logをURLから見えなくする)
# 待ち受けポートは環境変数PORT(Renderの既定は10000。ローカルはcomposeで80を指定)
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public \
    PORT=10000
RUN sed -ri -e 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri -e 's!^Listen 80$!Listen ${PORT}!' /etc/apache2/ports.conf \
    && sed -ri -e 's!<VirtualHost \*:80>!<VirtualHost *:${PORT}>!' /etc/apache2/sites-available/000-default.conf
COPY docker/docker/php/apache-mealog.conf /etc/apache2/conf-available/mealog.conf
# サーバーのバージョン情報を返さない(標準のsecurity.confを書き換え)
RUN sed -ri -e 's!^ServerTokens .*!ServerTokens Prod!; s!^ServerSignature .*!ServerSignature Off!' /etc/apache2/conf-available/security.conf \
    && a2enconf mealog && a2enmod rewrite headers

# アプリ本体(.envやアップロード画像は.dockerignoreで除外)
COPY htdocs/ /var/www/html/
RUN mkdir -p /var/www/html/public/uploads \
    && chown -R www-data:www-data /var/www/html/public/uploads

EXPOSE 10000
