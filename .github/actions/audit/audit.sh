#!/usr/bin/env bash
# Уязвимые пакеты из lock-файлов каталога $1: composer — все, npm — high и critical без dev, как в проверках деплоя.
# Пишет списки в $2/composer.txt и $2/npm.txt. Недоступный реестр — ошибка, а не «уязвимостей нет».
set -euo pipefail

dir="$1"
out="$2"
mkdir -p "$out"
: > "$out/composer.txt"
: > "$out/npm.txt"

if [ -f "$dir/composer.lock" ]; then
    # Код выхода не различает уязвимость и сбой — смотрим на JSON
    json=$(composer audit --working-dir="$dir" --locked --abandoned=ignore --format=json --no-interaction --no-plugins) || true
    if ! jq -e 'has("advisories")' <<< "$json" > /dev/null 2>&1; then
        echo "::error::composer audit не ответил — проверить зависимости не удалось"
        exit 1
    fi
    jq -r '.advisories | if type == "object" then keys[] else empty end' <<< "$json" > "$out/composer.txt"
fi

if [ -f "$dir/package-lock.json" ]; then
    json=$(cd "$dir" && npm audit --package-lock-only --omit=dev --json) || true
    if ! jq -e '.metadata.vulnerabilities' <<< "$json" > /dev/null 2>&1; then
        echo "::error::npm audit не ответил — проверить зависимости не удалось"
        exit 1
    fi
    jq -r '.vulnerabilities[] | select(.severity == "high" or .severity == "critical") | .name' <<< "$json" > "$out/npm.txt"
fi
