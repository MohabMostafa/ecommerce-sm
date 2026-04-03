# WooCommerce Automated Docker Environment

A fully automated, instantly deployable Docker container network designed to spin up a customized WooCommerce storefront. This environment comes pre-packaged with automated configuration scripts, a dummy data generator, and a custom built registration workflow plugin.

## 🚀 Features

- **Portability**: Uses Docker Compose to map persistent volumes for MariaDB and WordPress files safely.
- **Custom Registration Fields**: Includes a custom plugin (`woo-custom-registration-export`) that overhauls checkout by forcing core details (First Name, Last Name, Detailed Address, and an international split Phone format).
- **Strict Login Gate**: Disables guest checkout and intelligently redirects logged-out users away from the checkout process automatically to a secure registration portal.
- **CSV Exporter**: Includes an Admin Dashboard tool that allows you to cleanly download all customer addresses, numbers, and custom field data into spreadsheets.
- **Dummy Data Construction**: Instantly spawns 20 realistic products with beautiful placeholder images using WP-CLI automation.

## 📋 Prerequisites

To deploy this project, your local machine or server must have the following installed:
- [Docker](https://docs.docker.com/get-docker/)
- [Docker Compose](https://docs.docker.com/compose/install/)

## 🛠️ Usage Guide

### 1. Configure the Environment
You must define your database and store passwords before booting the server.
```bash
cp .env.example .env
nano .env  # (Or use your favorite editor to set your secure passwords)
```

### 2. Boot the Servers
Start the database and WordPress containers. The `-d` flag runs them silently in the background.
```bash
docker compose up -d
```

### 3. Initialize WooCommerce
Instead of manually clicking through the sluggish WordPress setup wizard, simply run the automated initialization script. This uses WP-CLI behind the scenes to install plugins (WooCommerce, Polylang), configure basic permalinks, lock down guest checkout, and activate the custom registration plugin.
_Wait about 15 seconds after booting Docker before running this command to ensure MariaDB is fully warmed up._
```bash
./scripts/setup.sh
```

### 4. (Optional) Populate Dummy Data
If you want to view what the store looks like without manually generating inventory, run the data population script. It constructs 20 dummy products (complete with categorised placeholder images), creates dummy test accounts, and configures an initial test order.
```bash
./scripts/populate_dummy_data.sh
```

### 5. Start Hacking!
Head over to your browser and access your fully functional WooCommerce store:
- **Frontend**: http://localhost:8080/
- **Admin Dashboard**: http://localhost:8080/wp-admin
*(Use the username and password you defined in your `.env` file.)*

## 🗑️ Resetting the Environment
Messed something up? You can completely nuke the database, delete all uploaded files, and wipe all volumes by running the hard reset script. 
```bash
./scripts/clear_all.sh
```
After resetting, you can run Steps 2 and 3 to spawn a fresh, spotless installation.
