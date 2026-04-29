# SMS Panel - User Guide

## System Overview

**SMS Panel** is a web-based SMS management panel for OpenVox and GoIP GSM gateways. The system allows sending and receiving SMS messages, managing contacts, creating bulk campaigns, and controlling multiple gateways from a single interface.

### Key Features

- Send SMS to one or multiple recipients
- Bulk campaigns with progress tracking, pause/resume
- Receive incoming SMS via webhook
- Message templates with variables (`{name}`, `{code}`, etc.)
- Phone book with groups and CSV import
- Multiple gateway support (OpenVox, GoIP)
- Port (SIM card) management with rotation
- Role-based access control: administrators and users
- Per-port user permissions (send/receive)
- Anti-spam protection
- Bilingual interface (Russian / English)

### System Requirements

| Component | Version |
|-----------|---------|
| PHP | 7.4+ |
| MySQL / MariaDB | 5.7+ / 10.2+ |
| Web Server | Apache 2.4+ or Nginx 1.18+ |
| PHP Extensions | PDO, PDO_MySQL, cURL, JSON, mbstring |

---

## 1. User Roles

### Administrator

Administrators have full access to all system features:

- Gateway and port management
- User creation and management
- Port permission assignment
- System settings (anti-spam, SMS receiving)
- View all incoming and outgoing messages
- Send through any port on any gateway

### User

Regular users work only with the ports assigned by an administrator:

- See incoming SMS only on their assigned ports
- See outgoing SMS only through their assigned ports
- Send SMS only through assigned ports
- If only one port is assigned - it is selected automatically
- If only one gateway is available - it is selected automatically
- The system remembers last send settings (gateway, port, mode)
- No access to: Gateways, Ports, Users, Settings sections

---

## 2. Login

1. Open the panel in your browser: `http://server-address/sms-panel/`
2. Enter your username and password
3. Click **Login**

You can switch the interface language on the login page (EN / RU) or in the sidebar after login.

---

## 3. Dashboard

After login, the dashboard displays statistics:

- **Received SMS** - total incoming messages
- **Sent SMS** - total outgoing messages
- **Pending** - messages awaiting delivery
- **Failed** - messages with send errors

Below are:

- **Quick Actions** - links to main features
- **Recent Inbox** - last 5 received SMS
- **Recent Outbox** - last 5 sent SMS

> Regular users only see messages related to their assigned ports.

---

## 4. Sending SMS

### Sending a Single Message

1. Go to **Send SMS** in the sidebar
2. Enter the recipient's phone number (or multiple numbers separated by commas / newlines)
3. Enter the message text or select a template
4. Configure sending options (see below)
5. Click **Send**

### Adding Recipients

Numbers can be added in several ways:

- Type manually in the field (separated by commas, spaces, or newlines)
- Click the contacts button to the right of the field and select from the phone book
- Select a group from the "Add from Group" dropdown
- Click a contact in the right sidebar panel

### Sending Options

#### Gateway Selection

- If only one gateway is available - it is shown as text (auto-selected)
- If multiple are available - select from the dropdown
- "Automatic" option uses the gateway with the highest priority

#### Port Selection

- If only one port is available - it is shown as text (auto-selected)
- If multiple ports are available - choose a mode:

| Mode | Description |
|------|-------------|
| **Specific Port** | You explicitly choose a port from the list |
| **Random** | System picks a random port from your available ones |
| **Round Robin** | Ports are used in sequence |
| **Least Used** | The port with the fewest sent messages is selected |

> The system remembers your last gateway, port, and mode selection. They will be pre-selected on your next send.

### Port Format

For **OpenVox** gateways, ports are displayed in `gsm-X.Y` format, where:
- `X` - module number (each module contains 4 ports)
- `Y` - port number within the module (1-4)

| Port | Format | Module |
|------|--------|--------|
| 1 | gsm-1.1 | Module 1 |
| 2 | gsm-1.2 | Module 1 |
| 3 | gsm-1.3 | Module 1 |
| 4 | gsm-1.4 | Module 1 |
| 5 | gsm-2.1 | Module 2 |
| 8 | gsm-2.4 | Module 2 |
| 9 | gsm-3.1 | Module 3 |
| 16 | gsm-4.4 | Module 4 |
| 17 | gsm-5.1 | Module 5 |
| 20 | gsm-5.4 | Module 5 |

