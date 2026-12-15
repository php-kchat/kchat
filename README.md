
![](https://github.com/php-kchat/kchat/blob/master/public/logo/3.svg)

# KChat
#### PHP Based Chat Application.

## Requirements

* Web Server Apache or Nginx
* MySQL 8.3
* PHP version >= 8.2
    * Required extensions :
        * ctype
        * curl
        * dom
        * fileinfo
        * filter
        * hash
        * json
        * libxml
        * mbstring
        * openssl
        * pcre
        * phar
        * session
        * tokenizer
        * xml
        * xmlwriter

## Manual installation

#### Downlaod Kchat Files

#### Using git

```
git clone https://github.com/php-kchat/kchat.git
```

#### Install Composer

```
composer install
```

The Laravel 10 compatibility line has known security advisories. The committed
lock file makes installs reproducible, but does not remediate those advisories;
`composer audit` reports them.

> OR

[Download Zip](https://github.com/php-kchat/kchat/archive/refs/heads/master.zip)
and Extract to your Web Directory

#### Install Composer

```
composer install
```

> OR

#### Using with Composer

```
composer create-project php-kchat/kchat
```

### Run following command to complete installation

Create ``.env`` if not exist.
```
cp .env.example .env
```

Configure database details in ``.env``
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=
```

Generate ``APP_KEY`` in the ``.env`` file:
```
php artisan key:generate
```

### Chat widget testing

To test the widget on a separate HTML page, include the script from your Laravel app:

```html
<script src="http://localhost/widget/embed.js?token=YOUR_WIDGET_TOKEN"></script>
```

Use the public test file at `public/widget-test.html` as a quick example. Replace the token with a real token generated in the admin Chat Widget Settings page.

For browser-based widget requests, make sure the widget API endpoints are reachable from the host page. In `config/cors.php`, allow the test domain/port and keep the widget route methods open to `POST` requests, for example:

```php
'paths' => ['api/*', 'sanctum/csrf-cookie', 'widget/*'],
'allowed_origins' => ['http://localhost', 'http://127.0.0.1'],
'allowed_methods' => ['*'],
'allowed_headers' => ['*'],
```

If you are testing from another port or domain, add that origin to `allowed_origins` or host the page on the same Laravel domain.

Create tables:
```
php artisan migrate
```

Give a Writable Permission on

- storage/*
- bootstrap/cache/*
- public/images/*

Sign-in your first user and login

#### Maintainers

- [Ganesh Kandu](https://github.com/GaneshKandu)
	- [Linkedin](https://www.linkedin.com/in/ganeshkandu/)

## Docker (single container)

The Docker setup runs PHP 8.2, Nginx, and MySQL 8.4 in one container. MySQL is
available to the Laravel app on the container's loopback interface and is not
published to the host. The MySQL data and installed Composer dependencies use
named volumes; application files are mounted from the current directory.

Start the app:

```sh
docker compose up --build
```

Wait for `docker compose ps` to show the service as healthy, then open
[http://localhost:8080](http://localhost:8080). On first start, Docker creates
`.env`, generates the Laravel app key, and initializes the database.
Run the app migrations in a second terminal:

```sh
docker compose exec kchat php artisan migrate --force
```

To run Composer commands inside the container:

```sh
docker compose exec kchat composer install
```

For local use, the compose file has development-only database password
defaults. Set `DB_PASSWORD` and `MYSQL_ROOT_PASSWORD` in the environment (or
in a local `.env` file) before exposing the app beyond your development
machine. MySQL data remains in the `mysql-data` volume after the container
stops. Remove it only when you intend to delete the database:

```sh
docker compose down -v
```
