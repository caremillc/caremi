#!/usr/bin/env bash
set -euo pipefail
composer validate --strict
composer check-platform-reqs
composer check
composer audit
