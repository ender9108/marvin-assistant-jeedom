# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Marvin Care Smart Heat is a Jeedom plugin for integrating with the Marvin Care heating optimization system. It syncs boiler/heating data via REST API, manages temperature sensor integration, provides optimization recommendations, and tracks energy savings.

**Tech Stack**: PHP, JavaScript (jQuery), Jeedom 4.4+ framework
**API**: REST with Bearer token authentication (`https://api.marvin-care.com/api/v1`)
**Languages**: FR, EN, DE, NL, ES, IT

## Plugin Structure

```
plugins/marvincare/
├── plugin_info/           # Metadata, configuration, installation
│   ├── info.json         # Plugin ID, version, requirements
│   ├── configuration.php # Admin settings UI
│   └── install.php       # Installation hooks
├── core/
│   ├── class/            # PHP business logic
│   │   ├── marvincare.class.php            # Main plugin class (cron jobs, sensors)
│   │   ├── marvincare_installation.class.php # Equipment + commands
│   │   └── marvincare_api.class.php        # API wrapper
│   ├── ajax/marvincare.ajax.php            # AJAX endpoints
│   └── i18n/                               # Translations (JSON)
├── desktop/
│   ├── php/marvincare.php                  # Equipment list/config UI
│   ├── js/marvincare.js                    # Frontend logic
│   └── modal/sensor.mapping.php            # Sensor config modal
└── core/template/dashboard/                # Custom widgets
```

## Key Architecture Concepts

### Jeedom Plugin Model
- **eqLogic** = Equipment (logical device representing a heating installation)
- **cmd** = Command (info for sensors/states, action for controls)
- `postSave()` hook auto-creates commands when equipment is saved

### API Client Pattern
`marvincare_api.class.php` handles all external communication:
- `validateLicense()` - Authentication and subscription info
- `getInstallationData()` - Real-time boiler/DHW data
- `getMetrics()` - Consumption/savings history
- `setOperatingMode()` - Change heating mode
- `sendSensorData()` - Upload temperature readings

### Cron Jobs
- `cron5()` - Periodic data sync (interval configurable: 5/10/15/30 min)
- `cronHourly()` - Metrics/savings update
- `cronDaily()` - License validation

### Subscription Feature Gating
Features are tiered by subscription (Community/Essential/Comfort/Premium). Action commands and widgets require Essential+. Check `subscription_plan` config before enabling features.

## Jeedom Conventions

### Logging
```php
log::add('marvincare', 'debug|info|error', $message);
```

### Configuration
```php
config::byKey('key', 'marvincare', $default);
config::save('key', $value, 'marvincare');
```

### Translations
- PHP: `__('text', __FILE__)`
- Templates: `{{text}}`
- Files: `core/i18n/{locale}.json`

### Security
- Always check `isConnect('admin')` in ajax/desktop files
- Use `htmlspecialchars()` for output
- API keys stored as password fields

### Command Naming
Use snake_case for logical IDs: `supply_temperature`, `set_mode_eco`, `savings_euro_month`

## Specification Document

Detailed plugin specification is in `.claude/docs/PLUGIN_JEEDOM_COMPLET.md` (1491 lines). Contains:
- Complete PHP class implementations
- UI templates and JavaScript
- Translation keys for all supported languages
- Widget HTML/CSS templates
- API endpoint specifications