For **GoIP** gateways, ports are shown as `Line 1`, `Line 2`, etc.

### Character Counter

Below the message field, the character count and SMS parts are shown:
- Up to 160 characters - 1 SMS
- 161-320 characters - 2 SMS (orange indicator)
- Over 320 characters - 3+ SMS (red indicator)

### Anti-Spam

The system limits how often messages can be sent to the same number. Default: once per 60 seconds. Administrators can change this interval in Settings.

---

## 5. Inbox

The **Inbox** section shows all received SMS messages.

### Filtering

- **Search** - by phone number or message text
- **All / Unread** - filter by read status
- **Port filter** - show messages only on a specific port

> For single-port users, the filter is automatically set to their port. Multi-port users can select a specific port or "All Ports".

### Message Actions

- **View** - click on the number or text to open the full message
- **Reply** - opens the send form with the number pre-filled
- **Delete** - delete the message
- **Bulk actions** - check multiple messages to mark as read or delete in bulk

Viewing a message automatically marks it as read.

### Message Details

Each incoming message shows:
- Sender's number (and contact name, if in the phone book)
- Message text
- Port that received the message
- Date and time received

---

## 6. Outbox

The **Outbox** section shows all sent SMS messages.

### Message Statuses

| Status | Description |
|--------|-------------|
| **Sent** | Message successfully delivered to the gateway |
| **Pending** | Awaiting delivery |
| **Failed** | Error during sending |
| **Delivered** | Delivery to recipient confirmed |

### Filtering

- **Search** - by number or text
- **Status filter** - show only messages with a specific status
- **Port filter** - show messages sent through a specific port

### Actions

- **Resend** - retry a failed message
- **Send** - open the send form to this number
- **Delete** - remove the record

---

## 7. Bulk SMS (Campaigns)

### Creating a Campaign

1. Go to **Bulk SMS** > **New Campaign**
2. Set the campaign name
3. Add recipients using one of these methods:
   - **Paste** - enter numbers, one per line (format: `number;name`)
   - **CSV file** - upload a file with numbers
   - **From group** - select a contact group
4. Write the message text
   - Use `{name}` to insert the recipient's name
5. Configure settings:
   - **Gateway** - specific or all available
   - **Port mode** - random / round robin / specific
   - **Delay** - pause between messages (recommended 1000-3000 ms)
6. Click **Save** (creates a draft)

### Campaign Management

| Action | Description |
|--------|-------------|
| **Start** | Begin sending |
| **Pause** | Temporarily stop (can be resumed) |
| **Resume** | Continue a paused campaign |
| **Cancel** | Stop the campaign (remaining messages will not be sent) |
| **Delete** | Remove the campaign and all its messages |

### Progress Tracking

The campaign page shows:
- Progress bar: sent / total
- Statistics: pending, sent, failed, delivered
- Message table with detailed status for each recipient

---

## 8. Message Templates

### Creating a Template

1. Go to **Templates** > **Add Template**
2. Enter a name
3. Write the text with variables in curly braces:
   ```
   Hello {name}! Your verification code is {code}. Valid for 5 minutes.
   ```
4. Click **Save**

### Using Templates

When sending SMS:
1. Select a template from the "Use Template" dropdown
2. The template text is inserted into the message field
3. Replace variables with actual values

In bulk campaigns, the `{name}` variable is automatically replaced with the contact's name.

### Default Templates

| Template | Text | Variables |
|----------|------|-----------|
| Welcome | Hello {name}! Welcome to our service. | name |
| Verification | Your code: {code}. Valid 5 min. | code |
| Reminder | Dear {name}, reminder: {event} on {date} | name, event, date |

---

## 9. Contacts

### Adding a Contact

1. Go to **Contacts** > **Add Contact**
2. Fill in the fields:
   - **Name** (required)
   - **Phone** (required)
   - **Company**, **Email**, **Notes** (optional)
   - **Group** - select from existing groups
3. Click **Save**

### Importing from CSV

1. Click **Import Contacts**
2. Select a CSV file
3. CSV format: `Name;Phone;Company;Email;Notes;GroupID`
   - Separator: semicolon
   - Required fields: Name, Phone

