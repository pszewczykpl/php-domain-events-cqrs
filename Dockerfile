FROM php:8.0-cli-alpine

WORKDIR /app

COPY composer.json ./
COPY src ./src
COPY tests ./tests

CMD ["php", "tests/run.php"]
