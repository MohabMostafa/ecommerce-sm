#!/bin/bash
set -e

# setup.sh - Run this script after 'docker compose up -d' to configure WordPress and WooCommerce

# Determine project root and load env
PROJECT_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$PROJECT_ROOT"

if [ ! -f .env ]; then
  echo "❌ .env file not found! Please create one from the template."
  exit 1
fi
source .env

echo "⏳ Waiting for WordPress and Database to initialize (approx. 15 seconds)..."
sleep 15

echo "📥 Installing WP-CLI inside the wordpress container..."
docker compose exec wordpress bash -c "
  if ! command -v wp &> /dev/null; then
    curl -sO https://raw.githubusercontent.com/wp-cli/builds/gh-pages/phar/wp-cli.phar
    chmod +x wp-cli.phar
    mv wp-cli.phar /usr/local/bin/wp
  fi
"

# Alias for executing wp-cli commands as standard user (and fixing cache permission issues)
WP_CMD="docker compose exec -e WP_CLI_CACHE_DIR=/tmp/wp-cli-cache -T -u www-data wordpress wp"

# 1. Install WordPress Core
echo "⚙️  Installing WordPress Core..."
$WP_CMD core install \
  --url="${WP_URL}" \
  --title="${WP_TITLE}" \
  --admin_user="${WP_ADMIN_USER}" \
  --admin_password="${WP_ADMIN_PASSWORD}" \
  --admin_email="${WP_ADMIN_EMAIL}" \
  --skip-email

# Set permalinks properly
$WP_CMD rewrite structure '/%postname%/' --hard

# 2. Install and Activate WooCommerce
echo "🛒 Installing and activating WooCommerce..."
$WP_CMD plugin install woocommerce --activate

# 3. Configure WooCommerce (Cash on Delivery Only)
echo "💳 Configuring WooCommerce Payment Methods (Enabling COD, Disabling others)..."

# Enable COD
$WP_CMD option update woocommerce_cod_settings '{"enabled":"yes","title":"Cash on delivery","description":"Pay with cash upon delivery.","instructions":"Pay with cash upon delivery.","enable_for_methods":[],"enable_for_virtual":"yes"}' --format=json

# Disable Direct Bank Transfer (BACS)
$WP_CMD option update woocommerce_bacs_settings '{"enabled":"no"}' --format=json

# Disable Cheque Payments
$WP_CMD option update woocommerce_cheque_settings '{"enabled":"no"}' --format=json

# Disable PayPal Standard
$WP_CMD option update woocommerce_paypal_settings '{"enabled":"no"}' --format=json

# Create basic WooCommerce pages (Shop, Cart, Checkout, My Account)
echo "📄 Creating default WooCommerce pages..."
$WP_CMD wc tool run install_pages --user="${WP_ADMIN_USER}"

echo "⚙️ Forcing Registration & Activating Custom Fields Plugin..."
$WP_CMD option update woocommerce_enable_guest_checkout 'no'
$WP_CMD option update woocommerce_enable_checkout_login_reminder 'yes'
$WP_CMD option update woocommerce_enable_signup_and_login_from_checkout 'yes'
$WP_CMD option update woocommerce_enable_myaccount_registration 'yes'
$WP_CMD plugin activate woo-custom-registration-export

echo "🌍 Installing Multilingual Capabilities (Polylang)..."
$WP_CMD plugin install polylang --activate
# Do NOT activate woo-poly-integration until Polylang has been configured with at least one language.
$WP_CMD plugin install woo-poly-integration

echo "🏠 Setting Homepage to Shop..."
SHOP_PAGE_ID=$($WP_CMD post list --title="Shop" --post_type=page --post_status=publish --field=ID --format=ids)
if [ -n "$SHOP_PAGE_ID" ]; then
    $WP_CMD option update show_on_front 'page'
    $WP_CMD option update page_on_front "$SHOP_PAGE_ID"
fi

echo "✅ Setup Complete! Your WooCommerce store is ready."
echo "🔗 Access your store: ${WP_URL}"
echo "👤 Admin Panel: ${WP_URL}/wp-admin"
echo "🔑 Username: ${WP_ADMIN_USER}"
echo "🔑 Password: ${WP_ADMIN_PASSWORD}"

