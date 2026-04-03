#!/bin/bash
set -e

# clear_all.sh - Destroys the containers AND their volumes to start completely fresh.

# Determine project root
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

echo "⚠️  WARNING: This will DESTROY your database and all uploaded files."
read -p "Are you absolutely sure you want to start from scratch? (y/N) " -n 1 -r
echo
if [[ ! $REPLY =~ ^[Yy]$ ]]
then
    echo "Aborted."
    exit 1
fi

echo "🗑️ Destroying containers and volumes..."
docker compose down -v

echo "✅ Environment completely reset! You can now run 'docker compose up -d' and './scripts/setup.sh' to start over."
