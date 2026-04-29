# SMS Panel

Web-based SMS management panel for OpenVox and GoIP GSM gateways.

![PHP](https://img.shields.io/badge/PHP-7.4+-blue)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple)
![License](https://img.shields.io/badge/License-MIT-green)

## Overview

SMS Panel provides a single web interface for managing SMS communication through GSM gateways. It supports OpenVox (VS-GW series) and GoIP gateway families with multi-gateway routing, per-user port permissions, bulk campaigns, contact management, and a bilingual (RU/EN) interface.

## Features

### SMS Management
- **Send SMS** - single or multiple recipients with contact/group selection
- **Bulk Campaigns** - mass SMS with progress tracking, pause/resume, port rotation
- **Templates** - reusable messages with variable substitution (`{name}`, `{code}`)
- **Inbox / Outbox** - full message history with search, filters, and port filtering

### Gateway Support
- **OpenVox** - VS-GW1600, VS-GW2120 and compatible models (port format: `gsm-X.Y`)
- **GoIP** - GoIP 1/4/8/16/32 gateways (port format: `Line N`)
- **Multiple Gateways** - connect and manage unlimited gateways simultaneously
- **Priority Routing** - automatic gateway selection by priority with failover

### Port Management
- **Per-gateway ports** - individual port configuration with SIM number tracking
- **Port Rotation** - random, round-robin, least-used, or specific port selection
- **Usage Statistics** - messages sent per port, last used timestamps

### User Access Control
- **Roles** - administrator (full access) and user (restricted)
- **Per-port permissions** - assign specific ports with send/receive rights per user
- **Auto-selection** - single gateway/port automatically selected for the user
- **Saved defaults** - last used gateway, port, and mode remembered per user

### Contacts & Groups
- **Phone book** - store contacts with name, phone, company, notes
- **Groups** - organize contacts, send SMS to entire group
- **Import/Export** - CSV and vCard support

### Localization
- **Russian** (default) and **English** interface
- Cookie-based language persistence
- Easy to extend with new language files

## Requirements

| Component | Version |
|-----------|---------|
| PHP | 7.4+ |
| MySQL | 5.7+ (or MariaDB 10.2+) |
| Web Server | Apache 2.4+ / Nginx 1.18+ |

**PHP Extensions:** PDO, PDO_MySQL, cURL, JSON, mbstring

## Quick Start

### Installation

1. Extract to your web root:
```bash
cd /var/www/html
tar -xzf sms-panel.tar.gz
chown -R www-data:www-data sms-panel
```

2. Open the installer:
```
http://your-server/sms-panel/install.php
```

3. Follow the wizard: system check -> database setup -> gateway config -> done.

4. **Delete the installer:**
```bash
rm /var/www/html/sms-panel/install.php
```

### Default Login

- **Username:** `admin`
- **Password:** `admin123`

Change the password immediately after first login.

### Manual Installation

```bash
# Create database
mysql -u root -p -e "CREATE DATABASE sms_panel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# Import schema
mysql -u root -p sms_panel < schema.sql

# Configure
# Edit includes/config.php with your database credentials
```

## Documentation

Full user guides are available in two languages:

- **Russian:** [docs/ru/user-guide.md](docs/ru/user-guide.md)
- **English:** [docs/en/user-guide.md](docs/en/user-guide.md)

## File Structure

```
sms-panel/
├── ajax/                   # AJAX handlers
│   ├── campaign_send.php
│   ├── get_group_phones.php
│   └── search_contacts.php
├── api/
│   └── receive.php         # Incoming SMS webhook
├── docs/                   # Documentation (ru/en)
├── includes/
│   ├── config.php          # Configuration
│   ├── database.php        # Database class (PDO singleton)
│   ├── auth.php            # Authentication & authorization
│   ├── sms.php             # SMS send/receive logic
│   ├── campaign.php        # Campaign management
│   ├── contacts.php        # Contact management
│   ├── templates.php       # Template management
│   ├── lang.php            # Localization loader
│   └── lang/               # Translation files (en.php, ru.php)
├── templates/
│   └── layout.php          # Shared HTML layout
├── logs/                   # SMS logs (auto-created)
├── exports/                # Exported files
├── index.php               # Dashboard
├── send.php                # Send SMS
├── inbox.php               # Incoming messages
├── outbox.php              # Sent messages
├── bulk.php                # Bulk campaigns
├── contacts.php            # Contact management
├── groups.php              # Contact groups
├── templates.php           # Message templates
├── gateways.php            # Gateway management (admin)
├── ports.php               # Port management (admin)
├── users.php               # User management (admin)
├── settings.php            # System settings (admin)
├── login.php / logout.php  # Authentication
├── install.php             # Installation wizard
└── schema.sql              # Database schema
```

## API

### Incoming SMS Webhook

Configure your gateway to POST incoming SMS to:

```
http://your-server/sms-panel/api/receive.php
```

Accepted parameters (multiple naming formats supported):

| Parameter | Alternatives |
|-----------|-------------|
| phonenumber | from, sender, phone, srcnum |
| smscontent | content, message, text, sms, msg |
| port | portname |
| time | recvtime, datetime |

The endpoint also handles delivery status reports (DLR) via `message_id` + `status` parameters.

### OpenVox Webhook URL

```
http://SERVER/sms-panel/api/receive.php?phonenumber={PHONENUMBER}&smscontent={SMSCONTENT}&port={PORT}&portname={PORTNAME}&time={TIME}&imsi={IMSI}
```

## OpenVox Port Format

OpenVox uses modules with 4 ports each. Port N maps to `gsm-{ceil(N/4)}.{((N-1)%4)+1}`:

| Port | Format | Port | Format | Port | Format |
|------|--------|------|--------|------|--------|
| 1 | gsm-1.1 | 5 | gsm-2.1 | 9 | gsm-3.1 |
| 2 | gsm-1.2 | 6 | gsm-2.2 | 10 | gsm-3.2 |
| 3 | gsm-1.3 | 7 | gsm-2.3 | 11 | gsm-3.3 |
| 4 | gsm-1.4 | 8 | gsm-2.4 | 12 | gsm-3.4 |

GoIP uses simple line numbers: `Line 1`, `Line 2`, etc.

## Nginx Configuration

```nginx
server {
    listen 80;
    server_name sms.example.com;
    root /var/www/html/sms-panel;
    index index.php;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.1-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(git|gitignore) {
        deny all;
    }
}
```

## Security

1. Delete `install.php` after installation
2. Use HTTPS in production
3. Restrict access by IP if possible
4. Use strong passwords for database and gateways
5. Regular database backups
6. Set proper file permissions:
```bash
find . -type f -exec chmod 644 {} \;
find . -type d -exec chmod 755 {} \;
chmod 755 logs/ exports/
```

## Changelog

### v1.2
- User authentication and role-based access control
- Per-port user permissions (send/receive)
- User default gateway/port/mode preferences
- Port filtering in inbox and outbox
- Auto-select single gateway/port for users
- Port display in gsm-X.Y format throughout UI
- Bilingual interface (RU/EN)
- Full user documentation (RU/EN)

### v1.1
- Multiple gateway support
- Gateway priority routing
- Per-gateway port management
- Bulk campaign gateway selection
- Installation wizard

### v1.0
- Initial release
- OpenVox and GoIP support
- Send/receive SMS
- Bulk campaigns
- Contact management
- Message templates

## License

MIT License
