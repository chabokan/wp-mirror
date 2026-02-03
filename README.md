# Chabok Mirror - WordPress Plugin & Theme Mirror

A WordPress plugin that redirects plugin and theme downloads from WordPress.org to a custom mirror server. Perfect for restricted networks, local development environments, or when WordPress.org is unavailable.

## Features

- **Plugin Mirror**: Download WordPress plugins from your custom mirror server
- **Theme Mirror**: Download WordPress themes from your custom mirror server
- **WordPress.org Blocking**: Optional complete blocking of all requests to WordPress.org
- **Connection Testing**: Built-in connection tester to verify mirror server availability
- **Easy Configuration**: Simple admin interface for mirror setup
- **Dashboard Widget**: Includes a promotional dashboard widget for Chabokan hosting services
- **Singleton Pattern**: Clean, efficient code architecture

## Installation

### Method 1: Manual Installation

1. Download the plugin files
2. Upload the `chabok-mirror.php` file to your `/wp-content/plugins/chabok-mirror/` directory
3. Activate the plugin through the 'Plugins' menu in WordPress
4. Go to Settings → Chabok Mirror to configure

### Method 2: WordPress Admin

1. Download the plugin as a ZIP file
2. Go to WordPress Admin → Plugins → Add New → Upload Plugin
3. Upload the ZIP file and activate
4. Go to Settings → Chabok Mirror to configure

## Configuration

After activating the plugin:

1. Navigate to **Settings → Chabok Mirror**
2. Enter your mirror server URL (e.g., `http://mirror2.chabokan.net`)
3. Enable mirroring for plugins and/or themes as needed
4. (Optional) Enable WordPress.org blocking to force all requests through your mirror
5. Click "Save Settings"
6. Use the "Test Connection" button to verify your mirror server is responding

## Mirror Server Requirements

Your mirror server should implement the following API endpoints:

### For Plugins

- **Plugin Info**: `GET /wordpress/plugin/{slug}/info/`
  - Returns: JSON with plugin information (compatible with WordPress.org API response)
  
- **Plugin Download**: `GET /wordpress/plugin/{slug}/download/`
  - Returns: ZIP file of the plugin

### For Themes

- **Theme Info**: `GET /wordpress/theme/{slug}/info/`
  - Returns: JSON with theme information (compatible with WordPress.org API response)
  
- **Theme Download**: `GET /wordpress/theme/{slug}/download/`
  - Returns: ZIP file of the theme

### Health Check

- **Health Endpoint**: `GET /health/`
  - Returns: 200 OK status (used by the connection tester)

## API Response Format

The mirror server should return JSON responses compatible with WordPress.org API format. Example:

```json
{
  "name": "Plugin Name",
  "slug": "plugin-slug",
  "version": "1.0.0",
  "author": "Author Name",
  "download_link": "http://mirror.example.com/wordpress/plugin/plugin-slug/download/",
  "sections": {
    "description": "Plugin description here"
  }
}
```

## How It Works

1. **Plugin/Theme Info Requests**: When WordPress requests plugin or theme information, the plugin intercepts the API call and redirects it to your mirror server
2. **Download Requests**: When WordPress downloads a plugin or theme, the download URL is replaced with your mirror server URL
3. **Fallback Behavior**: If the mirror server doesn't respond and blocking is disabled, requests fall back to WordPress.org
4. **Complete Blocking**: When enabled, all WordPress.org requests are blocked, ensuring 100% local operations

## Use Cases

- **Restricted Networks**: Environments where WordPress.org is blocked or inaccessible
- **Local Development**: Speed up plugin/theme installations with a local mirror
- **Private Repositories**: Host custom or modified plugins/themes on your own server
- **Bandwidth Optimization**: Reduce external bandwidth usage in multi-site setups
- **Compliance**: Meet data governance requirements by controlling all external connections

## Dashboard Widget

The plugin includes a dashboard widget promoting Chabokan WordPress hosting services. The widget displays:

- Hosting features (speed, support, backups, SSL)
- Special discount code: **WP-MIRROR** (20% off first purchase)
- Direct link to Chabokan hosting plans

## Security

- Direct file access is prevented with `ABSPATH` check
- All URLs are sanitized and validated
- Uses WordPress HTTP API for secure requests
- Follows WordPress coding standards and best practices

## Filters and Hooks

The plugin uses the following WordPress filters:

- `plugins_api` - Intercepts plugin information requests
- `themes_api` - Intercepts theme information requests
- `upgrader_pre_download` - Intercepts download requests
- `pre_http_request` - Blocks WordPress.org requests (when enabled)

## Development

### Requirements

- WordPress 5.0 or higher
- PHP 7.0 or higher

### Code Structure

- **Singleton Pattern**: Ensures only one instance of the plugin runs
- **OOP Design**: Clean, maintainable object-oriented code
- **WordPress Standards**: Follows WordPress coding standards and best practices
- **Localization Ready**: Uses WordPress translation functions

## Translation

The plugin is translation-ready with the text domain `chabok-mirror`. To translate:

1. Use the provided POT file (to be generated)
2. Create translations in `/languages/` directory
3. Load translations using WordPress translation tools

## Support

For issues, questions, or contributions:

- **GitHub**: [https://github.com/chabokan/wp-mirror](https://github.com/chabokan/wp-mirror)
- **Website**: [https://chabokan.net](https://chabokan.net)

## License

This plugin is licensed under the GPL v2 or later.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.

This program is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.
```

## Changelog

### 1.0.0
- Initial release
- Plugin mirroring support
- Theme mirroring support
- WordPress.org blocking option
- Connection testing feature
- Dashboard widget with Chabokan hosting promotion

## Credits

Developed by **Chabokan** ([https://chabokan.net](https://chabokan.net))

---

**Note**: This plugin requires a compatible mirror server to function. The mirror server implementation is not included and must be set up separately.
