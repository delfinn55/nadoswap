#!/bin/sh

set -eu

. "$(dirname "$0")/_workspace.sh"

workspace_exec 'mkdir -p storage/logs bootstrap/cache && php artisan serve --host=0.0.0.0 --port=8000'
