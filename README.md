# manChild 👾

Um bichinho virtual no estilo Tamagotchi feito com Laravel 13 e PostgreSQL. A tela é um canvas de 128x128 com duas cores, e o resto do aparelho é decoração em HTML/CSS com 6 botões: status, entretenimento, comida, limpar, sim e não (teclas 1 a 6).

## Requisitos

- PHP 8.3 ou mais novo, com as extensões `mbstring`, `xml`, `curl`, `zip` e `pgsql`
- [Composer](https://getcomposer.org/) 2
- PostgreSQL

No Ubuntu/Debian:

```bash
sudo apt install -y php-cli php-mbstring php-xml php-curl php-zip php-pgsql unzip curl git
```

## Desenvolvimento

```bash
composer install
cp .env.example .env
php artisan key:generate
```

No `.env`, confira as variáveis de banco e coloque a senha:

```
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=manchild
DB_USERNAME=manchild
DB_PASSWORD=troque-isto
```

```bash
php artisan migrate
php artisan serve --port=8010
```

E no .env conferir a porta configurada pra coincidir com a servida:

```
APP_URL=http://localhost:8010
```

## Testes

Rodam em SQLite na memória, então não mexem no postgres:

```bash
php artisan test
```

### Onde mexer

| O quê | Onde |
| --- | --- |
| Velocidade da fome, ganhos de cada ação, humores | `config/pet.php` |
| Regras do bichinho | `app/Models/Pet.php` |
| Sprites, fonte de pixel e telas do LCD | `public/js/pet.js` |
| Cores da tela e visual do aparelho | `public/css/pet.css` (variáveis `--lcd-bg` e `--lcd-fg`) |

## Produção (VPS com nginx + PHP-FPM)

Considerando Ubuntu/Debian, com o Postgres já rodando na VPS.

### 1. Pacotes

```bash
sudo apt install -y nginx php-fpm php-cli php-mbstring php-xml php-curl php-zip php-pgsql unzip curl git
```

### 2. Código e dependências

```bash
cd /var/www
sudo git clone https://github.com/sleiph/manChild.git
sudo chown -R $USER:www-data manchild
cd manchild
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```

### 3. Banco

Crie o usuário e o banco como na seção de desenvolvimento, **com uma senha forte**.

### 4. Configurar o `.env`

```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seu-dominio.com

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=manchild
DB_USERNAME=manchild
DB_PASSWORD=senha-forte
```

`APP_DEBUG=false` é importante: com `true` os erros expõem configurações e senhas.

### 5. Migrar, cachear e dar permissões

```bash
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

```bash
sudo chgrp -R www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

### Atualizando depois

```bash
cd /var/www/manchild
git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Se mudar algo em `config/pet.php`, o `config:cache` acima já aplica o novo valor.

## Fazer

-Bichinho
  - Alimentar
  - Educar
  - Dar banho
  - Brincar ([spookware](https://papercookies.itch.io/spookware-fullversion))
  - Cagar
  - Dormir
  - Morrer
  - procurar emprego
