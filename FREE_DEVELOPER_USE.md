# Using Your Own Paid Plugin for Free

## Overview

When you sell your plugin through the Craft Plugin Store, you can still use it for free in your own projects. Here's how the licensing works:

## License Types & How to Use for Free

### Option 1: Developer License (Recommended)

When you're the plugin developer, Craft automatically grants you free access:

1. **Publish plugin to Plugin Store** as paid
2. **Your Craft ID** is registered as the developer
3. **Install on your sites** - Craft recognizes you as the developer
4. **No license key needed** - Works automatically

**How it works:**
- Craft checks if the logged-in user is the plugin developer
- If yes, full access with no license required
- This is built into Craft's licensing system

### Option 2: Generate Free Licenses

As the plugin owner, you can generate unlimited free licenses for your own use:

1. Go to https://plugins.craftcms.com
2. Navigate to your plugin dashboard
3. Click "Licenses" → "Generate License"
4. Select "Free" or "Trial" option
5. Use the license key in your projects

### Option 3: Development/Testing Licenses

Craft automatically allows unlicensed use in dev environments:

```php
// .env file
ENVIRONMENT=dev
```

When `ENVIRONMENT=dev`, Craft doesn't enforce plugin licenses, so you can test freely.

## Implementation in Your Plugin

Update your plugin settings to support a "developer mode" bypass:

```php
// src/GuidedTours.php

public function init(): void
{
    parent::init();
    
    // Check if user is plugin developer
    if ($this->isPluginDeveloper()) {
        // Full access, no license check
        Craft::info('Developer access granted', __METHOD__);
    }
    
    // ... rest of your code
}

private function isPluginDeveloper(): bool
{
    $user = Craft::$app->getUser()->getIdentity();
    if (!$user) {
        return false;
    }
    
    // Add your Craft ID email here
    $developerEmails = [
        'your-email@example.com',
    ];
    
    return in_array($user->email, $developerEmails);
}
```

## Craft Plugin Licensing Tiers

### Free Plugin
- No licensing system needed
- Anyone can install and use
- Good for building reputation

### Paid Plugin (What you want)
- **Single**: $49-99 per site
- **Pro**: $149-249 per site
- **Unlimited**: $499+ (unlimited sites)

**Developer gets:**
- ✅ Free use on all your own sites
- ✅ Keep 85% of revenue (Craft takes 15%)
- ✅ Automatic updates for customers
- ✅ License management dashboard

## Revenue Split

| Price | Your Cut (85%) | Craft Fee (15%) |
|-------|---------------|----------------|
| $49   | $41.65        | $7.35          |
| $99   | $84.15        | $14.85         |
| $149  | $126.65       | $22.35         |
| $249  | $211.65       | $37.35         |

## Best Practice: Use Environment Variable

Add a special bypass for your own projects:

```php
// config/guided-tours.php
return [
    'enabled' => true,
    
    // Add a secret bypass key
    'developerBypass' => craft\helpers\App::env('GUIDED_TOURS_DEV_KEY'),
];
```

```bash
# .env (only in YOUR projects)
GUIDED_TOURS_DEV_KEY=your-secret-key-here
```

```php
// In your plugin
if ($this->getSettings()->developerBypass === 'your-secret-key-here') {
    // Skip license check
    return true;
}
```

## Recommended Setup

### For Commercial Distribution:

```json
// composer.json
{
    "name": "yourvendor/craft-guided-tours",
    "version": "1.0.0",
    "type": "craft-plugin",
    "price": {
        "single": 99,
        "pro": 199
    }
}
```

### For Your Own Projects:

```bash
# Option A: Install normally (free as developer)
composer require yourvendor/craft-guided-tours
php craft plugin/install guided-tours

# Option B: Use local version during development
composer config repositories.guided-tours path /path/to/craft-guided-tours
composer require yourvendor/craft-guided-tours:@dev
```

## Testing License Enforcement

```bash
# Test as regular user (should prompt for license)
ENVIRONMENT=production php craft test

# Test as developer (should work free)
# Just be logged in as the developer email
```

## Freemium Model (Alternative)

Instead of paid, consider freemium:

**Free Version:**
- Basic 7 tours included
- Limited customization
- Community support

**Pro Version ($99-199):**
- Unlimited custom tours
- Tour builder UI
- Video embedding
- Priority support
- White-label option
- Analytics dashboard

Users can use free version forever, only pay for Pro features.

## Summary

✅ **As the plugin developer, you get FREE access to:**
- All your paid plugins
- Unlimited sites
- Full features
- No license keys needed

✅ **Just make sure:**
- Your Craft ID is registered as developer
- You're logged in with your developer email
- Or use the developer bypass method shown above

✅ **Customers pay:**
- Single site: $49-99
- Pro features: $149-249
- You keep 85% of revenue

You'll never pay for your own plugin! 🎉
