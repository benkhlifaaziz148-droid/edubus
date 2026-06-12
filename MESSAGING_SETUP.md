# EduBus MQTT Messagerie - Setup Guide

## Overview
The EduBus admin dashboard now includes a real-time messaging system using MQTT (HiveMQ broker) on the topic `edubus`. This allows team members (administrators, drivers, school staff) to communicate in real-time through the dashboard.

## Features
- ✅ Real-time messaging via MQTT
- ✅ HiveMQ public broker integration (no setup required)
- ✅ Persistent message storage in database
- ✅ User avatars with color-coded identification
- ✅ Message history tracking
- ✅ Automatic reconnection
- ✅ French language support

## Architecture

### Components Created

1. **Frontend:**
   - `modals/modal-messagerie.php` - Chat UI modal
   - `assets/js/mqtt-client.js` - MQTT connection and messaging logic

2. **Backend:**
   - `handlers/messagerie-handler.php` - Message storage and retrieval

3. **Database:**
   - `migrations_messages.sql` - SQL migration for messages table

4. **Layout Updates:**
   - `layout/header.php` - Added Paho MQTT library
   - `layout/topbar.php` - Added messaging button to header
   - `layout/footer.php` - Added mqtt-client.js script
   - `pages/dashboard.php` - Added messaging section card

## Installation & Setup

### Step 1: Create Database Table

Run the SQL migration to create the messages table:

```sql
-- Open phpMyAdmin or MySQL client
-- Navigate to your 'edubus' database
-- Run the contents of migrations_messages.sql

-- Or simply execute:
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sender` VARCHAR(255) NOT NULL,
  `text` LONGTEXT NOT NULL,
  `topic` VARCHAR(100) NOT NULL DEFAULT 'edubus',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_topic (topic),
  INDEX idx_created_at (created_at),
  INDEX idx_sender (sender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Step 2: Open Your Dashboard
The messaging feature is automatically integrated. Simply:

1. Open your EduBus admin dashboard
2. Click the **chat icon** (<i class="fas fa-comments"></i>) in the top-right header
3. Or click the **"Ouvrir Chat"** button on the dashboard

### Step 3: Send a Message
- Type your message in the input field
- Press **Enter** or click the Send button
- Messages appear immediately and are synchronized across all connected clients

## MQTT Configuration

### Broker Details
- **Source de config:** `config/mqtt.php` (copie de `config/mqtt.example.php`)
- **Broker (défaut):** mqtt-dashboard.com
- **WebSocket (dashboard):** `websocketPort` + `websocketPath` (par défaut `8884` + `/mqtt`)
- **MQTT natif (mobile):** `tlsPort`/`tcpPort` (par défaut `8883`/`1883`)
- **Topic:** `edubus/chat`

### How It Works

1. **Connection:** When you open the messagerie, the client reads `window.EDUBUS_MQTT_CONFIG` from server config
2. **Subscription:** The client subscribes to the configured topic (`edubus/chat` by default)
3. **Publishing:** When you send a message, it's published to the same configured topic
4. **Receiving:** All connected clients receive messages in real-time
5. **Storage:** Messages are saved to the database for persistence

## API Endpoints

### Send Message (Database Storage)
```php
POST /handlers/messagerie-handler.php
action=send_message&sender=admin&text=Message text&topic=edubus
```

### Retrieve Messages
```php
GET /handlers/messagerie-handler.php?action=get_messages&topic=edubus&limit=50
```

### Delete Old Messages
```php
POST /handlers/messagerie-handler.php
action=delete_messages&days=7
```

### MQTT Credentials (Web + Flutter)
```http
GET /api/mqtt-credentials.php?transport=tcp&secure=true
```

Optional params:
- `transport=websocket` for browser-style WebSocket settings
- `secure=true|false` to choose TLS or plain TCP when `transport=tcp`
- `parentId=<id>` to receive `parentTopic` and deterministic parent client id

### Flutter (mqtt_client) with server config
```dart
final res = await http.get(
   Uri.parse('https://your-domain/edubus-admin/api/mqtt-credentials.php?transport=tcp&secure=true'),
);
final cfg = jsonDecode(res.body);

final clientId = cfg['clientId'] ?? 'parent_${DateTime.now().millisecondsSinceEpoch}';
final topic = cfg['chatTopic'] ?? cfg['topic'] ?? 'edubus/chat';

final client = MqttServerClient(cfg['host'], clientId)
   ..port = cfg['port']
   ..secure = cfg['secure'] == true
   ..autoReconnect = true
   ..keepAlivePeriod = 60;

client.connectionMessage = MqttConnectMessage()
      .withClientIdentifier(clientId)
      .authenticateAs(cfg['username'] ?? '', cfg['password'] ?? '')
      .startClean();

await client.connect();
client.subscribe(topic, MqttQos.atMostOnce);
```

## Usage Examples

### JavaScript - Send Custom Message
```javascript
// From browser console or script
if (mqttClient) {
    mqttClient.publish("Hello from the admin dashboard!");
}
```

### JavaScript - Custom Callback
```javascript
// Set a custom callback for incoming messages
window.onMQTTMessageArrived = function(data) {
    console.log("New message:", data);
    // Your custom handling here
};
```

### PHP - Store Message via Handler
```php
// Send to messagerie-handler.php
$_POST['action'] = 'send_message';
$_POST['sender'] = 'John Doe';
$_POST['text'] = 'Message content';
$_POST['topic'] = 'edubus';
```

## Customization

### Change MQTT Topic
Edit `config/mqtt.php`:
```php
'topic' => 'edubus/chat',
```

### Change Broker
Edit `config/mqtt.php`:
```php
'host' => 'your-broker-host',
'websocketPort' => 8884,
'websocketPath' => '/mqtt',
'tlsPort' => 8883,
'tcpPort' => 1883,
```

### Change Message Colors
Edit `modals/modal-messagerie.php` CSS section or `assets/js/mqtt-client.js` method `getColorForUser()`.

## Security Considerations

⚠️ **Important:** The current implementation uses:
- **Public HiveMQ broker** - No authentication (public topic)
- **Unencrypted messages in topic** - For production, consider:
  - Using an authenticated private MQTT broker
  - Encrypting sensitive data
  - Implementing user authentication via session
  - Using HTTPS/WSS exclusively

For production deployment:
1. Deploy your own MQTT broker with authentication
2. Add user authentication to messagerie-handler.php
3. Implement message encryption
4. Use WSS (Secure WebSocket)

## Troubleshooting

### Messages Not Sending
- Check browser console for errors (F12)
- Verify MQTT status indicator shows "Connecté" (green)
- Check that Paho MQTT library loaded: `typeof Paho === 'object'`

### Connection Issues
- Try refreshing the page
- Check HiveMQ broker status: https://hivemq.com/
- Verify firewall allows port 8001
- Check browser console for SSL/TLS errors

### Database Errors
- Verify `messages` table exists: `SHOW TABLES;`
- Check database permissions
- Review error logs in browser console

## File Structure
```
edubus-admin/
├── modals/
│   └── modal-messagerie.php          ← Chat UI
├── assets/
│   └── js/
│       └── mqtt-client.js            ← MQTT logic
├── handlers/
│   └── messagerie-handler.php        ← Backend API
├── layout/
│   ├── header.php                    ← Paho library
│   ├── topbar.php                    ← Chat button
│   └── footer.php                    ← mqtt-client.js
├── pages/
│   └── dashboard.php                 ← Messagerie card
└── migrations_messages.sql           ← DB migration
```

## Browser Support
- Chrome/Chromium 60+
- Firefox 55+
- Safari 11+
- Edge 79+

Requires WebSocket support (all modern browsers)

## Future Enhancements
- [ ] User authentication & roles
- [ ] Direct messaging (DM) between users
- [ ] File/image sharing
- [ ] Message reactions/emoji
- [ ] Search history
- [ ] Rate limiting
- [ ] Admin message moderation
- [ ] Integration with push notifications
- [ ] Message encryption
- [ ] Archive/export functionality

## Support
For issues or questions about the messaging feature, review:
1. Browser console (F12) for JavaScript errors
2. Network tab for MQTT connection issues
3. Database logs for backend issues
4. HiveMQ status dashboard at www.hivemq.com

---

**Version:** 1.0  
**Last Updated:** February 2026