### Exporting Contacts

- **CSV** - export in CSV format
- **vCard** - export in .vcf format

### Quick Send

On the contact page or in the contact list, click the send SMS button - the send form opens with the number pre-filled.

---

## 10. Contact Groups

### Managing Groups

1. Go to **Groups**
2. Create a group with:
   - Name
   - Description (optional)
   - Color for visual identification

### Using Groups

- The group list shows the number of contacts in each group
- You can send SMS to an entire group with one button
- Groups are available when creating bulk campaigns
- When sending from a group, the contact name is inserted into the `{name}` variable

---

## 11. Administration

> The sections below are only accessible to administrators.

### Gateway Management

**Gateways** > **Add Gateway**

| Field | Description | Example |
|-------|-------------|---------|
| Name | Descriptive name | "Office Gateway" |
| Type | Gateway type | OpenVox / GoIP |
| Host | IP address | 192.168.1.100 |
| Port | HTTP port | 80 |
| Username | API username | admin |
| Password | API password | ****** |
| Channels | Number of SIM slots | 8 / 16 / 32 |
| Priority | Higher = used first | 10 |

After adding a gateway, go to **Gateway Ports** and click **Generate Ports**.

### Port Management

In **Gateway Ports**, for each port you can:

- Set a name
- Assign a SIM card number
- Enable/disable the port
- View statistics: messages sent, last used

### User Management

**Users** > **Add User**

1. Enter details: username, password, name, email, role
2. Assign ports:
   - Select a gateway and specific ports
   - For each port, set permissions: **Send** and/or **Receive**
   - "Select all" / "Deselect all" toggles all checkboxes (including Send/Receive)
3. Administrators automatically have access to all ports

### System Settings

In **Settings**:

- **Anti-spam** - minimum interval between SMS to the same number (0 to disable)
- **Receive SMS** - webhook URL for gateway configuration
- **Statistics** - total received and sent SMS counts
- **System info** - PHP version, server time, timezone

---

## 12. Receiving SMS Configuration

To receive incoming SMS, you need to configure your gateway to forward messages to the panel's webhook URL.

### Webhook URL

```
http://server-address/sms-panel/api/receive.php
```

### OpenVox Setup

1. Open the gateway's web interface
2. Go to **SMS** > **SMS Settings** > **HTTP to SMS**
3. Enable **SMS to HTTP**
4. Set the URL:
   ```
   http://server-address/sms-panel/api/receive.php?phonenumber={PHONENUMBER}&smscontent={SMSCONTENT}&port={PORT}&portname={PORTNAME}&time={TIME}&imsi={IMSI}
   ```

### GoIP Setup

1. Open the gateway's web interface
2. Go to **SMS** > **SMS Configuration**
3. Set mode to **HTTP** and enter the panel URL

### Supported Parameters

The endpoint accepts multiple parameter naming formats:

| Parameter | Alternatives | Description |
|-----------|-------------|-------------|
| phonenumber | from, sender, phone, srcnum | Sender's number |
| smscontent | content, message, text, sms, msg | Message text |
| port | portname | Gateway port (gsm-1.1) |
| time | recvtime, datetime | Receive time |
| imsi | - | SIM card IMSI |

### Delivery Reports

The endpoint also supports delivery status reports (DLR):

| Parameter | Description |
|-----------|-------------|
| message_id / id / msgid / smsid | Message ID |
| status / dlrstatus | Delivery status |

---

## 13. Logs

The system stores logs in the `logs/` directory:

| File | Contents |
|------|----------|
| `incoming_YYYY-MM-DD.log` | Incoming SMS (webhook data) |
| `outgoing_YYYY-MM-DD.log` | Outgoing SMS (gateway requests and responses) |

Logs are useful for diagnosing sending/receiving issues.

---

## 14. Troubleshooting

### SMS Not Sending

1. Check gateway connectivity: `ping gateway-ip`
2. Check HTTP port: `curl http://gateway-ip/`
3. Verify gateway credentials are correct
4. Ensure the port has an active SIM card
5. Check SIM balance and signal level
6. Review logs: `logs/outgoing_YYYY-MM-DD.log`

