#!/bin/bash
set -e

# populate_dummy_data.sh - Run this to quickly add fake products, categories, and customers to the store

# Determine project root and load env
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

if [ ! -f .env ]; then
  echo "❌ .env file not found! Please create one from the template."
  exit 1
fi
source .env

# Validate containers are up
if ! docker compose ps | grep -q "woo_wordpress"; then
    echo "❌ WordPress container is not running. Start it with 'docker compose up -d' first."
    exit 1
fi

WP_CMD="docker compose exec -e WP_CLI_CACHE_DIR=/tmp/wp-cli-cache -T -u www-data wordpress wp"

echo "⏳ Checking if WordPress and WP-CLI are fully operational..."
if ! $WP_CMD core is-installed; then
    echo "❌ WordPress not fully installed yet. Run ./setup.sh first."
    exit 1
fi

echo "👕 Creating Dummy Product Categories (Ignoring if they already exist)..."
$WP_CMD wc product_cat create --name="Apparel" --user="${WP_ADMIN_USER}" 2>/dev/null || true
$WP_CMD wc product_cat create --name="Accessories" --user="${WP_ADMIN_USER}" 2>/dev/null || true
$WP_CMD wc product_cat create --name="Electronics" --user="${WP_ADMIN_USER}" 2>/dev/null || true

echo "🛍️ Creating 20 Dummy Products with Images..."
CATEGORIES=("Apparel" "Accessories" "Electronics")

for i in {1..20}; do
    CAT_INDEX=$((i % 3))
    CAT_NAME="${CATEGORIES[$CAT_INDEX]}"
    PRICE=$(( ($RANDOM % 100) + 10 ))
    
    # Using explicit .jpg extension without query parameters to satisfy WP security checks
    IMAGE_URL="[{\"src\":\"https://picsum.photos/seed/woo$i/800/800.jpg\"}]"
    
    $WP_CMD wc product create \
        --name="Premium $CAT_NAME Item $i" \
        --type="simple" \
        --regular_price="$PRICE.00" \
        --description="A high-quality $CAT_NAME item with great features." \
        --short_description="Excellent $CAT_NAME product." \
        --status="publish" \
        --images="$IMAGE_URL" \
        --user="${WP_ADMIN_USER}"
done

echo "👥 Creating Dummy Customers..."
$WP_CMD user create john_doe john@example.com \
    --role="customer" \
    --user_pass="password123" \
    --first_name="John" \
    --last_name="Doe"

$WP_CMD user create jane_smith jane@example.com \
    --role="customer" \
    --user_pass="password123" \
    --first_name="Jane" \
    --last_name="Smith"

echo "📝 Adding Dummy Custom Fields to Customers..."
# Use our custom plugin meta keys to populate them
$WP_CMD user meta update john@example.com wcre_phone "+1-555-0100"
$WP_CMD user meta update john@example.com wcre_company "Acme Corp"
$WP_CMD user meta update john@example.com billing_phone "+1-555-0100"
$WP_CMD user meta update john@example.com billing_company "Acme Corp"

$WP_CMD user meta update jane@example.com wcre_phone "+1-555-0200"
$WP_CMD user meta update jane@example.com billing_phone "+1-555-0200"

echo "📦 Generating a Dummy Order for John Doe..."
ORDER_ID=$($WP_CMD wc shop_order create --customer_id=2 --status="processing" --user="${WP_ADMIN_USER}" | grep -o 'ID: [0-9]*' | cut -d' ' -f2)

if [ -n "$ORDER_ID" ]; then
    echo "✅ Created Order #$ORDER_ID for customer John Doe"
else
    echo "⚠️ Order creation might have failed or format changed, but trying to continue..."
fi

echo "=================================="
echo "✅ DUMMY DATA POPULATION COMPLETE!"
echo "Products added: 20"
echo "Customers added: 2 (passwords: password123)"
echo "Test login: john@example.com / password123"
echo "=================================="
