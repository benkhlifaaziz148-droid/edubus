# EduBus Messagerie MQTT - Quick Start (2 minutes)

## 🚀 Quick Setup

### 1️⃣ Create Database Table (30 seconds)

Open **phpMyAdmin** → Select **edubus** database → Click **SQL**:

```sql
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

Click **Execute** ✅

### 2️⃣ Access Messaging (30 seconds)

1. Open EduBus Admin Dashboard: `http://localhost/edubus-admin/`
2. Click the **💬 Chat icon** in the top-right header
3. Wait for "Connecté" to appear (green indicator)
4. Type a message and press **Enter**

### 3️⃣ Test It Works (30 seconds)

- Open dashboard in **another browser tab**
- Send a message from tab 1
- See it appear instantly in tab 2 ✅

## 📦 What Was Added

| File | Purpose |
|------|---------|
| `modals/modal-messagerie.php` | Chat interface |
| `assets/js/mqtt-client.js` | MQTT connection logic |
| `handlers/messagerie-handler.php` | Database storage |
| `MESSAGING_SETUP.md` | Detailed documentation |

## ⚙️ Configuration

**Default Settings:**
- ✅ Broker: `mqtt-dashboard.com` (from `config/mqtt.php`)
- ✅ WebSocket: `8884` + `/mqtt` (for dashboard)
- ✅ Topic: `edubus/chat`
- ✅ Credentials: configurable in `config/mqtt.php`

Copy `config/mqtt.example.php` to `config/mqtt.php` to customize for production.

## 🔧 Troubleshooting

| Issue | Solution |
|-------|----------|
| "Déconnecté" won't change | Refresh page, check internet |
| Messages not appearing | Database table not created |
| "Method not allowed" error | Check phpmyadmin table exists |
| Blank modal | Check browser console (F12) |

## 📚 Next Steps

1. **User Authentication** - Modify `mqtt-client.js` line 24: `this.username = getCurrentUser();`
2. **Private Broker** - Change `brokerAddress` in `mqtt-client.js` to your broker
3. **Persistent Login** - Store `clientId` in browser localStorage
4. **Notifications** - Add sound/desktop notifications on new messages

## 🎯 Features YOU Have Now

✅ Real-time messaging  
✅ Message history in database  
✅ User identification (by color + name)  
✅ Automatic reconnection  
✅ Works across all admin devices  
✅ French UI  

## 📞 Support

**Need help?**
- Check browser **Console** (F12) for JavaScript errors
- Check **Network** tab for connection issues
- Read full `MESSAGING_SETUP.md` for advanced options

---

**Everything is ready to use!** 🎉

Just open http://localhost/edubus-admin/ and click the chat icon!