### Incoming SMS Not Received

1. Verify the webhook URL in gateway settings
2. Ensure the server is reachable from the gateway's network
3. Check file permissions: `chmod 755 api/receive.php`
4. Review logs: `logs/incoming_YYYY-MM-DD.log`
5. Check web server logs (nginx/apache)

### User Cannot See Their Messages

1. Ensure ports are assigned to the user (Users > Edit)
2. Check that **Send** and **Receive** checkboxes are enabled
3. The port in inbox/outbox records must match the user's assigned port number

### Database Connection Failed

1. Check that MySQL is running: `systemctl status mysql`
2. Verify settings in `includes/config.php`
3. Test connection: `mysql -u user -p database_name`

### Anti-Spam Blocking

If you see "Wait N seconds" error:
- Wait for the interval to expire
- Or ask the administrator to reduce the interval in Settings

---

## 15. Security

### Recommendations

1. **Delete `install.php`** after installation
2. **Use HTTPS** in production
3. **Restrict access** by IP if possible
4. **Strong passwords** for database and gateways
5. **Regular backups** of the database
6. **Keep software updated** (PHP, MySQL, web server)

### File Permissions

```bash
find /var/www/html/sms-panel -type f -exec chmod 644 {} \;
find /var/www/html/sms-panel -type d -exec chmod 755 {} \;
chmod 755 logs/ exports/
chown -R www-data:www-data /var/www/html/sms-panel
```

---

## Appendix A. File Structure

```
sms-panel/
├── ajax/                   # AJAX handlers
│   ├── campaign_send.php   # Campaign message sender
│   ├── get_group_phones.php # Get group phone numbers
│   └── search_contacts.php  # Search contacts
├── api/
│   └── receive.php         # Incoming SMS webhook
├── docs/                   # Documentation
│   ├── ru/                 # Russian version
│   └── en/                 # English version
├── includes/
│   ├── config.php          # Database and app configuration
│   ├── database.php        # Database class (PDO)
│   ├── auth.php            # Authentication and authorization
│   ├── sms.php             # SMS send/receive logic
│   ├── campaign.php        # Campaign management
│   ├── contacts.php        # Contact management
│   ├── templates.php       # Template management
│   ├── lang.php            # Localization system
│   └── lang/
│       ├── en.php          # English translations
│       └── ru.php          # Russian translations
├── templates/
│   └── layout.php          # HTML layout (sidebar, styles)
├── logs/                   # Logs (auto-created)
├── exports/                # Exported files
├── index.php               # Dashboard
├── login.php               # Login page
├── logout.php              # Logout
├── send.php                # Send SMS
├── inbox.php               # Incoming messages
├── outbox.php              # Sent messages
├── bulk.php                # Bulk campaigns
├── contacts.php            # Contacts
├── groups.php              # Contact groups
├── templates.php           # Message templates
├── gateways.php            # Gateway management (admin)
├── ports.php               # Port management (admin)
├── users.php               # User management (admin)
├── settings.php            # System settings (admin)
├── install.php             # Installation wizard
├── schema.sql              # Database schema
└── README.md               # Project description
```

## Appendix B. OpenVox Port Table

Formula: port N = `gsm-{ceil(N/4)}.{((N-1) mod 4) + 1}`

| Port | Format | Port | Format | Port | Format |
|------|--------|------|--------|------|--------|
| 1 | gsm-1.1 | 9 | gsm-3.1 | 17 | gsm-5.1 |
| 2 | gsm-1.2 | 10 | gsm-3.2 | 18 | gsm-5.2 |
| 3 | gsm-1.3 | 11 | gsm-3.3 | 19 | gsm-5.3 |
| 4 | gsm-1.4 | 12 | gsm-3.4 | 20 | gsm-5.4 |
| 5 | gsm-2.1 | 13 | gsm-4.1 | 21 | gsm-6.1 |
| 6 | gsm-2.2 | 14 | gsm-4.2 | 22 | gsm-6.2 |
| 7 | gsm-2.3 | 15 | gsm-4.3 | 23 | gsm-6.3 |
| 8 | gsm-2.4 | 16 | gsm-4.4 | 24 | gsm-6.4 |

---

*SMS Panel v1.2*
