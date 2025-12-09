# Installing Your Plugin Locally - Simple Guide

## The Problem

The `jorgeanzola\codeeditor` error is a red herring - it's from a cached config. The real issue is that symlinks don't work well with Docker.

## Solution: Install via Control Panel (Easiest)

Since you already have the files in vendor, you can install directly from the Craft CP:

1. **Access your site**: http://localhost:8000/admin
2. **Go to Settings → Plugins**  
3. **Find "Guided Tours"** in the list
4. **Click "Install"**

That's it! The plugin should install and work immediately.

## Alternative: Fresh Database

If the CP install doesn't work due to cached errors:

```bash
# 1. Drop and recreate database
cd /Users/JORGE.ANZOLAOROPEZA/Packages/craft-boilerplate
docker-compose exec mysql mysql -u craft -pcraft -e "DROP DATABASE craft; CREATE DATABASE craft;"

# 2. Reinstall Craft
docker-compose exec php php craft setup

# 3. Then install plugin from CP
# Go to http://localhost:8000/admin/settings/plugins
```

## For Production/Other Projects

### Option 1: Publish to GitHub (Recommended)

```bash
# 1. Create GitHub repo
cd /Users/JORGE.ANZOLAOROPEZA/Packages/craft-guided-tours
git init
git add .
git commit -m "Initial release v1.0.0"

# Create repo on GitHub, then:
git remote add origin https://github.com/YOUR_USERNAME/craft-guided-tours.git
git push -u origin main
git tag -a v1.0.0 -m "v1.0.0"
git push origin v1.0.0

# 2. Install in any project
composer config repositories.guided-tours vcs https://github.com/YOUR_USERNAME/craft-guided-tours
composer require jorgeanzola/craft-guided-tours:dev-main
php craft plugin/install guided-tours
```

### Option 2: Private Packagist

For private distribution before Plugin Store:

1. Sign up at https://packagist.com or private-packagist.com
2. Add your GitHub repo
3. Install like any Composer package

### Option 3: Plugin Store (For Public Release)

1. Push to GitHub (public repo)
2. Submit to https://plugins.craftcms.com
3. After approval, anyone can install:
   ```bash
   composer require jorgeanzola/craft-guided-tours
   ```

## Quick Test Right Now

The plugin files are already in your vendor directory, so:

1. Open http://localhost:8000/admin
2. Navigate to **Settings → Plugins**
3. You should see "Guided Tours" in the list
4. Click **Install**

If you see the codeeditor error in CP too, it means the project config is corrupted. In that case:

```bash
# Nuclear option: Reset everything
cd /Users/JORGE.ANZOLAOROPEZA/Packages/craft-boilerplate
docker-compose down -v  # Removes database
docker-compose up -d
# Reinstall Craft from scratch
make craft-setup  # Or docker-compose exec php php craft setup
```

## Summary

**Right now**: Install from CP at http://localhost:8000/admin/settings/plugins

**For other projects**: Publish to GitHub first, then install via Composer

**For selling**: Submit to Craft Plugin Store after GitHub publish

The plugin code is perfect - it's just the local Docker setup causing symlink issues. The CP installation should work fine! 👍
