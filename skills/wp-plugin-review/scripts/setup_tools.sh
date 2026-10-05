#!/bin/bash
# WordPress Plugin Review - Tool Setup Script
# Installs PHPCS with WordPress Coding Standards, PHPStan, and PHPUnit

set -e

echo "=================================="
echo "WP Plugin Review - Tool Setup"
echo "=================================="

TOOLS_DIR="${HOME}/.wp-review-tools"
LOCAL_BIN="${HOME}/.local/bin"
mkdir -p "$TOOLS_DIR"
mkdir -p "$LOCAL_BIN"

# Check if PHP is available
if ! command -v php &> /dev/null; then
    echo "📦 PHP is not installed. Please install PHP first (e.g., 'brew install php' on macOS or 'sudo apt-get install php-cli' on Ubuntu)."
    exit 1
fi

echo "✅ PHP $(php -v | head -1 | awk '{print $2}') available"

# Check if Composer is available
if ! command -v composer &> /dev/null; then
    echo "📦 Installing Composer locally..."
    cd /tmp
    php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
    php composer-setup.php --quiet
    mv composer.phar "$LOCAL_BIN/composer"
    rm -f composer-setup.php
    export PATH="$LOCAL_BIN:$PATH"
fi

echo "✅ Composer available"

# Install PHPCS + WordPress Coding Standards
if [ ! -f "$TOOLS_DIR/vendor/bin/phpcs" ]; then
    echo "📦 Installing PHPCS + WordPress Coding Standards..."
    cd "$TOOLS_DIR"
    
    composer init --no-interaction --name="wp-review/tools" --quiet 2>/dev/null || true
    composer require --dev \
        squizlabs/php_codesniffer:"^3.7" \
        wp-coding-standards/wpcs:"^3.0" \
        phpcompatibility/phpcompatibility-wp:"*" \
        dealerdirect/phpcodesniffer-composer-installer:"^1.0" \
        --quiet 2>/dev/null
    
    echo "✅ PHPCS + WPCS installed"
else
    echo "✅ PHPCS + WPCS already installed"
fi

# Verify WPCS standards are registered
echo ""
echo "Registered PHPCS standards:"
"$TOOLS_DIR/vendor/bin/phpcs" -i

# Install PHPStan
if [ ! -f "$TOOLS_DIR/vendor/bin/phpstan" ]; then
    echo "📦 Installing PHPStan..."
    cd "$TOOLS_DIR"
    composer require --dev phpstan/phpstan:"^1.10" --quiet 2>/dev/null
    echo "✅ PHPStan installed"
else
    echo "✅ PHPStan already installed"
fi

# Install PHPUnit
if [ ! -f "$TOOLS_DIR/vendor/bin/phpunit" ]; then
    echo "📦 Installing PHPUnit..."
    cd "$TOOLS_DIR"
    composer require --dev phpunit/phpunit:"^10.0" --quiet 2>/dev/null
    echo "✅ PHPUnit installed"
else
    echo "✅ PHPUnit already installed"
fi

# Create convenience symlinks
echo ""
echo "📋 Creating convenience aliases in $LOCAL_BIN..."

ln -sf "$TOOLS_DIR/vendor/bin/phpcs" "$LOCAL_BIN/phpcs"
ln -sf "$TOOLS_DIR/vendor/bin/phpcbf" "$LOCAL_BIN/phpcbf"
ln -sf "$TOOLS_DIR/vendor/bin/phpstan" "$LOCAL_BIN/phpstan"
ln -sf "$TOOLS_DIR/vendor/bin/phpunit" "$LOCAL_BIN/phpunit"

echo ""
echo "=================================="
echo "✅ All tools installed successfully!"
echo "=================================="
echo ""
echo "Make sure $LOCAL_BIN is in your PATH."
echo "Available commands:"
echo "  phpcs --standard=WordPress /path/to/plugin"
echo "  phpcbf --standard=WordPress /path/to/plugin  (auto-fix)"
echo "  phpstan analyse --level=5 /path/to/plugin"
echo "  phpunit (run from plugin directory with phpunit.xml)"
echo ""
echo "PHPCS Standards available:"
"$TOOLS_DIR/vendor/bin/phpcs" -i
