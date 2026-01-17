# SMS Panel

Web-based SMS management panel for OpenVox and GoIP GSM gateways.

![PHP](https://img.shields.io/badge/PHP-7.4+-blue)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple)
![License](https://img.shields.io/badge/License-MIT-green)

## Features

### Core Features
- 📤 **Send SMS** - Single and bulk SMS sending
- 📥 **Inbox** - Receive and manage incoming messages
- 📊 **Dashboard** - Real-time statistics and overview
- 📋 **Templates** - Reusable message templates with variables
- 👥 **Contacts** - Contact management with groups
- 📱 **Campaigns** - Bulk SMS campaigns with progress tracking

### Gateway Support
- **OpenVox** - VS-GW1600, VS-GW2120 and other GSM gateways
- **GoIP** - GoIP 1/4/8/16/32 GSM gateways
- **Multiple Gateways** - Configure and manage multiple gateways
- **Port Management** - Per-gateway port configuration with SIM tracking

### Advanced Features
- 🔄 **Port Rotation** - Random, linear, or specific port selection
- 📈 **Statistics** - Per-port and per-gateway message counters
- 🌍 **Multi-language** - English and Russian interface
- 🔌 **API** - Webhook for receiving SMS notifications
- 📝 **Logging** - Detailed send/receive logs

## Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher (or MariaDB 10.2+)
- PHP Extensions: PDO, PDO_MySQL, cURL, JSON
- Web server: Apache/Nginx

## Installation

### Quick Install

1. **Download and extract** to your web root:
```bash
cd /var/www/html
tar -xzf sms-panel.tar.gz
```

2. **Run the installer**:
```
http://your-server/sms-panel/install.php
```

3. **Follow the wizard** to configure database and gateway

4. **Delete install.php** after installation:
```bash
rm /var/www/html/sms-panel/install.php
```

### Manual Installation

1. **Create database**:
```sql
CREATE DATABASE sms_panel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

2. **Import schema**:
```bash
mysql -u root -p sms_panel < schema.sql
```

3. **Configure** `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'sms_panel');
```

4. **Set permissions**:
```bash
chmod 755 logs/ exports/
chown -R www-data:www-data logs/ exports/
```

## Configuration

### Gateway Setup

1. Go to **Settings → Gateways**
2. Click **Add Gateway**
3. Configure:
   - **Name**: Descriptive name (e.g., "Office Gateway")
   - **Type**: OpenVox or GoIP
   - **Host**: Gateway IP address
   - **Port**: HTTP port (default: 80)
   - **Username/Password**: Gateway credentials
   - **Channels**: Number of GSM modules/ports

4. Go to **Settings → Gateway Ports**
5. Click **Generate Ports** for your gateway

### OpenVox Port Format

OpenVox uses modules with 4 ports each:
```
Port 1  → gsm-1.1
Port 2  → gsm-1.2
Port 3  → gsm-1.3
Port 4  → gsm-1.4
Port 5  → gsm-2.1
Port 6  → gsm-2.2
...
Port 12 → gsm-3.4
```

### GoIP Port Format

GoIP uses simple line numbers:
```
Port 1 → Line 1
Port 2 → Line 2
...
```

## Usage

### Sending SMS

1. Go to **Send SMS**
2. Enter phone number(s) - one per line or comma-separated
3. Select template or type message
4. Choose gateway and port mode:
   - **Random**: Random port selection
   - **Linear**: Round-robin rotation
   - **Specific**: Use selected port only
5. Click **Send**

### Bulk Campaigns

1. Go to **Bulk SMS → Create Campaign**
2. Add recipients:
   - Paste numbers (one per line)
   - Upload CSV file
   - Import from contact group
3. Write message (use `{name}` for personalization)
4. Configure:
   - Gateway (specific or all)
   - Port mode
   - Send delay between messages
5. Save draft and start when ready

### Templates

Create templates with variables:
```
Hello {name}! Your verification code is {code}.
```

Variables are replaced when sending to contacts with matching data.

### Incoming SMS

Configure your gateway to send SMS notifications to:
```
http://your-server/sms-panel/api/receive.php
```

For OpenVox, set the webhook URL in gateway settings.

## API

### Receive SMS Webhook

**Endpoint**: `POST /api/receive.php`

**Parameters** (form-data):
- `from` - Sender phone number
- `to` - Recipient number
- `message` - Message text
- `port` - Gateway port (optional)

**Example**:
```bash
curl -X POST http://your-server/sms-panel/api/receive.php \
  -d "from=+79001234567" \
  -d "to=+79009876543" \
  -d "message=Hello!"
```

## File Structure

```
sms-panel/
├── includes/
│   ├── config.php      # Configuration
│   ├── database.php    # Database class
│   ├── sms.php         # SMS sending class
│   ├── campaign.php    # Campaign management
│   ├── contacts.php    # Contact management
│   ├── templates.php   # Template management
│   └── lang/
│       ├── en.php      # English translations
│       └── ru.php      # Russian translations
├── templates/
│   └── layout.php      # HTML layout template
├── ajax/               # AJAX handlers
├── api/                # API endpoints
├── logs/               # SMS logs
├── exports/            # Exported files
├── index.php           # Dashboard
├── send.php            # Send SMS
├── inbox.php           # Incoming messages
├── outbox.php          # Sent messages
├── bulk.php            # Bulk campaigns
├── contacts.php        # Contacts
├── groups.php          # Contact groups
├── templates.php       # Message templates
├── gateways.php        # Gateway management
├── ports.php           # Port management
├── settings.php        # Settings
├── schema.sql          # Database schema
├── install.php         # Installation wizard
└── README.md           # This file
```

## Troubleshooting

### Common Issues

**Cannot connect to gateway**
- Check gateway IP and port
- Verify credentials
- Ensure gateway HTTP API is enabled

**Messages not sending**
- Check logs in `logs/` directory
- Verify port is active and has SIM card
- Check gateway status

**Incoming SMS not received**
- Configure webhook URL in gateway settings
- Check `api/receive.php` permissions
- Verify server is accessible from gateway

### Logs

SMS logs are stored in `logs/` directory:
- `sms_YYYY-MM-DD.log` - Single SMS logs
- `campaign_YYYY-MM-DD.log` - Campaign logs

## Security

- Delete `install.php` after installation
- Use strong database passwords
- Restrict access by IP if possible
- Keep PHP and MySQL updated
- Set proper file permissions

## License

MIT License - feel free to use and modify.

## Contributing

Pull requests are welcome. For major changes, please open an issue first.

## Support

For issues and feature requests, please use GitHub Issues.
