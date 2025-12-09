# Guided Tours for Craft CMS

Interactive guided tours for the Craft CMS control panel to help users learn and navigate the admin interface.

![Guided Tours Screenshot](https://raw.githubusercontent.com/jorgeanzola/craft-guided-tours/main/docs/screenshots/tours-index.png)

## Requirements

- Craft CMS 5.0.0 or later
- PHP 8.2 or later

## Installation

You can install this plugin from the Plugin Store or with Composer.

### From the Plugin Store

Go to the Plugin Store in your project's Control Panel and search for "Guided Tours". Then press **Install**.

### With Composer

Open your terminal and run the following commands:

```bash
# Navigate to your project directory
cd /path/to/my-project

# Tell Composer to require the plugin
composer require jorgeanzola/craft-guided-tours

# Tell Craft to install the plugin
php craft plugin/install guided-tours
```

## Features

### 🎯 Interactive Tours

- **Welcome Tour**: Auto-starts for new users to introduce Craft CMS
- **Content Management**: Learn how to create and edit entries
- **Entry Editor**: Master the field layout and content creation
- **Assets Management**: Upload and organize media files
- **User Management**: Control user accounts and permissions
- **Categories**: Organize content with taxonomy
- **Globals**: Manage site-wide content

### ⚡ Smart Features

- **Auto-Start Tours**: Automatically shows welcome tour to new users
- **Context-Aware**: Tours appear on relevant pages with a floating help button
- **Progress Tracking**: Tracks which tours each user has completed
- **Page Detection**: Automatically redirects to the correct page for each tour
- **Permission Safe**: Handles permission errors gracefully
- **Multi-Language**: English and Spanish translations included

### 🎨 Beautiful UI

- Matches Craft's design system perfectly
- Light theme with subtle animations
- Clean, easy-to-read tour steps
- Responsive and accessible

## Usage

### For Users

1. **Access Tours**: Click "Help & Tours" in the Control Panel sidebar
2. **Browse Available Tours**: See all tours organized by category
3. **Start a Tour**: Click any tour card to begin
4. **Navigate Through Steps**: Use Next/Previous buttons or click the X to close
5. **Reset Tours**: Click "Reset" on completed tours to see them again

### For Developers

#### Creating Custom Tours

Tours are defined as JSON files in the `src/tours/` directory:

```json
{
    "title": "My Custom Tour",
    "description": "Learn how to use this custom feature",
    "icon": "info",
    "category": "content",
    "priority": 50,
    "page": "my-custom-page",
    "autoStart": false,
    "steps": [
        {
            "element": "#my-element",
            "popover": {
                "title": "Step Title",
                "description": "Step description explaining what to do",
                "side": "right",
                "align": "start"
            }
        }
    ]
}
```

#### Tour Properties

- **title**: Translatable tour name
- **description**: Translatable tour description
- **icon**: Icon name (home, edit, pencil, image, users, tags, globe, info)
- **category**: getting-started, content, assets, or advanced
- **priority**: Sort order (lower numbers appear first)
- **page**: CP page pattern (e.g., `entries/*` or `dashboard`)
- **autoStart**: Whether to show automatically for new users
- **steps**: Array of tour steps

#### Step Properties

- **element**: CSS selector for the element to highlight
- **popover.title**: Step title
- **popover.description**: Step instructions
- **popover.side**: Popover position (top, right, bottom, left)
- **popover.align**: Popover alignment (start, center, end)

#### Adding Custom Tour Paths

You can add custom tour directories via the plugin settings:

```php
// config/guided-tours.php
return [
    'customTourPaths' => [
        '/path/to/my/custom/tours',
    ],
];
```

## Configuration

Create a `config/guided-tours.php` file to customize plugin settings:

```php
<?php

return [
    // Enable/disable the plugin
    'enabled' => true,
    
    // Show welcome tour to new users
    'showWelcomeTour' => true,
    
    // Show floating help button on pages with tours
    'showFloatingButton' => true,
    
    // Additional paths to load custom tours from
    'customTourPaths' => [],
];
```

## Plugin Store Submission

This plugin is ready for Craft Plugin Store submission with:

- ✅ Craft CMS 5 compatibility
- ✅ Proper versioning and changelog
- ✅ MIT license
- ✅ Complete documentation
- ✅ Settings page
- ✅ Multi-language support
- ✅ Database migrations
- ✅ Control Panel integration
- ✅ Modern UI/UX

## Development

### Building from Source

```bash
# Clone the repository
git clone https://github.com/jorgeanzola/craft-guided-tours.git

# Install dependencies (if any)
cd craft-guided-tours
composer install
```

### Code Style

This plugin follows Craft CMS coding standards:

```bash
# Check code style
composer run ecs -- --fix

# Run PHPStan
composer run phpstan
```

## Support

- **Documentation**: [README.md](https://github.com/jorgeanzola/craft-guided-tours/blob/main/README.md)
- **Issues**: [GitHub Issues](https://github.com/jorgeanzola/craft-guided-tours/issues)
- **Discord**: [Craft CMS Discord](https://craftcms.com/discord)

## Roadmap

- [ ] Tour builder UI in Control Panel
- [ ] Video embedding in tour steps
- [ ] Tour branching (conditional steps)
- [ ] Export/import tours
- [ ] Tour analytics dashboard
- [ ] Custom tour themes

## Credits

Built with ❤️ by [jorgeanzola](https://jorgeanzola.com)

Powered by [Driver.js](https://driverjs.com/) - A lightweight, vanilla JavaScript library for creating tours and walkthroughs.

## License

This plugin is licensed under the MIT License. See [LICENSE.md](LICENSE.md) for details.

---

Brought to you by [jorgeanzola](https://jorgeanzola.com)
